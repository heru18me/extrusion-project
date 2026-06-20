<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\HeaterConfig\StoreHeaterConfigRequest;
use App\Models\HeaterConfig;
use Illuminate\Http\JsonResponse;

class HeaterConfigController extends Controller
{
    /**
     * POST /api/v1/heater-configs
     * [admin]
     *
     * Tambah zona heater baru ke mesin.
     * Maksimal kombinasi: C1–C5, AD, J, D1–D5 (12 zona valid).
     * Varian per mesin: 5, 6, 7, atau 9 zona aktif.
     */
    public function store(StoreHeaterConfigRequest $request): JsonResponse
    {
        $heater = HeaterConfig::create([
            'machine_id'     => $request->machine_id,
            'zone_name'      => $request->zone_name,
            'order_position' => $request->order_position,
            'is_active'      => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'message' => "Heater zone {$heater->zone_name} added successfully.",
            'data'    => $this->formatHeater($heater),
        ], 201);
    }

    /**
     * PUT /api/v1/heater-configs/{id}
     * [admin]
     *
     * Update zona heater (nama zona, urutan posisi).
     */
    public function update(int $id): JsonResponse
    {
        $heater = HeaterConfig::findOrFail($id);

        $data = request()->validate([
            'zone_name'      => ['sometimes', 'string', 'in:' . implode(',', HeaterConfig::VALID_ZONES)],
            'order_position' => 'sometimes|integer|min:1',
        ], [
            'zone_name.in' => 'Invalid zone. Valid zones: C1, C2, C3, C4, C5, AD, J, D1, D2, D3, D4, D5.',
        ]);

        $heater->update($data);

        return response()->json([
            'message' => "Heater zone {$heater->zone_name} updated.",
            'data'    => $this->formatHeater($heater),
        ]);
    }

    /**
     * PATCH /api/v1/heater-configs/{id}/toggle
     * [admin]
     *
     * Aktifkan / nonaktifkan zona heater satu per satu.
     * (Nonaktifkan semua: lewat toggle mesin di MachineController)
     */
    public function toggle(int $id): JsonResponse
    {
        $heater = HeaterConfig::findOrFail($id);

        $newStatus = !$heater->is_active;
        $heater->update(['is_active' => $newStatus]);

        $statusText = $newStatus ? 'activated' : 'deactivated';

        return response()->json([
            'message' => "Heater zone {$heater->zone_name} {$statusText}.",
            'data'    => $this->formatHeater($heater),
        ]);
    }

    // ─── Private Helpers ─────────────────────────────────────────────────────

    private function formatHeater(HeaterConfig $heater): array
    {
        return [
            'id'             => $heater->id,
            'machine_id'     => $heater->machine_id,
            'zone_name'      => $heater->zone_name,
            'order_position' => $heater->order_position,
            'is_active'      => $heater->is_active,
        ];
    }
}
