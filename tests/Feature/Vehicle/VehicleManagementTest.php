<?php

use App\Models\Location;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());
});

test('guests cannot open the vehicle page', function () {
    auth()->logout();

    $this->get('/vehicles')->assertRedirect('/sign-in');
});

test('vehicle list shows vehicles ordered by plate number', function () {
    Vehicle::factory()->create(['plate_number' => 'KB 8546 YL', 'brand_model' => 'Toyota Dyna 110 ET']);
    Vehicle::factory()->create(['plate_number' => 'B 9026 VCF', 'brand_model' => 'Hino 135 HD', 'photo' => 'vehicles/hino.jpg']);

    $this->get('/vehicles')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('fleet', false) // halaman berada di pages/fleet/index.tsx
            ->has('vehicles.data', 2)
            ->where('vehicles.data.0.plate_number', 'B 9026 VCF')
            ->where('vehicles.data.0.brand_model', 'Hino 135 HD')
            ->where('vehicles.data.0.photo_url', fn (string $url) => str_ends_with($url, '/storage/vehicles/hino.jpg'))
            ->where('vehicles.data.1.plate_number', 'KB 8546 YL')
            ->where('vehicles.data.1.photo_url', null));
});

test('a vehicle can be created with a photo', function () {
    $this->post('/vehicles', [
        'plate_number' => 'KB 8082 CG',
        'brand_model' => 'Mitsubishi FE 71 N 4X2 MT',
        'photo' => fakePhoto('truk.jpg'),
    ])->assertSessionHasNoErrors();

    $vehicle = Vehicle::sole();
    expect($vehicle->photo)->toStartWith('vehicles/');
    Storage::disk('public')->assertExists($vehicle->photo);
});

test('the vehicle photo is validated', function (Closure $photo) {
    $this->post('/vehicles', ['plate_number' => 'KB 8082 CG', 'brand_model' => 'Hino 135 HD', 'photo' => $photo()])
        ->assertSessionHasErrors('photo');
})->with([
    'not an image' => [fn () => UploadedFile::fake()->create('stnk.pdf', 10, 'application/pdf')],
    'too large' => [fn () => fakePhoto('besar.jpg', 3000)],
]);

test('updating a vehicle without a new photo keeps the old one', function () {
    $vehicle = Vehicle::factory()->create(['photo' => 'vehicles/lama.jpg']);
    Storage::disk('public')->put('vehicles/lama.jpg', 'foto');

    $this->put("/vehicles/{$vehicle->id}", ['plate_number' => $vehicle->plate_number, 'brand_model' => 'Hino 135 HD'])
        ->assertSessionHasNoErrors();

    expect($vehicle->fresh()->photo)->toBe('vehicles/lama.jpg');
    Storage::disk('public')->assertExists('vehicles/lama.jpg');
});

test('uploading a new vehicle photo replaces and deletes the old file', function () {
    $vehicle = Vehicle::factory()->create(['photo' => 'vehicles/lama.jpg']);
    Storage::disk('public')->put('vehicles/lama.jpg', 'foto');

    $this->put("/vehicles/{$vehicle->id}", [
        'plate_number' => $vehicle->plate_number,
        'brand_model' => $vehicle->brand_model,
        'photo' => fakePhoto('baru.jpg'),
    ])->assertSessionHasNoErrors();

    $vehicle->refresh();
    expect($vehicle->photo)->not->toBe('vehicles/lama.jpg');
    Storage::disk('public')->assertExists($vehicle->photo);
    Storage::disk('public')->assertMissing('vehicles/lama.jpg');
});

test('a vehicle photo can be removed', function () {
    $vehicle = Vehicle::factory()->create(['photo' => 'vehicles/lama.jpg']);
    Storage::disk('public')->put('vehicles/lama.jpg', 'foto');

    $this->put("/vehicles/{$vehicle->id}", [
        'plate_number' => $vehicle->plate_number,
        'brand_model' => $vehicle->brand_model,
        'remove_photo' => true,
    ])->assertSessionHasNoErrors();

    expect($vehicle->fresh()->photo)->toBeNull();
    Storage::disk('public')->assertMissing('vehicles/lama.jpg');
});

