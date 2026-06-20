<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Machine\StoreMachineRequest;
use App\Http\Requests\Machine\UpdateMachineRequest;
use App\Models\Machine;
use App\Models\MachineLog;
use Illuminate\Http\JsonResponse;

class MachineController extends Controller
{
    /**
     * GET /api/v1/machines
     * [operator|admin]
     *
     * List semua mesin aktif + is_configured + input_mode.
     * Flutter gunakan is_configured untuk blokir mesin belum dikonfigurasi.
     */
    public function index(): JsonResponse
    {
        $machines = Machine::where('is_active', true)
            ->orderBy('machine_number')
            ->get();

        return response()->json([
            'data' => $machines->map(fn($m) => $this->formatMachine($m)),
        ]);
    }

    /**
     * GET /api/v1/machines/status
     * [operator|admin]
     *
     * Status ON/OFF terbaru semua mesin aktif.
     * ⚠️ Route ini HARUS didaftarkan sebelum machines/{id} di api.php.
     */
    public function status(): JsonResponse
    {
        $machines = Machine::where('is_active', true)
            ->orderBy('machine_number')
            ->get();

        $data = $machines->map(function ($machine) {
            // Ambil log terakhir untuk mesin ini
            $latestLog = MachineLog::where('machine_id', $machine->id)
                ->orderByDesc('logged_at')
                ->first();

            return [
                'machine_id'     => $machine->id,
                'machine_number' => $machine->machine_number,
                'machine_status' => $latestLog?->machine_status,       // null jika belum ada log
                'input_mode'     => $machine->input_mode,
                'last_logged_at' => $latestLog?->logged_at,
                'operator_name'  => $latestLog?->operator?->name,
                'off_note'       => $latestLog?->off_note,
            ];
        });

        return response()->json(['data' => $data]);
    }

    /**
     * GET /api/v1/machines/{id}
     * [operator|admin]
     *
     * Detail satu mesin.
     */
    public function show(int $id): JsonResponse
    {
        $machine = Machine::findOrFail($id);

        return response()->json([
            'data' => $this->formatMachine($machine),
        ]);
    }

    /**
     * GET /api/v1/machines/{id}/heaters
     * [operator|admin]
     *
     * Daftar zona heater aktif untuk mesin ini, diurutkan by order_position.
     */
    public function heaters(int $id): JsonResponse
    {
        $machine = Machine::findOrFail($id);

        $heaters = $machine->activeHeaterConfigs()->get();

        return response()->json([
            'data' => $heaters->map(fn($h) => [
                'id'             => $h->id,
                'zone_name'      => $h->zone_name,
                'order_position' => $h->order_position,
                'is_active'      => $h->is_active,
            ]),
        ]);
    }

    /**
     * POST /api/v1/machines
     * [admin]
     *
     * Tambah mesin baru.
     */
    public function store(StoreMachineRequest $request): JsonResponse
    {
        $machine = Machine::create([
            'machine_number' => $request->machine_number,
            'max_rpm'        => $request->max_rpm,
            'max_line_speed' => $request->max_line_speed,
            'max_blower_hz'  => $request->max_blower_hz,
            'die_head_size'  => $request->die_head_size,
            'input_mode'     => $request->input_mode ?? 'manual',
            'is_active'      => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'message' => "Machine {$machine->machine_number} created successfully.",
            'data'    => $this->formatMachine($machine),
        ], 201);
    }

    /**
     * PUT /api/v1/machines/{id}
     * [admin]
     *
     * Edit konfigurasi mesin (termasuk input_mode untuk toggle IoT/manual).
     */
    public function update(UpdateMachineRequest $request, int $id): JsonResponse
    {
        $machine = Machine::findOrFail($id);

        $machine->update($request->only([
            'machine_number',
            'max_rpm',
            'max_line_speed',
            'max_blower_hz',
            'die_head_size',
            'input_mode',
        ]));

        return response()->json([
            'message' => "Machine {$machine->machine_number} updated successfully.",
            'data'    => $this->formatMachine($machine),
        ]);
    }

    /**
     * PATCH /api/v1/machines/{id}/toggle
     * [admin]
     *
     * Aktifkan / nonaktifkan mesin.
     * Saat dinonaktifkan, seluruh heater_configs mesin ini juga dinonaktifkan
     * (cascade sesuai CONTEXT.md).
     */
    public function toggle(int $id): JsonResponse
    {
        $machine = Machine::findOrFail($id);

        $newStatus = !$machine->is_active;
        $machine->update(['is_active' => $newStatus]);

        // Cascade: nonaktifkan heater configs saat mesin dinonaktifkan
        if (!$newStatus) {
            $machine->heaterConfigs()->update(['is_active' => false]);
        }

        $statusText = $newStatus ? 'activated' : 'deactivated';

        return response()->json([
            'message' => "Machine {$machine->machine_number} {$statusText}.",
            'data'    => $this->formatMachine($machine),
        ]);
    }

    // ─── Private Helpers ─────────────────────────────────────────────────────

    /**
     * Format machine sesuai API_CONTRACT.md.
     * Selalu sertakan input_mode dan is_configured.
     */
    private function formatMachine(Machine $machine): array
    {
        return [
            'id'             => $machine->id,
            'machine_number' => $machine->machine_number,
            'max_rpm'        => $machine->max_rpm,
            'max_line_speed' => $machine->max_line_speed,
            'max_blower_hz'  => $machine->max_blower_hz,
            'die_head_size'  => $machine->die_head_size,
            'input_mode'     => $machine->input_mode,
            'is_configured'  => $machine->is_configured,
            'is_active'      => $machine->is_active,
        ];
    }
}
