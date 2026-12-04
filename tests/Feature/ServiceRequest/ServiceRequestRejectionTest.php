<?php

use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestPhoto;
use App\Notifications\Driver\ServiceRequestRejectedForDriver;
use App\Notifications\ServiceRequestRejected;
use App\Support\DriverToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->travelTo(Carbon::parse('2026-12-01 08:40:00'));

    $this->driver = Driver::factory()->create(['fullname' => 'AMIRUDIN']);
    $this->supervisor = Driver::factory()->supervisor()->create(['fullname' => 'HENDRA']);

    // Buat data (factory) sebelum memanggil ini: model ber-LogsActivity membaca guard yang sedang login
    $this->actAs = function (Driver $driver) {
        app('auth')->forgetGuards();

        return $this->withToken(DriverToken::issue($driver)['token']);
    };
});

test('a supervisor can reject a pending request of another driver with a reason', function () {
    Notification::fake();
    $admin = userWithPermissions(['service-requests:read']);
    $request = ServiceRequest::factory()->for($this->driver)->create(['plate_number' => 'KB 8082 CG']);
    ($this->actAs)($this->supervisor);

    $this->postJson("/api/driver/service-requests/{$request->id}/rejection", ['reason' => '  Mohon ajukan ke Bengkel Sinar Jaya (rekanan).  '])
        ->assertOk()
        ->assertJsonPath('service_request.status', 'rejected')
        ->assertJsonPath('service_request.rejection_reason', 'Mohon ajukan ke Bengkel Sinar Jaya (rekanan).')
        ->assertJsonPath('service_request.rejector_name', 'HENDRA')
        ->assertJsonPath('service_request.rejector_role', 'supervisor')
        ->assertJsonPath('service_request.rejected_at', fn (string $value) => str_starts_with($value, '2026-12-01T08:40'))
        ->assertJsonPath('service_request.approved_at', null);

    expect($request->fresh()->rejected_by_driver_id)->toBe($this->supervisor->id)
        ->and(ActivityLog::where('action', 'reject')->sole()->description)->toContain('HENDRA menolak pengajuan service kendaraan KB 8082 CG');

    Notification::assertSentTo($admin, ServiceRequestRejected::class);
    Notification::assertSentTo($this->driver, ServiceRequestRejectedForDriver::class, function ($notification) {
        return $notification->toArray($this->driver)['description']
            === 'Pengajuan service KB 8082 CG tanggal 01/12/2026 ditolak oleh HENDRA: Mohon ajukan ke Bengkel Sinar Jaya (rekanan).';
    });
});

test('rejecting requires a reason of at most 300 characters', function (string $reason) {
    $request = ServiceRequest::factory()->for($this->driver)->create();
    ($this->actAs)($this->supervisor);

    $this->postJson("/api/driver/service-requests/{$request->id}/rejection", ['reason' => $reason])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('reason');

    expect($request->fresh()->isPending())->toBeTrue();
})->with([
    'empty' => [''],
    'too long' => [str_repeat('a', 301)],
]);

