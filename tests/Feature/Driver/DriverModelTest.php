<?php

use App\Models\Driver;
use Illuminate\Database\UniqueConstraintViolationException;

test('a driver password is stored as plain text and hidden from serialization', function () {
    $driver = Driver::create([
        'username' => 'angga',
        'fullname' => 'ANGGA HARI MUKTI',
        'password' => 'rahasia123',
    ]);

    expect($driver->fresh()->password)->toBe('rahasia123')
        ->and($driver->toArray())->not->toHaveKey('password');
});

test('a new driver is not verified until verified_at is set', function () {
    $driver = Driver::create([
        'username' => 'angga',
        'fullname' => 'ANGGA HARI MUKTI',
        'password' => 'rahasia123',
    ]);

    expect($driver->fresh()->isVerified())->toBeFalse()
        ->and($driver->photo)->toBeNull();

    $driver->forceFill(['verified_at' => now()])->save();

    expect($driver->fresh()->isVerified())->toBeTrue();
});

test('verified_at cannot be mass assigned', function () {
    $driver = Driver::create([
        'username' => 'angga',
        'fullname' => 'ANGGA HARI MUKTI',
        'password' => 'rahasia123',
        'verified_at' => now(),
    ]);

    expect($driver->fresh()->verified_at)->toBeNull();
});

test('usernames must be unique', function () {
    Driver::factory()->create(['username' => 'angga']);

    Driver::factory()->create(['username' => 'angga']);
})->throws(UniqueConstraintViolationException::class);
