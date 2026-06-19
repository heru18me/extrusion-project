<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — /api/v1/
|--------------------------------------------------------------------------
| Semua route berada di prefix /api/v1/ sesuai SPRINT.md.
| Endpoint ditambahkan per sprint. Lihat CONTEXT.md untuk daftar lengkap.
|
| Sprint 2: Auth endpoints
| Sprint 3: Machine, Heater, Device Token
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
    // (akan ditambahkan di Sprint 3)

    // ── SPRINT 4: Product, User ───────────────────────────────────────────────
    // (akan ditambahkan di Sprint 4)

    // ── SPRINT 5: Log, IoT, Display Settings ─────────────────────────────────
    // (akan ditambahkan di Sprint 5)
});
