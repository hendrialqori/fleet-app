<?php

use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\ServiceRequest;
use App\Models\Vehicle;
use App\Support\DriverToken;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 08:40:00'));

    $this->driver = Driver::factory()->create(['fullname' => 'AMIRUDIN']);
    $this->supervisor = Driver::factory()->supervisor()->create(['fullname' => 'HENDRA']);
    $this->vehicle = Vehicle::factory()->create(['plate_number' => 'KB 8082 CG', 'brand_model' => 'Mitsubishi FE 71 N 4X2 MT']);

    // Ganti driver yang login; guard di-reset karena menyimpan user dari request sebelumnya dalam satu test.
    // Buat data (factory) sebelum memanggil ini: model ber-LogsActivity membaca guard dan menyimpan user lama lagi.
    $this->actAs = function (Driver $driver) {
        app('auth')->forgetGuards();

        return $this->withToken(DriverToken::issue($driver)['token']);
    };
    ($this->actAs)($this->driver);
});

function serviceRequestPayload(array $overrides = []): array
{
    return [
        'plate_number' => 'kb8082cg',
        'service_date' => '2026-12-01',
        'departure_time' => '09:30',
        'workshop_name' => 'Bengkel Maju Motor',
        'complaint' => 'Roda depan kiri bunyi saat belok, setir terasa berat.',
        'service_types' => ['perbaikan-kaki-kaki', 'ganti-oli'],
        ...$overrides,
    ];
}

test('service request endpoints require a driver token', function () {
    $this->withToken('bukan-token')->getJson('/api/driver/service-requests')->assertUnauthorized();
    $this->withToken('bukan-token')->postJson('/api/driver/service-requests', [])->assertUnauthorized();
});

test('the service type options are listed in order', function () {
    $this->getJson('/api/driver/service-types')
        ->assertOk()
        ->assertJsonCount(count(ServiceRequest::SERVICE_TYPES))
        ->assertJsonPath('0', ['value' => 'service-berkala', 'label' => 'Service Berkala']);
});

test('a driver can submit a service request', function () {
    $this->postJson('/api/driver/service-requests', serviceRequestPayload())
        ->assertCreated()
        ->assertJsonPath('service_request.status', 'pending')
        ->assertJsonPath('service_request.plate_number', 'KB 8082 CG')
        ->assertJsonPath('service_request.vehicle.brand_model', 'Mitsubishi FE 71 N 4X2 MT')
        ->assertJsonPath('service_request.driver.fullname', 'AMIRUDIN')
        ->assertJsonPath('service_request.service_date', '2026-12-01')
        ->assertJsonPath('service_request.departed_at', fn (string $value) => str_starts_with($value, '2026-12-01T09:30'))
        ->assertJsonPath('service_request.returned_at', null)
        // Urutan jenis service mengikuti daftar pilihan, bukan urutan centang
        ->assertJsonPath('service_request.service_types', [
            ['value' => 'ganti-oli', 'label' => 'Ganti Oli'],
            ['value' => 'perbaikan-kaki-kaki', 'label' => 'Perbaikan Kaki-kaki'],
        ])
        ->assertJsonPath('service_request.additional_items', [])
        // Hak akses ada di /me (driver.permissions), tidak di respons pengajuan
        ->assertJsonMissingPath('service_request.can');

    $request = ServiceRequest::sole();
    expect($request->driver_id)->toBe($this->driver->id)
        ->and($request->vehicle_id)->toBe($this->vehicle->id)
        ->and($request->service_types)->toBe(['ganti-oli', 'perbaikan-kaki-kaki'])
        ->and(ActivityLog::sole()->description)->toContain('AMIRUDIN menambahkan data pengajuan service kendaraan KB 8082 CG');
});

test('optional fields can be left empty', function () {
    $this->postJson('/api/driver/service-requests', serviceRequestPayload([
        'departure_time' => null,
        'workshop_name' => '',
        'service_types' => [],
    ]))->assertCreated();

    $request = ServiceRequest::sole();
    expect($request->departed_at)->toBeNull()
        ->and($request->workshop_name)->toBeNull()
        ->and($request->service_types)->toBeNull();
});

