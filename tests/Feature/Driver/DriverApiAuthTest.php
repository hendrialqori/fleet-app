<?php

use App\Http\Requests\Driver\DriverLoginRequest;
use App\Models\Driver;
use App\Support\DriverToken;
use Firebase\JWT\JWT;

test('an active driver can log in with username and password and receives a JWT', function () {
    $driver = Driver::factory()->create(['username' => 'angga', 'fullname' => 'ANGGA', 'password' => 'rahasia123']);

    $response = $this->postJson('/api/driver/login', ['username' => 'angga', 'password' => 'rahasia123'])
        ->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('expires_in', config('jwt.ttl') * 60)
        ->assertJsonPath('driver', ['id' => $driver->id, 'username' => 'angga', 'fullname' => 'ANGGA', 'position' => 'driver', 'photo_url' => null, 'permissions' => ['service-requests:create'], 'pending_approval_count' => null])
        ->assertJsonMissingPath('driver.password');

    expect(DriverToken::driverId($response->json('token')))->toBe($driver->id);
});

test('the username is matched case-insensitively', function () {
    Driver::factory()->create(['username' => 'angga', 'password' => 'rahasia123']);

    $this->postJson('/api/driver/login', ['username' => 'Angga', 'password' => 'rahasia123'])->assertOk();
});

test('logging in with a wrong password or unknown username fails', function (string $username, string $password) {
    Driver::factory()->create(['username' => 'angga', 'password' => 'rahasia123']);

    $this->postJson('/api/driver/login', ['username' => $username, 'password' => $password])
        ->assertUnprocessable()
        ->assertJsonPath('errors.username.0', 'Username atau password salah.')
        ->assertJsonMissingPath('token');
})->with([
    'wrong password' => ['angga', 'salah'],
    'password with different case' => ['angga', 'RAHASIA123'],
    'unknown username' => ['tidak-ada', 'rahasia123'],
]);

test('a driver that has not been activated cannot log in', function () {
    Driver::factory()->unverified()->create(['username' => 'angga', 'password' => 'rahasia123']);

    $this->postJson('/api/driver/login', ['username' => 'angga', 'password' => 'rahasia123'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.username.0', 'Akun belum diaktifkan. Hubungi admin fleet.');
});

test('username and password are required to log in', function () {
    $this->postJson('/api/driver/login', [])
        ->assertUnprocessable()
        ->assertJsonPath('errors.username.0', 'Username wajib diisi.')
        ->assertJsonPath('errors.password.0', 'Password wajib diisi.');
});

test('driver login is locked after too many failed attempts', function () {
    Driver::factory()->create(['username' => 'angga', 'password' => 'rahasia123']);

    foreach (range(1, DriverLoginRequest::MAX_ATTEMPTS) as $attempt) {
        $this->postJson('/api/driver/login', ['username' => 'angga', 'password' => 'salah']);
    }

    $this->postJson('/api/driver/login', ['username' => 'angga', 'password' => 'rahasia123'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.username.0', fn (string $message) => str_starts_with($message, 'Terlalu banyak percobaan login'));
});

test('the token gives access to the driver profile', function () {
    $driver = Driver::factory()->create(['fullname' => 'ANGGA']);
    $token = DriverToken::issue($driver)['token'];

    $this->withToken($token)
        ->getJson('/api/driver/me')
        ->assertOk()
        ->assertJsonPath('driver.id', $driver->id)
        ->assertJsonPath('driver.fullname', 'ANGGA')
        ->assertJsonPath('driver.permissions', ['service-requests:create']);
});

test('a supervisor driver also gets the permission to approve service requests', function () {
    $supervisor = Driver::factory()->supervisor()->create();

    $this->withToken(DriverToken::issue($supervisor)['token'])
        ->getJson('/api/driver/me')
        ->assertOk()
        ->assertJsonPath('driver.permissions', ['service-requests:create', 'service-requests:approve']);
});

test('protected driver endpoints reject requests without a valid token', function (?Closure $token) {
    $request = $token ? $this->withToken($token()) : $this;

    $request->getJson('/api/driver/me')->assertUnauthorized();
})->with([
    'no token' => [null],
    'malformed token' => [fn () => 'bukan-token'],
    'token signed with another key' => [fn () => JWT::encode(
        ['aud' => 'driver', 'sub' => (string) Driver::factory()->create()->id, 'exp' => time() + 60],
        'kunci-lain-yang-panjangnya-minimal-32-karakter',
        'HS256',
    )],
    'token for a deleted driver' => [function () {
        $driver = Driver::factory()->create();
        $token = DriverToken::issue($driver)['token'];
        $driver->delete();

        return $token;
    }],
]);

test('an expired token is rejected', function () {
    $driver = Driver::factory()->create();

    // Token dibuat seolah-olah lebih lama dari masa berlakunya
    $this->travel(-(config('jwt.ttl') + 1))->minutes();
    $token = DriverToken::issue($driver)['token'];
    $this->travelBack();

    $this->withToken($token)->getJson('/api/driver/me')->assertUnauthorized();
});

test('a deactivated driver is rejected even with an unexpired token', function () {
    $driver = Driver::factory()->create();
    $token = DriverToken::issue($driver)['token'];

    $driver->forceFill(['verified_at' => null])->save();

    $this->withToken($token)->getJson('/api/driver/me')->assertUnauthorized();
});

test('an admin session cannot access the driver API', function () {
    $this->actingAs(superAdmin())
        ->getJson('/api/driver/me')
        ->assertUnauthorized();
});

test('unauthenticated API requests get JSON even without an Accept header', function () {
    $this->get('/api/driver/me')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});
