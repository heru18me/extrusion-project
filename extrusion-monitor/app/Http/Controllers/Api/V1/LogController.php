<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\MachineLogUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\Log\StoreLogRequest;
use App\Models\Machine;
use App\Models\MachineLog;
use App\Services\CalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function __construct(private readonly CalculationService $calc) {}

    /**
     * POST /api/v1/logs
     * [operator|admin]
     *
     * Simpan log produksi + heater_values + snapshot machine config.
     * Re-validate kalkulasi (Output, Yield, BUR) ±0.1%.
     * Broadcast MachineLogUpdated setelah simpan.
     * Tolak 429 jika duplikat submit dalam 10 detik.
     */
    public function store(StoreLogRequest $request): JsonResponse
    {
        // Guard: duplicate submission within 10 seconds
        if ($request->isDuplicate()) {
            return response()->json([
                'message' => 'Duplicate submission detected.',
            ], 429);
        }

        $machine = Machine::findOrFail($request->machine_id);

        // Re-validate calculations only when machine is ON with product data
        if ($request->boolean('machine_status') && $request->filled('output_kg_hr')) {
            $product = \App\Models\Product::find($request->product_id);

            if ($product) {
                $calcErrors = $this->calc->validateAll(
                    submittedOutput:  $request->float('output_kg_hr'),
                    submittedYield:   $request->input('yield_value') !== null ? (float) $request->input('yield_value') : null,
                    submittedBUR:     $request->input('bur_value')   !== null ? (float) $request->input('bur_value')   : null,
                    layer:            $product->layer,
                    density:          $product->density,
                    thickness:        $product->thickness,
                    width:            $product->width,
                    lineSpeed:        (float) $request->input('line_speed', 0),
                    rpm:              (float) $request->input('rpm', 0),
                    stabilizerSize:   $request->input('stabilizer_size') !== null ? (float) $request->input('stabilizer_size') : null,
                    dieHeadSize:      $machine->die_head_size,
                );

                if (!empty($calcErrors)) {
                    return response()->json([
                        'message' => 'Calculation validation failed.',
                        'errors'  => $calcErrors,
                    ], 422);
                }
            }
        }

        // Create log with snapshot of current machine config
        $log = MachineLog::create([
            'machine_id'          => $machine->id,
            'operator_id'         => $request->operator_id,
            'customer_id'         => $request->customer_id,
            'product_id'          => $request->product_id,
            'shift'               => $request->shift,
            'machine_status'      => $request->boolean('machine_status'),
            'off_note'            => $request->off_note,
            'rpm'                 => $request->rpm,
            'line_speed'          => $request->line_speed,
            'blower_hz'           => $request->blower_hz,
            'stabilizer_size'     => $request->stabilizer_size,
            'output_kg_hr'        => $request->input('output_kg_hr') !== null ? round($request->input('output_kg_hr'), 2) : null,
            'yield_value'         => $request->input('yield_value') !== null ? round($request->input('yield_value'), 3) : null,
            'bur_value'           => $request->input('bur_value') !== null ? round($request->input('bur_value'), 3) : null,
            // Snapshot: capture current machine config at time of log
            'snapshot_max_rpm'    => $machine->max_rpm,
            'snapshot_max_speed'  => $machine->max_line_speed,
            'snapshot_max_blower' => $machine->max_blower_hz,
            'snapshot_die_head'   => $machine->die_head_size,
            'logged_at'           => $request->logged_at,
        ]);

        // Save heater values if provided
        if ($request->filled('heater_values')) {
            foreach ($request->heater_values as $hv) {
                $log->heaterValues()->create([
                    'heater_config_id'    => $hv['heater_config_id'],
                    'temperature_celsius' => $hv['temperature_celsius'],
                ]);
            }
        }

        // Broadcast WebSocket event (Laravel Reverb)
        event(new MachineLogUpdated($log));

        return response()->json([
            'message' => 'Log saved successfully.',
            'data'    => [
                'id'        => $log->id,
                'logged_at' => $log->logged_at,
            ],
        ], 201);
    }

    /**
     * GET /api/v1/logs
     * [admin]
     *
     * History log paginated. Filters: machine_id, date_from, date_to, shift.
     * Returns rpm_pct, speed_pct, blower_pct dari snapshot values.
     */
    public function index(Request $request): JsonResponse
    {
        $query = MachineLog::with(['machine', 'operator', 'product', 'customer', 'heaterValues.heaterConfig'])
            ->orderByDesc('logged_at');

        // Apply filters
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->integer('customer_id'));
        }

        if ($request->filled('machine_id')) {
            $query->where('machine_id', $request->integer('machine_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('logged_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('logged_at', '<=', $request->date_to);
        }

        if ($request->filled('shift')) {
            $query->where('shift', $request->integer('shift'));
        }

        $perPage  = min($request->integer('per_page', 50), 100);
        $paginated = $query->paginate($perPage);

        $data = $paginated->map(function (MachineLog $log) {
            return [
                'id'            => $log->id,
                'machine_number'=> $log->machine?->machine_number,
                'operator_name' => $log->operator?->name,
                'customer_name' => $log->customer?->name,
                'product_name'  => $log->product?->item_name,
                'revision'      => $log->product?->revision,
                'shift'         => $log->shift,
                'machine_status'=> $log->machine_status,
                'off_note'      => $log->off_note,
                'rpm'           => $log->rpm,
                'rpm_pct'       => $this->pct($log->rpm, $log->snapshot_max_rpm),
                'line_speed'    => $log->line_speed,
                'speed_pct'     => $this->pct($log->line_speed, $log->snapshot_max_speed),
                'blower_hz'     => $log->blower_hz,
                'blower_pct'    => $this->pct($log->blower_hz, $log->snapshot_max_blower),
                'output_kg_hr'  => $log->output_kg_hr !== null ? round($log->output_kg_hr, 2) : null,
                'yield_value'   => $log->yield_value !== null ? round($log->yield_value, 3) : null,
                'bur_value'     => $log->bur_value !== null ? round($log->bur_value, 3) : null,
                'heater_values' => $log->heaterValues->map(fn($hv) => [
                    'zone_name'           => $hv->heaterConfig?->zone_name,
                    'temperature_celsius' => $hv->temperature_celsius,
                ]),
                'logged_at'     => $log->logged_at,
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
                'last_page'    => $paginated->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/v1/logs/yield/{machine_id}
     * [operator|admin]
     *
     * Time-series yield data for Flutter engineering chart.
     * Skips entries where yield_value is null (machine OFF / RPM=0).
     */
    public function yield(int $machine_id): JsonResponse
    {
        Machine::findOrFail($machine_id); // Ensure machine exists

        $logs = MachineLog::where('machine_id', $machine_id)
            ->where('machine_status', true)
            ->whereNotNull('yield_value')
            ->orderBy('logged_at')
            ->get(['id', 'yield_value', 'logged_at']);

        return response()->json([
            'data' => $logs->map(fn($log) => [
                'id'          => $log->id,
                'yield_value' => $log->yield_value !== null ? round($log->yield_value, 3) : null,
                'logged_at'   => $log->logged_at,
            ]),
        ]);
    }

    // ─── Private Helpers ─────────────────────────────────────────────────────

    /**
     * Calculate % of snapshot max. Returns null if max is 0 or value is null.
     */
    private function pct(?float $value, ?float $max): ?float
    {
        if (!$max || $max <= 0 || $value === null) {
            return null;
        }

        return round(($value / $max) * 100, 2);
    }
}
