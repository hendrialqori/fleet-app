<?php

use App\Models\Location;
use App\Models\Vehicle;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(superAdmin());
});

test('guests cannot open the location page', function () {
    auth()->logout();

    $this->get('/locations')->assertRedirect('/sign-in');
});

test('location list is ordered by name with the number of vehicles', function () {
    $pontianak = Location::factory()->create(['name' => 'Cabang Pontianak', 'address' => 'Jl. Ahmad Yani No. 1']);
    Location::factory()->create(['name' => 'Cabang Ketapang', 'address' => null]);
    Vehicle::factory()->count(2)->for($pontianak)->create();

    $this->get('/locations')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('location', false) // halaman berada di pages/location/index.tsx
            ->has('locations.data', 2)
            ->where('locations.data.0.name', 'Cabang Ketapang')
            ->where('locations.data.0.address', null)
            ->where('locations.data.0.vehicles_count', 0)
            ->where('locations.data.1.name', 'Cabang Pontianak')
            ->where('locations.data.1.address', 'Jl. Ahmad Yani No. 1')
            ->where('locations.data.1.vehicles_count', 2));
});

test('a location can be created with trimmed input and an empty address saved as null', function () {
    $this->post('/locations', ['name' => '  Cabang Pontianak ', 'address' => '  '])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/locations');

    $location = Location::sole();
    expect($location->name)->toBe('Cabang Pontianak')
        ->and($location->address)->toBeNull();
});

test('creating a location validates the input', function (array $input, string $field) {
    Location::factory()->create(['name' => 'Cabang Pontianak']);

    $this->post('/locations', [...['name' => 'Cabang Singkawang', 'address' => 'Jl. Diponegoro'], ...$input])
        ->assertSessionHasErrors($field);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'name already used' => [['name' => 'Cabang Pontianak'], 'name'],
    'name too long' => [['name' => str_repeat('a', 256)], 'name'],
    'address too long' => [['address' => str_repeat('a', 1001)], 'address'],
]);

test('a location can be updated and keep its own name', function () {
    $location = Location::factory()->create(['name' => 'Cabang Pontianak']);

    $this->put("/locations/{$location->id}", ['name' => 'Cabang Pontianak', 'address' => 'Jl. Gajah Mada No. 5'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/locations');

    expect($location->fresh()->address)->toBe('Jl. Gajah Mada No. 5');
});

test('an unused location can be deleted', function () {
    $location = Location::factory()->create();

    $this->delete("/locations/{$location->id}")->assertRedirect('/locations');

    expect(Location::find($location->id))->toBeNull();
});

test('a location still used by vehicles cannot be deleted', function () {
    $location = Location::factory()->create();
    Vehicle::factory()->count(2)->for($location)->create();

    $this->from('/locations')
        ->delete("/locations/{$location->id}")
        ->assertRedirect('/locations')
        ->assertSessionHasErrors(['location' => 'Lokasi ini masih dipakai 2 kendaraan. Pindahkan kendaraannya ke lokasi lain terlebih dahulu.']);

    expect(Location::find($location->id))->not->toBeNull();
});
