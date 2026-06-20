<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * IotController — Endpoint untuk ESP32 dan Flutter (mode IoT).
 *
 * Stub ini akan diimplementasikan di Sprint 15.
 *
 * Endpoints:
 *   POST /api/v1/iot/readings/{machine_id}         [device.token] → ESP32 kirim sensor
 *   GET  /api/v1/iot/readings/latest/{machine_id}  [operator|admin] → Flutter ambil data
 */
class IotController extends Controller
{
    /**
     * POST /api/v1/iot/readings/{machine_id}
     * [middleware: device.token]
     *
     * ESP32 kirim data sensor (upsert ke iot_sensor_readings).
     * Implementasi lengkap di Sprint 15.
     */
    public function store(int $machine_id): JsonResponse
    {
        // TODO: Sprint 15 — implementasi lengkap
        // 1. Validasi dengan StoreIotReadingRequest
        // 2. Upsert ke iot_sensor_readings (INSERT ... ON DUPLICATE KEY UPDATE)
        // 3. Return { message: "Sensor data saved." }
        return response()->json([
            'message' => 'IoT endpoint not yet implemented. Coming in Sprint 15.',
        ], 501);
    }

    /**
     * GET /api/v1/iot/readings/latest/{machine_id}
     * [middleware: auth:sanctum, role:admin,operator]
     *
     * Flutter ambil data terbaru dari ESP32 untuk auto-fill form.
     * Implementasi lengkap di Sprint 15.
     */
    public function latest(int $machine_id): JsonResponse
    {
        // TODO: Sprint 15 — implementasi lengkap
        // 1. Cari iot_sensor_readings by machine_id
        // 2. Return data atau 404 jika belum ada
        return response()->json([
            'message' => 'IoT endpoint not yet implemented. Coming in Sprint 15.',
        ], 501);
    }
}
