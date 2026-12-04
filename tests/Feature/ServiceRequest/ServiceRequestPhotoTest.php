<?php

use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestPhoto;
use App\Models\Vehicle;
use App\Support\DriverToken;
use App\Support\ImageThumbnail;
use App\Support\WebpPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->travelTo(Carbon::parse('2026-12-01 08:40:00'));

    $this->driver = Driver::factory()->create(['fullname' => 'AMIRUDIN']);
    $this->supervisor = Driver::factory()->supervisor()->create();
    Vehicle::factory()->create(['plate_number' => 'KB 8082 CG']);

    // Buat data (factory) sebelum memanggil ini: model ber-LogsActivity membaca guard yang sedang login
    $this->actAs = function (Driver $driver) {
        app('auth')->forgetGuards();

        return $this->withToken(DriverToken::issue($driver)['token']);
    };
    ($this->actAs)($this->driver);
});

function uploadPhoto(ServiceRequest $request, string $type, ?UploadedFile $file = null)
{
    return test()->post("/api/driver/service-requests/{$request->id}/photos", [
        'type' => $type,
        'photo' => $file ?? UploadedFile::fake()->image('foto.jpg', 800, 600),
    ], ['Accept' => 'application/json']);
}

test('a driver can submit a request with documentation photos, stored as compressed webp', function () {
    $this->post('/api/driver/service-requests', [
        'plate_number' => 'KB 8082 CG',
        'service_date' => '2026-12-01',
        'complaint' => 'Roda depan kiri bunyi.',
        'documentation_photos' => [
            UploadedFile::fake()->image('roda.jpg', 4000, 3000),
            UploadedFile::fake()->image('setir.png', 600, 800),
        ],
    ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('service_request.photo_counts', ['documentation' => 2, 'proof' => 0])
        ->assertJsonCount(2, 'service_request.photos.documentation')
        ->assertJsonCount(0, 'service_request.photos.proof');

    $photos = ServiceRequestPhoto::orderBy('id')->get();
    expect($photos)->toHaveCount(2)
        ->and($photos->pluck('type')->unique()->all())->toBe(['documentation']);

    foreach ($photos as $photo) {
        expect($photo->path)->toStartWith('service-requests/2026-12/')->toEndWith('.webp');
        Storage::disk('public')->assertExists([$photo->path, ImageThumbnail::pathFor($photo->path)]);
    }

    // Foto besar diperkecil ke sisi terpanjang 1600 px, foto kecil tidak diperbesar
    $big = getimagesizefromstring(Storage::disk('public')->get($photos[0]->path));
    $small = getimagesizefromstring(Storage::disk('public')->get($photos[1]->path));
    expect([$big[0], $big[1], $big[2]])->toBe([1600, 1200, IMAGETYPE_WEBP])
        ->and([$small[0], $small[1]])->toBe([600, 800]);

    // Upload foto tidak dicatat terpisah di log aktivitas
    expect(ActivityLog::count())->toBe(1);
});

test('submitting more than four documentation photos is rejected', function () {
    $this->post('/api/driver/service-requests', [
        'plate_number' => 'KB 8082 CG',
        'service_date' => '2026-12-01',
        'complaint' => 'Roda depan kiri bunyi.',
        'documentation_photos' => array_map(fn () => UploadedFile::fake()->image('foto.jpg'), range(1, 5)),
    ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['documentation_photos' => 'Maksimal 4 foto dokumentasi.']);

    expect(ServiceRequest::count())->toBe(0);
});

test('the owner can add documentation photos while pending, up to four', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create();
    ($this->actAs)($this->driver);

    uploadPhoto($request, 'documentation')
        ->assertCreated()
        ->assertJsonPath('photo.type', 'documentation')
        ->assertJsonStructure(['photo' => ['id', 'type', 'url', 'thumbnail_url', 'created_at']]);

    ServiceRequestPhoto::factory()->count(3)->for($request)->create();

    uploadPhoto($request, 'documentation')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['photo' => 'Maksimal 4 foto dokumentasi.']);

    expect($request->photos()->count())->toBe(4)
        ->and(ActivityLog::where('module', 'service-request')->count())->toBe(0);
});

test('the owner can add proof photos once approved, up to four', function () {
    $request = ServiceRequest::factory()->for($this->driver)->approved($this->supervisor)->create();
    ServiceRequestPhoto::factory()->count(3)->proof()->for($request)->create();
    // Foto dokumentasi tidak dihitung dalam batas foto bukti
    ServiceRequestPhoto::factory()->count(4)->for($request)->create();
    ($this->actAs)($this->driver);

    uploadPhoto($request, 'proof')->assertCreated()->assertJsonPath('photo.type', 'proof');
    uploadPhoto($request, 'proof')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['photo' => 'Maksimal 4 bukti service.']);
});