test('rejecting is refused for regular drivers, own requests, and decided requests', function () {
    $own = ServiceRequest::factory()->for($this->supervisor)->create();
    $approved = ServiceRequest::factory()->for($this->driver)->approved($this->supervisor)->create();
    $rejected = ServiceRequest::factory()->for($this->driver)->rejected($this->supervisor)->create();
    $pending = ServiceRequest::factory()->create();

    ($this->actAs)($this->driver);
    $this->postJson("/api/driver/service-requests/{$pending->id}/rejection", ['reason' => 'x'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Hanya supervisor driver yang bisa menolak pengajuan.');

    ($this->actAs)($this->supervisor);
    $this->postJson("/api/driver/service-requests/{$own->id}/rejection", ['reason' => 'x'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Pengajuan sendiri tidak bisa ditolak sendiri.');
    $this->postJson("/api/driver/service-requests/{$approved->id}/rejection", ['reason' => 'x'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Pengajuan ini sudah di-approve oleh HENDRA.');
    $this->postJson("/api/driver/service-requests/{$rejected->id}/rejection", ['reason' => 'x'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Pengajuan ini sudah ditolak oleh HENDRA.');
});

test('a rejected request cannot be approved', function () {
    $request = ServiceRequest::factory()->for($this->driver)->rejected($this->supervisor)->create();
    ($this->actAs)(Driver::factory()->supervisor()->create());

    $this->postJson("/api/driver/service-requests/{$request->id}/approval")
        ->assertForbidden()
        ->assertJsonPath('message', 'Pengajuan ini sudah ditolak oleh HENDRA.');
});

test('a rejected request is locked for its owner except deleting', function () {
    $request = ServiceRequest::factory()->for($this->driver)->rejected($this->supervisor)->create();
    ($this->actAs)($this->driver);
    $locked = 'Pengajuan ini sudah ditolak dan tidak bisa diubah.';

    $this->putJson("/api/driver/service-requests/{$request->id}", [
        'plate_number' => $request->plate_number,
        'service_date' => '2026-12-01',
        'complaint' => 'Diubah.',
    ])->assertForbidden()->assertJsonPath('message', $locked);
    $this->post("/api/driver/service-requests/{$request->id}/photos", [
        'type' => 'documentation',
        'photo' => UploadedFile::fake()->image('a.jpg'),
    ], ['Accept' => 'application/json'])->assertForbidden()->assertJsonPath('message', $locked);
    $this->post("/api/driver/service-requests/{$request->id}/photos", [
        'type' => 'proof',
        'photo' => UploadedFile::fake()->image('a.jpg'),
    ], ['Accept' => 'application/json'])->assertForbidden()->assertJsonPath('message', $locked);
    $this->postJson("/api/driver/service-requests/{$request->id}/completion", ['returned_at' => '2026-12-01 08:00'])
        ->assertForbidden()
        ->assertJsonPath('message', $locked);

    $this->deleteJson("/api/driver/service-requests/{$request->id}")->assertNoContent();
    expect(ServiceRequest::count())->toBe(0);
});

test('the approval list leaves out rejected requests', function () {
    $pending = ServiceRequest::factory()->for($this->driver)->create();
    ServiceRequest::factory()->for($this->driver)->rejected($this->supervisor)->create();
    ($this->actAs)($this->supervisor);

    $this->getJson('/api/driver/service-requests?scope=approval')
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $pending->id);
});

test('the approval history lists decided requests of other drivers, latest decision first', function () {
    $admin = superAdmin();
    $otherSupervisor = Driver::factory()->supervisor()->create();

    $completed = ServiceRequest::factory()->for($this->driver)->completed()->create(['approved_at' => '2026-11-12 08:05:00']);
    $rejected = ServiceRequest::factory()->for($this->driver)->rejected($otherSupervisor)->create(['rejected_at' => '2026-11-30 10:00:00']);
    $approvedByAdmin = ServiceRequest::factory()->for($this->driver)->create();
    $approvedByAdmin->approve($admin);
    $approvedByAdmin->forceFill(['approved_at' => '2026-11-24 09:12:00'])->save();
    // Tidak masuk: masih menunggu, dan pengajuan supervisor itu sendiri
    ServiceRequest::factory()->for($this->driver)->create();
    ServiceRequest::factory()->for($this->supervisor)->approved($otherSupervisor)->create();

    ($this->actAs)($this->supervisor);

    $this->getJson('/api/driver/service-requests?scope=approval-history')
        ->assertOk()
        ->assertJsonPath('total', 3)
        ->assertJsonPath('data.*.id', [$rejected->id, $approvedByAdmin->id, $completed->id])
        ->assertJsonPath('data.*.status', ['rejected', 'approved', 'completed'])
        ->assertJsonPath('data.1.approver_role', 'admin');
});

test('regular drivers cannot open the approval history', function () {
    ($this->actAs)($this->driver);

    $this->getJson('/api/driver/service-requests?scope=approval-history')
        ->assertForbidden()
        ->assertJsonPath('message', 'Hanya supervisor driver yang bisa melihat daftar approval.');
});

test('me carries the pending approval count for supervisors only', function () {
    ServiceRequest::factory()->count(2)->for($this->driver)->create();
    ServiceRequest::factory()->for($this->driver)->approved($this->supervisor)->create();
    ServiceRequest::factory()->for($this->driver)->rejected($this->supervisor)->create();
    // Pengajuannya sendiri tidak dihitung
    ServiceRequest::factory()->for($this->supervisor)->create();

    ($this->actAs)($this->supervisor);
    $this->getJson('/api/driver/me')->assertOk()->assertJsonPath('driver.pending_approval_count', 2);

    ($this->actAs)($this->driver);
    $this->getJson('/api/driver/me')->assertOk()->assertJsonPath('driver.pending_approval_count', null);
});

test('an admin can reject a pending request with a reason', function () {
    Notification::fake();
    $request = ServiceRequest::factory()->for($this->driver)->create();
    $admin = userWithPermissions(['service-requests:read', 'service-requests:approve']);
    $admin->update(['name' => 'Admin Fleet']);

    $this->actingAs($admin)
        ->from('/service-requests?tab=pending')
        ->post("/service-requests/{$request->id}/rejection", ['reason' => 'Bukan bengkel rekanan.'])
        ->assertRedirect('/service-requests?tab=pending');

    $request->refresh();
    expect($request->status())->toBe('rejected')
        ->and($request->rejection_reason)->toBe('Bukan bengkel rekanan.')
        ->and($request->rejector_name)->toBe('Admin Fleet')
        ->and($request->rejector_role)->toBe('admin')
        ->and($request->rejected_by_user_id)->toBe($admin->id);

    // Admin yang menolak sudah tahu; hanya pengaju yang diberi tahu
    Notification::assertSentTo($this->driver, ServiceRequestRejectedForDriver::class);
    Notification::assertNotSentTo($admin, ServiceRequestRejected::class);
});

test('an admin rejection validates the reason and refuses decided requests', function () {
    $pending = ServiceRequest::factory()->for($this->driver)->create();
    $approved = ServiceRequest::factory()->for($this->driver)->approved($this->supervisor)->create();
    $this->actingAs(superAdmin());

    $this->post("/service-requests/{$pending->id}/rejection", ['reason' => ''])->assertSessionHasErrors('reason');
    $this->post("/service-requests/{$approved->id}/rejection", ['reason' => 'Terlambat.'])
        ->assertSessionHasErrors(['service_request' => 'Pengajuan ini sudah di-approve oleh HENDRA.']);

    expect($pending->fresh()->isPending())->toBeTrue()
        ->and($approved->fresh()->isRejected())->toBeFalse();
});

test('an admin cannot approve a rejected request', function () {
    $request = ServiceRequest::factory()->for($this->driver)->rejected($this->supervisor)->create();

    $this->actingAs(superAdmin())
        ->post("/service-requests/{$request->id}/approval")
        ->assertSessionHasErrors(['service_request' => 'Pengajuan ini sudah ditolak oleh HENDRA.']);
});

test('the admin list has a rejected tab with the rejection details', function () {
    ServiceRequest::factory()->for($this->driver)->create();
    $rejected = ServiceRequest::factory()->for($this->driver)->rejected($this->supervisor, 'Ajukan ke bengkel rekanan.')->create();

    $this->actingAs(superAdmin())
        ->get('/service-requests?tab=rejected')
        ->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 1)
            ->where('requests.data.0.id', $rejected->id)
            ->where('requests.data.0.status', 'rejected')
            ->where('requests.data.0.rejection_reason', 'Ajukan ke bengkel rekanan.')
            ->where('requests.data.0.rejector_name', 'HENDRA')
            ->where('counts.rejected', 1)
            ->where('counts.pending', 1));
});

test('a super admin rejection is written to the activity log', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create();

    $this->actingAs(superAdmin())->post("/service-requests/{$request->id}/rejection", ['reason' => 'Ditolak.']);

    expect(ActivityLog::where('action', 'reject')->count())->toBe(1);
});

test('documentation photos stay with a rejected request until it is deleted', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create();
    ServiceRequestPhoto::factory()->for($request)->create();
    $request->reject($this->supervisor, 'Ditolak.');
    ($this->actAs)($this->driver);

    $this->getJson("/api/driver/service-requests/{$request->id}")
        ->assertOk()
        ->assertJsonCount(1, 'service_request.photos.documentation');
});
