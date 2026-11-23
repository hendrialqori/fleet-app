<?php

use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\ActivityLogger;
use App\Support\DriverToken;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

/**
 * Admin biasa (bukan super admin) bernama "Admin Fleet" dengan permission tertentu.
 *
 * @param  list<string>  $permissions
 */
function fleetAdmin(array $permissions): User
{
    $user = userWithPermissions($permissions);
    $user->update(['name' => 'Admin Fleet']);

    return $user;
}

/**
 * Log terakhir untuk modul tertentu.
 */
function lastLog(string $module): ?ActivityLog
{
    return ActivityLog::where('module', $module)->latest('id')->first();
}

test('creating a vehicle writes a log with the signed-in user as the actor', function () {
    $admin = fleetAdmin(['vehicles:create']);

    $this->actingAs($admin)->post('/vehicles', ['plate_number' => 'KB 1234 MP', 'brand_model' => 'Hino 135 HD'])->assertRedirect();

    expect(lastLog('vehicle'))
        ->actor_type->toBe('user')
        ->actor_id->toBe($admin->id)
        ->actor_name->toBe('Admin Fleet')
        ->action->toBe('create')
        ->description->toBe('Admin Fleet menambahkan data kendaraan dengan plat KB 1234 MP');
});

test('updating a vehicle lists the changed fields with old and new values', function () {
    $location = Location::factory()->create(['name' => 'Pontianak']);
    $vehicle = Vehicle::factory()->create(['plate_number' => 'KB 1234 MP', 'brand_model' => 'Toyota Dyna', 'location_id' => null]);

    $this->actingAs(fleetAdmin(['vehicles:update']))->put("/vehicles/{$vehicle->id}", [
        'plate_number' => 'KB 1234 MP',
        'brand_model' => 'Hino 135 HD',
        'location_id' => $location->id,
    ])->assertRedirect();

    expect(lastLog('vehicle'))
        ->action->toBe('update')
        ->description->toBe('Admin Fleet mengubah data kendaraan dengan plat KB 1234 MP (merk/model: Toyota Dyna → Hino 135 HD, lokasi: - → Pontianak)');
});

test('an update without changes to logged fields writes no log', function () {
    $driver = Driver::factory()->create(['password' => 'lama123']);
    $this->actingAs(fleetAdmin(['drivers:update']));

    // Password tidak dicatat dan touch() hanya mengubah updated_at, jadi keduanya tidak menulis log
    $driver->update(['password' => 'baru456']);
    $driver->touch();

    expect(ActivityLog::count())->toBe(0);
});

test('deleting a vehicle writes a delete log', function () {
    $vehicle = Vehicle::factory()->create(['plate_number' => 'KB 1234 MP']);

    $this->actingAs(fleetAdmin(['vehicles:delete']))->delete("/vehicles/{$vehicle->id}")->assertRedirect();

    expect(lastLog('vehicle'))
        ->action->toBe('delete')
        ->description->toBe('Admin Fleet menghapus data kendaraan dengan plat KB 1234 MP');
});

test('activating a driver is logged as a status change', function () {
    $driver = Driver::factory()->unverified()->create(['fullname' => 'BUDI', 'username' => 'budi']);

    $this->actingAs(fleetAdmin(['drivers:update']))->post("/drivers/{$driver->id}/verification")->assertRedirect();

    expect(lastLog('driver')->description)->toBe('Admin Fleet mengubah data driver BUDI (username budi) (status: belum aktif → aktif)');
});

