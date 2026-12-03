<?php

use App\Models\Driver;
use App\Models\DriverPushSubscription;
use App\Support\DriverToken;
use App\Support\WebPush;

const DRIVER_PUSH_ENDPOINT = 'https://fcm.googleapis.com/fcm/send/driver-hp';
const DRIVER_PUSH_P256DH = 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4';
const DRIVER_PUSH_AUTH = 'BTBZMqHH6r4Tts7J_aSIgg';

function driverSubscriptionPayload(array $overrides = []): array
{
    return array_replace_recursive(['endpoint' => DRIVER_PUSH_ENDPOINT, 'keys' => ['p256dh' => DRIVER_PUSH_P256DH, 'auth' => DRIVER_PUSH_AUTH]], $overrides);
}

function tokenFor(Driver $driver)
{
    app('auth')->forgetGuards();

    return test()->withToken(DriverToken::issue($driver)['token']);
}

test('the app gets the VAPID public key, or null when web push is not configured', function () {
    $keys = WebPush::generateKeys();
    config(['webpush.enabled' => true, 'webpush.public_key' => $keys['publicKey'], 'webpush.private_key' => $keys['privateKey'], 'webpush.subject' => 'mailto:fleet@example.test']);
    $driver = Driver::factory()->create();

    tokenFor($driver)->getJson('/api/driver/push-subscriptions/public-key')->assertExactJson(['public_key' => $keys['publicKey']]);

    config(['webpush.public_key' => null]);
    tokenFor($driver)->getJson('/api/driver/push-subscriptions/public-key')->assertExactJson(['public_key' => null]);
});

test('a driver subscribes this phone, and the same phone moves to the driver who signs in next', function () {
    $first = Driver::factory()->create();
    $second = Driver::factory()->create();

    tokenFor($first)->postJson('/api/driver/push-subscriptions', driverSubscriptionPayload())->assertNoContent();

    $subscription = DriverPushSubscription::sole();
    expect($subscription->driver_id)->toBe($first->id)
        ->and($subscription->endpoint_hash)->toBe(hash('sha256', DRIVER_PUSH_ENDPOINT));

    tokenFor($second)->postJson('/api/driver/push-subscriptions', driverSubscriptionPayload())->assertNoContent();

    expect(DriverPushSubscription::sole()->driver_id)->toBe($second->id);
});

test('the driver subscription is validated like the admin one', function (array $payload, string $field) {
    tokenFor(Driver::factory()->create())
        ->postJson('/api/driver/push-subscriptions', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'missing endpoint' => [['keys' => ['p256dh' => DRIVER_PUSH_P256DH, 'auth' => DRIVER_PUSH_AUTH]], 'endpoint'],
    'unknown push host' => [driverSubscriptionPayload(['endpoint' => 'https://evil.test/push']), 'endpoint'],
    'malformed key' => [driverSubscriptionPayload(['keys' => ['p256dh' => 'abc']]), 'keys'],
]);

test('a driver can only unsubscribe their own phone', function () {
    $owner = Driver::factory()->create();
    tokenFor($owner)->postJson('/api/driver/push-subscriptions', driverSubscriptionPayload())->assertNoContent();

    tokenFor(Driver::factory()->create())->deleteJson('/api/driver/push-subscriptions', ['endpoint' => DRIVER_PUSH_ENDPOINT])->assertNoContent();
    expect(DriverPushSubscription::count())->toBe(1);

    tokenFor($owner)->deleteJson('/api/driver/push-subscriptions', ['endpoint' => DRIVER_PUSH_ENDPOINT])->assertNoContent();
    expect(DriverPushSubscription::count())->toBe(0);
});

test('a test push reports nothing sent when the driver has no subscription', function () {
    tokenFor(Driver::factory()->create())
        ->postJson('/api/driver/push-subscriptions/test')
        ->assertExactJson(['sent' => 0, 'failed' => 0, 'expired' => 0]);
});

test('driver subscriptions are removed with their driver', function () {
    $driver = Driver::factory()->create();
    tokenFor($driver)->postJson('/api/driver/push-subscriptions', driverSubscriptionPayload())->assertNoContent();

    $driver->delete();

    expect(DriverPushSubscription::count())->toBe(0);
});
