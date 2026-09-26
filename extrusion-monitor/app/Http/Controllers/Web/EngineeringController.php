<?php

namespace App\Http\Controllers\Web;

use App\Models\Machine;
use App\Models\MachineLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class EngineeringController extends Controller
{
    /**
     * GET /engineering
     * Yield-over-time chart per machine, mirroring the Flutter app's
     * Engineering screen (read-only analytics, no parameter editing).
     */
    public function index(): View
    {
        $machines = Machine::where('is_active', true)
            ->orderBy('machine_number')
            ->get(['id', 'machine_number', 'die_head_size']);

        $groups = $machines
            ->groupBy(fn (Machine $machine) => strtoupper(substr($machine->machine_number, 0, 1)))
            ->sortKeys();

        $selectedMachine = $machines->first();

        return view('engineering.index', [
            'groups'          => $groups,
            'selectedMachine' => $selectedMachine,
        ]);
    }

    /**
     * GET /engineering/machine/{machine}/yield
     * Time-series yield data for the chart. Skips entries where
     * yield_value is null (machine OFF / RPM = 0) — same query as the
     * Flutter API's GET /api/v1/logs/yield/{machine_id}.
     */
    public function yield(Machine $machine): JsonResponse
    {
        $logs = MachineLog::where('machine_id', $machine->id)
            ->where('machine_status', true)
            ->whereNotNull('yield_value')
            ->orderBy('logged_at')
            ->get(['yield_value', 'logged_at']);

        $values = $logs->pluck('yield_value');

        return response()->json([
            'data' => [
                'die_head_size' => $machine->die_head_size,
                'labels'        => $logs->map(fn ($log) => $log->logged_at->format('d M H:i')),
                'values'        => $values,
                'stats'         => [
                    'avg'   => $values->isNotEmpty() ? round($values->avg(), 3) : null,
                    'max'   => $values->isNotEmpty() ? round($values->max(), 3) : null,
                    'min'   => $values->isNotEmpty() ? round($values->min(), 3) : null,
                    'count' => $values->count(),
                ],
            ],
        ]);
    }
}
