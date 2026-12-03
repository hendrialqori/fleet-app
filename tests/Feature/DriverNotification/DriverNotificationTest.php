<?php

use App\Models\Driver;
use App\Models\DriverPushSubscription;
use App\Models\ServiceRequest;
use App\Models\Vehicle;
use App\Notifications\Channels\WebPushChannel;
use App\Notifications\Driver\ServiceRequestApprovedForDriver;
use App\Notifications\Driver\ServiceRequestSubmitted;
use App\Support\DriverToken;
use App\Support\WebPush;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 08:40:00'));

    $this->driver = Driver::factory()->create(['fullname' => 'AMIRUDIN']);
    $this->supervisor = Driver::factory()->supervisor()->create(['fullname' => 'HENDRA']);
    Vehicle::factory()->create(['plate_number' => 'KB 8082 CG']);
});

afterEach(fn () => WebPush::fakeHttp(null));

/**
 * Masuk sebagai driver lewat token; guard di-reset karena menyimpan driver dari request sebelumnya.
 */
function asDriver(Driver $driver)
{
    app('auth')->forgetGuards();

    return test()->withToken(DriverToken::issue($driver)['token']);
}

/**
 * Langganan push HP driver; kunci dari test vector RFC 8291.
 */
function driverPushSubscription(Driver $driver, string $id): DriverPushSubscription
{
    $endpoint = "https://fcm.googleapis.com/fcm/send/driver-{$id}";

    return DriverPushSubscription::create([
        'driver_id' => $driver->id,
        'endpoint' => $endpoint,
        'endpoint_hash' => DriverPushSubscription::hashEndpoint($endpoint),
        'p256dh' => 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4',
        'auth' => 'BTBZMqHH6r4Tts7J_aSIgg',
    ]);
}

/**
 * @param  list<int>  $statuses
 */
function fakeDriverPushResponses(array $statuses): ArrayObject
{
    $keys = WebPush::generateKeys();
    config([
        'webpush.enabled' => true,
        'webpush.public_key' => $keys['publicKey'],
        'webpush.private_key' => $keys['privateKey'],
        'webpush.subject' => 'mailto:fleet@example.test',
    ]);

    $sent = new ArrayObject;
    $handler = HandlerStack::create(new MockHandler(array_map(fn (int $status) => new Response($status), $statuses)));
    $handler->push(Middleware::history($sent));
    WebPush::fakeHttp($handler);

    return $sent;
}

function submitRequestAsDriver(): void
{
    test()->postJson('/api/driver/service-requests', [
        'plate_number' => 'KB 8082 CG',
        'service_date' => '2026-12-01',
        'complaint' => 'AC tidak dingin.',
    ])->assertCreated();
}

test('a new request notifies active supervisor drivers except the submitter, in the app and by push', function () {
    Notification::fake();
    $inactive = Driver::factory()->supervisor()->unverified()->create();
    $otherDriver = Driver::factory()->create();

    asDriver($this->driver);
    submitRequestAsDriver();

    Notification::assertSentTo($this->supervisor, ServiceRequestSubmitted::class,
        fn (ServiceRequestSubmitted $notification, array $channels) => $channels === ['database', WebPushChannel::class]);
    Notification::assertNotSentTo([$this->driver, $inactive, $otherDriver], ServiceRequestSubmitted::class);
});

test('a supervisor submitting their own request is not notified about it', function () {
    Notification::fake();

    asDriver($this->supervisor);
    submitRequestAsDriver();

    Notification::assertNotSentTo($this->supervisor, ServiceRequestSubmitted::class);
});

test('the submitter is notified when a supervisor approves in the app', function () {
    Notification::fake();
    $request = ServiceRequest::factory()->for($this->driver)->create();

    asDriver($this->supervisor)->postJson("/api/driver/service-requests/{$request->id}/approval")->assertOk();

    Notification::assertSentTo($this->driver, ServiceRequestApprovedForDriver::class);
});

