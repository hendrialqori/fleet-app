<?php

use App\Models\Driver;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(superAdmin());
});

test('drivers are paginated on the server', function () {
    Driver::factory()->count(17)->create();

    $this->get('/drivers?page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('drivers.data', 2)
            ->where('drivers.current_page', 2)
            ->where('drivers.last_page', 2)
            ->where('drivers.per_page', 15)
            ->where('drivers.total', 17)
            ->where('drivers.from', 16)
            ->where('drivers.to', 17));
});

test('drivers can be filtered by status and searched by name or username, with tab counts following the search', function () {
    Driver::factory()->create(['fullname' => 'ANGGA HARI', 'username' => 'angga']);
    Driver::factory()->unverified()->create(['fullname' => 'BUDI', 'username' => 'budi.angga']);
    Driver::factory()->create(['fullname' => 'SUSILO', 'username' => 'susilo']);

    $this->get('/drivers?tab=inactive&q=angga')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('drivers.data', 1)
            ->where('drivers.data.0.fullname', 'BUDI')
            ->where('counts', ['all' => 2, 'active' => 1, 'inactive' => 1])
            ->where('filters', ['tab' => 'inactive', 'q' => 'angga']));
});

test('unknown driver filter values are ignored', function () {
    Driver::factory()->count(2)->create();

    $this->get('/drivers?tab=unknown&q[]=x')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('drivers.data', 2)
            ->where('filters', ['tab' => 'all', 'q' => '']));
});

test('a driver page past the last page redirects to the last page and keeps the filters', function () {
    Driver::factory()->count(3)->create();

    $this->get('/drivers?tab=active&page=4')->assertRedirect('/drivers?tab=active&page=1');
});

test('driver actions return to the page and filters that were open', function () {
    $driver = Driver::factory()->create();

    $this->from('/drivers?tab=active&page=2')
        ->delete("/drivers/{$driver->id}/verification")
        ->assertRedirect('/drivers?tab=active&page=2');
});
