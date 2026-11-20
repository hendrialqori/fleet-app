<?php

use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->travelTo(Carbon::parse('2026-11-20 15:00:00'));
    $this->actingAs(User::factory()->create());

    $this->driver = Driver::factory()->create(['fullname' => 'ANGGA']);
    $this->vehicle = Vehicle::factory()->create(['plate_number' => 'KB 8546 YL']);
});

test('the activity log page sends drivers for the add form', function () {
    $this->get('/activity-logs')
        ->assertInertia(fn (Assert $page) => $page->where('drivers', [['id' => $this->driver->id, 'fullname' => 'ANGGA']]));
});

test('an admin can add a log for a driver with photos', function () {
    $this->from('/activity-logs?page=2')
        ->post('/activity-logs', [
            'driver_id' => $this->driver->id,
            'recorded_at' => '2026-11-20T07:30',
            'plate_number' => 'kb8546yl',
            'odometer_start' => fakePhoto('odo.jpg'),
            'fuel_receipt' => fakePhoto('nota.jpg'),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/activity-logs?page=2');

    $log = ActivityLog::sole();
    expect($log->driver_id)->toBe($this->driver->id)
        ->and($log->vehicle_id)->toBe($this->vehicle->id)
        ->and($log->log_date->toDateString())->toBe('2026-11-20')
        ->and($log->recorded_at->toDateTimeString())->toBe('2026-11-20 07:30:00')
        ->and($log->isRefueled())->toBeTrue()
        ->and($log->fuel_from_zero_photo)->toBeNull();
    Storage::disk('public')->assertExists($log->odometer_start_photo);
});

test('an admin can add a log for an earlier day without photos', function () {
    $this->post('/activity-logs', [
        'driver_id' => $this->driver->id,
        'recorded_at' => '2026-11-18T08:00',
        'plate_number' => 'KB 8546 YL',
    ])->assertSessionHasNoErrors();

    expect(ActivityLog::sole()->log_date->toDateString())->toBe('2026-11-18');
});

test('adding a log for a day the driver already has is rejected', function () {
    $existing = ActivityLog::factory()->for($this->driver)->create(['recorded_at' => '2026-11-20 06:00:00']);

    $this->post('/activity-logs', [
        'driver_id' => $this->driver->id,
        'recorded_at' => '2026-11-20T14:00',
        'plate_number' => 'KB 8546 YL',
        'fuel_receipt' => fakePhoto('nota.jpg'),
    ])->assertSessionHasErrors([
        'recorded_at' => 'Pengemudi ini sudah punya log pada tanggal tersebut. Gunakan aksi Ubah pada log itu untuk mengganti fotonya.',
    ]);

    expect(ActivityLog::sole()->id)->toBe($existing->id);
});

test('another driver can still get a log on the same day', function () {
    ActivityLog::factory()->for($this->driver)->create(['recorded_at' => '2026-11-20 06:00:00']);

    $this->post('/activity-logs', [
        'driver_id' => Driver::factory()->create()->id,
        'recorded_at' => '2026-11-20T14:00',
        'plate_number' => 'KB 8546 YL',
    ])->assertSessionHasNoErrors();

    expect(ActivityLog::count())->toBe(2);
});

test('editing a log replaces only the chosen photos and keeps driver, vehicle and time', function () {
    $log = ActivityLog::factory()->for($this->driver)->for($this->vehicle)->create([
        'recorded_at' => '2026-11-20 06:00:00',
        'odometer_start_photo' => 'activity-logs/2026-11/lama.jpg',
        'odometer_end_photo' => 'activity-logs/2026-11/akhir.jpg',
        'fuel_receipt_photo' => null,
    ]);
    Storage::disk('public')->put('activity-logs/2026-11/lama.jpg', 'foto');
    $otherDriver = Driver::factory()->create();

    $this->from('/activity-logs?tab=refueled')
        ->post("/activity-logs/{$log->id}", [
            '_method' => 'put',
            'odometer_start' => fakePhoto('baru.jpg'),
            'fuel_receipt' => fakePhoto('nota.jpg'),
            // Diabaikan: hanya foto yang bisa diubah
            'driver_id' => $otherDriver->id,
            'recorded_at' => '2026-11-19T10:00',
            'plate_number' => 'B 9026 VCF',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/activity-logs?tab=refueled');

    $log->refresh();
    expect($log->driver_id)->toBe($this->driver->id)
        ->and($log->vehicle_id)->toBe($this->vehicle->id)
        ->and($log->recorded_at->toDateTimeString())->toBe('2026-11-20 06:00:00')
        ->and($log->odometer_end_photo)->toBe('activity-logs/2026-11/akhir.jpg')
        ->and($log->isRefueled())->toBeTrue();
    Storage::disk('public')->assertMissing('activity-logs/2026-11/lama.jpg');
    Storage::disk('public')->assertExists($log->odometer_start_photo);
});

test('editing a log without a new photo is rejected', function () {
    $log = ActivityLog::factory()->for($this->driver)->create();

    $this->put("/activity-logs/{$log->id}", [])
        ->assertSessionHasErrors(['photos' => 'Pilih minimal satu foto untuk diganti.']);
});

test('editing a log validates the photos', function () {
    $log = ActivityLog::factory()->for($this->driver)->create();

    $this->post("/activity-logs/{$log->id}", ['_method' => 'put', 'fuel_receipt' => fakePhoto('besar.jpg', 6000)])
        ->assertSessionHasErrors(['fuel_receipt' => 'Ukuran foto maksimal 5 MB.']);
});

test('adding a log validates the input', function (Closure $payload, string $field) {
    $this->post('/activity-logs', [
        'driver_id' => $this->driver->id,
        'recorded_at' => '2026-11-20T07:30',
        'plate_number' => 'KB 8546 YL',
        ...$payload(),
    ])->assertSessionHasErrors($field);

    expect(ActivityLog::count())->toBe(0);
})->with([
    'missing driver' => [fn () => ['driver_id' => ''], 'driver_id'],
    'unknown driver' => [fn () => ['driver_id' => 999], 'driver_id'],
    'missing time' => [fn () => ['recorded_at' => ''], 'recorded_at'],
    'time in the future' => [fn () => ['recorded_at' => '2026-11-20T16:00'], 'recorded_at'],
    'badly formatted time' => [fn () => ['recorded_at' => '20/11/2026 07:30'], 'recorded_at'],
    'missing plate' => [fn () => ['plate_number' => ''], 'plate_number'],
    'unknown plate' => [fn () => ['plate_number' => 'KB 1111 ZZ'], 'plate_number'],
    'photo not an image' => [fn () => ['odometer_end' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], 'odometer_end'],
    'photo too large' => [fn () => ['fuel_receipt' => fakePhoto('besar.jpg', 6000)], 'fuel_receipt'],
]);
