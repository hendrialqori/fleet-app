<?php

use App\Models\Driver;
use App\Models\DriverLog;
use App\Models\Vehicle;
use App\Support\ImageThumbnail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->travelTo(Carbon::parse('2026-11-20 15:00:00'));
    $this->actingAs(superAdmin());

    $this->driver = Driver::factory()->create();
    $this->vehicle = Vehicle::factory()->create(['plate_number' => 'KB 8546 YL']);
});

function addLogWithPhoto(string $field = 'odometer_start'): DriverLog
{
    test()->post('/driver-logs', [
        'driver_id' => test()->driver->id,
        'logged_at' => '2026-11-20T07:30',
        'plate_number' => 'KB 8546 YL',
        $field => UploadedFile::fake()->image('foto.jpg', 1600, 1200),
    ])->assertSessionHasNoErrors();

    return DriverLog::sole();
}

test('the thumbnail lives in a thumbs folder next to the photo', function () {
    expect(ImageThumbnail::pathFor('driver-logs/2026-11/abc.png'))->toBe('driver-logs/2026-11/thumbs/abc.jpg');
});

test('uploading a log photo also stores a small thumbnail', function () {
    $log = addLogWithPhoto();
    $thumbnail = ImageThumbnail::pathFor($log->odometer_start_photo);

    Storage::disk('public')->assertExists($thumbnail);

    [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($thumbnail));
    expect($width)->toBe(ImageThumbnail::MAX_SIZE)->and($height)->toBe(180);
});

test('the log list sends thumbnails for the table and full photos for the preview', function () {
    $log = addLogWithPhoto();

    $this->get('/driver-logs')->assertInertia(fn (Assert $page) => $page
        ->where('logs.data.0.photos.odometer_start', Storage::disk('public')->url($log->odometer_start_photo))
        ->where('logs.data.0.thumbnails.odometer_start', Storage::disk('public')->url(ImageThumbnail::pathFor($log->odometer_start_photo)))
        ->where('logs.data.0.thumbnails.fuel_receipt', null));
});

test('a photo without a thumbnail falls back to the full photo in the table', function () {
    Storage::disk('public')->put('activity-logs/lama.jpg', 'foto lama');
    DriverLog::factory()->create(['driver_id' => $this->driver->id, 'odometer_start_photo' => 'activity-logs/lama.jpg']);

    $this->get('/driver-logs')->assertInertia(fn (Assert $page) => $page
        ->where('logs.data.0.thumbnails.odometer_start', Storage::disk('public')->url('activity-logs/lama.jpg')));
});

test('replacing a photo removes the old photo and its thumbnail', function () {
    $log = addLogWithPhoto();
    $old = $log->odometer_start_photo;

    $this->post("/driver-logs/{$log->id}", ['_method' => 'put', 'odometer_start' => UploadedFile::fake()->image('baru.jpg', 800, 600)])
        ->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing([$old, ImageThumbnail::pathFor($old)]);
    Storage::disk('public')->assertExists(ImageThumbnail::pathFor($log->fresh()->odometer_start_photo));
});

test('deleting a log removes its photos and thumbnails', function () {
    $log = addLogWithPhoto();
    $photo = $log->odometer_start_photo;

    $this->delete("/driver-logs/{$log->id}");

    Storage::disk('public')->assertMissing([$photo, ImageThumbnail::pathFor($photo)]);
});

test('a file that is not a real image is stored without a thumbnail', function () {
    $this->post('/driver-logs', [
        'driver_id' => $this->driver->id,
        'logged_at' => '2026-11-20T07:30',
        'plate_number' => 'KB 8546 YL',
        'odometer_start' => fakePhoto('rusak.jpg'),
    ])->assertSessionHasNoErrors();

    $photo = DriverLog::sole()->odometer_start_photo;
    Storage::disk('public')->assertExists($photo);
    Storage::disk('public')->assertMissing(ImageThumbnail::pathFor($photo));
});

test('the thumbnails command creates missing thumbnails for existing photos', function () {
    $image = UploadedFile::fake()->image('lama.jpg', 1000, 1000);
    Storage::disk('public')->putFileAs('activity-logs', $image, 'lama.jpg');
    DriverLog::factory()->create(['driver_id' => $this->driver->id, 'odometer_end_photo' => 'activity-logs/lama.jpg']);

    $this->artisan('driver-logs:thumbnails')
        ->expectsOutputToContain('Thumbnail dibuat: 1, gagal')
        ->assertSuccessful();

    Storage::disk('public')->assertExists('activity-logs/thumbs/lama.jpg');

    // Dijalankan lagi: yang sudah punya thumbnail dilewati
    $this->artisan('driver-logs:thumbnails')->expectsOutputToContain('Thumbnail dibuat: 0, gagal')->assertSuccessful();
});
