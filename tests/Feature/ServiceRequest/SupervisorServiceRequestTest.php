<?php

use App\Models\Driver;
use App\Models\ServiceRequest;
use App\Models\Vehicle;
use App\Notifications\Driver\ServiceRequestSubmitted;
use App\Notifications\ServiceRequestCreated;
use App\Support\DriverToken;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/*
 * Pengajuan milik supervisor driver hanya diputuskan admin (service-requests:approve di admin app),
 * bukan oleh supervisor driver mana pun.
 */

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 08:40:00'));

    $this->driver = Driver::factory()->create();
    $this->supervisor = Driver::factory()->supervisor()->create(['fullname' => 'HENDRA']);
    $this->otherSupervisor = Driver::factory()->supervisor()->create(['fullname' => 'RUDI']);

    // Buat data (factory) sebelum memanggil ini: model ber-LogsActivity membaca guard yang sedang login
    $this->actAs = function (Driver $driver) {
        app('auth')->forgetGuards();

        return $this->withToken(DriverToken::issue($driver)['token']);
    };
});

test('another supervisor cannot approve or reject the request of a supervisor', function () {
    $request = ServiceRequest::factory()->for($this->supervisor)->create();
    ($this->actAs)($this->otherSupervisor);

    $this->postJson("/api/driver/service-requests/{$request->id}/approval")
        ->assertForbidden()
        ->assertJsonPath('message', 'Pengajuan supervisor driver hanya bisa di-approve admin.');
    $this->postJson("/api/driver/service-requests/{$request->id}/rejection", ['reason' => 'Tidak perlu.'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Pengajuan supervisor driver hanya bisa ditolak admin.');

    expect($request->fresh()->isPending())->toBeTrue();
});

test('a supervisor still cannot approve their own request', function () {
    $request = ServiceRequest::factory()->for($this->supervisor)->create();
    ($this->actAs)($this->supervisor);

    $this->postJson("/api/driver/service-requests/{$request->id}/approval")
        ->assertForbidden()
        ->assertJsonPath('message', 'Pengajuan sendiri tidak bisa di-approve sendiri.');
});

test('an admin with the approve permission can approve the request of a supervisor', function () {
    $request = ServiceRequest::factory()->for($this->supervisor)->create();

    $this->actingAs(userWithPermissions(['service-requests:read', 'service-requests:approve']))
        ->post("/service-requests/{$request->id}/approval")
        ->assertSessionHasNoErrors();

    expect($request->fresh()->status())->toBe('approved');
});

test('the approval lists and the pending count leave out requests of supervisors', function () {
    $pending = ServiceRequest::factory()->for($this->driver)->create();
    $decided = ServiceRequest::factory()->for($this->driver)->approved($this->otherSupervisor)->create();
    ServiceRequest::factory()->for($this->otherSupervisor)->create();
    ServiceRequest::factory()->for($this->otherSupervisor)->rejected()->create();
    ServiceRequest::factory()->for($this->supervisor)->create();

    ($this->actAs)($this->supervisor);

    $this->getJson('/api/driver/service-requests?scope=approval')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$pending->id]);
    $this->getJson('/api/driver/service-requests?scope=approval-history')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$decided->id]);
    $this->getJson('/api/driver/me')->assertJsonPath('driver.pending_approval_count', 1);
});

test('a request of a driver whose account was deleted can still be decided by a supervisor', function () {
    $request = ServiceRequest::factory()->create(['driver_id' => null]);
    ($this->actAs)($this->supervisor);

    $this->getJson('/api/driver/service-requests?scope=approval')->assertJsonPath('data.*.id', [$request->id]);
    $this->postJson("/api/driver/service-requests/{$request->id}/approval")->assertOk();
});

test('a request of a supervisor notifies admins but no supervisor drivers', function () {
    Notification::fake();
    $admin = userWithPermissions(['service-requests:read']);
    Vehicle::factory()->create(['plate_number' => 'KB 8082 CG']);
    ($this->actAs)($this->supervisor);

    $this->postJson('/api/driver/service-requests', [
        'plate_number' => 'KB 8082 CG',
        'service_date' => '2026-12-01',
        'complaint' => 'Rem bunyi.',
    ])->assertCreated();

    Notification::assertSentTo($admin, ServiceRequestCreated::class);
    Notification::assertNotSentTo([$this->supervisor, $this->otherSupervisor], ServiceRequestSubmitted::class);
});

test('a request of a regular driver notifies every active supervisor', function () {
    Notification::fake();
    Vehicle::factory()->create(['plate_number' => 'KB 8082 CG']);
    ($this->actAs)($this->driver);

    $this->postJson('/api/driver/service-requests', [
        'plate_number' => 'KB 8082 CG',
        'service_date' => '2026-12-01',
        'complaint' => 'Rem bunyi.',
    ])->assertCreated();

    Notification::assertSentTo([$this->supervisor, $this->otherSupervisor], ServiceRequestSubmitted::class);
});
