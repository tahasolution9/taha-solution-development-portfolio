<?php

use App\Http\Controllers\DriverController;
use App\Http\Controllers\RoutePlannerController;
use App\Http\Controllers\ShipmentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| FleetPulse routes (sample)
|--------------------------------------------------------------------------
| Auth-protected operations area. Policies gate who may advance or
| assign shipments; exports stream as CSV.
*/

Route::middleware('auth')->group(function () {
    Route::get('/', [ShipmentController::class, 'dashboard'])->name('dashboard');

    Route::resource('shipments', ShipmentController::class)
        ->only(['index', 'store', 'show']);
    Route::patch('shipments/{shipment}/advance', [ShipmentController::class, 'advance'])
        ->name('shipments.advance');
    Route::get('shipments-export', [ShipmentController::class, 'export'])
        ->name('shipments.export');

    Route::get('drivers', [DriverController::class, 'index'])->name('drivers.index');
    Route::post('drivers/{driver}/assign', [DriverController::class, 'assign'])
        ->name('drivers.assign');

    Route::post('route-planner', [RoutePlannerController::class, 'calculate'])
        ->name('planner.calculate');
});
