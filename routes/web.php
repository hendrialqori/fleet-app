<?php

use App\Http\Controllers\Rbac\PermissionController;
use App\Http\Controllers\Rbac\PermissionResourceController;
use App\Http\Controllers\Rbac\RoleController;
use App\Http\Controllers\Rbac\RolePermissionController;
use App\Http\Controllers\Rbac\UserController;
use App\Http\Controllers\Rbac\UserVerificationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('log-activity-driver');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('dashboard');
})->name('dashboard');

Route::get('log-activity-driver', function () {
    return Inertia::render('log-activity-driver');
})->name('log-activity-driver');

Route::get('finding-reports-fleet', function () {
    return Inertia::render('finding-reports-fleet');
})->name('finding-reports-fleet');

Route::get('cartrack-monitoring', function () {
    return Inertia::render('cartrack-monitoring');
})->name('cartrack-monitoring');

Route::get('fleet', function () {
    return Inertia::render('fleet');
})->name('fleet');

Route::get('driver', function () {
    return Inertia::render('driver');
})->name('driver');

// Hak Akses: user, role, resource & role_permissions
// TODO: bungkus dengan middleware auth + permission (mis. can:user:create) setelah login tersambung
Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
Route::post('users/{user}/verification', [UserVerificationController::class, 'store'])->name('users.verification.store');
Route::delete('users/{user}/verification', [UserVerificationController::class, 'destroy'])->name('users.verification.destroy');

Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');
Route::resource('roles', RoleController::class)->only(['store', 'update']);
Route::put('roles/{role}/permissions', [RolePermissionController::class, 'update'])->name('roles.permissions.update');
Route::post('permission-resources', [PermissionResourceController::class, 'store'])->name('permission-resources.store');
Route::put('permission-resources/{resource}', [PermissionResourceController::class, 'update'])->name('permission-resources.update');
Route::delete('permission-resources/{resource}', [PermissionResourceController::class, 'destroy'])->name('permission-resources.destroy');

Route::get('sign-in', function () {
    return Inertia::render('sign-in');
})->name('sign-in');

// Route::middleware(['auth'])->group(function () {

// });
