<?php

use App\Models\Driver;
use App\Models\Location;
use App\Models\Vehicle;
use App\Support\DriverToken;
use Illuminate\Support\Facades\Storage;

test('the vehicles endpoint requires a driver token', function () {
    $this->withToken('bukan-token')->getJson('/api/driver/vehicles')->assertUnauthorized();
    $this->getJson('/api/driver/vehicles')->assertUnauthorized();
});

test('the vehicles endpoint rejects drivers that are not verified', function () {
    $driver = Driver::factory()->unverified()->create();

    $this->withToken(DriverToken::issue($driver)['token'])
        ->getJson('/api/driver/vehicles')
        ->assertUnauthorized();
});

test('a driver gets every vehicle as a plain array ordered by plate number', function () {
    $location = Location::factory()->create(['name' => 'Pontianak']);
    $withLocation = Vehicle::factory()->create([
        'plate_number' => 'KB 8082 CG',
        'brand_model' => 'Toyota Dyna 110 ET',
        'location_id' => $location->id,
        'photo' => 'vehicles/truk.jpg',
    ]);
    $withoutLocation = Vehicle::factory()->create([
        'plate_number' => 'KB 1234 AA',
        'brand_model' => 'Isuzu NMR 71',
        'location_id' => null,
        'photo' => null,
    ]);

    $this->withToken(DriverToken::issue(Driver::factory()->create())['token'])
        ->getJson('/api/driver/vehicles')
        ->assertOk()
        ->assertExactJson([
            [
                'id' => $withoutLocation->id,
                'plate_number' => 'KB 1234 AA',
                'brand_model' => 'Isuzu NMR 71',
                'location' => null,
                'photo_url' => null,
            ],
            [
                'id' => $withLocation->id,
                'plate_number' => 'KB 8082 CG',
                'brand_model' => 'Toyota Dyna 110 ET',
                'location' => ['id' => $location->id, 'name' => 'Pontianak'],
                'photo_url' => Storage::disk('public')->url('vehicles/truk.jpg'),
            ],
        ]);
});

test('the vehicles endpoint returns an empty array when there are no vehicles', function () {
    $this->withToken(DriverToken::issue(Driver::factory()->create())['token'])
        ->getJson('/api/driver/vehicles')
        ->assertOk()
        ->assertExactJson([]);
});
