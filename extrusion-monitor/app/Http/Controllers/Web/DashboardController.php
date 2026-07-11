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

        return view('dashboard.index', compact(
            'groups',
            'summary',
            'onlineCount',
            'offlineCount',
            'totalOutputRate',
            'avgYield',
            'utilityPercent',
            'recentLogs'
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
