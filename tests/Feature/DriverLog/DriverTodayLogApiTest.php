<?php

use App\Models\Driver;
use App\Models\DriverLog;
use App\Models\Vehicle;
use App\Support\DriverToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Storage::fake('public');
    $this->travelTo(Carbon::parse('2026-11-20 08:00:00'));

    $this->driver = Driver::factory()->create();
    $this->vehicle = Vehicle::factory()->create(['plate_number' => 'KB 8546 YL']);
    $this->withToken(DriverToken::issue($this->driver)['token']);
});

test('the today endpoint requires a driver token', function () {
    $this->withToken('bukan-token')->getJson('/api/driver/activity-logs/today')->assertUnauthorized();
    $this->withToken('bukan-token')->postJson('/api/driver/activity-logs/today', [])->assertUnauthorized();
});

test('today returns null before the first upload', function () {
    $this->getJson('/api/driver/activity-logs/today')->assertOk()->assertExactJson(['log' => null]);
});

test('the first upload of the day creates the log with a plate number and some photos', function () {
    $this->post('/api/driver/activity-logs/today', [
        'plate_number' => 'kb8546yl',
        'odometer_start' => fakePhoto('odo-awal.jpg'),
    ])
        ->assertCreated()
        ->assertJsonPath('log.created_at', fn (string $value) => str_starts_with($value, '2026-11-20T08:00'))
        ->assertJsonPath('log.fuel_receipt_uploaded_at', null)
        ->assertJsonPath('log.plate_number', 'KB 8546 YL')
        ->assertJsonPath('log.refueled', false)
        ->assertJsonPath('log.photos.fuel_from_zero', null)
        ->assertJsonPath('log.photos.odometer_start', fn (string $url) => str_contains($url, '/storage/driver-logs/2026-11/'));

    $log = DriverLog::sole();
    expect($log->driver_id)->toBe($this->driver->id)
        ->and($log->vehicle_id)->toBe($this->vehicle->id)
        ->and($log->created_at->toDateTimeString())->toBe('2026-11-20 08:00:00');
    Storage::disk('public')->assertExists($log->odometer_start_photo);
});

test('photos can be added in stages during the same day without creating another log', function () {
    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL', 'odometer_start' => fakePhoto('a.jpg')])->assertCreated();

    $this->travelTo(Carbon::parse('2026-11-20 17:00:00'));

    $this->post('/api/driver/activity-logs/today', ['odometer_end' => fakePhoto('b.jpg'), 'fuel_receipt' => fakePhoto('c.jpg')])
        ->assertOk()
        ->assertJsonPath('log.plate_number', 'KB 8546 YL')
        ->assertJsonPath('log.refueled', true)
        ->assertJsonPath('log.updated_at', fn (string $value) => str_starts_with($value, '2026-11-20T17:00'));

    $log = DriverLog::sole();
    expect($log->odometer_start_photo)->not->toBeNull()
        ->and($log->odometer_end_photo)->not->toBeNull()
        ->and($log->fuel_receipt_photo)->not->toBeNull()
        ->and($log->fuel_receipt_uploaded_at->toDateTimeString())->toBe('2026-11-20 17:00:00')
        // Waktu upload pertama tetap dipakai sebagai waktu log
        ->and($log->created_at->toDateTimeString())->toBe('2026-11-20 08:00:00');
});

test('uploading a photo again replaces it and deletes the old file', function () {
    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL', 'fuel_receipt' => fakePhoto('lama.jpg')]);
    $oldPath = DriverLog::sole()->fuel_receipt_photo;

    $this->travelTo(Carbon::parse('2026-11-20 12:00:00'));
    $this->post('/api/driver/activity-logs/today', ['fuel_receipt' => fakePhoto('baru.jpg')])->assertOk();

    $log = DriverLog::sole();
    $newPath = $log->fuel_receipt_photo;
    // Waktu upload nota mengikuti nota pengganti
    expect($log->fuel_receipt_uploaded_at->toDateTimeString())->toBe('2026-11-20 12:00:00');
    expect($newPath)->not->toBe($oldPath);
    Storage::disk('public')->assertExists($newPath);
    Storage::disk('public')->assertMissing($oldPath);
});

