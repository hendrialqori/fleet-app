<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\DriverLog;
use App\Models\Location;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

const PHOTO = 'activity-logs/foto.jpg';

beforeEach(function () {
    Storage::fake('public');
    Carbon::setTestNow('2026-11-21 10:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

test('guests are redirected to the sign-in page', function () {
    $this->get('/dashboard')->assertRedirect('/sign-in');
});

test('a user without permissions only gets the date and no dashboard sections', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard', false)
            ->where('today', '2026-11-21')
            ->where('logs', null)
            ->where('idle_vehicles', null)
            ->where('pending_drivers', null)
            ->where('recent_activity', null));
});

test('a super admin sees the 10 most recent activities of all users and drivers', function () {
    $user = User::factory()->create();
    $driver = Driver::factory()->create();

    foreach (range(1, 12) as $minute) {
        $log = new ActivityLog([
            'actor_type' => $minute % 2 ? 'driver' : 'user',
            'actor_id' => $minute % 2 ? $driver->id : $user->id,
            'actor_name' => 'Pelaku',
            'action' => 'update',
            'module' => 'vehicle',
            'description' => "aktivitas {$minute}",
        ]);
        $log->created_at = Carbon::parse('2026-11-21 08:00:00')->addMinutes($minute);
        $log->save();
    }

    $this->actingAs(superAdmin())
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('recent_activity.data', 10)
            ->where('recent_activity.total', 12)
            ->where('recent_activity.data.0.description', 'aktivitas 12')
            ->where('recent_activity.data.0.actor_type', 'user')
            ->where('recent_activity.data.0.action', 'update')
            ->where('recent_activity.data.0.created_at', fn (string $value) => str_starts_with($value, '2026-11-21T08:12:00'))
            ->where('recent_activity.data.1.actor_type', 'driver')
            ->where('recent_activity.data.9.description', 'aktivitas 3'));
});

test('recent activity is hidden from users who are not super admin, even with every permission', function () {
    $this->actingAs(userWithPermissions(['driver-logs:read', 'vehicles:read', 'drivers:update', 'users:logs', 'drivers:logs']))
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('recent_activity', null));
});

test('a log is complete with both odometer photos and fuel photos either both present or both absent', function (array $photos, array $missing) {
    $log = DriverLog::factory()->make([
        'fuel_from_zero_photo' => null,
        'odometer_start_photo' => null,
        'odometer_end_photo' => null,
        'fuel_receipt_photo' => null,
        ...$photos,
    ]);

    expect($log->missingPhotos())->toBe($missing);
    expect($log->isComplete())->toBe($missing === []);
})->with([
    'both odometers, no refuel' => [['odometer_start_photo' => PHOTO, 'odometer_end_photo' => PHOTO], []],
    'both odometers and both fuel photos' => [['odometer_start_photo' => PHOTO, 'odometer_end_photo' => PHOTO, 'fuel_from_zero_photo' => PHOTO, 'fuel_receipt_photo' => PHOTO], []],
    'missing end odometer' => [['odometer_start_photo' => PHOTO], ['odometer_end']],
    'no photos at all' => [[], ['odometer_start', 'odometer_end']],
    'receipt without fuel from zero' => [['odometer_start_photo' => PHOTO, 'odometer_end_photo' => PHOTO, 'fuel_receipt_photo' => PHOTO], ['fuel_from_zero']],
    'fuel from zero without receipt' => [['odometer_start_photo' => PHOTO, 'odometer_end_photo' => PHOTO, 'fuel_from_zero_photo' => PHOTO], ['fuel_receipt']],
]);

