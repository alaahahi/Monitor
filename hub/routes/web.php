<?php

use App\Http\Controllers\Hub\HubApiController;
use App\Http\Controllers\Hub\HubDashboardController;
use App\Http\Controllers\Hub\HubSystemsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HubDashboardController::class, 'index'])->name('hub.dashboard');
Route::get('/systems/{slug}', [HubDashboardController::class, 'show'])->name('hub.system');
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
