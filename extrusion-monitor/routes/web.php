<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CustomerController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DisplayController;
use App\Http\Controllers\Web\EngineeringController;
use App\Http\Controllers\Web\HistoryController;
use App\Http\Controllers\Web\ParameterController;
use App\Http\Controllers\Web\PreviewController;
use App\Http\Controllers\Web\ProductController;
use App\Http\Controllers\Web\SettingController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Route;

// ── Root redirect ─────────────────────────────────────────────────────────────
Route::get('/', fn () => redirect()->route('dashboard'));

// ── Display Monitor (public, no auth — token validates access) ────────────────
// Token validated against display_settings.public_token + is_public = true
Route::get('/display/{token}', [DisplayController::class, 'show'])
    ->name('display.show');

// ── Auth routes ───────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ── Authenticated admin-only dashboard routes ─────────────────────────────────
// TODO Sprint 11 Task 5: replace remaining closures with respective controllers
Route::middleware(['auth', 'web.admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/status', [DashboardController::class, 'statusJson'])->name('dashboard.status');

    Route::get('/preview', [PreviewController::class, 'index'])->name('preview');

    Route::get('/history', [HistoryController::class, 'index'])->name('history');
    Route::get('/history/export/pdf', [HistoryController::class, 'exportPdf'])->name('history.export.pdf');
    Route::get('/history/export/excel', [HistoryController::class, 'exportExcel'])->name('history.export.excel');

    Route::get('/parameter', [ParameterController::class, 'index'])->name('parameter');
    Route::get('/parameter/machine/{machine}/data', [ParameterController::class, 'machineData'])->name('parameter.machineData');
    Route::get('/parameter/products/{customer}', [ParameterController::class, 'productsByCustomer'])->name('parameter.productsByCustomer');
    Route::post('/parameter/store', [ParameterController::class, 'store'])->name('parameter.store');
    Route::get('/parameter/{log}/edit', [ParameterController::class, 'edit'])->name('parameter.edit');
    Route::put('/parameter/{log}', [ParameterController::class, 'update'])->name('parameter.update');

    Route::get('/engineering', [EngineeringController::class, 'index'])->name('engineering');
    Route::get('/engineering/machine/{machine}/yield', [EngineeringController::class, 'yield'])->name('engineering.yield');

    // NOTE: store/update/toggle use singular 'setting.*' names — 'settings.*' is
    // already taken by routes/api.php (api group loads after web, so it would win
    // the name and route() would generate api/v1/... URLs instead of these).
    Route::get('/settings', [SettingController::class, 'index'])->name('settings');
    Route::post('/settings', [SettingController::class, 'store'])->name('setting.store');
    Route::put('/settings/{machine}', [SettingController::class, 'update'])->name('setting.update');
    Route::patch('/settings/{machine}/toggle', [SettingController::class, 'toggle'])->name('setting.toggle');
    Route::get('/settings/{machine}/heater', [SettingController::class, 'heater'])->name('setting.heater');
    Route::post('/settings/{machine}/heater', [SettingController::class, 'storeHeater'])->name('setting.heater.store');
    Route::patch('/settings/{heaterConfig}/heater/toggle', [SettingController::class, 'toggleHeater'])->name('setting.heater.toggle');
    Route::get('/settings/{machine}/iot', [SettingController::class, 'iot'])->name('setting.iot');
    Route::post('/settings/{machine}/iot', [SettingController::class, 'storeToken'])->name('setting.iot.store');
    Route::patch('/settings/{deviceToken}/iot/revoke', [SettingController::class, 'revokeToken'])->name('setting.iot.revoke');

    Route::get('/settings/display', [SettingController::class, 'display'])->name('settings.display');
    Route::post('/settings/display', [SettingController::class, 'updateDisplay'])->name('settings.display.update');

    // NOTE: store/update/toggle use singular 'product.*' names — 'products.*' is
    // already taken by routes/api.php (api group loads after web, so it would win
    // the name and route() would generate api/v1/... URLs instead of these).
    Route::get('/products', [ProductController::class, 'index'])->name('products');
    Route::post('/products', [ProductController::class, 'store'])->name('product.store');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('product.update');
    Route::patch('/products/{product}/toggle', [ProductController::class, 'toggle'])->name('product.toggle');

    // NOTE: store/update/toggle use singular 'customer.*' names — 'customers.*' is
    // already taken by routes/api.php (api group loads after web, so it would win
    // the name and route() would generate api/v1/... URLs instead of these).
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customer.store');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customer.update');
    Route::patch('/customers/{customer}/toggle', [CustomerController::class, 'toggle'])->name('customer.toggle');

    // NOTE: store/update/toggle/destroy use singular 'user.*' names — 'users.*' is
    // already taken by routes/api.php (api group loads after web, so it would win
    // the name and route() would generate api/v1/... URLs instead of these).
    Route::get('/users', [UserController::class, 'index'])->name('users');
    Route::post('/users', [UserController::class, 'store'])->name('user.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('user.update');
    Route::patch('/users/{user}/toggle', [UserController::class, 'toggle'])->name('user.toggle');
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('user.reset-password');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('user.destroy');

    Route::get('/about', fn () => view('about.index'))->name('about');
});
