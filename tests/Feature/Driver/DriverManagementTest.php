<?php

use App\Models\Driver;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());
});

test('guests cannot open the driver page', function () {
    auth()->logout();

    $this->get('/drivers')->assertRedirect('/sign-in');
});

test('driver list shows drivers ordered by full name with their plain text passwords', function () {
    Driver::factory()->create(['fullname' => 'SUSILO', 'photo' => 'drivers/susilo.jpg']);
    Driver::factory()->unverified()->create(['fullname' => 'ANGGA HARI MUKTI', 'password' => 'rahasia-angga']);

    $this->get('/drivers')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('driver', false) // halaman berada di pages/driver/index.tsx
            ->has('drivers.data', 2)
            ->where('drivers.data.0.fullname', 'ANGGA HARI MUKTI')
            ->where('drivers.data.0.verified_at', null)
            ->where('drivers.data.0.photo_url', null)
            ->where('drivers.data.0.password', 'rahasia-angga')
            ->where('drivers.data.1.fullname', 'SUSILO')
            ->where('drivers.data.1.photo_url', fn (string $url) => str_ends_with($url, '/storage/drivers/susilo.jpg')));
});

test('a driver can be created with a plain text password and a photo, and starts inactive', function () {
    $this->post('/drivers', [
        'username' => 'angga',
        'fullname' => 'ANGGA HARI MUKTI',
        'password' => 'rahasia123',
        'photo' => fakePhoto('angga.jpg'),
    ])->assertSessionHasNoErrors()->assertRedirect('/drivers');

    $driver = Driver::firstWhere('username', 'angga');

    expect($driver->fullname)->toBe('ANGGA HARI MUKTI')
        ->and($driver->password)->toBe('rahasia123')
        ->and($driver->verified_at)->toBeNull();
    Storage::disk('public')->assertExists($driver->photo);
});

test('a driver can be created without a photo', function () {
    $this->post('/drivers', [
        'username' => 'angga',
        'fullname' => 'ANGGA HARI MUKTI',
        'password' => 'rahasia123',
    ])->assertSessionHasNoErrors();

    expect(Driver::firstWhere('username', 'angga')->photo)->toBeNull();
});

