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

        $onlineCount = Machine::whereHas('machineLogs', fn ($q) => $q->whereDate('logged_at', today())
            ->where('machine_status', true))->count();

        $offlineCount = Machine::whereHas('machineLogs', fn ($q) => $q->whereDate('logged_at', today())
            ->where('machine_status', false))->count();

        $totalOutputRate = round(
            MachineLog::whereDate('logged_at', today())->whereNotNull('output_kg_hr')->sum('output_kg_hr'),
            2
        );

        $avgYield = round(
            MachineLog::whereDate('logged_at', today())->whereNotNull('yield_value')->avg('yield_value') ?? 0,
            2
        );

        $totalLogsThisMonth = MachineLog::whereMonth('logged_at', now()->month)
            ->whereYear('logged_at', now()->year)
            ->count();

        $onLogsThisMonth = MachineLog::whereMonth('logged_at', now()->month)
            ->whereYear('logged_at', now()->year)
            ->where('machine_status', true)
            ->count();

        $utilityPercent = $totalLogsThisMonth > 0
            ? round(($onLogsThisMonth / $totalLogsThisMonth) * 100, 1)
            : 0;

        $recentLogs = MachineLog::with(['machine', 'operator'])
            ->orderByDesc('logged_at')
            ->limit(8)
            ->get();

        $trend = MachineLog::selectRaw('DATE(logged_at) as date, SUM(output_kg_hr) as total')
            ->where('logged_at', '>=', now()->subDays(6)->startOfDay())
            ->whereNotNull('output_kg_hr')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('total', 'date');

        $trendData = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $trendData[$date] = round($trend[$date] ?? 0, 2);
        }

        $trendLabels = $trendData->keys()->map(fn ($d) => \Carbon\Carbon::parse($d)->format('d/m'));
        $trendValues = $trendData->values();

        $yieldTrend = MachineLog::selectRaw('DATE(logged_at) as date, AVG(yield_value) as avg_yield')
            ->where('logged_at', '>=', now()->subDays(6)->startOfDay())
            ->whereNotNull('yield_value')
            ->where('yield_value', '>', 0)
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('avg_yield', 'date');

        $yieldTrendData = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $yieldTrendData[$date] = round($yieldTrend[$date] ?? 0, 4);
        }

        $yieldTrendLabels = $yieldTrendData->keys()->map(fn ($d) => \Carbon\Carbon::parse($d)->format('d/m'));
        $yieldTrendValues = $yieldTrendData->values();

        $ext2Machines = ['A16', 'A17', 'A18', 'A20'];
        $ext3Machines = ['A21', 'A22'];

        $groupOutput = MachineLog::with('machine')
            ->whereDate('logged_at', today())
            ->whereNotNull('output_kg_hr')
            ->get()
            ->groupBy(function ($log) use ($ext2Machines, $ext3Machines) {
                $num = $log->machine->machine_number;

                if (in_array($num, $ext2Machines)) {
                    return 'Extrusion 2';
                }

                if (in_array($num, $ext3Machines)) {
                    return 'Extrusion 3';
                }

                return 'Extrusion 1';
            })
            ->map(fn ($logs) => round($logs->sum('output_kg_hr'), 2))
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

        $topMachines = MachineLog::with('machine')
            ->whereDate('logged_at', today())
            ->whereNotNull('output_kg_hr')
            ->where('output_kg_hr', '>', 0)
            ->orderByDesc('output_kg_hr')
            ->limit(5)
            ->get(['machine_id', 'output_kg_hr', 'yield_value', 'machine_status']);

        return view('dashboard.index', compact(
            'groups',
            'summary',
            'onlineCount',
            'offlineCount',
            'totalOutputRate',
            'avgYield',
            'utilityPercent',
            'recentLogs',
            'trendLabels',
            'trendValues',
            'yieldTrendLabels',
            'yieldTrendValues',
            'groupLabels',
            'groupValues',
            'donutOnline',
            'donutOffline',
            'donutNoData',
            'topMachines'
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
