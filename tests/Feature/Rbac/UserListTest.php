<?php

use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(superAdmin());
});

test('users are paginated on the server', function () {
    // 16 + super admin yang sedang login
    User::factory()->count(16)->create();

    $this->get('/users?page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 2)
            ->where('users.current_page', 2)
            ->where('users.total', 17));
});

test('users can be filtered by status, name or email, and role, with tab counts following the other filters', function () {
    $admin = Role::create(['name' => 'admin-fleet']);

    User::factory()->create(['name' => 'Andi', 'email' => 'andi@example.com'])->roles()->attach($admin);
    User::factory()->unverified()->create(['name' => 'Budi', 'email' => 'andi.budi@example.com'])->roles()->attach($admin);
    User::factory()->unverified()->create(['name' => 'Andini', 'email' => 'andini@example.com']);

    $this->get('/users?tab=inactive&q=andi&role=admin-fleet')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Budi')
            ->where('counts', ['all' => 2, 'active' => 1, 'inactive' => 1])
            ->where('filters', ['tab' => 'inactive', 'q' => 'andi', 'role' => 'admin-fleet']));
});

test('an unknown role filter shows every role', function () {
    User::factory()->create();

    $this->get('/users?role=tidak-ada')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 2)
            ->where('filters.role', 'all'));
});

test('user actions return to the page and filters that were open', function () {
    $user = User::factory()->unverified()->create();

    $this->from('/users?tab=inactive&q=budi')
        ->post("/users/{$user->id}/verification")
        ->assertRedirect('/users?tab=inactive&q=budi');
});
