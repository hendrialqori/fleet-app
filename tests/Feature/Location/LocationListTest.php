<?php

use App\Models\Location;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(superAdmin());
});

test('locations are paginated on the server', function () {
    Location::factory()->count(16)->create();

    $this->get('/locations?page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('locations.data', 1)
            ->where('locations.current_page', 2)
            ->where('locations.total', 16));
});

test('locations can be searched by name or address', function () {
    Location::factory()->create(['name' => 'Cabang Pontianak', 'address' => 'Jl. Ahmad Yani']);
    Location::factory()->create(['name' => 'Cabang Ketapang', 'address' => 'Jl. Pontianak Lama']);
    Location::factory()->create(['name' => 'Cabang Sintang', 'address' => null]);

    $this->get('/locations?q=pontianak')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('locations.data', 2)
            ->where('locations.data.0.name', 'Cabang Ketapang')
            ->where('locations.data.1.name', 'Cabang Pontianak')
            ->where('filters', ['q' => 'pontianak']));
});

test('a location page past the last page redirects to the last page', function () {
    Location::factory()->create();

    $this->get('/locations?q=cabang&page=3')->assertRedirect('/locations?q=cabang&page=1');
});
