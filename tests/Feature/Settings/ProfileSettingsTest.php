<?php

use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

const CURRENT_PASSWORD = 'Lama#1234';

beforeEach(function () {
    $this->user = User::factory()->create([
        'name' => 'Dewi Lestari',
        'email' => 'dewi@pb1.co.id',
        'password' => CURRENT_PASSWORD,
    ]);
});

test('guests are redirected from the profile page', function () {
    $this->get('/settings/profile')->assertRedirect('/sign-in');
});

test('every signed in user sees their own account on the profile page', function () {
    $this->user->roles()->attach([
        Role::create(['name' => 'staff-fleet'])->id,
        Role::create(['name' => 'admin-fleet'])->id,
    ]);

    $this->actingAs($this->user)
        ->get('/settings/profile')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/profile', false)
            ->where('profile.name', 'Dewi Lestari')
            ->where('profile.email', 'dewi@pb1.co.id')
            ->where('profile.roles', ['admin-fleet', 'staff-fleet'])
            ->where('profile.email_verified_at', $this->user->email_verified_at->toIso8601String()));
});

test('a user can change their name, which is logged, but not their email', function () {
    $this->actingAs($this->user)
        ->from('/settings/profile')
        ->put('/settings/profile', ['name' => '  Dewi Lestari Putri  ', 'email' => 'lain@pb1.co.id'])
        ->assertRedirect('/settings/profile')
        ->assertSessionHasNoErrors();

    expect($this->user->fresh())
        ->name->toBe('Dewi Lestari Putri')
        ->email->toBe('dewi@pb1.co.id');
    expect(ActivityLog::latest('id')->value('description'))->toContain('nama: Dewi Lestari → Dewi Lestari Putri');
});

test('the name is required', function () {
    $this->actingAs($this->user)
        ->put('/settings/profile', ['name' => '   '])
        ->assertSessionHasErrors(['name' => 'Nama wajib diisi.']);
});

test('a user can change their password with the current one, which is logged without the password', function () {
    $this->actingAs($this->user)
        ->from('/settings/profile')
        ->put('/settings/password', [
            'current_password' => CURRENT_PASSWORD,
            'password' => 'Baru#5678',
            'password_confirmation' => 'Baru#5678',
        ])
        ->assertRedirect('/settings/profile')
        ->assertSessionHasNoErrors();

    expect(Hash::check('Baru#5678', $this->user->fresh()->password))->toBeTrue();

    $log = ActivityLog::latest('id')->first();
    expect($log->description)->toBe('Dewi Lestari mengubah password akunnya')
        ->and($log->description)->not->toContain('Baru#5678');
});

test('changing the password is rejected with a wrong current password, a weak or unconfirmed new one, or the same one', function (array $input, string $field, string $message) {
    $this->actingAs($this->user)
        ->put('/settings/password', $input)
        ->assertSessionHasErrors([$field => $message]);

    expect(Hash::check(CURRENT_PASSWORD, $this->user->fresh()->password))->toBeTrue();
})->with([
    'wrong current password' => [
        ['current_password' => 'Salah#1234', 'password' => 'Baru#5678', 'password_confirmation' => 'Baru#5678'],
        'current_password', 'Password lama tidak sesuai.',
    ],
    'weak new password' => [
        ['current_password' => CURRENT_PASSWORD, 'password' => 'baru12345', 'password_confirmation' => 'baru12345'],
        'password', 'Password harus mengandung minimal 1 huruf besar dan 1 karakter spesial.',
    ],
    'confirmation does not match' => [
        ['current_password' => CURRENT_PASSWORD, 'password' => 'Baru#5678', 'password_confirmation' => 'Baru#0000'],
        'password', 'Konfirmasi password tidak sama dengan password baru.',
    ],
    'same as the current password' => [
        ['current_password' => CURRENT_PASSWORD, 'password' => CURRENT_PASSWORD, 'password_confirmation' => CURRENT_PASSWORD],
        'password', 'Password baru harus berbeda dari password lama.',
    ],
]);

test('too many wrong current passwords lock password changes for a while, even with the right one', function () {
    $this->actingAs($this->user);
    $wrong = ['current_password' => 'Salah#1234', 'password' => 'Baru#5678', 'password_confirmation' => 'Baru#5678'];

    foreach (range(1, PasswordUpdateRequest::MAX_ATTEMPTS) as $attempt) {
        $this->put('/settings/password', $wrong)->assertSessionHasErrors(['current_password' => 'Password lama tidak sesuai.']);
    }

    $this->put('/settings/password', [...$wrong, 'current_password' => CURRENT_PASSWORD])
        ->assertSessionHasErrors(['current_password' => 'Terlalu banyak percobaan. Coba lagi dalam 60 detik.']);
    expect(Hash::check(CURRENT_PASSWORD, $this->user->fresh()->password))->toBeTrue();

    // Setelah jeda berakhir bisa dicoba lagi
    $this->travel(PasswordUpdateRequest::DECAY_SECONDS + 1)->seconds();
    $this->put('/settings/password', [...$wrong, 'current_password' => CURRENT_PASSWORD])->assertSessionHasNoErrors();
});

test('a weak new password does not count as a wrong current password', function () {
    $this->actingAs($this->user);

    foreach (range(1, PasswordUpdateRequest::MAX_ATTEMPTS + 1) as $attempt) {
        $this->put('/settings/password', ['current_password' => CURRENT_PASSWORD, 'password' => 'lemah', 'password_confirmation' => 'lemah'])
            ->assertSessionHasErrors('password')
            ->assertSessionDoesntHaveErrors('current_password');
    }
});

test('a user without any permission sees only their own activity, newest first', function () {
    $other = User::factory()->create();
    $log = fn (User $actor, string $description, string $at) => tap(new ActivityLog([
        'actor_type' => ActivityLog::ACTOR_USER,
        'actor_id' => $actor->id,
        'actor_name' => $actor->name,
        'action' => 'update',
        'module' => 'vehicle',
        'description' => $description,
    ]), function (ActivityLog $entry) use ($at) {
        $entry->created_at = $at;
        $entry->save();
    });
    $log($this->user, 'aktivitas lama', '2026-12-01 08:00:00');
    $log($this->user, 'aktivitas baru', '2026-12-02 08:00:00');
    $log($other, 'aktivitas user lain', '2026-12-03 08:00:00');

    $this->actingAs($this->user)
        ->getJson('/settings/profile/activity-logs')
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.description', 'aktivitas baru')
        ->assertJsonPath('data.1.description', 'aktivitas lama');
});

test('guests cannot read activity logs from the profile', function () {
    $this->getJson('/settings/profile/activity-logs')->assertUnauthorized();
});
