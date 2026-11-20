<?php

use App\Http\Requests\Auth\LoginRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the sign-in page can be rendered for guests', function () {
    $this->get('/sign-in')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sign-in', false)
            ->where('auth.user', null)
            ->where('auth.permissions', null));
});

test('authenticated users are redirected away from the sign-in page', function () {
    $this->actingAs(User::factory()->create())
        ->get('/sign-in')
        ->assertRedirect('/');
});

test('guests visiting a protected page are sent to sign-in and returned there after logging in', function () {
    $user = User::factory()->create(['password' => 'rahasia123']);

    $this->get('/users')->assertRedirect('/sign-in');

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'rahasia123'])
        ->assertRedirect('/users');
});

test('an active user can sign in with the correct email and password', function () {
    $user = User::factory()->create(['password' => 'rahasia123']);

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'rahasia123'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
});

test('signing in with a wrong password fails with a validation error', function () {
    $user = User::factory()->create(['password' => 'rahasia123']);

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'salah'])
        ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

    $this->assertGuest();
});

test('a user that has not been activated cannot sign in', function () {
    $user = User::factory()->unverified()->create(['password' => 'rahasia123']);

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'rahasia123'])
        ->assertSessionHasErrors(['email' => 'Akun belum diaktifkan, silahkan hubungi superadmin untuk mengaktifkan akun.']);

    $this->assertGuest();
});

test('email and password are required to sign in', function () {
    $this->post('/sign-in', [])
        ->assertSessionHasErrors(['email' => 'Email wajib diisi.', 'password' => 'Password wajib diisi.']);
});

test('sign in is locked after too many failed attempts', function () {
    $user = User::factory()->create(['password' => 'rahasia123']);

    foreach (range(1, LoginRequest::MAX_ATTEMPTS) as $attempt) {
        $this->post('/sign-in', ['email' => $user->email, 'password' => 'salah']);
    }

    $this->post('/sign-in', ['email' => $user->email, 'password' => 'rahasia123'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('the signed in user and their role permissions are shared with every page', function () {
    $role = Role::create(['name' => 'admin-fleet']);
    $role->permissions()->attach([
        Permission::create(['resource' => 'driver', 'action' => 'read'])->id,
        Permission::create(['resource' => 'driver', 'action' => 'create'])->id,
    ]);
    Permission::create(['resource' => 'fleet', 'action' => 'delete']);

    $user = User::factory()->create(['name' => 'Andi']);
    $user->roles()->attach($role);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', ['id' => $user->id, 'name' => 'Andi', 'email' => $user->email])
            ->where('auth.permissions', ['driver:create', 'driver:read']));
});

test('a signed in user can sign out', function () {
    $this->actingAs(User::factory()->create())
        ->post('/sign-out')
        ->assertRedirect('/sign-in');

    $this->assertGuest();
});
