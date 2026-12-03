<?php

use App\Models\DriverLog;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());
});

test('guests cannot open the activity log page', function () {
    auth()->logout();

    $this->get('/driver-logs')->assertRedirect('/sign-in');
});

test('the home page redirects to the dashboard', function () {
    $this->get('/')->assertRedirect('/dashboard');
});

test('driver log list shows newest logs first with plate number, dates, status from the fuel receipt and photo urls', function () {
    $vehicle = Vehicle::factory()->create(['plate_number' => 'KB 8546 YL']);
    DriverLog::factory()->for($vehicle)->create(['created_at' => '2026-11-01 08:00:00']);
    DriverLog::factory()->for($vehicle)->refueled()->create([
        'created_at' => '2026-11-02 08:00:00',
        'updated_at' => '2026-11-02 17:00:00',
        'fuel_receipt_uploaded_at' => '2026-11-02 12:30:00',
        'odometer_start_photo' => 'activity-logs/odo.jpg',
    ]);

    $this->get('/driver-logs')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('driver-log', false) // halaman berada di pages/driver-log/index.tsx
            ->has('logs.data', 2)
            ->where('logs.data.0.created_at', fn (string $value) => str_starts_with($value, '2026-11-02T08:00'))
            ->where('logs.data.0.updated_at', fn (string $value) => str_starts_with($value, '2026-11-02T17:00'))
            ->where('logs.data.0.fuel_receipt_uploaded_at', fn (string $value) => str_starts_with($value, '2026-11-02T12:30'))
            ->where('logs.data.1.fuel_receipt_uploaded_at', null)
            ->where('logs.data.0.plate_number', 'KB 8546 YL')
            ->where('logs.data.0.refueled', true)
            ->where('logs.data.0.photos.odometer_start', fn (string $url) => str_ends_with($url, '/storage/activity-logs/odo.jpg'))
            ->where('logs.data.0.photos.fuel_from_zero', null)
            ->where('logs.data.1.refueled', false)
            ->where('logs.data.1.photos.fuel_receipt', null)
            ->where('counts', ['all' => 2, 'refueled' => 1, 'not-refueled' => 1])
            ->where('filters', ['tab' => 'all', 'from' => null, 'to' => null, 'plates' => []])
            ->where('vehicles', ['KB 8546 YL']));
});

test('logs are paginated on the server', function () {
    DriverLog::factory()->count(17)->create();

    $this->get('/driver-logs?page=2')
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 2)
            ->where('logs.current_page', 2)
            ->where('logs.last_page', 2)
            ->where('logs.per_page', 15)
            ->where('logs.total', 17)
            ->where('logs.from', 16)
            ->where('logs.to', 17));
});

test('a page past the last page redirects to the last page and keeps the filters', function () {
    DriverLog::factory()->count(3)->refueled()->create();

    $this->get('/driver-logs?tab=refueled&page=5')->assertRedirect('/driver-logs?tab=refueled&page=1');
});

test('logs can be filtered by refuel status on the server', function () {
    DriverLog::factory()->count(2)->refueled()->create();
    DriverLog::factory()->count(3)->create();

    $this->get('/driver-logs?tab=refueled')
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 2)
            ->where('logs.data.0.refueled', true)
            ->where('filters.tab', 'refueled')
            ->where('counts', ['all' => 5, 'refueled' => 2, 'not-refueled' => 3]));

    $this->get('/driver-logs?tab=not-refueled')
        ->assertInertia(fn (Assert $page) => $page->has('logs.data', 3)->where('logs.data.0.refueled', false));
});

test('logs can be filtered by date range and tab counts follow the date filter', function () {
    DriverLog::factory()->create(['created_at' => '2026-10-31 23:59:59']);
    DriverLog::factory()->refueled()->create(['created_at' => '2026-11-01 00:00:00']);
    DriverLog::factory()->create(['created_at' => '2026-11-03 23:59:59']);
    DriverLog::factory()->create(['created_at' => '2026-11-04 00:00:00']);

    $this->get('/driver-logs?from=2026-11-01&to=2026-11-03')
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 2)
            ->where('counts', ['all' => 2, 'refueled' => 1, 'not-refueled' => 1])
            ->where('filters.from', '2026-11-01')
            ->where('filters.to', '2026-11-03'));

    // Tanpa "to" berarti satu hari
    $this->get('/driver-logs?from=2026-11-01')->assertInertia(fn (Assert $page) => $page->has('logs.data', 1));
});