test('photo uploads follow the status and owner rules', function (string $state, string $type, string $message) {
    $request = match ($state) {
        'pending' => ServiceRequest::factory()->for($this->driver)->create(),
        'approved' => ServiceRequest::factory()->for($this->driver)->approved($this->supervisor)->create(),
        'completed' => ServiceRequest::factory()->for($this->driver)->completed()->create(),
        'other driver' => ServiceRequest::factory()->approved($this->supervisor)->create(),
    };
    ($this->actAs)($this->driver);

    uploadPhoto($request, $type)->assertForbidden()->assertJsonPath('message', $message);
})->with([
    'documentation after approval' => ['approved', 'documentation', 'Foto dokumentasi tidak bisa diubah setelah pengajuan di-approve.'],
    'proof while pending' => ['pending', 'proof', 'Foto bukti service bisa diupload setelah pengajuan di-approve.'],
    'proof after completion' => ['completed', 'proof', 'Pengajuan sudah selesai, foto bukti service tidak bisa diubah.'],
    'request of another driver' => ['other driver', 'proof', 'Hanya pengaju yang bisa mengubah foto pengajuan ini.'],
]);

test('a supervisor cannot add photos to the request of another driver', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create();
    ($this->actAs)($this->supervisor);

    uploadPhoto($request, 'documentation')->assertForbidden();
});

