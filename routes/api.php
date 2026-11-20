<?php

use App\Http\Controllers\Api\DriverActivityLogController;
use App\Http\Controllers\Api\DriverAuthController;
use Illuminate\Support\Facades\Route;

// API aplikasi PWA driver (prefix /api, tanpa session & CSRF; autentikasi token JWT)
Route::prefix('driver')->name('api.driver.')->group(function () {
    Route::post('login', [DriverAuthController::class, 'login'])->name('login');

    Route::middleware('auth:driver')->group(function () {
        Route::get('me', [DriverAuthController::class, 'me'])->name('me');

        // Log aktivitas hari ini: GET melihat isi log, POST (multipart) mengisi/mengganti no polisi & foto
        Route::get('activity-logs/today', [DriverActivityLogController::class, 'show'])->name('activity-logs.today');
        Route::post('activity-logs/today', [DriverActivityLogController::class, 'store'])->name('activity-logs.today.store');
    });
});
