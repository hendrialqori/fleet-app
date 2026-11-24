<?php

use App\Models\Driver;
use App\Models\DriverLog;
use App\Models\PushSubscription;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\Channels\WebPushChannel;
use App\Notifications\DriverLogCreated;
use App\Support\DriverToken;
use App\Support\WebPush;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * Langganan push milik user; kunci browser dari test vector RFC 8291.
 */
function pushSubscriptionFor(User $user, string $id): PushSubscription
{
    $endpoint = "https://fcm.googleapis.com/fcm/send/{$id}";

    return PushSubscription::create([
        'user_id' => $user->id,
        'endpoint' => $endpoint,
        'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
        'p256dh' => 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4',
        'auth' => 'BTBZMqHH6r4Tts7J_aSIgg',
    ]);
}

/**
 * Ganti HTTP ke layanan push dengan balasan berurutan; kembalikan daftar permintaan yang terkirim.
 *
 * @param  list<int>  $statuses
 */
function fakePushResponses(array $statuses): ArrayObject
{
    $sent = new ArrayObject;
    $handler = HandlerStack::create(new MockHandler(array_map(fn (int $status) => new Response($status), $statuses)));
    $handler->push(Middleware::history($sent));
    WebPush::fakeHttp($handler);

    return $sent;
}

beforeEach(function () {
    Storage::fake('public');
    $this->travelTo(Carbon::parse('2026-11-20 08:00:00'));

    $keys = WebPush::generateKeys();
    config([
        'webpush.enabled' => true,
        'webpush.public_key' => $keys['publicKey'],
        'webpush.private_key' => $keys['privateKey'],
        'webpush.subject' => 'mailto:fleet@example.test',
    ]);

    $this->driver = Driver::factory()->create(['fullname' => 'ANGGA']);
    Vehicle::factory()->create(['plate_number' => 'KB 8546 YL']);
    $this->withToken(DriverToken::issue($this->driver)['token']);
});

afterEach(fn () => WebPush::fakeHttp(null));

test('only the first upload of the day notifies users who can read driver logs', function () {
    Notification::fake();
    $reader = userWithPermissions(['driver-logs:read']);
    $admin = superAdmin();
    $other = userWithPermissions(['vehicles:read']);

    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL', 'odometer_start' => fakePhoto('odo.jpg')])->assertCreated();
    // Upload berikutnya di hari yang sama hanya memperbarui log, tidak mengirim lagi
    $this->post('/api/driver/activity-logs/today', ['odometer_end' => fakePhoto('odo-akhir.jpg')])->assertOk();

    Notification::assertSentTo([$reader, $admin], DriverLogCreated::class, fn (DriverLogCreated $notification, array $channels) => $channels === ['database', WebPushChannel::class]);
    Notification::assertNotSentTo($other, DriverLogCreated::class);
    Notification::assertCount(2);
});

test('the notification is queued and stored for the bell', function () {
    $reader = userWithPermissions(['driver-logs:read']);

    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL', 'odometer_start' => fakePhoto('odo.jpg')])->assertCreated();

    expect(new DriverLogCreated(DriverLog::sole()))->toBeInstanceOf(ShouldQueue::class);

    $stored = $reader->notifications()->sole();
    expect($stored->read_at)->toBeNull()
        ->and($stored->data)->toMatchArray([
            'type' => 'driver_log_created',
            'title' => 'Log driver baru',
            'description' => 'ANGGA mengisi log hari ini (KB 8546 YL).',
            'url' => '/driver-logs',
            'driver_log_id' => DriverLog::sole()->id,
        ]);
});

test('the browser push reaches only active users who can read driver logs', function () {
    $reader = userWithPermissions(['driver-logs:read']);
    $admin = superAdmin();
    $other = userWithPermissions(['vehicles:read']);
    $inactive = User::factory()->unverified()->create();
    $inactive->roles()->attach($reader->roles()->first());

    pushSubscriptionFor($reader, 'reader');
    pushSubscriptionFor($admin, 'admin');
    pushSubscriptionFor($other, 'other');
    pushSubscriptionFor($inactive, 'inactive');

    $sent = fakePushResponses([201, 201]);

    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL', 'odometer_start' => fakePhoto('odo.jpg')])->assertCreated();

    $urls = collect($sent)->map(fn (array $entry) => (string) $entry['request']->getUri())->sort()->values()->all();
    expect($urls)->toBe([
        'https://fcm.googleapis.com/fcm/send/admin',
        'https://fcm.googleapis.com/fcm/send/reader',
    ]);
});

test('expired subscriptions are deleted after sending', function () {
    $reader = userWithPermissions(['driver-logs:read']);
    $alive = pushSubscriptionFor($reader, 'alive');
    $gone = pushSubscriptionFor($reader, 'gone');

    // Urutan kirim mengikuti id langganan
    fakePushResponses([201, 410]);

    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL', 'odometer_start' => fakePhoto('odo.jpg')])->assertCreated();

    expect(PushSubscription::pluck('id')->all())->toBe([$alive->id])
        ->and(PushSubscription::find($gone->id))->toBeNull();
});

test('nothing is sent when web push is not configured', function () {
    config(['webpush.public_key' => null]);
    pushSubscriptionFor(superAdmin(), 'admin');
    $sent = fakePushResponses([201]);

    $this->post('/api/driver/activity-logs/today', ['plate_number' => 'KB 8546 YL', 'odometer_start' => fakePhoto('odo.jpg')])->assertCreated();

    expect($sent)->toHaveCount(0);
});
