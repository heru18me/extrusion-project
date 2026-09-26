<?php

namespace App\Http\Controllers\Web;

use App\Models\Machine;
use App\Models\MachineLog;
use App\Services\MachineStatusService;
use App\Services\ShiftEstimationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly MachineStatusService $machineStatusService,
        private readonly ShiftEstimationService $shiftEstimation,
    ) {
    }

    public function index(): View
    {
        [$groups, $summary] = $this->buildDashboardData();

        $shift = $this->shiftEstimation->getCurrentShift();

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
            $shiftEstimations[$machine->id] = $this->shiftEstimation->estimateShiftOutput($machine, $shift);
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

}
