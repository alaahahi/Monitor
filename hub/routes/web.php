<?php

use App\Http\Controllers\Hub\HubActivationsController;
use App\Http\Controllers\Hub\HubAlertsController;
use App\Http\Controllers\Hub\HubApiController;
use App\Http\Controllers\Hub\HubDashboardController;
use App\Http\Controllers\Hub\HubLicensesController;
use App\Http\Controllers\Hub\HubLogsController;
use App\Http\Controllers\Hub\HubSettingsController;
use App\Http\Controllers\Hub\HubSystemsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HubDashboardController::class, 'index'])->name('hub.dashboard');
Route::get('/systems/{slug}', [HubDashboardController::class, 'show'])->name('hub.system');
Route::get('/alerts', [HubAlertsController::class, 'index'])->name('hub.alerts');
Route::get('/logs', [HubLogsController::class, 'index'])->name('hub.logs');
Route::post('/logs/clear', [HubLogsController::class, 'clear'])->name('hub.logs.clear');
Route::get('/activations', [HubActivationsController::class, 'index'])->name('hub.activations');
Route::get('/settings', [HubSettingsController::class, 'index'])->name('hub.settings');
Route::post('/settings/migrate', [HubSettingsController::class, 'migrate'])->name('hub.settings.migrate');
Route::get('/api/hub/snapshot', [HubApiController::class, 'snapshot'])->name('hub.api.snapshot');

Route::prefix('manage')->name('hub.systems.')->group(function () {
    Route::get('/systems', [HubSystemsController::class, 'index'])->name('index');
    Route::get('/systems/create', [HubSystemsController::class, 'create'])->name('create');
    Route::post('/systems', [HubSystemsController::class, 'store'])->name('store');
    Route::get('/systems/{system}/edit', [HubSystemsController::class, 'edit'])->name('edit');
    Route::put('/systems/{system}', [HubSystemsController::class, 'update'])->name('update');
    Route::delete('/systems/{system}', [HubSystemsController::class, 'destroy'])->name('destroy');
    Route::post('/systems/{system}/toggle', [HubSystemsController::class, 'toggle'])->name('toggle');
});

Route::prefix('licenses')->name('hub.licenses.')->group(function () {
    Route::get('/', function () {
        return redirect()->route('hub.activations', ['tab' => 'customers']);
    })->name('index');
    Route::get('/create', [HubLicensesController::class, 'create'])->name('create');
    Route::post('/', [HubLicensesController::class, 'store'])->name('store');
    Route::get('/{license}/edit', [HubLicensesController::class, 'edit'])->name('edit');
    Route::put('/{license}', [HubLicensesController::class, 'update'])->name('update');
    Route::delete('/{license}', [HubLicensesController::class, 'destroy'])->name('destroy');
});
