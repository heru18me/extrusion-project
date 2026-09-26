<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\DisplaySettingsController;
use App\Http\Controllers\Api\V1\HeaterConfigController;
use App\Http\Controllers\Api\V1\IotController;
use App\Http\Controllers\Api\V1\LogController;
use App\Http\Controllers\Api\V1\MachineController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ExportController;
use App\Http\Controllers\Api\V1\UserController;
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

        // ── DASHBOARD (admin home page — Flutter mirror of the web Dashboard) ─
        Route::get('dashboard', [DashboardController::class, 'index'])
            ->middleware('role:admin')
            ->name('dashboard.index');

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

    // ── DISPLAY (public wall monitor — token auth, no Sanctum) ───────────────
    Route::get('display/status', [DisplaySettingsController::class, 'displayStatus'])
        ->name('display.status');

    // ── SPRINT 4: Product, User ───────────────────────────────────────────────
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {

        // ── CUSTOMERS ────────────────────────────────────────────────────────
        Route::get('customers', [CustomerController::class, 'index'])
            ->middleware('role:admin,operator')
            ->name('customers.index');

        Route::middleware('role:admin')->group(function () {
            Route::post('customers', [CustomerController::class, 'store'])
                ->name('customers.store');
            Route::put('customers/{customer}', [CustomerController::class, 'update'])
                ->name('customers.update');
            Route::patch('customers/{customer}/toggle', [CustomerController::class, 'toggle'])
                ->name('customers.toggle');
        });

        // ── PRODUCTS ──────────────────────────────────────────────────────────
        Route::get('products', [ProductController::class, 'index'])
            ->middleware('role:admin,operator')
            ->name('products.index');

        Route::post('products', [ProductController::class, 'store'])
            ->middleware('role:admin')
            ->name('products.store');

        // ⚠️ products/import MUST be registered BEFORE products/{id}
        Route::post('products/import', [ProductController::class, 'import'])
            ->middleware('role:admin')
            ->name('products.import');

        Route::put('products/{id}', [ProductController::class, 'update'])
            ->middleware('role:admin')
            ->name('products.update');

        Route::patch('products/{id}/toggle', [ProductController::class, 'toggle'])
            ->middleware('role:admin')
            ->name('products.toggle');

        // ── OPERATORS (read-only, operator+admin) ─────────────────────────────
        Route::get('operators', [UserController::class, 'operators'])
            ->middleware('role:admin,operator')
            ->name('operators.index');

        Route::get('operators/{id}', [UserController::class, 'showOperator'])
            ->middleware('role:admin,operator')
            ->name('operators.show');

        // ── USERS (admin-only CRUD) ───────────────────────────────────────────
        Route::post('users', [UserController::class, 'store'])
            ->middleware('role:admin')
            ->name('users.store');

        Route::put('users/{id}', [UserController::class, 'update'])
            ->middleware('role:admin')
            ->name('users.update');

        Route::patch('users/{id}/toggle', [UserController::class, 'toggle'])
            ->middleware('role:admin')
            ->name('users.toggle');

        Route::delete('users/{id}', [UserController::class, 'destroy'])
            ->middleware('role:admin')
            ->name('users.destroy');

        Route::put('users/{id}/password', [UserController::class, 'resetPassword'])
            ->middleware('role:admin')
            ->name('users.password');
    });

    // ── SPRINT 5: Log, Display Settings ──────────────────────────────────────
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {

        // ── LOGS ──────────────────────────────────────────────────────────────
        // POST /api/v1/logs  — operator+admin (Flutter submits production logs)
        Route::post('logs', [LogController::class, 'store'])
            ->middleware('role:admin,operator')
            ->name('logs.store');

        // GET /api/v1/logs   — admin only (history + filters)
        Route::get('logs', [LogController::class, 'index'])
            ->middleware('role:admin')
            ->name('logs.index');

        // GET /api/v1/logs/yield/{machine_id} — time-series for Flutter chart
        Route::get('logs/yield/{machine_id}', [LogController::class, 'yield'])
            ->middleware('role:admin,operator')
            ->name('logs.yield');

        // ── EXPORTS ───────────────────────────────────────────────────────────
        Route::get('logs/export/pdf', [ExportController::class, 'exportPdf'])
            ->middleware('role:admin')
            ->name('logs.export.pdf');

        Route::get('logs/export/excel', [ExportController::class, 'exportExcel'])
            ->middleware('role:admin')
            ->name('logs.export.excel');

        Route::get('logs/export/download/{filename}', [ExportController::class, 'download'])
            ->name('logs.export.download');

        // ── DISPLAY SETTINGS ──────────────────────────────────────────────────
        Route::get('display/settings', [DisplaySettingsController::class, 'show'])
            ->middleware('role:admin')
            ->name('display.settings.show');

        Route::put('display/settings', [DisplaySettingsController::class, 'update'])
            ->middleware('role:admin')
            ->name('display.settings.update');
    });
});