test('a vehicle can be created', function () {
    $this->post('/vehicles', ['plate_number' => 'KB 8082 CG', 'brand_model' => 'Mitsubishi FE 71 N 4X2 MT'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/vehicles');

    expect(Vehicle::firstWhere('plate_number', 'KB 8082 CG')->brand_model)->toBe('Mitsubishi FE 71 N 4X2 MT');
});

test('the plate number is normalized before saving', function (string $input, string $saved) {
    $this->post('/vehicles', ['plate_number' => $input, 'brand_model' => 'Isuzu NMR 71'])
        ->assertSessionHasNoErrors();

    expect(Vehicle::sole()->plate_number)->toBe($saved);
})->with([
    'lowercase without spaces' => ['kb8082cg', 'KB 8082 CG'],
    'extra spaces' => ['  KB   8082  cg ', 'KB 8082 CG'],
    'three letter series' => ['b9026vcf', 'B 9026 VCF'],
    'without series letters' => ['KB 1234', 'KB 1234'],
]);

test('creating a vehicle validates the input', function (array $input, string $field) {
    Vehicle::factory()->create(['plate_number' => 'KB 8082 CG']);

    $this->post('/vehicles', [
        'plate_number' => 'KB 8546 YL',
        'brand_model' => 'Toyota Dyna 110 ET',
        ...$input,
    ])->assertSessionHasErrors($field);
})->with([
    'missing plate number' => [['plate_number' => ''], 'plate_number'],
    'plate number in an invalid format' => [['plate_number' => '8082-KB'], 'plate_number'],
    'plate number already registered' => [['plate_number' => 'KB 8082 CG'], 'plate_number'],
    'same plate number written differently' => [['plate_number' => 'kb 8082cg'], 'plate_number'],
    'missing brand and model' => [['brand_model' => '   '], 'brand_model'],
]);

test('a vehicle can be updated', function () {
    $vehicle = Vehicle::factory()->create(['plate_number' => 'KB 8082 CG']);

    $this->put("/vehicles/{$vehicle->id}", ['plate_number' => 'KB 8083 CG', 'brand_model' => 'Hino 135 HD'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/vehicles');

    $vehicle->refresh();
    expect($vehicle->plate_number)->toBe('KB 8083 CG')
        ->and($vehicle->brand_model)->toBe('Hino 135 HD');
});

test('updating a vehicle can keep its own plate number', function () {
    $vehicle = Vehicle::factory()->create(['plate_number' => 'KB 8082 CG']);

    $this->put("/vehicles/{$vehicle->id}", ['plate_number' => 'KB 8082 CG', 'brand_model' => 'Hino 135 HD'])
        ->assertSessionHasNoErrors();
});

test('updating a vehicle rejects a plate number used by another vehicle', function () {
    Vehicle::factory()->create(['plate_number' => 'KB 8082 CG']);
    $vehicle = Vehicle::factory()->create(['plate_number' => 'KB 8546 YL']);

    $this->put("/vehicles/{$vehicle->id}", ['plate_number' => 'KB 8082 CG', 'brand_model' => 'Hino 135 HD'])
        ->assertSessionHasErrors(['plate_number' => 'Nomor polisi sudah terdaftar.']);
});

test('deleting a vehicle also deletes its photo', function () {
    $vehicle = Vehicle::factory()->create(['photo' => 'vehicles/lama.jpg']);
    Storage::disk('public')->put('vehicles/lama.jpg', 'foto');

    $this->delete("/vehicles/{$vehicle->id}")->assertRedirect('/vehicles');

    expect(Vehicle::find($vehicle->id))->toBeNull();
    Storage::disk('public')->assertMissing('vehicles/lama.jpg');
});

test('a vehicle can be placed at a location and the list shows the location name', function () {
    $location = Location::factory()->create(['name' => 'Cabang Pontianak']);
    Location::factory()->create(['name' => 'Cabang Singkawang']);

    $this->post('/vehicles', ['plate_number' => 'KB 8082 CG', 'brand_model' => 'Hino 135 HD', 'location_id' => $location->id])
        ->assertSessionHasNoErrors();

    expect(Vehicle::sole()->location_id)->toBe($location->id);

    $this->get('/vehicles')->assertInertia(fn (Assert $page) => $page
        ->where('vehicles.data.0.location_id', $location->id)
        ->where('vehicles.data.0.location_name', 'Cabang Pontianak')
        ->where('locations', [['id' => $location->id, 'name' => 'Cabang Pontianak'], ['id' => $location->id + 1, 'name' => 'Cabang Singkawang']]));
});

test('a vehicle location is optional and can be cleared', function () {
    $vehicle = Vehicle::factory()->for(Location::factory())->create();

    // Form mengirim string kosong untuk "Tanpa lokasi"
    $this->put("/vehicles/{$vehicle->id}", ['plate_number' => $vehicle->plate_number, 'brand_model' => $vehicle->brand_model, 'location_id' => ''])
        ->assertSessionHasNoErrors();

    expect($vehicle->fresh()->location_id)->toBeNull();
});

test('an unknown vehicle location is rejected', function () {
    $this->post('/vehicles', ['plate_number' => 'KB 8082 CG', 'brand_model' => 'Hino 135 HD', 'location_id' => 999])
        ->assertSessionHasErrors(['location_id' => 'Lokasi tidak ditemukan.']);
});
