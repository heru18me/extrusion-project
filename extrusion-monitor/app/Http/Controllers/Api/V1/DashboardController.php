<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\MachineLog;
use App\Services\ShiftEstimationService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private readonly ShiftEstimationService $shiftEstimation) {}

    /**
     * GET /api/v1/dashboard
     * [admin]
     *
     * Full dashboard payload for the Flutter admin home screen, mirroring
     * the web Dashboard (resources/views/dashboard/index.blade.php):
     * summary stat cards, target-output-vs-shift chart, 7-day output trend,
     * today's machine status donut, per-group output totals, and the
     * current-shift log table.
     */
    public function index(): JsonResponse
    {
        $shift = $this->shiftEstimation->getCurrentShift();

        $machines = Machine::where('is_active', true)
            ->orderBy('machine_number')
            ->get();

        $shiftLogs = MachineLog::with(['machine', 'operator', 'product', 'customer', 'heaterValues.heaterConfig'])
            ->where('logged_at', '>=', $shift['start'])
            ->where('logged_at', '<=', $shift['end'])
            ->orderByDesc('logged_at')
            ->get();

        $latestPerMachine = $shiftLogs
            ->groupBy('machine_id')
            ->map(fn ($logs) => $logs->sortByDesc('logged_at')->first());

        $onlineCount  = $latestPerMachine->where('machine_status', true)->count();
        $offlineCount = $latestPerMachine->where('machine_status', false)->count();

        $allMachineIds    = $machines->pluck('id');
        $loggedMachineIds = $shiftLogs->pluck('machine_id')->unique();
        $noDataCount      = $allMachineIds->diff($loggedMachineIds)->count();

        // Time-weighted output estimation per machine (only active machines)
        $shiftEstimations = [];
        foreach ($machines as $machine) {
            $shiftEstimations[$machine->id] = $this->shiftEstimation->estimateShiftOutput($machine, $shift);
        }

        $totalEstimatedOutput = collect($shiftEstimations)
            ->where('is_online', true)
            ->sum('estimated_output');

        // Target output chart — online machines only
        $onlineMachineIds = $latestPerMachine
            ->filter(fn ($log) => $log->machine_status === true)
            ->keys();

        $targetOutputChart = $machines
            ->whereIn('id', $onlineMachineIds)
            ->map(function (Machine $machine) use ($shiftEstimations) {
                $estimation = $shiftEstimations[$machine->id] ?? [];

                return [
                    'machine_number'   => $machine->machine_number,
                    'machine_id'       => $machine->id,
                    'estimated_output' => $estimation['estimated_output'] ?? 0,
                    'target'           => $machine->target_output_per_shift ?? 0,
                    'running_hours'    => $estimation['running_hours'] ?? 0,
                    'downtime_hours'   => $estimation['downtime_hours'] ?? 0,
                ];
            })
            ->values();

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

        // Output per group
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

        // Machine Status Today (donut) — distinct from the shift-based summary above
        $todayLogs = MachineLog::whereDate('logged_at', today())
            ->orderByDesc('logged_at')
            ->get()
            ->unique('machine_id');

        $donutOnline  = $todayLogs->where('machine_status', true)->count();
        $donutOffline = $todayLogs->where('machine_status', false)->count();
        $donutNoData  = max(0, Machine::where('is_active', true)->count() - $todayLogs->count());

        $noDataMachineNumbers = $machines
            ->whereNotIn('id', $todayLogs->pluck('machine_id'))
            ->pluck('machine_number')
            ->sort()
            ->values();

        return response()->json([
            'data' => [
                'shift' => [
                    'number'      => $shift['number'],
                    'label'       => $shift['label'],
                    'start'       => $shift['start']->format('H:i'),
                    'end'         => $shift['end']->format('H:i'),
                    'server_time' => now()->setTimezone('Asia/Kuala_Lumpur')->format('Y-m-d H:i:s'),
                ],
                'summary' => [
                    'online_count'          => $onlineCount,
                    'offline_count'         => $offlineCount,
                    'no_data_count'         => $noDataCount,
                    'total_estimated_output' => round($totalEstimatedOutput, 2),
                ],
                'target_output_chart' => $targetOutputChart,
                'output_trend'        => $outputTrend,
                'machine_status_today' => [
                    'online'            => $donutOnline,
                    'offline'           => $donutOffline,
                    'no_data'           => $donutNoData,
                    'no_data_machines'  => $noDataMachineNumbers,
                ],
                'group_output' => [
                    'labels' => $groupOutput->keys(),
                    'values' => $groupOutput->values(),
                ],
                'shift_logs' => $shiftLogs->map(fn (MachineLog $log) => [
                    'id'             => $log->id,
                    'machine_number' => $log->machine?->machine_number,
                    'operator_name'  => $log->operator?->name,
                    'customer_name'  => $log->customer?->name,
                    'product_name'   => $log->product?->item_name,
                    'shift'          => $log->shift,
                    'machine_status' => $log->machine_status,
                    'off_note'       => $log->off_note,
                    'rpm'            => $log->rpm,
                    'line_speed'     => $log->line_speed,
                    'blower_hz'      => $log->blower_hz,
                    'output_kg_hr'   => $log->output_kg_hr !== null ? round($log->output_kg_hr, 2) : null,
                    'yield_value'    => $log->yield_value !== null ? round($log->yield_value, 3) : null,
                    'bur_value'      => $log->bur_value !== null ? round($log->bur_value, 3) : null,
                    'logged_at'      => $log->logged_at,
                ])->values(),
            ],
        ]);
    }
}
