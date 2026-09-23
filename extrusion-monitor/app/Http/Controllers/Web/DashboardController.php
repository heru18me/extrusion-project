<?php

namespace App\Http\Controllers\Web;

use App\Models\Machine;
use App\Models\MachineLog;
use App\Services\MachineStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly MachineStatusService $machineStatusService)
    {
    }

    public function index(): View
    {
        [$groups, $summary] = $this->buildDashboardData();

        $shift = $this->getCurrentShift();

        // Get all active machines
        $machines = Machine::where('is_active', true)
            ->orderBy('machine_number')
            ->with(['heaterConfigs'])
            ->get();

        // Machine status from service (kept for the NO DATA chips display only)
        $machineStatuses = $this->machineStatusService->getStatuses();

        // Current shift logs for the table at the bottom
        $shiftLogs = MachineLog::with(['machine', 'operator', 'customer', 'product', 'heaterValues.heaterConfig'])
            ->where('logged_at', '>=', $shift['start'])
            ->where('logged_at', '<=', $shift['end'])
            ->orderBy('logged_at', 'desc')
            ->get();

        // Count online/offline from the current shift only, not all-time last-known status
        $latestPerMachine = $shiftLogs
            ->groupBy('machine_id')
            ->map(fn ($logs) => $logs->sortByDesc('logged_at')->first());

        $onlineCount  = $latestPerMachine->where('machine_status', true)->count();
        $offlineCount = $latestPerMachine->where('machine_status', false)->count();

        // Machines with no log in the current shift = No Data
        $allMachineIds    = $machines->pluck('id');
        $loggedMachineIds = $shiftLogs->pluck('machine_id')->unique();
        $noDataCount      = $allMachineIds->diff($loggedMachineIds)->count();

        // Time-weighted output estimation per machine (only active machines)
        $shiftEstimations = [];
        foreach ($machines as $machine) {
            $shiftEstimations[$machine->id] = $this->estimateShiftOutput($machine, $shift);
        }

        // Total estimated output (all online machines this shift)
        $totalEstimatedOutput = collect($shiftEstimations)
            ->where('is_online', true)
            ->sum('estimated_output');

        // Output Rate Trend: last 7 days total estimated output per day
        $outputTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $dayStart = now()->subDays($i)->setTime(0, 0, 0);
            $dayEnd   = now()->subDays($i)->setTime(23, 59, 59);
            $dayTotal = MachineLog::where('machine_status', true)
                ->whereBetween('logged_at', [$dayStart, $dayEnd])
                ->whereNotNull('output_kg_hr')
                ->sum('output_kg_hr');
            $outputTrend[] = [
                'date'   => now()->subDays($i)->format('d M'),
                'output' => round($dayTotal, 2),
            ];
        }

        // Output per group (kept from existing logic, updated to estimated output)
        $ext2Machines = ['A16', 'A17', 'A18', 'A20'];
        $ext3Machines = ['A21', 'A22'];

        $groupOutput = collect($shiftEstimations)
            ->groupBy(function ($estimation) use ($ext2Machines, $ext3Machines) {
                $num = $estimation['machine_number'];

                if (in_array($num, $ext2Machines)) {
                    return 'Extrusion 2';
                }

                if (in_array($num, $ext3Machines)) {
                    return 'Extrusion 3';
                }

                return 'Extrusion 1';
            })
            ->map(fn ($estimations) => round(collect($estimations)->sum('estimated_output'), 2))
            ->sortKeys();

        $groupLabels = $groupOutput->keys();
        $groupValues = $groupOutput->values();

        $todayLogs = MachineLog::whereDate('logged_at', today())
            ->orderByDesc('logged_at')
            ->get()
            ->unique('machine_id');

        $donutOnline = $todayLogs->where('machine_status', true)->count();
        $donutOffline = $todayLogs->where('machine_status', false)->count();
        $donutNoData = Machine::where('is_active', true)->count() - $todayLogs->count();
        $donutNoData = max(0, $donutNoData);

        return view('dashboard.index', compact(
            'groups',
            'summary',
            'shift',
            'machines',
            'onlineCount',
            'offlineCount',
            'noDataCount',
            'totalEstimatedOutput',
            'shiftEstimations',
            'outputTrend',
            'shiftLogs',
            'machineStatuses',
            'groupLabels',
            'groupValues',
            'donutOnline',
            'donutOffline',
            'donutNoData'
        ));
    }

    public function statusJson(): JsonResponse
    {
        [$groups, $summary] = $this->buildDashboardData();

        return response()->json(compact('groups', 'summary'));
    }

    private function buildDashboardData(): array
    {
        $groups = $this->machineStatusService->getGroupedStatuses();

        $statuses = $groups->flatten(1);

        $summary = [
            'online'  => $statuses->where('machine_status', '===', true)->count(),
            'offline' => $statuses->where('machine_status', '===', false)->count(),
            'no_data' => $statuses->whereNull('machine_status')->count(),
            'total'   => $statuses->count(),
        ];

        return [$groups, $summary];
    }

    /**
     * Determine the current shift window (Morning 08:00–20:00, Night 20:00–08:00).
     */
    private function getCurrentShift(): array
    {
        $now = now();
        $hour = (int) $now->format('H');

        if ($hour >= 8 && $hour < 20) {
            $shiftNumber = 1;
            $shiftStart = $now->copy()->setTime(8, 0, 0);
            $shiftEnd   = $now->copy()->setTime(20, 0, 0);
        } else {
            $shiftNumber = 2;
            if ($hour >= 20) {
                $shiftStart = $now->copy()->setTime(20, 0, 0);
                $shiftEnd   = $now->copy()->addDay()->setTime(8, 0, 0);
            } else {
                $shiftStart = $now->copy()->subDay()->setTime(20, 0, 0);
                $shiftEnd   = $now->copy()->setTime(8, 0, 0);
            }
        }

        return [
            'number'         => $shiftNumber,
            'label'          => $shiftNumber === 1 ? 'Morning shift' : 'Night shift',
            'start'          => $shiftStart,
            'end'            => $shiftEnd,
            'shift_end_hour' => 20,
        ];
    }

    /**
     * Time-weighted output estimation for a machine over the current shift,
     * using the duration each log was in effect (until the next log, or shift
     * end for the last log — never now(), so the estimate stays static between
     * new log entries).
     */
    private function estimateShiftOutput(Machine $machine, array $shift): array
    {
        $logs = MachineLog::where('machine_id', $machine->id)
            ->where('logged_at', '>=', $shift['start'])
            ->where('logged_at', '<=', $shift['end'])
            ->orderBy('logged_at', 'asc')
            ->get();

        if ($logs->isEmpty()) {
            return [
                'estimated_output' => 0,
                'running_hours'    => 0,
                'downtime_hours'   => 0,
                'is_online'        => false,
                'machine_number'   => $machine->machine_number,
                'machine_id'       => $machine->id,
                'target'           => $machine->target_output_per_shift ?? 0,
            ];
        }

        $totalOutput     = 0;
        $runningMinutes  = 0;
        $downtimeMinutes = 0;
        $shiftEnd        = $shift['end']; // always project to shift end

        foreach ($logs as $index => $log) {
            $logStart = $log->logged_at;
            $nextLog  = $logs->get($index + 1);

            // If there is a next log: duration = until next log
            // If this is the LAST log: duration = until SHIFT END (not now())
            $logEnd = $nextLog ? $nextLog->logged_at : $shiftEnd;

            // Clamp within shift boundaries
            if ($logEnd->gt($shiftEnd)) {
                $logEnd = $shiftEnd;
            }
            if ($logStart->lt($shift['start'])) {
                $logStart = $shift['start'];
            }

            $durationHours = max(0, $logStart->diffInMinutes($logEnd) / 60);

            if ($log->machine_status && $log->output_kg_hr) {
                $totalOutput    += $log->output_kg_hr * $durationHours;
                $runningMinutes += $durationHours * 60;
            } else {
                $downtimeMinutes += $durationHours * 60;
            }
        }

        $lastLog = $logs->last();

        return [
            'estimated_output' => round($totalOutput, 2),
            'running_hours'    => round($runningMinutes / 60, 2),
            'downtime_hours'   => round($downtimeMinutes / 60, 2),
            'is_online'        => $lastLog?->machine_status ?? false,
            'machine_number'   => $machine->machine_number,
            'machine_id'       => $machine->id,
            'target'           => $machine->target_output_per_shift ?? 0,
        ];
    }
}
