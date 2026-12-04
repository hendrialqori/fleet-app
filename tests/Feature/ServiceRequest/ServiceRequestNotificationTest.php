<?php

use App\Models\Driver;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestPhoto;
use App\Models\Vehicle;
use App\Notifications\Channels\WebPushChannel;
use App\Notifications\Driver\ServiceRequestApprovedForDriver;
use App\Notifications\ServiceRequestApproved;
use App\Notifications\ServiceRequestCreated;
use App\Support\DriverToken;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 08:40:00'));

    $this->driver = Driver::factory()->create(['fullname' => 'AMIRUDIN']);
    $this->supervisor = Driver::factory()->supervisor()->create(['fullname' => 'HENDRA']);
    Vehicle::factory()->create(['plate_number' => 'KB 8082 CG']);
});

function submitServiceRequest(): void
{
    test()->postJson('/api/driver/service-requests', [
        'plate_number' => 'KB 8082 CG',
        'service_date' => '2026-12-01',
        'complaint' => 'Roda depan kiri bunyi saat belok.',
    ])->assertCreated();
}

test('a new service request notifies users who can read service requests', function () {
    Notification::fake();
    $reader = userWithPermissions(['service-requests:read']);
    $admin = superAdmin();
    $other = userWithPermissions(['driver-logs:read']);

    $this->withToken(DriverToken::issue($this->driver)['token']);
    submitServiceRequest();

    Notification::assertSentTo(
        [$reader, $admin],
        ServiceRequestCreated::class,
        fn (ServiceRequestCreated $notification, array $channels) => $channels === ['database', WebPushChannel::class],
    );
    Notification::assertNotSentTo($other, ServiceRequestCreated::class);
    // Supervisor driver mendapat notifikasi PWA sendiri (tests/Feature/DriverNotification)
    Notification::assertSentTimes(ServiceRequestCreated::class, 2);
});

test('the new request notification is queued and stored for the bell', function () {
    $reader = userWithPermissions(['service-requests:read']);

    $this->withToken(DriverToken::issue($this->driver)['token']);
    submitServiceRequest();

    expect(new ServiceRequestCreated(ServiceRequest::sole()))->toBeInstanceOf(ShouldQueue::class);

    expect($reader->notifications()->sole()->data)->toMatchArray([
        'type' => 'service_request_created',
        'title' => 'Pengajuan service baru',
        'description' => 'AMIRUDIN mengajukan service KB 8082 CG untuk tanggal 01/12/2026.',
        'url' => '/service-requests?tab=pending',
        'service_request_id' => ServiceRequest::sole()->id,
    ]);
});

test('approval by a supervisor driver notifies users who can read service requests', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create(['plate_number' => 'KB 8082 CG']);
    $reader = userWithPermissions(['service-requests:read']);
    $other = userWithPermissions(['driver-logs:read']);

    $this->withToken(DriverToken::issue($this->supervisor)['token'])
        ->postJson("/api/driver/service-requests/{$request->id}/approval")
        ->assertOk();

    expect($other->notifications()->count())->toBe(0)
        ->and($reader->notifications()->sole()->data)->toMatchArray([
            'type' => 'service_request_approved',
            'title' => 'Pengajuan service disetujui',
            'description' => 'HENDRA meng-approve pengajuan service KB 8082 CG dari AMIRUDIN.',
            'url' => '/service-requests?tab=approved',
            'service_request_id' => $request->id,
        ]);
});

test('approval from the admin app notifies only the submitting driver, not admins', function () {
    Notification::fake();
    $request = ServiceRequest::factory()->for($this->driver)->create();
    $reader = userWithPermissions(['service-requests:read']);

    $this->actingAs(superAdmin())->post("/service-requests/{$request->id}/approval")->assertSessionHasNoErrors();

    Notification::assertNotSentTo($reader, ServiceRequestApproved::class);
    Notification::assertSentTo($this->driver, ServiceRequestApprovedForDriver::class);
    Notification::assertCount(1);
});

test('editing, deleting, updating items and completing a request do not notify', function () {
    Notification::fake();
    userWithPermissions(['service-requests:read']);
    $pending = ServiceRequest::factory()->for($this->driver)->create();
    $toDelete = ServiceRequest::factory()->for($this->driver)->create();
    $approved = ServiceRequest::factory()->for($this->driver)->approved($this->supervisor)->create();
    ServiceRequestPhoto::factory()->proof()->for($approved)->create();

    $this->withToken(DriverToken::issue($this->driver)['token']);
    $this->putJson("/api/driver/service-requests/{$pending->id}", [
        'plate_number' => 'KB 8082 CG',
        'service_date' => '2026-12-01',
        'complaint' => 'Diubah.',
    ])->assertOk();
    $this->deleteJson("/api/driver/service-requests/{$toDelete->id}")->assertNoContent();
    $this->postJson("/api/driver/service-requests/{$approved->id}/completion", ['returned_at' => '2026-12-01 08:40'])->assertOk();

    Notification::assertNothingSent();
});
