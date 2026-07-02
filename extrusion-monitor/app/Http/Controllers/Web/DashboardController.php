<?php

namespace App\Http\Controllers\Web;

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

        return view('dashboard.index', compact('groups', 'summary'));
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
