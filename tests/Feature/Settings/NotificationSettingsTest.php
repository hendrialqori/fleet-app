<?php

use App\Models\PushSubscription;
use App\Models\User;
use App\Support\WebPush;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Inertia\Testing\AssertableInertia as Assert;

function settingsDevice(User $user, string $id, string $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36'): PushSubscription
{
    $endpoint = "https://fcm.googleapis.com/fcm/send/{$id}";

    return PushSubscription::create([
        'user_id' => $user->id,
        'endpoint' => $endpoint,
        'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
        'p256dh' => 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4',
        'auth' => 'BTBZMqHH6r4Tts7J_aSIgg',
        'user_agent' => $userAgent,
    ]);
}

afterEach(fn () => WebPush::fakeHttp(null));

test('guests are redirected from the notification settings page', function () {
    $this->get('/settings/notifications')->assertRedirect('/sign-in');
});

test('every signed-in user can open notification settings and sees only their own devices', function () {
    $user = User::factory()->create();
    $device = settingsDevice($user, 'mine');
    settingsDevice(User::factory()->create(), 'other');

    $this->actingAs($user)->get('/settings/notifications')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/notifications', false)
            ->has('devices', 1)
            ->where('devices.0.id', $device->id)
            ->where('devices.0.label', 'Chrome di Windows')
            ->where('devices.0.endpoint', 'https://fcm.googleapis.com/fcm/send/mine'));
});

test('device labels are read from the user agent', function (string $userAgent, string $label) {
    expect((new PushSubscription(['user_agent' => $userAgent]))->deviceLabel())->toBe($label);
})->with([
    ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36 Edg/131.0', 'Edge di Windows'],
    ['Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36', 'Chrome di Android'],
    ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:133.0) Gecko/20100101 Firefox/133.0', 'Firefox di macOS'],
    ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1', 'Safari di iOS'],
    ['', 'Browser'],
]);

test('a user can remove their own device but not someone else\'s', function () {
    $user = User::factory()->create();
    $mine = settingsDevice($user, 'mine');
    $other = settingsDevice(User::factory()->create(), 'other');

    $this->actingAs($user)->delete("/push-subscriptions/{$other->id}")->assertNotFound();
    $this->actingAs($user)->delete("/push-subscriptions/{$mine->id}")->assertRedirect('/settings/notifications');

    expect(PushSubscription::pluck('id')->all())->toBe([$other->id]);
});

test('a test notification is sent to the user\'s devices and expired ones are removed', function () {
    $keys = WebPush::generateKeys();
    config([
        'webpush.public_key' => $keys['publicKey'],
        'webpush.private_key' => $keys['privateKey'],
        'webpush.subject' => 'mailto:fleet@example.test',
    ]);

    $user = User::factory()->create();
    $alive = settingsDevice($user, 'alive');
    settingsDevice($user, 'gone');
    WebPush::fakeHttp(HandlerStack::create(new MockHandler([new Response(201), new Response(410)])));

    $this->actingAs($user)->postJson('/push-subscriptions/test')
        ->assertOk()
        ->assertExactJson(['sent' => 1, 'failed' => 0, 'expired' => 1]);

    expect(PushSubscription::pluck('id')->all())->toBe([$alive->id]);
});

test('the test notification sends nothing without devices', function () {
    $this->actingAs(User::factory()->create())->postJson('/push-subscriptions/test')
        ->assertOk()
        ->assertExactJson(['sent' => 0, 'failed' => 0, 'expired' => 0]);
});
