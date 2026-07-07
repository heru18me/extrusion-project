<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Iot\StoreIotReadingRequest;
use App\Models\IotSensorReading;
use App\Models\Machine;
use Illuminate\Http\JsonResponse;

/**
 * IotController — Endpoint untuk ESP32 dan Flutter (mode IoT).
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
     * ESP32 kirim data sensor (upsert ke iot_sensor_readings — satu baris per mesin).
     */
    public function store(int $machine_id, StoreIotReadingRequest $request): JsonResponse
    {
        IotSensorReading::updateOrCreate(
            ['machine_id' => $machine_id],
            $request->validated()
        );

        return response()->json([
            'message' => 'Sensor data saved successfully.',
        ]);
    }

    /**
     * GET /api/v1/iot/readings/latest/{machine_id}
     * [middleware: auth:sanctum, role:admin,operator]
     *
     * Flutter ambil data terbaru dari ESP32 untuk auto-fill form.
     */
    public function latest(int $machine_id): JsonResponse
    {
        $reading = IotSensorReading::with('machine')->where('machine_id', $machine_id)->first();

        if (!$reading) {
            return response()->json([
                'message' => 'No sensor data available for this machine.',
            ], 404);
        }

        return response()->json([
            'data' => [
                'machine_id'     => $reading->machine_id,
                'machine_number' => $reading->machine->machine_number,
                'rpm'            => $reading->rpm,
                'line_speed'     => $reading->line_speed,
                'blower_hz'      => $reading->blower_hz,
                'heater_data'    => $reading->heater_data,
                'recorded_at'    => $reading->recorded_at,
            ],
        ]);
    }
}
