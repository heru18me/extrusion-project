<?php

use App\Http\Controllers\Web\DisplayController;
use Illuminate\Support\Facades\Route;

// ── Root redirect ─────────────────────────────────────────────────────────────
Route::get('/', fn () => redirect()->route('dashboard'));

// ── Display Monitor (public, no auth — token validates access) ────────────────
// Token validated against display_settings.public_token + is_public = true
Route::get('/display/{token}', [DisplayController::class, 'show'])
    ->name('display.show');

// ── Auth routes ───────────────────────────────────────────────────────────────
// TODO Sprint 11 Task 2: replace closures with AuthController
Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => view('auth.login'))->name('login');
    Route::post('/login', fn () => back())->name('login.submit');
});

Route::post('/logout', fn () => redirect()->route('login'))
    ->middleware('auth')
    ->name('logout');

// ── Authenticated dashboard routes ────────────────────────────────────────────
// TODO Sprint 11 Tasks 2–5: replace closures with respective controllers
Route::middleware('auth')->group(function () {
    // TODO: DashboardController
    Route::get('/dashboard', fn () => view('dashboard.index'))->name('dashboard');

    // TODO: PreviewController
    Route::get('/preview', fn () => view('display.preview'))->name('preview');

    // TODO: HistoryController
    Route::get('/history', fn () => view('history.index'))->name('history');

    // TODO: ParameterController
    Route::get('/parameter', fn () => view('parameter.index'))->name('parameter');

    // TODO: SettingController
    Route::get('/settings',             fn () => view('setting.index'))         ->name('settings');
    Route::get('/settings/heater/{id}', fn () => view('setting.heater'))        ->name('settings.heater');
    Route::get('/settings/iot/{id}',    fn () => view('setting.iot'))           ->name('settings.iot');
    Route::get('/settings/display',     fn () => view('setting.display'))       ->name('settings.display');

    // TODO: ProductController (Web)
    Route::get('/products',  fn () => view('product.index')) ->name('products');

    // TODO: CustomerController (Web)
    Route::get('/customers', fn () => view('customer.index'))->name('customers');

    // TODO: UserController (Web)
    Route::get('/users',     fn () => view('user.index'))    ->name('users');
});
