<?php

use App\Http\Controllers\Hub\HubAlertsController;
use App\Http\Controllers\Hub\HubApiController;
use App\Http\Controllers\Hub\HubAuthController;
use App\Http\Controllers\Hub\HubDashboardController;
use App\Http\Controllers\Hub\HubErrorsController;
use App\Http\Controllers\Hub\HubLogsController;
use App\Http\Controllers\Hub\HubPerformanceController;
use App\Http\Controllers\Hub\HubServerActivationsController;
use App\Http\Controllers\Hub\HubSettingsController;
use App\Http\Controllers\Hub\HubSystemsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [HubAuthController::class, 'show'])->name('login');
    Route::post('/login', [HubAuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [HubAuthController::class, 'logout'])->name('logout');

    Route::get('/', [HubDashboardController::class, 'index'])->name('hub.dashboard');
    Route::get('/systems/{slug}', [HubDashboardController::class, 'show'])->name('hub.system');
    Route::get('/alerts', [HubAlertsController::class, 'index'])->name('hub.alerts');
    Route::get('/performance', [HubPerformanceController::class, 'index'])->name('hub.performance');
    Route::get('/logs', [HubLogsController::class, 'index'])->name('hub.logs');
    Route::post('/logs/clear', [HubLogsController::class, 'clear'])->name('hub.logs.clear');
    Route::get('/errors', [HubErrorsController::class, 'index'])->name('hub.errors');
    Route::post('/errors/{error}/toggle', [HubErrorsController::class, 'toggle'])->name('hub.errors.toggle');
    Route::post('/settings/telegram', [HubSettingsController::class, 'telegramSave'])->name('hub.settings.telegram.save');
    Route::post('/settings/telegram-test', [HubSettingsController::class, 'telegramTest'])->name('hub.settings.telegram');
    Route::get('/servers', [HubServerActivationsController::class, 'index'])->name('hub.servers');
    Route::put('/servers/{system}', [HubServerActivationsController::class, 'update'])->name('hub.servers.update');
    Route::post('/servers/{system}/renew', [HubServerActivationsController::class, 'renew'])->name('hub.servers.renew');
    Route::post('/servers/{system}/close', [HubServerActivationsController::class, 'close'])->name('hub.servers.close');
    Route::post('/servers/{system}/push', [HubServerActivationsController::class, 'push'])->name('hub.servers.push');
    Route::get('/settings', [HubSettingsController::class, 'index'])->name('hub.settings');
    Route::post('/settings/migrate', [HubSettingsController::class, 'migrate'])->name('hub.settings.migrate');
    Route::get('/api/hub/snapshot', [HubApiController::class, 'snapshot'])->name('hub.api.snapshot');

    Route::prefix('manage')->name('hub.systems.')->group(function () {
        Route::get('/systems', [HubSystemsController::class, 'index'])->name('index');
        Route::get('/systems/create', [HubSystemsController::class, 'create'])->name('create');
        Route::post('/systems', [HubSystemsController::class, 'store'])->name('store');
        Route::post('/systems/probe', [HubSystemsController::class, 'probe'])->middleware('throttle:30,1')->name('probe');
        Route::get('/systems/{system}/edit', [HubSystemsController::class, 'edit'])->name('edit');
        Route::put('/systems/{system}', [HubSystemsController::class, 'update'])->name('update');
        Route::delete('/systems/{system}', [HubSystemsController::class, 'destroy'])->name('destroy');
        Route::post('/systems/{system}/toggle', [HubSystemsController::class, 'toggle'])->name('toggle');
    });
});
