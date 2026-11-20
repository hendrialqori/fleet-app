<?php

use App\Http\Controllers\ActivityLog\ActivityLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Driver\DriverController;
use App\Http\Controllers\Driver\DriverVerificationController;
use App\Http\Controllers\FindingReport\FindingReportController;
use App\Http\Controllers\Rbac\PermissionController;
use App\Http\Controllers\Rbac\PermissionResourceController;
use App\Http\Controllers\Rbac\RoleController;
use App\Http\Controllers\Rbac\RolePermissionController;
use App\Http\Controllers\Rbac\UserController;
use App\Http\Controllers\Rbac\UserVerificationController;
use App\Http\Controllers\Vehicle\VehicleController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('guest')->group(function () {
    Route::get('sign-in', [AuthenticatedSessionController::class, 'create'])->name('sign-in');
    Route::post('sign-in', [AuthenticatedSessionController::class, 'store'])->name('sign-in.store');
});

Route::middleware('auth')->group(function () {
    Route::post('sign-out', [AuthenticatedSessionController::class, 'destroy'])->name('sign-out');

    Route::get('/', function () {
        return redirect()->route('activity-logs.index');
    })->name('home');

    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');

    // Log aktivitas pengemudi: daftar (filter & pagination di server), tambah & ubah foto (pengemudi kendala upload di PWA), hapus
    Route::resource('activity-logs', ActivityLogController::class)->only(['index', 'store', 'update', 'destroy']);

    // Laporan temuan admin fleet: hanya tambah & hapus file PDF (tidak ada edit)
    Route::resource('finding-reports', FindingReportController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('cartrack-monitoring', function () {
        return Inertia::render('cartrack-monitoring');
    })->name('cartrack-monitoring');

    Route::resource('vehicles', VehicleController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('drivers', DriverController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('drivers/{driver}/verification', [DriverVerificationController::class, 'store'])->name('drivers.verification.store');
    Route::delete('drivers/{driver}/verification', [DriverVerificationController::class, 'destroy'])->name('drivers.verification.destroy');

    // Hak Akses: user, role, resource & role_permissions
    // TODO: tambahkan middleware permission per route (mis. can:user:create)
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('users/{user}/verification', [UserVerificationController::class, 'store'])->name('users.verification.store');
    Route::delete('users/{user}/verification', [UserVerificationController::class, 'destroy'])->name('users.verification.destroy');

    Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');
    Route::resource('roles', RoleController::class)->only(['store', 'update']);
    Route::put('roles/{role}/permissions', [RolePermissionController::class, 'update'])->name('roles.permissions.update');
    Route::post('permission-resources', [PermissionResourceController::class, 'store'])->name('permission-resources.store');
    Route::put('permission-resources/{resource}', [PermissionResourceController::class, 'update'])->name('permission-resources.update');
    Route::delete('permission-resources/{resource}', [PermissionResourceController::class, 'destroy'])->name('permission-resources.destroy');
});