test('submitting a service request validates the input', function (array $input, string $field) {
    $this->postJson('/api/driver/service-requests', serviceRequestPayload($input))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'missing plate number' => [['plate_number' => ''], 'plate_number'],
    'unknown vehicle' => [['plate_number' => 'KB 9999 ZZ'], 'plate_number'],
    'missing date' => [['service_date' => ''], 'service_date'],
    'invalid date' => [['service_date' => '01/12/2026'], 'service_date'],
    'invalid departure time' => [['departure_time' => '9.30'], 'departure_time'],
    'missing complaint' => [['complaint' => ''], 'complaint'],
    'unknown service type' => [['service_types' => ['cuci-mobil']], 'service_types.0'],
    'duplicate service type' => [['service_types' => ['ganti-oli', 'ganti-oli']], 'service_types.0'],
]);

test('my list shows only my own requests, newest service date first', function () {
    $old = ServiceRequest::factory()->for($this->driver)->create(['service_date' => '2026-11-12']);
    $new = ServiceRequest::factory()->for($this->driver)->create(['service_date' => '2026-11-24']);
    ServiceRequest::factory()->create();

    $this->getJson('/api/driver/service-requests')
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.id', $new->id)
        ->assertJsonPath('data.1.id', $old->id);
});

test('a supervisor sees pending requests of other drivers in the approval list', function () {
    $pending = ServiceRequest::factory()->for($this->driver)->create();
    ServiceRequest::factory()->for($this->driver)->approved()->create();
    ServiceRequest::factory()->for($this->supervisor)->create();

    ($this->actAs)($this->supervisor);

    $this->getJson('/api/driver/service-requests?scope=approval')
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $pending->id);
});

test('a regular driver cannot open the approval list', function () {
    $this->getJson('/api/driver/service-requests?scope=approval')->assertForbidden();
});

test('a driver can only see the detail of their own request, a supervisor any request', function () {
    $mine = ServiceRequest::factory()->for($this->driver)->create();
    $other = ServiceRequest::factory()->create();

    $this->getJson("/api/driver/service-requests/{$mine->id}")->assertOk()->assertJsonPath('service_request.id', $mine->id);
    $this->getJson("/api/driver/service-requests/{$other->id}")->assertNotFound();

    ($this->actAs)($this->supervisor);
    $this->getJson("/api/driver/service-requests/{$other->id}")->assertOk();
});

test('the owner can edit a pending request', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create();

    $this->putJson("/api/driver/service-requests/{$request->id}", serviceRequestPayload([
        'complaint' => 'AC tidak dingin.',
        'departure_time' => null,
        'service_types' => ['service-ac'],
    ]))->assertOk()->assertJsonPath('service_request.complaint', 'AC tidak dingin.');

    $request->refresh();
    expect($request->departed_at)->toBeNull()
        ->and($request->service_types)->toBe(['service-ac']);
});

test('the owner can delete a pending request', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create();

    $this->deleteJson("/api/driver/service-requests/{$request->id}")->assertNoContent();

    expect(ServiceRequest::count())->toBe(0);
});

test('an approved request can no longer be edited or deleted', function () {
    $request = ServiceRequest::factory()->for($this->driver)->approved()->create();

    $this->putJson("/api/driver/service-requests/{$request->id}", serviceRequestPayload())
        ->assertForbidden()
        ->assertJsonPath('message', 'Pengajuan yang sudah di-approve tidak bisa diubah atau dihapus.');
    $this->deleteJson("/api/driver/service-requests/{$request->id}")->assertForbidden();
});

test('another driver cannot edit or delete a request', function () {
    $request = ServiceRequest::factory()->create();

    $this->putJson("/api/driver/service-requests/{$request->id}", serviceRequestPayload())->assertForbidden();
    $this->deleteJson("/api/driver/service-requests/{$request->id}")->assertForbidden();
});

test('a supervisor can approve a pending request of another driver', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create();
    $this->travelTo(Carbon::parse('2026-12-01 09:12:00'));

    ($this->actAs)($this->supervisor);

    $this->postJson("/api/driver/service-requests/{$request->id}/approval")
        ->assertOk()
        ->assertJsonPath('service_request.status', 'approved')
        ->assertJsonPath('service_request.approver_name', 'HENDRA')
        ->assertJsonPath('service_request.approver_role', 'supervisor')
        ->assertJsonPath('service_request.approved_at', fn (string $value) => str_starts_with($value, '2026-12-01T09:12'));

    $request->refresh();
    expect($request->approved_by_driver_id)->toBe($this->supervisor->id)
        ->and($request->approved_by_user_id)->toBeNull()
        ->and(ActivityLog::where('action', 'approve')->sole()->description)->toContain('HENDRA meng-approve pengajuan service');
});

