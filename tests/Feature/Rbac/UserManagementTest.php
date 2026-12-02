<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(superAdmin());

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
            // Termasuk user super admin yang login beserta role-nya
            ->has('users.data', 2)
            ->where('users.data', fn ($users) => collect($users)->firstWhere('name', 'Andi')['role_ids'] === [$this->admin->id, $this->viewer->id])
            ->has('roles', 3));
});

test('user list shows when each user was verified, or null when not yet active', function () {
    User::factory()->create(['name' => 'Aktif', 'email_verified_at' => '2026-11-01 08:00:00']);
    User::factory()->unverified()->create(['name' => 'Baru']);

    // Dicari per nama, bukan per urutan: list diurutkan nama dan super admin yang login
    // (nama acak dari factory) ikut tampil, jadi posisinya bisa berubah
    $verifiedAt = fn (array $users, string $name) => collect($users)->firstWhere('name', $name)['email_verified_at'];

    $this->get('/users')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users', false)
            ->where('users.data', fn ($users) => str_starts_with($verifiedAt($users->all(), 'Aktif'), '2026-11-01T08:00:00')
                && $verifiedAt($users->all(), 'Baru') === null));
});

test('a user can be created with a hashed password and roles', function () {
    $this->post('/users', [
        'name' => 'Dewi',
        'email' => 'dewi@pb1.co.id',
        'password' => 'Rahasia123!',
        'role_ids' => [$this->admin->id],
    ])->assertSessionHasNoErrors()->assertRedirect('/users');

    $user = User::firstWhere('email', 'dewi@pb1.co.id');

    expect(Hash::check('Rahasia123!', $user->password))->toBeTrue();
    expect($user->roles->pluck('id')->all())->toBe([$this->admin->id]);
});

test('creating a user validates the input', function (array $input, string $field) {
    User::factory()->create(['email' => 'budi@pb1.co.id']);

    $this->post('/users', [...[
        'name' => 'Dewi',
        'email' => 'dewi@pb1.co.id',
        'password' => 'Rahasia123!',
        'role_ids' => [1],
    ], ...$input])->assertSessionHasErrors($field);

    expect(User::where('email', 'dewi@pb1.co.id')->exists())->toBeFalse();
})->with([
    'email already used' => [['email' => 'budi@pb1.co.id'], 'email'],
    'email not lowercase' => [['email' => 'Dewi@pb1.co.id'], 'email'],
    'invalid email' => [['email' => 'dewi@pb1'], 'email'],
    'missing password' => [['password' => ''], 'password'],
    'short password' => [['password' => 'Ab!1'], 'password'],
    'password without uppercase' => [['password' => 'rahasia123!'], 'password'],
    'password without special character' => [['password' => 'Rahasia123'], 'password'],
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
        'password' => 'Baru12345!',
        'role_ids' => [$this->admin->id],
    ])->assertSessionHasNoErrors();

    expect(Hash::check('Baru12345!', $user->fresh()->password))->toBeTrue();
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

test('an unverified user can be verified by an admin', function () {
    $user = User::factory()->unverified()->create();

    $this->post("/users/{$user->id}/verification")->assertRedirect('/users');

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

test('verifying an already verified user keeps the original verification date', function () {
    $user = User::factory()->create(['email_verified_at' => '2026-11-01 08:00:00']);

    $this->post("/users/{$user->id}/verification")->assertRedirect('/users');

    expect($user->fresh()->email_verified_at->toDateTimeString())->toBe('2026-11-01 08:00:00');
});

test('a verified user can be deactivated', function () {
    $user = User::factory()->create();

    $this->delete("/users/{$user->id}/verification")->assertRedirect('/users');

    expect($user->fresh()->email_verified_at)->toBeNull();
});