test('a photo upload from the driver app is logged with the driver as the actor', function () {
    $driver = Driver::factory()->create(['fullname' => 'BUDI']);
    Vehicle::factory()->create(['plate_number' => 'KB 8546 YL']);
    $this->withToken(DriverToken::issue($driver)['token']);

    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL', 'odometer_start' => fakePhoto('a.jpg')])->assertCreated();
    $this->post('/api/driver/activity-logs/today', ['odometer_start' => fakePhoto('b.jpg'), 'odometer_end' => fakePhoto('c.jpg')])->assertOk();

    $today = now()->format('d/m/Y');
    $logs = ActivityLog::where('module', 'driver-log')->orderBy('id')->get();

    expect($logs)->toHaveCount(2)
        ->and($logs[0])->actor_type->toBe('driver')->actor_id->toBe($driver->id)->actor_name->toBe('BUDI')
        ->and($logs[0]->description)->toBe("BUDI menambahkan data log driver milik BUDI tanggal {$today}")
        ->and($logs[1]->description)->toBe("BUDI mengubah data log driver milik BUDI tanggal {$today} (foto odometer awal: diganti, foto odometer akhir: kosong → ada)");
});

test('crud actions by a super admin are logged', function () {
    $admin = superAdmin();
    $admin->update(['name' => 'Super Admin']);
    $vehicle = Vehicle::factory()->create(['plate_number' => 'KB 1234 MP']);

    $this->actingAs($admin)->delete("/vehicles/{$vehicle->id}")->assertRedirect();

    expect(lastLog('vehicle'))
        ->actor_type->toBe('user')
        ->actor_id->toBe($admin->id)
        ->description->toBe('Super Admin menghapus data kendaraan dengan plat KB 1234 MP');
});

test('a super admin signing in is logged but signing out is not', function () {
    $admin = superAdmin();
    $admin->update(['name' => 'Super Admin', 'password' => 'rahasia123']);

    $this->post('/sign-in', ['email' => $admin->email, 'password' => 'rahasia123'])->assertRedirect();
    $this->post('/sign-out')->assertRedirect();

    $logs = ActivityLog::where('module', 'auth')->get();

    expect($logs)->toHaveCount(1)
        ->and($logs[0])->action->toBe('login')->actor_id->toBe($admin->id)
        ->and($logs[0]->description)->toBe('Super Admin login ke aplikasi');
});

test('changes without a signed-in actor are not logged', function () {
    Location::factory()->create();
    Vehicle::factory()->create();

    expect(ActivityLog::count())->toBe(0);
});

test('access control changes are not logged', function () {
    $admin = fleetAdmin(['permissions:create', 'permissions:update', 'users:update']);
    $this->actingAs($admin);

    $role = Role::create(['name' => 'viewer']);
    $role->update(['description' => 'Hanya melihat']);
    $admin->roles()->sync([$role->id]);
    $role->delete();

    expect(ActivityLog::count())->toBe(0);
});

test('signing in and out of the admin app is logged', function () {
    $user = fleetAdmin([]);
    $user->update(['password' => 'rahasia123']);

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'rahasia123'])->assertRedirect();
    $this->post('/sign-out')->assertRedirect();

    $logs = ActivityLog::where('module', 'auth')->orderBy('id')->get();

    expect($logs->pluck('action')->all())->toBe(['login', 'logout'])
        ->and($logs->pluck('description')->all())->toBe(['Admin Fleet login ke aplikasi', 'Admin Fleet logout dari aplikasi'])
        ->and($logs[0])->actor_type->toBe('user')->actor_id->toBe($user->id);
});

test('signing in to the driver app is logged with the driver as the actor', function () {
    $driver = Driver::factory()->create(['username' => 'budi', 'fullname' => 'BUDI', 'password' => 'rahasia123']);

    $this->postJson('/api/driver/login', ['username' => 'budi', 'password' => 'rahasia123'])->assertOk();

    expect(lastLog('auth'))
        ->actor_type->toBe('driver')
        ->actor_id->toBe($driver->id)
        ->description->toBe('BUDI login ke aplikasi driver');
});

test('a failed sign in writes no log', function () {
    $user = User::factory()->create(['password' => 'rahasia123']);

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'salah']);

    expect(lastLog('auth'))->toBeNull();
});

test('long descriptions are cut to 500 characters', function () {
    $log = ActivityLogger::log('create', 'test', str_repeat('a', 600), Driver::factory()->create());

    expect(mb_strlen($log->description))->toBe(500)
        ->and($log->description)->toEndWith('...');
});
