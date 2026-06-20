<?php

use App\Http\Controllers\Web\DisplayController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// ── Display Monitor (public, no auth — token validates access) ────────────────
// GET /display/{token} → fullscreen wall display
// Token validated against display_settings.public_token + is_public = true
Route::get('/display/{token}', [DisplayController::class, 'show'])
    ->name('display.show');

// Named route for redirect when display token is invalid
// Will be replaced by a real login page in Sprint 11
Route::get('/login', function () {
    return response()->json(['message' => 'Please sign in.'], 401);
})->name('login');
