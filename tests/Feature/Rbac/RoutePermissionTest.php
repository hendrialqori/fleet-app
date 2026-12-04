<?php

use App\Models\Driver;
use App\Models\DriverLog;
use App\Models\FindingReport;
use App\Models\Location;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestPhoto;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
});

/*
 * Setiap route admin beserta permission yang dibutuhkan: [method, url (closure agar model dibuat di dalam test), permission].
 */
dataset('protected routes', [
    'driver log list' => ['get', fn () => '/driver-logs', 'driver-logs:read'],
    'driver log create' => ['post', fn () => '/driver-logs', 'driver-logs:create'],
    'driver log update' => ['put', fn () => '/driver-logs/'.DriverLog::factory()->create()->id, 'driver-logs:update'],
    'driver log delete' => ['delete', fn () => '/driver-logs/'.DriverLog::factory()->create()->id, 'driver-logs:delete'],
    'driver log photo download' => ['get', fn () => '/driver-logs/'.DriverLog::factory()->create()->id.'/photos/odometer_end', 'driver-logs:read'],
    'finding report list' => ['get', fn () => '/finding-reports', 'finding-reports:read'],
    'finding report create' => ['post', fn () => '/finding-reports', 'finding-reports:create'],
    'finding report delete' => ['delete', fn () => '/finding-reports/'.FindingReport::factory()->create()->id, 'finding-reports:delete'],
    'service request list' => ['get', fn () => '/service-requests', 'service-requests:read'],
    'service request approve' => ['post', fn () => '/service-requests/'.ServiceRequest::factory()->create()->id.'/approval', 'service-requests:approve'],
    'service request reject' => ['post', fn () => '/service-requests/'.ServiceRequest::factory()->create()->id.'/rejection', 'service-requests:approve'],
    'service request pdf' => ['get', fn () => '/service-requests/'.ServiceRequest::factory()->completed()->create()->id.'/pdf', 'service-requests:read'],
    'service request photo download' => ['get', function () {
        $photo = ServiceRequestPhoto::factory()->create();

        return "/service-requests/{$photo->service_request_id}/photos/{$photo->id}";
    }, 'service-requests:read'],
    'service request delete' => ['delete', fn () => '/service-requests/'.ServiceRequest::factory()->create()->id, 'service-requests:delete'],
    'vehicle list' => ['get', fn () => '/vehicles', 'vehicles:read'],
    'vehicle create' => ['post', fn () => '/vehicles', 'vehicles:create'],
    'vehicle update' => ['put', fn () => '/vehicles/'.Vehicle::factory()->create()->id, 'vehicles:update'],
    'vehicle delete' => ['delete', fn () => '/vehicles/'.Vehicle::factory()->create()->id, 'vehicles:delete'],
    'location list' => ['get', fn () => '/locations', 'locations:read'],
    'location create' => ['post', fn () => '/locations', 'locations:create'],
    'location update' => ['put', fn () => '/locations/'.Location::factory()->create()->id, 'locations:update'],
    'location delete' => ['delete', fn () => '/locations/'.Location::factory()->create()->id, 'locations:delete'],
    'driver list' => ['get', fn () => '/drivers', 'drivers:read'],
    'driver create' => ['post', fn () => '/drivers', 'drivers:create'],
    'driver update' => ['put', fn () => '/drivers/'.Driver::factory()->create()->id, 'drivers:update'],
    'driver delete' => ['delete', fn () => '/drivers/'.Driver::factory()->create()->id, 'drivers:delete'],
    'driver activation' => ['post', fn () => '/drivers/'.Driver::factory()->unverified()->create()->id.'/verification', 'drivers:update'],
    'driver deactivation' => ['delete', fn () => '/drivers/'.Driver::factory()->create()->id.'/verification', 'drivers:update'],
    'driver activity logs' => ['get', fn () => '/drivers/'.Driver::factory()->create()->id.'/activity-logs', 'drivers:logs'],
    'user list' => ['get', fn () => '/users', 'users:read'],
    'user create' => ['post', fn () => '/users', 'users:create'],
    'user update' => ['put', fn () => '/users/'.User::factory()->create()->id, 'users:update'],
    'user delete' => ['delete', fn () => '/users/'.User::factory()->create()->id, 'users:delete'],
    'user verification' => ['post', fn () => '/users/'.User::factory()->unverified()->create()->id.'/verification', 'users:update'],
    'user deactivation' => ['delete', fn () => '/users/'.User::factory()->create()->id.'/verification', 'users:update'],
    'user activity logs' => ['get', fn () => '/users/'.User::factory()->create()->id.'/activity-logs', 'users:logs'],
    'permission page' => ['get', fn () => '/permissions', 'permissions:read'],
    'role create' => ['post', fn () => '/roles', 'permissions:create'],
    'role update' => ['put', fn () => '/roles/'.Role::create(['name' => 'lama'])->id, 'permissions:update'],
    'role permissions update' => ['put', fn () => '/roles/'.Role::create(['name' => 'lama'])->id.'/permissions', 'permissions:update'],
    'resource create' => ['post', fn () => '/permission-resources', 'permissions:create'],
    'resource update' => ['put', fn () => '/permission-resources/'.Permission::create(['resource' => 'contoh', 'action' => 'read'])->resource, 'permissions:update'],
    'resource delete' => ['delete', fn () => '/permission-resources/'.Permission::create(['resource' => 'contoh', 'action' => 'read'])->resource, 'permissions:delete'],
]);

test('a route is forbidden without its permission', function (string $method, Closure $url, string $permission) {
    // Punya permission lain dari resource yang sama, tetapi bukan yang dibutuhkan route ini
    [$resource] = explode(':', $permission);
    $this->actingAs(userWithPermissions(collect(['create', 'read', 'update', 'delete'])
        ->map(fn (string $action) => "{$resource}:{$action}")
        ->reject(fn (string $key) => $key === $permission)
        ->all()));

    $this->{$method}($url())->assertForbidden();
})->with('protected routes');

test('a route is allowed with its permission', function (string $method, Closure $url, string $permission) {
    $this->actingAs(userWithPermissions([$permission]));

    // Boleh gagal validasi (302/422) atau sukses, asalkan tidak ditolak permission
    expect($this->{$method}($url())->getStatusCode())->not->toBe(403);
})->with('protected routes');

test('a super admin passes every permission check', function (string $method, Closure $url) {
    $this->actingAs(superAdmin());

    expect($this->{$method}($url())->getStatusCode())->not->toBe(403);
})->with('protected routes');

test('the dashboard is open to every signed in user', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();
});

test('a super admin is given every registered permission in the shared props', function () {
    Permission::create(['resource' => 'contoh', 'action' => 'read']);

    $this->actingAs(superAdmin())
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', fn ($keys) => collect($keys)->contains('contoh:read') && collect($keys)->contains('permissions:delete')));
});

test('a regular user only gets the permissions of their roles in the shared props', function () {
    $this->actingAs(userWithPermissions(['drivers:read']))
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('auth.permissions', ['drivers:read']));
});

test('the super admin role name comes from config', function () {
    config(['rbac.super_admin_role' => 'pemilik']);
    $user = User::factory()->create();
    $user->roles()->attach(Role::create(['name' => 'pemilik']));

    expect($user->isSuperAdmin())->toBeTrue()
        ->and($user->allows('drivers:delete'))->toBeTrue()
        ->and(superAdmin()->allows('drivers:delete'))->toBeTrue();
});
