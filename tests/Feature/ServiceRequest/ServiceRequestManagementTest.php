<?php

use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\ServiceRequest;
use App\Models\Vehicle;
use Database\Factories\ServiceRequestFactory;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));
    $this->admin = superAdmin();
    $this->actingAs($this->admin);
});

test('guests cannot open the service request page', function () {
    auth()->logout();

    $this->get('/service-requests')->assertRedirect('/sign-in');
});

test('the list shows service requests newest service date first with counts per status', function () {
    $vehicle = Vehicle::factory()->create(['plate_number' => 'KB 8082 CG', 'brand_model' => 'Mitsubishi FE 71 N 4X2 MT']);
    $driver = Driver::factory()->create(['fullname' => 'AMIRUDIN']);

    ServiceRequest::factory()->completed()->create(['service_date' => '2026-11-12']);
    ServiceRequest::factory()->approved()->create(['service_date' => '2026-11-24']);
    $newest = ServiceRequest::factory()->for($driver)->for($vehicle)->create([
        'plate_number' => 'KB 8082 CG',
        'service_date' => '2026-12-01',
        'service_types' => ['ganti-oli', 'perbaikan-kaki-kaki'],
    ]);

    $this->get('/service-requests')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('service-request', false)
            ->has('requests.data', 3)
            ->where('requests.data.0.id', $newest->id)
            ->where('requests.data.0.status', 'pending')
            ->where('requests.data.0.plate_number', 'KB 8082 CG')
            ->where('requests.data.0.brand_model', 'Mitsubishi FE 71 N 4X2 MT')
            ->where('requests.data.0.driver_name', 'AMIRUDIN')
            ->where('requests.data.0.service_types', ['Ganti Oli', 'Perbaikan Kaki-kaki'])
            ->where('requests.data.1.status', 'approved')
            ->where('requests.data.2.status', 'completed')
            ->where('counts', ['all' => 3, 'pending' => 1, 'approved' => 1, 'completed' => 1, 'rejected' => 0])
            ->where('filters', ['tab' => 'all', 'from' => null, 'to' => null]));
});

test('the list can be filtered by status and service date', function () {
    ServiceRequest::factory()->create(['service_date' => '2026-11-10']);
    $match = ServiceRequest::factory()->create(['service_date' => '2026-11-20']);
    ServiceRequest::factory()->approved()->create(['service_date' => '2026-11-21']);
    ServiceRequest::factory()->rejected()->create(['service_date' => '2026-11-22']);

    $this->get('/service-requests?tab=pending&from=2026-11-15&to=2026-11-30')
        ->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 1)
            ->where('requests.data.0.id', $match->id)
            // Jumlah per tab mengikuti filter tanggal
            ->where('counts', ['all' => 3, 'pending' => 1, 'approved' => 1, 'completed' => 0, 'rejected' => 1])
            ->where('filters', ['tab' => 'pending', 'from' => '2026-11-15', 'to' => '2026-11-30']));
});

test('the service date filter includes both ends of the range and nothing outside it', function () {
    ServiceRequest::factory()->create(['service_date' => '2026-11-14']);
    ServiceRequest::factory()->create(['service_date' => '2026-11-15']);
    ServiceRequest::factory()->create(['service_date' => '2026-11-30']);
    ServiceRequest::factory()->create(['service_date' => '2026-12-01']);

    $this->get('/service-requests?from=2026-11-15&to=2026-11-30')
        ->assertInertia(fn (Assert $page) => $page->has('requests.data', 2)->where('counts.all', 2));

    // Tanpa "to" berarti satu hari
    $this->get('/service-requests?from=2026-11-30')
        ->assertInertia(fn (Assert $page) => $page->has('requests.data', 1)->where('requests.data.0.service_date', '2026-11-30'));
});

test('unknown filter values are ignored', function () {
    $this->get('/service-requests?tab=ditolak&from=2026-02-31')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('filters', ['tab' => 'all', 'from' => null, 'to' => null]));
});

test('an out of range page redirects to the last page', function () {
    ServiceRequest::factory()->create();

    $this->get('/service-requests?page=5')->assertRedirect('/service-requests?page=1');
});

test('an admin can approve a pending request', function () {
    $request = ServiceRequest::factory()->create(['plate_number' => 'KB 8082 CG']);

    $this->from('/service-requests')
        ->post("/service-requests/{$request->id}/approval")
        ->assertSessionHasNoErrors()
        ->assertRedirect('/service-requests');

    $request->refresh();
    expect($request->status())->toBe('approved')
        ->and($request->approved_by_user_id)->toBe($this->admin->id)
        ->and($request->approved_by_driver_id)->toBeNull()
        ->and($request->approver_name)->toBe($this->admin->name)
        ->and($request->approver_role)->toBe('admin')
        ->and(ActivityLog::where('action', 'approve')->sole()->description)->toContain('meng-approve pengajuan service kendaraan KB 8082 CG');
});

test('an admin can delete a request of any status and stays on the same page', function (ServiceRequestFactory $factory) {
    $request = $factory->create(['plate_number' => 'KB 8082 CG']);

    $this->from('/service-requests?tab=pending&page=2')
        ->delete("/service-requests/{$request->id}")
        ->assertRedirect('/service-requests?tab=pending&page=2');

    expect(ServiceRequest::count())->toBe(0)
        ->and(ActivityLog::where('action', 'delete')->sole()->description)->toContain('menghapus data pengajuan service kendaraan KB 8082 CG');
})->with([
    'pending' => [fn () => ServiceRequest::factory()],
    'approved' => [fn () => ServiceRequest::factory()->approved()],
    'completed' => [fn () => ServiceRequest::factory()->completed()],
]);

test('an already approved request cannot be approved again', function () {
    $supervisor = Driver::factory()->supervisor()->create(['fullname' => 'HENDRA']);
    $request = ServiceRequest::factory()->approved($supervisor)->create();

    $this->post("/service-requests/{$request->id}/approval")
        ->assertSessionHasErrors(['service_request' => 'Pengajuan ini sudah di-approve oleh HENDRA.']);

    expect($request->refresh()->approved_by_driver_id)->toBe($supervisor->id);
});