test('the submitter is notified when an admin approves in the admin app', function () {
    Notification::fake();
    $request = ServiceRequest::factory()->for($this->driver)->create();

    $this->actingAs(superAdmin())->post("/service-requests/{$request->id}/approval")->assertRedirect();

    Notification::assertSentTo($this->driver, ServiceRequestApprovedForDriver::class);
});

test('the stored notification and the push payload tell the app which request to open', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create(['plate_number' => 'KB 8082 CG', 'service_date' => '2026-11-24']);
    $request->approve($this->supervisor);
    $notification = new ServiceRequestApprovedForDriver($request);

    expect($notification->toArray($this->driver))->toBe([
        'type' => 'service_request_approved',
        'title' => 'Pengajuan service disetujui',
        'description' => 'Pengajuan service KB 8082 CG tanggal 24/11/2026 di-approve oleh HENDRA.',
        'service_request_id' => $request->id,
    ])->and($notification->toWebPush($this->driver)['payload'])->toMatchArray([
        'title' => 'Pengajuan service disetujui',
        'type' => 'service_request_approved',
        'service_request_id' => $request->id,
        'tag' => "service_request_approved-{$request->id}",
    ]);
});

test('the push reaches every phone of the driver and expired subscriptions are removed', function () {
    $alive = driverPushSubscription($this->supervisor, 'alive');
    $gone = driverPushSubscription($this->supervisor, 'gone');
    $sent = fakeDriverPushResponses([201, 410]);

    $this->supervisor->notifyNow(new ServiceRequestSubmitted(ServiceRequest::factory()->for($this->driver)->create()));

    expect($sent)->toHaveCount(2)
        ->and(DriverPushSubscription::pluck('id')->all())->toBe([$alive->id])
        ->and(DriverPushSubscription::find($gone->id))->toBeNull()
        ->and($this->supervisor->notifications()->count())->toBe(1);
});

test('a driver lists their own notifications, newest first, with the unread count', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create();
    $this->driver->notifyNow(new ServiceRequestApprovedForDriver($request), ['database']);
    $this->travel(1)->minutes();
    $this->driver->notifyNow(new ServiceRequestSubmitted($request), ['database']);
    $this->supervisor->notifyNow(new ServiceRequestSubmitted($request), ['database']);

    asDriver($this->driver)->getJson('/api/driver/notifications')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.type', 'service_request_submitted')
        ->assertJsonPath('data.0.service_request_id', $request->id)
        ->assertJsonPath('data.0.read', false)
        ->assertJsonPath('data.1.type', 'service_request_approved')
        ->assertJsonPath('total', 2)
        ->assertJsonPath('unread_count', 2);

    asDriver($this->driver)->getJson('/api/driver/notifications/unread-count')->assertExactJson(['unread_count' => 2]);
});

test('a driver marks one or all of their notifications as read, but not another driver\'s', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create();
    $this->driver->notifyNow(new ServiceRequestApprovedForDriver($request), ['database']);
    $this->driver->notifyNow(new ServiceRequestSubmitted($request), ['database']);
    $this->supervisor->notifyNow(new ServiceRequestSubmitted($request), ['database']);
    $first = $this->driver->notifications()->first();
    $others = $this->supervisor->notifications()->first();

    asDriver($this->driver)->postJson("/api/driver/notifications/{$first->id}/read")->assertNoContent();
    expect($this->driver->unreadNotifications()->count())->toBe(1);

    asDriver($this->driver)->postJson("/api/driver/notifications/{$others->id}/read")->assertNotFound();

    asDriver($this->driver)->postJson('/api/driver/notifications/read-all')->assertNoContent();
    expect($this->driver->unreadNotifications()->count())->toBe(0)
        ->and($this->supervisor->unreadNotifications()->count())->toBe(1);
});

test('notification endpoints require a driver token', function () {
    $this->getJson('/api/driver/notifications')->assertUnauthorized();
    $this->postJson('/api/driver/push-subscriptions', [])->assertUnauthorized();
});

test('notifications are removed with their driver', function () {
    $this->driver->notifyNow(new ServiceRequestApprovedForDriver(ServiceRequest::factory()->for($this->driver)->create()), ['database']);

    $this->driver->delete();

    expect(DatabaseNotification::count())->toBe(0);
});
