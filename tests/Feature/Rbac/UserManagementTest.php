<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = Role::create(['name' => 'admin-fleet']);
    $this->viewer = Role::create(['name' => 'supervisor']);
});

test('user list shows users with their role ids and all roles', function () {
    $user = User::factory()->create(['name' => 'Andi']);
    $user->roles()->attach([$this->admin->id, $this->viewer->id]);

    $this->get('/users')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users', false) // halaman berada di pages/users/index.tsx
            ->has('users', 1)
            ->where('users.0.name', 'Andi')
            ->where('users.0.role_ids', [$this->admin->id, $this->viewer->id])
            ->has('roles', 2));
});

test('a user can be created with a hashed password and roles', function () {
    $this->post('/users', [
        'name' => 'Dewi',
        'email' => 'dewi@pb1.co.id',
        'password' => 'rahasia123',
        'role_ids' => [$this->admin->id],
    ])->assertSessionHasNoErrors()->assertRedirect('/users');

    $user = User::firstWhere('email', 'dewi@pb1.co.id');

    expect(Hash::check('rahasia123', $user->password))->toBeTrue();
    expect($user->roles->pluck('id')->all())->toBe([$this->admin->id]);
});

test('creating a user validates the input', function (array $input, string $field) {
    User::factory()->create(['email' => 'budi@pb1.co.id']);

    $this->post('/users', [...[
        'name' => 'Dewi',
        'email' => 'dewi@pb1.co.id',
        'password' => 'rahasia123',
        'role_ids' => [1],
    ], ...$input])->assertSessionHasErrors($field);

    expect(User::where('email', 'dewi@pb1.co.id')->exists())->toBeFalse();
})->with([
    'email already used' => [['email' => 'budi@pb1.co.id'], 'email'],
    'email not lowercase' => [['email' => 'Dewi@pb1.co.id'], 'email'],
    'invalid email' => [['email' => 'dewi@pb1'], 'email'],
    'missing password' => [['password' => ''], 'password'],
    'short password' => [['password' => '123'], 'password'],
    'no roles' => [['role_ids' => []], 'role_ids'],
    'unknown role' => [['role_ids' => [999]], 'role_ids.0'],
]);

test('updating a user without a password keeps the old password and syncs roles', function () {
    $user = User::factory()->create(['email' => 'budi@pb1.co.id', 'password' => 'lama12345']);
    $user->roles()->attach($this->admin->id);

    $this->put("/users/{$user->id}", [
        'name' => 'Budi S.',
        'email' => 'budi@pb1.co.id',
        'password' => '',
        'role_ids' => [$this->viewer->id],
    ])->assertSessionHasNoErrors()->assertRedirect('/users');

    $user->refresh();

    expect($user->name)->toBe('Budi S.');
    expect(Hash::check('lama12345', $user->password))->toBeTrue();
    expect($user->roles->pluck('id')->all())->toBe([$this->viewer->id]);
});

test('updating a user with a new password replaces it', function () {
    $user = User::factory()->create(['password' => 'lama12345']);

    $this->put("/users/{$user->id}", [
        'name' => $user->name,
        'email' => $user->email,
        'password' => 'baru12345',
        'role_ids' => [$this->admin->id],
    ])->assertSessionHasNoErrors();

    expect(Hash::check('baru12345', $user->fresh()->password))->toBeTrue();
});

test('updating a user rejects an email used by another user', function () {
    User::factory()->create(['email' => 'citra@pb1.co.id']);
    $user = User::factory()->create();

    $this->put("/users/{$user->id}", [
        'name' => $user->name,
        'email' => 'citra@pb1.co.id',
        'role_ids' => [$this->admin->id],
    ])->assertSessionHasErrors('email');
});

test('deleting a user also removes their roles', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->admin->id);

    $this->delete("/users/{$user->id}")->assertRedirect('/users');

    expect(User::find($user->id))->toBeNull();
    expect(DB::table('user_roles')->where('user_id', $user->id)->exists())->toBeFalse();
});