test('the plate number can be changed later in the same day', function () {
    Vehicle::factory()->create(['plate_number' => 'B 9026 VCF']);
    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL']);

    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'B 9026 VCF'])
        ->assertOk()
        ->assertJsonPath('log.plate_number', 'B 9026 VCF');
});

test('a new day starts a new log', function () {
    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL', 'odometer_start' => fakePhoto('a.jpg')]);

    $this->travelTo(Carbon::parse('2026-11-21 06:00:00'));

    $this->getJson('/api/driver/activity-logs/today')->assertExactJson(['log' => null]);
    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL'])->assertCreated();

    expect(DriverLog::count())->toBe(2);
});

test('each driver has their own log for the day', function () {
    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL'])->assertCreated();

    $other = Driver::factory()->create();

    // Di test, guard menyimpan pengemudi request sebelumnya (juga saat activity log membaca pelaku
    // di luar request, mis. dari factory di atas); di aplikasi setiap request dimulai baru
    auth()->forgetGuards();

    $this->withToken(DriverToken::issue($other)['token'])
        ->getJson('/api/driver/activity-logs/today')
        ->assertExactJson(['log' => null]);
});

test('today returns the log with its photos after uploads', function () {
    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL', 'fuel_from_zero' => fakePhoto('a.jpg')]);

    $this->getJson('/api/driver/activity-logs/today')
        ->assertOk()
        ->assertJsonPath('log.plate_number', 'KB 8546 YL')
        ->assertJsonPath('log.photos.fuel_from_zero', fn (string $url) => str_contains($url, '/storage/driver-logs/2026-11/'))
        ->assertJsonPath('log.photos.fuel_receipt', null);
});

test('the upload is validated', function (Closure $payload, string $field, string $message) {
    $this->postJson('/api/driver/activity-logs/today', $payload())
        ->assertUnprocessable()
        ->assertJsonPath("errors.{$field}.0", $message);

    expect(DriverLog::count())->toBe(0);
})->with([
    'nothing sent' => [fn () => [], 'plate_number', 'No polisi wajib diisi untuk upload pertama hari ini.'],
    'first upload without plate' => [fn () => ['odometer_start' => fakePhoto('a.jpg')], 'plate_number', 'No polisi wajib diisi untuk upload pertama hari ini.'],
    'unknown plate' => [fn () => ['plate_number' => 'KB 1111 ZZ'], 'plate_number', 'No polisi tidak terdaftar sebagai kendaraan.'],
    'invalid plate format' => [fn () => ['plate_number' => '8546-KB'], 'plate_number', 'Format no polisi tidak valid. Contoh: KB 8082 CG.'],
    'photo is not an image' => [fn () => ['plate_number' => 'KB 8546 YL', 'odometer_end' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], 'odometer_end', 'Foto harus berupa gambar.'],
    'photo too large' => [fn () => ['plate_number' => 'KB 8546 YL', 'fuel_receipt' => fakePhoto('besar.jpg', 6000)], 'fuel_receipt', 'Ukuran foto maksimal 5 MB.'],
    'receipt time not a date' => [fn () => ['plate_number' => 'KB 8546 YL', 'fuel_receipt' => fakePhoto('nota.jpg'), 'fuel_receipt_uploaded_at' => 'kemarin sore'], 'fuel_receipt_uploaded_at', 'Format waktu nota BBM tidak valid.'],
    'receipt time in the future' => [fn () => ['plate_number' => 'KB 8546 YL', 'fuel_receipt' => fakePhoto('nota.jpg'), 'fuel_receipt_uploaded_at' => '2026-11-20T08:10:00+07:00'], 'fuel_receipt_uploaded_at', 'Waktu nota BBM tidak boleh di masa depan.'],
    'receipt time on another day' => [fn () => ['plate_number' => 'KB 8546 YL', 'fuel_receipt' => fakePhoto('nota.jpg'), 'fuel_receipt_uploaded_at' => '2026-11-19T21:00:00+07:00'], 'fuel_receipt_uploaded_at', 'Waktu nota BBM harus tanggal hari ini.'],
    'receipt time without a receipt' => [fn () => ['plate_number' => 'KB 8546 YL', 'fuel_receipt_uploaded_at' => '2026-11-20T07:00:00+07:00'], 'fuel_receipt_uploaded_at', 'Unggah foto nota BBM bersama waktunya.'],
]);

