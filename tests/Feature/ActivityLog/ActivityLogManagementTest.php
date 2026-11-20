<?php

use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create());
});

test('guests cannot open the activity log page', function () {
    auth()->logout();

    $this->get('/activity-logs')->assertRedirect('/sign-in');
});

test('the home page redirects to the activity log page', function () {
    $this->get('/')->assertRedirect('/activity-logs');
});

test('activity log list shows newest logs first with plate number, status from the fuel receipt and photo urls', function () {
    $vehicle = Vehicle::factory()->create(['plate_number' => 'KB 8546 YL']);
    ActivityLog::factory()->for($vehicle)->create(['recorded_at' => '2026-11-01 08:00:00']);
    ActivityLog::factory()->for($vehicle)->refueled()->create([
        'recorded_at' => '2026-11-02 08:00:00',
        'odometer_start_photo' => 'activity-logs/odo.jpg',
    ]);

    $this->get('/activity-logs')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('log-activity-driver', false) // halaman berada di pages/log-activity-driver/index.tsx
            ->has('logs.data', 2)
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
    ActivityLog::factory()->count(17)->create();

    $this->get('/activity-logs?page=2')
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
    ActivityLog::factory()->count(3)->refueled()->create();

    $this->get('/activity-logs?tab=refueled&page=5')->assertRedirect('/activity-logs?tab=refueled&page=1');
});

test('logs can be filtered by refuel status on the server', function () {
    ActivityLog::factory()->count(2)->refueled()->create();
    ActivityLog::factory()->count(3)->create();

    $this->get('/activity-logs?tab=refueled')
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 2)
            ->where('logs.data.0.refueled', true)
            ->where('filters.tab', 'refueled')
            ->where('counts', ['all' => 5, 'refueled' => 2, 'not-refueled' => 3]));

    $this->get('/activity-logs?tab=not-refueled')
        ->assertInertia(fn (Assert $page) => $page->has('logs.data', 3)->where('logs.data.0.refueled', false));
});

test('logs can be filtered by date range and tab counts follow the date filter', function () {
    ActivityLog::factory()->create(['recorded_at' => '2026-10-31 23:59:59']);
    ActivityLog::factory()->refueled()->create(['recorded_at' => '2026-11-01 00:00:00']);
    ActivityLog::factory()->create(['recorded_at' => '2026-11-03 23:59:59']);
    ActivityLog::factory()->create(['recorded_at' => '2026-11-04 00:00:00']);

    $this->get('/activity-logs?from=2026-11-01&to=2026-11-03')
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 2)
            ->where('counts', ['all' => 2, 'refueled' => 1, 'not-refueled' => 1])
            ->where('filters.from', '2026-11-01')
            ->where('filters.to', '2026-11-03'));

    // Tanpa "to" berarti satu hari
    $this->get('/activity-logs?from=2026-11-01')->assertInertia(fn (Assert $page) => $page->has('logs.data', 1));
});

test('logs can be filtered by one or more plate numbers', function () {
    $first = Vehicle::factory()->create(['plate_number' => 'KB 8546 YL']);
    $second = Vehicle::factory()->create(['plate_number' => 'KB 8239 YM']);
    $other = Vehicle::factory()->create(['plate_number' => 'B 9026 VCF']);
    ActivityLog::factory()->for($first)->create();
    ActivityLog::factory()->for($second)->count(2)->create();
    ActivityLog::factory()->for($other)->create();

    $this->get('/activity-logs?plates[]=KB+8546+YL&plates[]=KB+8239+YM')
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 3)
            ->where('counts.all', 3)
            ->where('filters.plates', ['KB 8546 YL', 'KB 8239 YM']));
});

test('invalid filter values are ignored instead of failing', function (string $query) {
    ActivityLog::factory()->count(2)->create();

    $this->get("/activity-logs?{$query}")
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
    ActivityLog::factory()->create(['recorded_at' => '2026-11-05 10:00:00']);
    ActivityLog::factory()->create(['recorded_at' => '2026-11-01 10:00:00']);

    $this->get('/activity-logs?from=2026-11-05&to=2026-11-01')
        ->assertInertia(fn (Assert $page) => $page->has('logs.data', 1)->where('filters.to', null));
});

test('a log whose vehicle was deleted is kept without a plate number', function () {
    $log = ActivityLog::factory()->create();

    $log->vehicle->delete();

    $this->get('/activity-logs')->assertInertia(fn (Assert $page) => $page->where('logs.data.0.plate_number', null));
});

test('deleting a log also deletes its photos and returns to the previous page', function () {
    $log = ActivityLog::factory()->refueled()->create(['odometer_start_photo' => 'activity-logs/odo.jpg']);
    foreach (array_filter($log->only(ActivityLog::PHOTO_COLUMNS)) as $path) {
        Storage::disk('public')->put($path, 'foto');
    }

    $this->from('/activity-logs?tab=refueled&page=2')
        ->delete("/activity-logs/{$log->id}")
        ->assertRedirect('/activity-logs?tab=refueled&page=2');

    expect(ActivityLog::find($log->id))->toBeNull();
    foreach (array_filter($log->only(ActivityLog::PHOTO_COLUMNS)) as $path) {
        Storage::disk('public')->assertMissing($path);
    }
});