test('the log summary counts today and lists only the incomplete logs of today', function () {
    $this->actingAs(userWithPermissions(['driver-logs:read']));

    // Total 5 kendaraan: 2 di sini + 3 dari factory log di bawah
    $vehicle = Vehicle::factory()->create(['plate_number' => 'KB 8082 CG']);
    Vehicle::factory()->create();
    $complete = ['odometer_start_photo' => PHOTO, 'odometer_end_photo' => PHOTO];

    // Hari ini: 1 lengkap & mengisi BBM, 1 belum ada odometer akhir, keduanya dengan kendaraan yang sama
    DriverLog::factory()->for($vehicle)->create([...$complete, 'fuel_from_zero_photo' => PHOTO, 'fuel_receipt_photo' => PHOTO, 'created_at' => '2026-11-21 07:00:00']);
    DriverLog::factory()->for($vehicle)->create([
        'odometer_start_photo' => PHOTO,
        'odometer_end_photo' => null,
        'created_at' => '2026-11-21 08:00:00',
        'driver_id' => Driver::factory()->create(['fullname' => 'ANGGA'])->id,
    ]);
    // Belum lengkap di hari sebelumnya: masuk grafik, tetapi tidak di daftar log belum lengkap
    DriverLog::factory()->create(['odometer_start_photo' => null, 'created_at' => '2026-11-15 08:00:00']);
    DriverLog::factory()->create(['odometer_start_photo' => null, 'created_at' => '2026-11-14 08:00:00']);
    // Di luar rentang grafik 30 hari
    DriverLog::factory()->create(['created_at' => '2026-10-01 08:00:00']);

    $this->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('logs.summary', ['logged' => 2, 'incomplete' => 1, 'refueled' => 1, 'vehicles_used' => 1, 'vehicles_total' => 5])
            ->has('logs.daily', 30)
            ->where('logs.daily.0.date', '2026-10-23')
            ->where('logs.daily.29', ['date' => '2026-11-21', 'complete' => 1, 'incomplete' => 1])
            ->where('logs.daily.22', ['date' => '2026-11-14', 'complete' => 0, 'incomplete' => 1])
            ->where('logs.incomplete.total', 1)
            ->where('logs.incomplete.data.0.driver_name', 'ANGGA')
            ->where('logs.incomplete.data.0.plate_number', 'KB 8082 CG')
            ->where('logs.incomplete.data.0.missing', ['odometer_end'])
            ->where('logs.incomplete.data.0.date', '2026-11-21')
            ->has('logs.incomplete.data', 1));
});

test('idle vehicles are those without a starting odometer photo today, never used first', function () {
    $this->actingAs(userWithPermissions(['vehicles:read']));
    $withStart = ['odometer_start_photo' => PHOTO];

    // Dipakai hari ini (ada odometer awal): tidak idle
    DriverLog::factory()->for(Vehicle::factory()->create(['plate_number' => 'KB 1 AA']))->create([...$withStart, 'created_at' => '2026-11-21 07:00:00']);
    // Ada log hari ini tetapi belum upload odometer awal: idle, terakhir dipakai kemarin
    $notStarted = Vehicle::factory()->create(['plate_number' => 'KB 2 AA']);
    DriverLog::factory()->for($notStarted)->create([...$withStart, 'created_at' => '2026-11-20 07:00:00']);
    DriverLog::factory()->for($notStarted)->create(['odometer_start_photo' => null, 'created_at' => '2026-11-21 07:00:00']);
    // Terakhir dipakai lama; log tanpa odometer awal tidak dihitung sebagai "dipakai"
    $old = Vehicle::factory()->create(['plate_number' => 'KB 3 AA']);
    DriverLog::factory()->for($old)->create([...$withStart, 'created_at' => '2026-11-01 07:00:00']);
    DriverLog::factory()->for($old)->create(['odometer_start_photo' => null, 'created_at' => '2026-11-10 07:00:00']);
    // Belum pernah dipakai, dengan lokasi
    Vehicle::factory()->create(['plate_number' => 'KB 4 AA', 'location_id' => Location::factory()->create(['name' => 'Pontianak'])->id]);

    $this->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('logs', null)
            ->where('idle_vehicles.total', 3)
            ->where('idle_vehicles.data.0.plate_number', 'KB 4 AA')
            ->where('idle_vehicles.data.0.last_used', null)
            ->where('idle_vehicles.data.0.location', 'Pontianak')
            ->where('idle_vehicles.data.1.plate_number', 'KB 3 AA')
            ->where('idle_vehicles.data.1.location', null)
            ->where('idle_vehicles.data.1.last_used', '2026-11-01')
            ->where('idle_vehicles.data.2.plate_number', 'KB 2 AA')
            ->where('idle_vehicles.data.2.last_used', '2026-11-20'));
});

test('pending drivers are shown only to users who can activate drivers', function () {
    Driver::factory()->create();
    Driver::factory()->unverified()->create(['fullname' => 'BUDI']);

    $this->actingAs(userWithPermissions(['drivers:update']))
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('pending_drivers.total', 1)
            ->where('pending_drivers.data.0.fullname', 'BUDI'));

    $this->actingAs(userWithPermissions(['drivers:read']))
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('pending_drivers', null));
});

test('the notification bell poll reloads only the bell without computing the dashboard sections', function () {
    DriverLog::factory()->create(['created_at' => '2026-11-21 08:00:00']);
    $version = app(HandleInertiaRequests::class)->version(request());

    DB::enableQueryLog();

    // Sama dengan usePoll di NotificationBell: router.reload({ only: ['notifications'] })
    $this->actingAs(superAdmin())
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) $version,
            'X-Inertia-Partial-Component' => 'dashboard',
            'X-Inertia-Partial-Data' => 'notifications',
        ])
        ->get('/dashboard')
        ->assertOk()
        ->assertJsonPath('props.notifications.unread_count', 0)
        ->assertJsonMissingPath('props.logs');

    $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");

    expect($queries)->not->toContain('log_drivers')->not->toContain('activity_logs')->not->toContain('vehicles');
});