test('the approver name and role stay on the request after the approver account is deleted', function () {
    $request = ServiceRequest::factory()->for($this->driver)->approved($this->supervisor)->create();

    $this->supervisor->delete();

    $this->getJson("/api/driver/service-requests/{$request->id}")
        ->assertOk()
        ->assertJsonPath('service_request.approver_name', 'HENDRA')
        ->assertJsonPath('service_request.approver_role', 'supervisor');
});

test('approving is refused for regular drivers, own requests, and approved requests', function () {
    $request = ServiceRequest::factory()->for($this->driver)->create();
    $own = ServiceRequest::factory()->for($this->supervisor)->create();
    $approved = ServiceRequest::factory()->approved()->create();

    $this->postJson("/api/driver/service-requests/{$request->id}/approval")->assertForbidden();

    ($this->actAs)($this->supervisor);
    $this->postJson("/api/driver/service-requests/{$own->id}/approval")
        ->assertForbidden()
        ->assertJsonPath('message', 'Pengajuan sendiri tidak bisa di-approve sendiri.');
    $this->postJson("/api/driver/service-requests/{$approved->id}/approval")->assertForbidden();
});

test('the owner can replace the additional items after approval', function () {
    $request = ServiceRequest::factory()->for($this->driver)->approved()->create();

    $this->putJson("/api/driver/service-requests/{$request->id}/items", [
        'additional_items' => ['Isi ulang freon AC', 'Ganti filter kabin'],
    ])->assertOk()->assertJsonPath('service_request.additional_items', ['Isi ulang freon AC', 'Ganti filter kabin']);

    $this->putJson("/api/driver/service-requests/{$request->id}/items", ['additional_items' => []])
        ->assertOk()
        ->assertJsonPath('service_request.additional_items', []);

    expect($request->refresh()->additional_items)->toBeNull();
});

test('additional items are refused before approval and after completion', function () {
    $pending = ServiceRequest::factory()->for($this->driver)->create();
    $completed = ServiceRequest::factory()->for($this->driver)->completed()->create();

    $this->putJson("/api/driver/service-requests/{$pending->id}/items", ['additional_items' => ['A']])->assertForbidden();
    $this->putJson("/api/driver/service-requests/{$completed->id}/items", ['additional_items' => ['A']])->assertForbidden();
});

test('additional items are validated', function (mixed $items) {
    $request = ServiceRequest::factory()->for($this->driver)->approved()->create();

    $this->putJson("/api/driver/service-requests/{$request->id}/items", ['additional_items' => $items])
        ->assertUnprocessable();
})->with([
    'not a list' => ['isi freon'],
    'empty item' => [['']],
    'too long item' => [[str_repeat('a', 256)]],
    'too many items' => [array_fill(0, ServiceRequest::MAX_ADDITIONAL_ITEMS + 1, 'item')],
]);

test('the owner can complete an approved request with a return time on a later day', function () {
    $request = ServiceRequest::factory()->for($this->driver)->approved()->create([
        'service_date' => '2026-12-01',
        'departed_at' => '2026-12-01 09:30:00',
    ]);
    $this->travelTo(Carbon::parse('2026-12-02 15:00:00'));

    $this->postJson("/api/driver/service-requests/{$request->id}/completion", ['returned_at' => '2026-12-02 14:15'])
        ->assertOk()
        ->assertJsonPath('service_request.status', 'completed')
        ->assertJsonPath('service_request.returned_at', fn (string $value) => str_starts_with($value, '2026-12-02T14:15'));

    expect(ActivityLog::where('action', 'complete')->sole()->description)->toContain('AMIRUDIN menyelesaikan pengajuan service');
});

test('completing validates the return time', function (string $returnedAt) {
    $request = ServiceRequest::factory()->for($this->driver)->approved()->create([
        'service_date' => '2026-12-01',
        'departed_at' => '2026-12-01 08:00:00',
    ]);

    $this->postJson("/api/driver/service-requests/{$request->id}/completion", ['returned_at' => $returnedAt])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('returned_at');
})->with([
    'missing' => [''],
    'wrong format' => ['01/12/2026 10:00'],
    'before departure' => ['2026-12-01 07:30'],
    'in the future' => ['2026-12-01 10:00'],
]);

test('completing is refused for a pending request and for another driver', function () {
    $pending = ServiceRequest::factory()->for($this->driver)->create();
    $other = ServiceRequest::factory()->approved()->create();

    $this->postJson("/api/driver/service-requests/{$pending->id}/completion", ['returned_at' => '2026-12-01 08:00'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Pengajuan belum di-approve.');
    $this->postJson("/api/driver/service-requests/{$other->id}/completion", ['returned_at' => '2026-12-01 08:00'])->assertForbidden();
});