test('the fuel receipt time taken on the phone is stored instead of the upload time', function () {
    // 00:15 UTC = 07:15 WIB, diambil saat tidak ada sinyal lalu baru terkirim pukul 08:00
    $this->post('/api/driver/activity-logs/today', [
        'plate_number' => 'KB 8546 YL',
        'fuel_receipt' => fakePhoto('nota.jpg'),
        'fuel_receipt_uploaded_at' => '2026-11-20T00:15:00.000Z',
    ])
        ->assertCreated()
        ->assertJsonPath('log.fuel_receipt_uploaded_at', fn (string $value) => str_starts_with($value, '2026-11-20T07:15:00'));

    $log = DriverLog::sole();
    expect($log->fuel_receipt_uploaded_at->toDateTimeString())->toBe('2026-11-20 07:15:00')
        ->and($log->created_at->toDateTimeString())->toBe('2026-11-20 08:00:00');
});

test('a receipt time a few minutes ahead of the server clock is accepted', function () {
    $this->post('/api/driver/activity-logs/today', [
        'plate_number' => 'KB 8546 YL',
        'fuel_receipt' => fakePhoto('nota.jpg'),
        'fuel_receipt_uploaded_at' => '2026-11-20T08:04:00+07:00',
    ])->assertCreated();

    expect(DriverLog::sole()->fuel_receipt_uploaded_at->toDateTimeString())->toBe('2026-11-20 08:04:00');
});

test('the receipt photo and its time can still be replaced later', function () {
    $this->post('/api/driver/activity-logs/today', [
        'plate_number' => 'KB 8546 YL',
        'fuel_receipt' => fakePhoto('lama.jpg'),
        'fuel_receipt_uploaded_at' => '2026-11-20T07:15:00+07:00',
    ])->assertCreated();

    $this->travelTo(Carbon::parse('2026-11-20 12:00:00'));
    $this->post('/api/driver/activity-logs/today', [
        'fuel_receipt' => fakePhoto('baru.jpg'),
        'fuel_receipt_uploaded_at' => '2026-11-20T11:40:00+07:00',
    ])->assertOk();

    expect(DriverLog::sole()->fuel_receipt_uploaded_at->toDateTimeString())->toBe('2026-11-20 11:40:00');
});

test('the receipt time alone can be corrected once a receipt exists', function () {
    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL', 'fuel_receipt' => fakePhoto('nota.jpg')])->assertCreated();
    $photo = DriverLog::sole()->fuel_receipt_photo;

    $this->post('/api/driver/activity-logs/today', ['fuel_receipt_uploaded_at' => '2026-11-20T07:30:00+07:00'])->assertOk();

    $log = DriverLog::sole();
    expect($log->fuel_receipt_uploaded_at->toDateTimeString())->toBe('2026-11-20 07:30:00')
        ->and($log->fuel_receipt_photo)->toBe($photo);
});

test('after the first upload an empty request is rejected', function () {
    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL']);

    $this->postJson('/api/driver/activity-logs/today', [])
        ->assertUnprocessable()
        ->assertJsonPath('errors.photos.0', 'Kirim no polisi atau minimal satu foto.');
});

test('the admin list shows the driver of each log', function () {
    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL']);

    $this->actingAs(superAdmin())
        ->get('/driver-logs')
        ->assertInertia(fn (AssertableInertia $page) => $page->where('logs.data.0.driver_name', $this->driver->fullname));
});
