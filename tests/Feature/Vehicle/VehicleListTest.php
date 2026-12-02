<?php

use App\Models\Location;
use App\Models\Vehicle;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(superAdmin());
});

test('vehicles are paginated on the server', function () {
    Vehicle::factory()->count(16)->create();

    $this->get('/vehicles?page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('vehicles.data', 1)
            ->where('vehicles.current_page', 2)
            ->where('vehicles.total', 16));
});

test('vehicles can be searched by plate number ignoring spaces and case, or by brand and model', function (string $q, array $plates) {
    Vehicle::factory()->create(['plate_number' => 'KB 8082 CG', 'brand_model' => 'Toyota Dyna 110 ET']);
    Vehicle::factory()->create(['plate_number' => 'KB 1234 MP', 'brand_model' => 'Isuzu NMR 71']);

    $this->get('/vehicles?q='.urlencode($q))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('vehicles.data', fn ($vehicles) => collect($vehicles)->pluck('plate_number')->all() === $plates)
            ->where('filters.q', $q));
})->with([
    'plate without spaces' => ['kb8082', ['KB 8082 CG']],
    'part of a plate' => ['1234', ['KB 1234 MP']],
    'brand' => ['isuzu', ['KB 1234 MP']],
]);

test('vehicles can be filtered by location or by having no location', function () {
    $pontianak = Location::factory()->create();
    Vehicle::factory()->create(['plate_number' => 'KB 1111 AA', 'location_id' => $pontianak->id]);
    Vehicle::factory()->create(['plate_number' => 'KB 2222 BB', 'location_id' => Location::factory()->create()->id]);
    Vehicle::factory()->create(['plate_number' => 'KB 3333 CC']);

    $this->get("/vehicles?location={$pontianak->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->has('vehicles.data', 1)
            ->where('vehicles.data.0.plate_number', 'KB 1111 AA')
            ->where('filters.location', (string) $pontianak->id));

    $this->get('/vehicles?location=none')
        ->assertInertia(fn (Assert $page) => $page
            ->has('vehicles.data', 1)
            ->where('vehicles.data.0.plate_number', 'KB 3333 CC'));

    $this->get('/vehicles?location=999')
        ->assertInertia(fn (Assert $page) => $page
            ->has('vehicles.data', 3)
            ->where('filters.location', 'all'));
});

test('vehicle actions return to the page and filters that were open', function () {
    $vehicle = Vehicle::factory()->create();

    $this->from('/vehicles?q=kb&page=2')
        ->delete("/vehicles/{$vehicle->id}")
        ->assertRedirect('/vehicles?q=kb&page=2');
});