test('creating a driver validates the input', function (array $input, string $field) {
    Driver::factory()->create(['username' => 'dipakai']);

    $this->post('/drivers', [
        'username' => 'angga',
        'fullname' => 'ANGGA HARI MUKTI',
        'password' => 'rahasia123',
        ...$input,
    ])->assertSessionHasErrors($field);
})->with([
    'missing username' => [['username' => ''], 'username'],
    'username with spaces' => [['username' => 'angga hari'], 'username'],
    'username with capitals' => [['username' => 'Angga'], 'username'],
    'username already used' => [['username' => 'dipakai'], 'username'],
    'missing full name' => [['fullname' => ''], 'fullname'],
    'missing password' => [['password' => ''], 'password'],
    'short password' => [['password' => 'pendek'], 'password'],
    'photo is not an image' => [fn () => ['photo' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')], 'photo'],
    'photo too large' => [fn () => ['photo' => fakePhoto('besar.jpg', 3000)], 'photo'],
    'unknown position' => [['position' => 'manager'], 'position'],
    'empty position' => [['position' => ''], 'position'],
]);

test('a new driver is a regular driver unless a position is chosen', function () {
    $this->post('/drivers', ['username' => 'angga', 'fullname' => 'ANGGA', 'password' => 'rahasia123'])
        ->assertSessionHasNoErrors();
    $this->post('/drivers', ['username' => 'susilo', 'fullname' => 'SUSILO', 'position' => 'supervisor-driver', 'password' => 'rahasia123'])
        ->assertSessionHasNoErrors();

    expect(Driver::firstWhere('username', 'angga')->position)->toBe('driver')
        ->and(Driver::firstWhere('username', 'susilo')->position)->toBe('supervisor-driver');

    $this->get('/drivers')->assertInertia(fn (Assert $page) => $page
        ->where('drivers.data.0.position', 'driver')
        ->where('drivers.data.1.position', 'supervisor-driver'));
});

test('updating a driver can change their position', function () {
    $driver = Driver::factory()->create(['username' => 'angga']);

    $this->put("/drivers/{$driver->id}", ['username' => 'angga', 'fullname' => 'ANGGA', 'position' => 'supervisor-driver'])
        ->assertSessionHasNoErrors();

    expect($driver->refresh()->position)->toBe('supervisor-driver');
});

test('updating a driver without a password keeps the old password and photo', function () {
    $driver = Driver::factory()->create(['username' => 'angga', 'password' => 'lama12345', 'photo' => 'drivers/lama.jpg']);
    Storage::disk('public')->put('drivers/lama.jpg', 'foto');

    $this->put("/drivers/{$driver->id}", [
        'username' => 'angga.h',
        'fullname' => 'ANGGA H',
        'password' => '',
    ])->assertSessionHasNoErrors()->assertRedirect('/drivers');

    $driver->refresh();
    expect($driver->username)->toBe('angga.h')
        ->and($driver->fullname)->toBe('ANGGA H')
        ->and($driver->password)->toBe('lama12345')
        ->and($driver->photo)->toBe('drivers/lama.jpg');
    Storage::disk('public')->assertExists('drivers/lama.jpg');
});

test('updating a driver can keep its own username', function () {
    $driver = Driver::factory()->create(['username' => 'angga']);

    $this->put("/drivers/{$driver->id}", ['username' => 'angga', 'fullname' => 'ANGGA'])
        ->assertSessionHasNoErrors();
});

test('updating a driver with a new password replaces it', function () {
    $driver = Driver::factory()->create(['password' => 'lama12345']);

    $this->put("/drivers/{$driver->id}", [
        'username' => $driver->username,
        'fullname' => $driver->fullname,
        'password' => 'baru12345',
    ])->assertSessionHasNoErrors();

    expect($driver->fresh()->password)->toBe('baru12345');
});

test('uploading a new photo replaces and deletes the old file', function () {
    $driver = Driver::factory()->create(['photo' => 'drivers/lama.jpg']);
    Storage::disk('public')->put('drivers/lama.jpg', 'foto');

    $this->put("/drivers/{$driver->id}", [
        'username' => $driver->username,
        'fullname' => $driver->fullname,
        'photo' => fakePhoto('baru.jpg'),
    ])->assertSessionHasNoErrors();

    $driver->refresh();
    expect($driver->photo)->not->toBe('drivers/lama.jpg');
    Storage::disk('public')->assertExists($driver->photo);
    Storage::disk('public')->assertMissing('drivers/lama.jpg');
});

test('a driver photo can be removed', function () {
    $driver = Driver::factory()->create(['photo' => 'drivers/lama.jpg']);
    Storage::disk('public')->put('drivers/lama.jpg', 'foto');

    $this->put("/drivers/{$driver->id}", [
        'username' => $driver->username,
        'fullname' => $driver->fullname,
        'remove_photo' => true,
    ])->assertSessionHasNoErrors();

    expect($driver->fresh()->photo)->toBeNull();
    Storage::disk('public')->assertMissing('drivers/lama.jpg');
});

test('deleting a driver also deletes their photo', function () {
    $driver = Driver::factory()->create(['photo' => 'drivers/lama.jpg']);
    Storage::disk('public')->put('drivers/lama.jpg', 'foto');

    $this->delete("/drivers/{$driver->id}")->assertRedirect('/drivers');

    expect(Driver::find($driver->id))->toBeNull();
    Storage::disk('public')->assertMissing('drivers/lama.jpg');
});

test('an inactive driver can be activated', function () {
    $driver = Driver::factory()->unverified()->create();

    $this->post("/drivers/{$driver->id}/verification")->assertRedirect('/drivers');

    expect($driver->fresh()->isVerified())->toBeTrue();
});

test('activating an already active driver keeps the original verification date', function () {
    $driver = Driver::factory()->create(['verified_at' => '2026-11-01 08:00:00']);

    $this->post("/drivers/{$driver->id}/verification");

    expect($driver->fresh()->verified_at->toDateTimeString())->toBe('2026-11-01 08:00:00');
});

test('an active driver can be deactivated', function () {
    $driver = Driver::factory()->create();

    $this->delete("/drivers/{$driver->id}/verification")->assertRedirect('/drivers');

    expect($driver->fresh()->isVerified())->toBeFalse();
});
