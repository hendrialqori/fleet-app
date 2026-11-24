<?php

use App\Models\PushSubscription;
use App\Models\User;

const ENDPOINT = 'https://fcm.googleapis.com/fcm/send/abc';
const P256DH = 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4';
const AUTH = 'BTBZMqHH6r4Tts7J_aSIgg';

function subscriptionPayload(array $overrides = []): array
{
    return array_replace_recursive(['endpoint' => ENDPOINT, 'keys' => ['p256dh' => P256DH, 'auth' => AUTH]], $overrides);
}

test('guests cannot subscribe', function () {
    $this->postJson('/push-subscriptions', subscriptionPayload())->assertUnauthorized();
});

test('a signed-in user can subscribe this browser', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/push-subscriptions', subscriptionPayload())->assertNoContent();

    $subscription = PushSubscription::sole();
    expect($subscription->user_id)->toBe($user->id)
        ->and($subscription->endpoint)->toBe(ENDPOINT)
        ->and($subscription->endpoint_hash)->toBe(hash('sha256', ENDPOINT))
        ->and($subscription->p256dh)->toBe(P256DH)
        ->and($subscription->auth)->toBe(AUTH);
});

test('subscribing the same browser again updates the row and moves it to the signed-in user', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();

    $this->actingAs($first)->postJson('/push-subscriptions', subscriptionPayload())->assertNoContent();
    $this->actingAs($second)->postJson('/push-subscriptions', subscriptionPayload())->assertNoContent();

    expect(PushSubscription::sole()->user_id)->toBe($second->id);
});

test('the subscription is validated', function (array $payload, string $field) {
    $this->actingAs(User::factory()->create())
        ->postJson('/push-subscriptions', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(PushSubscription::count())->toBe(0);
})->with([
    'missing endpoint' => [['keys' => ['p256dh' => P256DH, 'auth' => AUTH]], 'endpoint'],
    'unknown push host' => [subscriptionPayload(['endpoint' => 'https://evil.test/push']), 'endpoint'],
    'plain http' => [subscriptionPayload(['endpoint' => 'http://fcm.googleapis.com/fcm/send/abc']), 'endpoint'],
    'missing keys' => [['endpoint' => ENDPOINT], 'keys.p256dh'],
    'malformed key' => [subscriptionPayload(['keys' => ['p256dh' => 'abc']]), 'keys'],
]);

test('a user can only unsubscribe their own browser', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->postJson('/push-subscriptions', subscriptionPayload())->assertNoContent();

    $this->actingAs(User::factory()->create())->deleteJson('/push-subscriptions', ['endpoint' => ENDPOINT])->assertNoContent();
    expect(PushSubscription::count())->toBe(1);

    $this->actingAs($owner)->deleteJson('/push-subscriptions', ['endpoint' => ENDPOINT])->assertNoContent();
    expect(PushSubscription::count())->toBe(0);
});

test('subscriptions are removed with their user', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->postJson('/push-subscriptions', subscriptionPayload())->assertNoContent();

    $user->delete();

    expect(PushSubscription::count())->toBe(0);
});
