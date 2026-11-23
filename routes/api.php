<?php

use App\Http\Controllers\Api\DriverAuthController;
use App\Http\Controllers\Api\DriverTodayLogController;
use App\Http\Controllers\Api\DriverVehicleController;
use Illuminate\Support\Facades\Route;

// API aplikasi PWA driver (prefix /api, tanpa session & CSRF; autentikasi token JWT)
Route::prefix('driver')->name('api.driver.')->group(function () {
    Route::post('login', [DriverAuthController::class, 'login'])->name('login');

    Route::middleware('auth:driver')->group(function () {
        Route::get('me', [DriverAuthController::class, 'me'])->name('me');

        // Master kendaraan untuk memilih no polisi
        Route::get('vehicles', [DriverVehicleController::class, 'index'])->name('vehicles.index');

        // Log aktivitas hari ini: GET melihat isi log, POST (multipart) mengisi/mengganti no polisi & foto
        Route::get('activity-logs/today', [DriverTodayLogController::class, 'show'])->name('activity-logs.today');
        Route::post('activity-logs/today', [DriverTodayLogController::class, 'store'])->name('activity-logs.today.store');
    });
});