test('logs can be filtered by one or more plate numbers', function () {
    $first = Vehicle::factory()->create(['plate_number' => 'KB 8546 YL']);
    $second = Vehicle::factory()->create(['plate_number' => 'KB 8239 YM']);
    $other = Vehicle::factory()->create(['plate_number' => 'B 9026 VCF']);
    DriverLog::factory()->for($first)->create();
    DriverLog::factory()->for($second)->count(2)->create();
    DriverLog::factory()->for($other)->create();

    $this->get('/driver-logs?plates[]=KB+8546+YL&plates[]=KB+8239+YM')
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 3)
            ->where('counts.all', 3)
            ->where('filters.plates', ['KB 8546 YL', 'KB 8239 YM']));
});

test('invalid filter values are ignored instead of failing', function (string $query) {
    DriverLog::factory()->count(2)->create();

    $this->get("/driver-logs?{$query}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 2)
            ->where('filters', ['tab' => 'all', 'from' => null, 'to' => null, 'plates' => []]));
})->with([
    'unknown tab' => ['tab=semua'],
    'badly formatted date' => ['from=01-11-2026'],
    'impossible date' => ['from=2026-02-31'],
    'plates not a list' => ['plates=KB+8546+YL'],
]);

test('a reversed date range is treated as a single day', function () {
    DriverLog::factory()->create(['created_at' => '2026-11-05 10:00:00']);
    DriverLog::factory()->create(['created_at' => '2026-11-01 10:00:00']);

    $this->get('/driver-logs?from=2026-11-05&to=2026-11-01')
        ->assertInertia(fn (Assert $page) => $page->has('logs.data', 1)->where('filters.to', null));
});

test('a log whose vehicle was deleted is kept without a plate number', function () {
    $log = DriverLog::factory()->create();

    $log->vehicle->delete();

    $this->get('/driver-logs')->assertInertia(fn (Assert $page) => $page->where('logs.data.0.plate_number', null));
});

test('deleting a log also deletes its photos and returns to the previous page', function () {
    $log = DriverLog::factory()->refueled()->create(['odometer_start_photo' => 'activity-logs/odo.jpg']);
    foreach (array_filter($log->only(DriverLog::PHOTO_COLUMNS)) as $path) {
        Storage::disk('public')->put($path, 'foto');
    }

    $this->from('/driver-logs?tab=refueled&page=2')
        ->delete("/driver-logs/{$log->id}")
        ->assertRedirect('/driver-logs?tab=refueled&page=2');

    expect(DriverLog::find($log->id))->toBeNull();
    foreach (array_filter($log->only(DriverLog::PHOTO_COLUMNS)) as $path) {
        Storage::disk('public')->assertMissing($path);
    }
});

test('a photo downloads as an attachment named after the photo, plate number and log date', function () {
    $vehicle = Vehicle::factory()->create(['plate_number' => 'KB 8082 CG']);
    $log = DriverLog::factory()->for($vehicle)->refueled()->create([
        'odometer_start_photo' => 'driver-logs/2026-12/odo.png',
        'created_at' => '2026-12-03 07:30:00',
    ]);
    Storage::disk('public')->put('driver-logs/2026-12/odo.png', 'foto odometer');
    Storage::disk('public')->put($log->fuel_receipt_photo, 'foto nota');

    $this->get("/driver-logs/{$log->id}/photos/odometer_start")
        ->assertOk()
        ->assertDownload('odometer-awal_KB-8082-CG_2026-12-03.png');

    $this->get("/driver-logs/{$log->id}/photos/fuel_receipt")
        ->assertOk()
        ->assertDownload('nota-bbm_KB-8082-CG_2026-12-03.jpg');
});

test('a photo of a log whose vehicle was deleted downloads without a plate number', function () {
    $log = DriverLog::factory()->create(['vehicle_id' => null, 'created_at' => '2026-12-03 07:30:00']);
    Storage::disk('public')->put($log->odometer_end_photo, 'foto');

    $this->get("/driver-logs/{$log->id}/photos/odometer_end")->assertDownload('odometer-akhir_tanpa-plat_2026-12-03.jpg');
});

test('downloading a photo that was not uploaded, is missing on disk or is unknown returns not found', function () {
    $log = DriverLog::factory()->create(['odometer_start_photo' => null]);

    // Belum diunggah
    $this->get("/driver-logs/{$log->id}/photos/odometer_start")->assertNotFound();
    // Tercatat di database tetapi file-nya tidak ada
    $this->get("/driver-logs/{$log->id}/photos/odometer_end")->assertNotFound();
    // Bukan nama foto yang dikenal
    $this->get("/driver-logs/{$log->id}/photos/password")->assertNotFound();
});
