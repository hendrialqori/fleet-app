<?php

use App\Http\Controllers\ActivityLog\ActorActivityLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Driver\DriverController;
use App\Http\Controllers\Driver\DriverVerificationController;
use App\Http\Controllers\DriverLog\DriverLogController;
use App\Http\Controllers\FindingReport\FindingReportController;
use App\Http\Controllers\Location\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\Rbac\PermissionController;
use App\Http\Controllers\Rbac\PermissionResourceController;
use App\Http\Controllers\Rbac\RoleController;
use App\Http\Controllers\Rbac\RolePermissionController;
use App\Http\Controllers\Rbac\UserController;
use App\Http\Controllers\Rbac\UserVerificationController;
use App\Http\Controllers\ServiceRequest\ServiceRequestController;
use App\Http\Controllers\Settings\NotificationSettingsController;
use App\Http\Controllers\Settings\ProfileSettingsController;
use App\Http\Controllers\Vehicle\VehicleController;
use App\Models\DriverLog;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('sign-in', [AuthenticatedSessionController::class, 'create'])->name('sign-in');
    Route::post('sign-in', [AuthenticatedSessionController::class, 'store'])->name('sign-in.store');
});

Route::middleware('auth')->group(function () {
    Route::post('sign-out', [AuthenticatedSessionController::class, 'destroy'])->name('sign-out');

    // Dashboard bisa dibuka semua user; isinya mengikuti permission (lihat DashboardController)
    Route::get('/', fn () => redirect()->route('dashboard'))->name('home');
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Menu lonceng: notifikasi milik user sendiri
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])
        ->whereUuid('notification')
        ->name('notifications.read');

    // Pengaturan milik user sendiri, terbuka untuk semua user
    Route::get('settings/notifications', [NotificationSettingsController::class, 'index'])->name('settings.notifications');
    Route::get('settings/profile', [ProfileSettingsController::class, 'index'])->name('settings.profile');
    Route::put('settings/profile', [ProfileSettingsController::class, 'update'])->name('settings.profile.update');
    // Log aktivitas akun sendiri (JSON, dimuat kolom "Aktivitas saya")
    Route::get('settings/profile/activity-logs', [ActorActivityLogController::class, 'mine'])->name('settings.profile.activity-logs');
    // Percobaan password lama yang salah dibatasi di PasswordUpdateRequest
    Route::put('settings/password', [ProfileSettingsController::class, 'updatePassword'])->name('settings.password.update');

    // Notifikasi browser (Web Push) milik user sendiri; penerima tiap notifikasi disaring per permission saat dikirim
    Route::post('push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::delete('push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');
    Route::post('push-subscriptions/test', [PushSubscriptionController::class, 'test'])->name('push-subscriptions.test');
    Route::delete('push-subscriptions/{pushSubscription}', [PushSubscriptionController::class, 'destroyDevice'])
        ->whereNumber('pushSubscription')
        ->name('push-subscriptions.devices.destroy');

    /*
     * Permission dicek per route lewat middleware "permission:{resource}:{action}" (EnsureUserHasPermission):
     * index = read, store = create, update = update, destroy = delete. Super admin selalu lolos.
     */
    $crud = fn (string $name, string $controller, string $resource) => Route::resource($name, $controller)
        ->only(['index', 'store', 'update', 'destroy'])
        ->middlewareFor('index', "permission:{$resource}:read")
        ->middlewareFor('store', "permission:{$resource}:create")
        ->middlewareFor('update', "permission:{$resource}:update")
        ->middlewareFor('destroy', "permission:{$resource}:delete");

    // Log aktivitas pengemudi: daftar (filter & pagination di server), tambah & ubah foto (pengemudi kendala upload di PWA), hapus
    $crud('driver-logs', DriverLogController::class, 'driver-logs');
    // Unduh foto bukti ukuran asli; siapa pun yang bisa melihat daftar log boleh mengunduh
    Route::get('driver-logs/{driverLog}/photos/{photo}', [DriverLogController::class, 'downloadPhoto'])
        ->whereIn('photo', array_keys(DriverLog::PHOTO_FIELDS))
        ->middleware('permission:driver-logs:read')
        ->name('driver-logs.photos.download');

    // Pengajuan service kendaraan: dibuat driver dari PWA; di sini daftar, approve, tolak & hapus
    Route::get('service-requests', [ServiceRequestController::class, 'index'])
        ->middleware('permission:service-requests:read')
        ->name('service-requests.index');
    Route::post('service-requests/{serviceRequest}/approval', [ServiceRequestController::class, 'approve'])
        ->middleware('permission:service-requests:approve')
        ->name('service-requests.approve');
    // Menolak memakai izin approve (izin memutuskan pengajuan)
    Route::post('service-requests/{serviceRequest}/rejection', [ServiceRequestController::class, 'reject'])
        ->middleware('permission:service-requests:approve')
        ->name('service-requests.reject');
    // PDF formulir pengajuan yang sudah selesai; siapa pun yang bisa melihat daftar boleh mengunduh
    Route::get('service-requests/{serviceRequest}/pdf', [ServiceRequestController::class, 'pdf'])
        ->middleware('permission:service-requests:read')
        ->name('service-requests.pdf');
    // Unduh foto dokumentasi / bukti service ukuran penuh; {photo} harus milik pengajuan itu
    Route::get('service-requests/{serviceRequest}/photos/{photo}', [ServiceRequestController::class, 'downloadPhoto'])
        ->middleware('permission:service-requests:read')
        ->scopeBindings()
        ->name('service-requests.photos.download');
    Route::delete('service-requests/{serviceRequest}', [ServiceRequestController::class, 'destroy'])
        ->middleware('permission:service-requests:delete')
        ->name('service-requests.destroy');

    // Laporan temuan admin fleet: hanya tambah & hapus file PDF (tidak ada edit)
    $crud('finding-reports', FindingReportController::class, 'finding-reports');

    $crud('vehicles', VehicleController::class, 'vehicles');

    // Lokasi cabang kendaraan; tidak bisa dihapus selama masih dipakai kendaraan
    $crud('locations', LocationController::class, 'locations');

    $crud('drivers', DriverController::class, 'drivers');
    Route::middleware('permission:drivers:update')->group(function () {
        Route::post('drivers/{driver}/verification', [DriverVerificationController::class, 'store'])->name('drivers.verification.store');
        Route::delete('drivers/{driver}/verification', [DriverVerificationController::class, 'destroy'])->name('drivers.verification.destroy');
    });
    // Log aktivitas satu driver (JSON untuk panel di halaman driver)
    Route::get('drivers/{driver}/activity-logs', [ActorActivityLogController::class, 'driver'])
        ->middleware('permission:drivers:logs')
        ->name('drivers.activity-logs.index');

    // Hak Akses: user, role, resource & role_permissions
    $crud('users', UserController::class, 'users');
    Route::middleware('permission:users:update')->group(function () {
        Route::post('users/{user}/verification', [UserVerificationController::class, 'store'])->name('users.verification.store');
        Route::delete('users/{user}/verification', [UserVerificationController::class, 'destroy'])->name('users.verification.destroy');
    });
    // Log aktivitas satu user (JSON untuk panel di halaman user)
    Route::get('users/{user}/activity-logs', [ActorActivityLogController::class, 'user'])
        ->middleware('permission:users:logs')
        ->name('users.activity-logs.index');

    Route::get('permissions', [PermissionController::class, 'index'])->middleware('permission:permissions:read')->name('permissions.index');
    Route::middleware('permission:permissions:create')->group(function () {
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        Route::post('permission-resources', [PermissionResourceController::class, 'store'])->name('permission-resources.store');
    });
    Route::middleware('permission:permissions:update')->group(function () {
        Route::match(['put', 'patch'], 'roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::put('roles/{role}/permissions', [RolePermissionController::class, 'update'])->name('roles.permissions.update');
        Route::put('permission-resources/{resource}', [PermissionResourceController::class, 'update'])->name('permission-resources.update');
    });
    Route::delete('permission-resources/{resource}', [PermissionResourceController::class, 'destroy'])
        ->middleware('permission:permissions:delete')
        ->name('permission-resources.destroy');
});