test('uploading a photo validates the type and the file', function (array $input, string $field) {
    $request = ServiceRequest::factory()->for($this->driver)->create();
    ($this->actAs)($this->driver);

    $this->post("/api/driver/service-requests/{$request->id}/photos", $input, ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'unknown type' => [fn () => ['type' => 'lainnya', 'photo' => UploadedFile::fake()->image('a.jpg')], 'type'],
    'missing photo' => [fn () => ['type' => 'documentation'], 'photo'],
    'not an image' => [fn () => ['type' => 'documentation', 'photo' => UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf')], 'photo'],
    'too large' => [fn () => ['type' => 'documentation', 'photo' => UploadedFile::fake()->image('a.jpg')->size(6000)], 'photo'],
]);

test('the owner can delete a photo, and its file and thumbnail are removed', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create();
    ($this->actAs)($this->driver);
    $path = ServiceRequestPhoto::findOrFail(uploadPhoto($request, 'documentation')->json('photo.id'))->path;

    $this->deleteJson("/api/driver/service-requests/{$request->id}/photos/".ServiceRequestPhoto::sole()->id)->assertNoContent();

    expect(ServiceRequestPhoto::count())->toBe(0);
    Storage::disk('public')->assertMissing([$path, ImageThumbnail::pathFor($path)]);
});

test('deleting a photo follows the rules of its type', function () {
    $request = ServiceRequest::factory()->for($this->driver)->approved($this->supervisor)->create();
    $documentation = ServiceRequestPhoto::factory()->for($request)->create();
    $proof = ServiceRequestPhoto::factory()->proof()->for($request)->create();
    ($this->actAs)($this->driver);

    $this->deleteJson("/api/driver/service-requests/{$request->id}/photos/{$documentation->id}")
        ->assertForbidden()
        ->assertJsonPath('message', 'Foto dokumentasi tidak bisa diubah setelah pengajuan di-approve.');
    $this->deleteJson("/api/driver/service-requests/{$request->id}/photos/{$proof->id}")->assertNoContent();
});

test('a photo can only be deleted through its own request', function () {
    $mine = ServiceRequest::factory()->for($this->driver)->create();
    $photoOfOther = ServiceRequestPhoto::factory()->for(ServiceRequest::factory()->create())->create();
    ($this->actAs)($this->driver);

    $this->deleteJson("/api/driver/service-requests/{$mine->id}/photos/{$photoOfOther->id}")->assertNotFound();
    expect($photoOfOther->fresh())->not->toBeNull();
});

test('completing a request requires at least one proof photo', function () {
    $request = ServiceRequest::factory()->for($this->driver)->approved($this->supervisor)->create();
    ServiceRequestPhoto::factory()->for($request)->create();
    ($this->actAs)($this->driver);

    $this->postJson("/api/driver/service-requests/{$request->id}/completion", ['returned_at' => '2026-12-01 08:30'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['proof_photos' => 'Upload minimal 1 foto bukti service sebelum menyelesaikan.']);

    ServiceRequestPhoto::factory()->proof()->for($request)->create();

    $this->postJson("/api/driver/service-requests/{$request->id}/completion", ['returned_at' => '2026-12-01 08:30'])
        ->assertOk()
        ->assertJsonPath('service_request.status', 'completed')
        ->assertJsonCount(1, 'service_request.photos.proof');
});

test('deleting a request removes its photo files', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create();
    ($this->actAs)($this->driver);
    uploadPhoto($request, 'documentation')->assertCreated();
    $path = ServiceRequestPhoto::sole()->path;

    $this->deleteJson("/api/driver/service-requests/{$request->id}")->assertNoContent();

    expect(ServiceRequestPhoto::count())->toBe(0);
    Storage::disk('public')->assertMissing([$path, ImageThumbnail::pathFor($path)]);
});

test('the list carries photo counts only, the detail carries the photos per type', function () {
    $request = ServiceRequest::factory()->for($this->driver)->approved($this->supervisor)->create();
    ServiceRequestPhoto::factory()->count(3)->for($request)->create();
    ServiceRequestPhoto::factory()->proof()->for($request)->create();
    ($this->actAs)($this->driver);

    $this->getJson('/api/driver/service-requests')
        ->assertOk()
        ->assertJsonPath('data.0.photo_counts', ['documentation' => 3, 'proof' => 1])
        ->assertJsonMissingPath('data.0.photos');

    $this->getJson("/api/driver/service-requests/{$request->id}")
        ->assertOk()
        ->assertJsonPath('service_request.photo_counts', ['documentation' => 3, 'proof' => 1])
        ->assertJsonCount(3, 'service_request.photos.documentation')
        ->assertJsonCount(1, 'service_request.photos.proof');
});

test('the admin list includes the photos and an admin can download one at full size', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create(['plate_number' => 'KB 8082 CG', 'service_date' => '2026-12-01']);
    ($this->actAs)($this->driver);
    uploadPhoto($request, 'documentation')->assertCreated();
    $second = ServiceRequestPhoto::findOrFail(uploadPhoto($request, 'documentation')->json('photo.id'));

    $this->actingAs(superAdmin());

    $this->get('/service-requests')
        ->assertInertia(fn (Assert $page) => $page
            ->component('service-request', false)
            ->has('requests.data.0.photos.documentation', 2)
            ->has('requests.data.0.photos.proof', 0));

    $this->get("/service-requests/{$request->id}/photos/{$second->id}")
        ->assertOk()
        ->assertDownload('dokumentasi_KB-8082-CG_2026-12-01_2.webp');
});

test('the admin photo download rejects a photo of another request', function () {
    $request = ServiceRequest::factory()->create();
    $photoOfOther = ServiceRequestPhoto::factory()->create();

    $this->actingAs(superAdmin())
        ->get("/service-requests/{$request->id}/photos/{$photoOfOther->id}")
        ->assertNotFound();
});

test('a photo that cannot be converted to webp is stored as is', function () {
    expect(WebpPhoto::encode('bukan gambar'))->toBeNull();

    $path = WebpPhoto::store(UploadedFile::fake()->createWithContent('rusak.jpg', 'bukan gambar'), 'service-requests/2026-12');

    expect($path)->toEndWith('.jpg');
    Storage::disk('public')->assertExists($path);
});
