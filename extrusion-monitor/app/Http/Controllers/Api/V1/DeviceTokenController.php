<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Models\Machine;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class DeviceTokenController extends Controller
{
    /**
     * POST /api/v1/machines/{id}/device-token
     * [admin]
     *
     * Generate token baru untuk ESP32 pada mesin ini.
     * Satu mesin hanya boleh punya satu token aktif — token lama direvoke dahulu.
     * Plain token HANYA ditampilkan sekali; hash SHA256-nya disimpan di DB.
     *
     * Response per API_CONTRACT.md:
     * { message, data: { machine_number, token, note } }
     */
    public function generate(int $id): JsonResponse
    {
        $machine = Machine::findOrFail($id);

        // Revoke semua token lama untuk mesin ini
        DeviceToken::where('machine_id', $machine->id)->delete();

        // Generate plain token dengan prefix dt_ agar mudah dikenali
        $plainToken = 'dt_' . Str::random(32);

        DeviceToken::create([
            'machine_id' => $machine->id,
            'name'       => "ESP32 {$machine->machine_number}",
            'token'      => DeviceToken::hashToken($plainToken),
            'is_active'  => true,
            'created_at' => now(),
        ]);

        return response()->json([
            'message' => 'Device token created successfully.',
            'data'    => [
                'machine_number' => $machine->machine_number,
                'token'          => $plainToken,
                'note'           => 'Copy this token now. It will not be shown again.',
            ],
        ], 201);
    }

    /**
     * DELETE /api/v1/machines/{id}/device-token
     * [admin]
     *
     * Revoke (hapus) token aktif ESP32 mesin ini.
     * ESP32 tidak bisa kirim data lagi setelah token direvoke.
     */
    public function revoke(int $id): JsonResponse
    {
        $machine = Machine::findOrFail($id);

        $deleted = DeviceToken::where('machine_id', $machine->id)->delete();

        if (!$deleted) {
            return response()->json([
                'message' => "No active device token found for machine {$machine->machine_number}.",
            ], 404);
        }

        return response()->json([
            'message' => "Device token {$machine->machine_number} revoked successfully.",
        ]);
    }
}
