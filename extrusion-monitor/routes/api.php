<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\HeaterConfigController;
use App\Http\Controllers\Api\V1\IotController;
use App\Http\Controllers\Api\V1\MachineController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — /api/v1/
|--------------------------------------------------------------------------
| Semua route berada di prefix /api/v1/ sesuai SPRINT.md.
| Endpoint ditambahkan per sprint. Lihat CONTEXT.md untuk daftar lengkap.
|
| Sprint 2: Auth endpoints
| Sprint 3: Machine, Heater, Device Token, IoT stub
| Sprint 4: Product, User
| Sprint 5: Log, Display Settings
| Sprint 6: Export, WebSocket
*/

Route::prefix('v1')->group(function () {

    // ── AUTH ─────────────────────────────────────────────────────────────────
    Route::prefix('auth')->group(function () {

        // [throttle:5/menit] — proteksi brute force login
        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')
            ->name('auth.login');

        // [auth:sanctum] — perlu token valid
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout',          [AuthController::class, 'logout'])->name('auth.logout');
            Route::get('me',               [AuthController::class, 'me'])->name('auth.me');
            Route::post('verify-password', [AuthController::class, 'verifyPassword'])->name('auth.verify-password');
        });
    });

    // ── SPRINT 3: Machine, Heater, Device Token ───────────────────────────────
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {

        // ── MACHINES ─────────────────────────────────────────────────────────
        // ⚠️ machines/status HARUS didaftarkan sebelum machines/{id}
        // agar Laravel tidak mencoba resolve "status" sebagai {id}.
        Route::get('machines/status', [MachineController::class, 'status'])
            ->middleware('role:admin,operator')
            ->name('machines.status');

        Route::get('machines', [MachineController::class, 'index'])
            ->middleware('role:admin,operator')
            ->name('machines.index');

        Route::get('machines/{id}', [MachineController::class, 'show'])
            ->middleware('role:admin,operator')
            ->name('machines.show');

        Route::get('machines/{id}/heaters', [MachineController::class, 'heaters'])
            ->middleware('role:admin,operator')
            ->name('machines.heaters');

        // Admin-only machine management
        Route::post('machines', [MachineController::class, 'store'])
            ->middleware('role:admin')
            ->name('machines.store');

        Route::put('machines/{id}', [MachineController::class, 'update'])
            ->middleware('role:admin')
            ->name('machines.update');

        Route::patch('machines/{id}/toggle', [MachineController::class, 'toggle'])
            ->middleware('role:admin')
            ->name('machines.toggle');

        // ── DEVICE TOKENS (IoT) ───────────────────────────────────────────────
        Route::post('machines/{id}/device-token', [DeviceTokenController::class, 'generate'])
            ->middleware('role:admin')
            ->name('device-token.generate');

        Route::delete('machines/{id}/device-token', [DeviceTokenController::class, 'revoke'])
            ->middleware('role:admin')
            ->name('device-token.revoke');

        // ── HEATER CONFIGS ────────────────────────────────────────────────────
        Route::post('heater-configs', [HeaterConfigController::class, 'store'])
            ->middleware('role:admin')
            ->name('heater-configs.store');

        Route::put('heater-configs/{id}', [HeaterConfigController::class, 'update'])
            ->middleware('role:admin')
            ->name('heater-configs.update');

        Route::patch('heater-configs/{id}/toggle', [HeaterConfigController::class, 'toggle'])
            ->middleware('role:admin')
            ->name('heater-configs.toggle');

        // ── IOT SENSOR (latest — Flutter, auth:sanctum) ───────────────────────
        Route::get('iot/readings/latest/{machine_id}', [IotController::class, 'latest'])
            ->middleware('role:admin,operator')
            ->name('iot.latest');
    });

    // ── IOT SENSOR (store — ESP32, device.token auth, no Sanctum) ────────────
    Route::post('iot/readings/{machine_id}', [IotController::class, 'store'])
        ->middleware('device.token')
        ->name('iot.store');

    // ── SPRINT 4: Product, User ───────────────────────────────────────────────
    // (akan ditambahkan di Sprint 4)

    // ── SPRINT 5: Log, Display Settings ──────────────────────────────────────
    // (akan ditambahkan di Sprint 5)
});

