<?php

use App\Models\Driver;
use App\Models\ServiceRequest;
use App\Models\Vehicle;
use App\Support\DriverToken;
use App\Support\ServiceRequestPdf;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 16:50:00'));

    $this->driver = Driver::factory()->create(['fullname' => 'Amirudin']);
    $this->supervisor = Driver::factory()->supervisor()->create(['fullname' => 'Hendra']);
    $this->vehicle = Vehicle::factory()->create(['plate_number' => 'KB 8082 CG', 'brand_model' => 'Mitsubishi FE 71 N 4X2 MT']);
});

/**
 * Pengajuan selesai seperti contoh formulir: diajukan 24 Nov 08.40, di-approve 09.12, pergi 09.30, pulang 14.10.
 */
function completedServiceRequest(array $overrides = []): ServiceRequest
{
    $request = ServiceRequest::factory()->for(test()->driver)->for(test()->vehicle)->approved(test()->supervisor)->create([
        'service_date' => '2026-11-24',
        'departed_at' => '2026-11-24 09:30:00',
        'workshop_name' => 'Bengkel Sinar Jaya',
        'complaint' => 'AC tidak dingin sejak 2 hari terakhir.',
        'service_types' => ['service-ac'],
        ...$overrides,
    ]);

    $request->forceFill([
        'created_at' => '2026-11-24 08:40:00',
        'approved_at' => '2026-11-24 09:12:00',
        'returned_at' => $overrides['returned_at'] ?? '2026-11-24 14:10:00',
        'completed_at' => '2026-11-24 14:15:00',
    ])->save();

    return $request->refresh();
}

function assertPdfDownload($response, string $fileName): void
{
    $response->assertOk()->assertHeader('content-type', 'application/pdf');

    expect($response->headers->get('content-disposition'))->toContain('attachment')->toContain($fileName)
        ->and(substr($response->getContent(), 0, 5))->toBe('%PDF-');
}

test('the form data is formatted in Indonesian like the printed form', function () {
    $request = completedServiceRequest();

    expect(ServiceRequestPdf::data($request))->toMatchArray([
        'number' => sprintf('SRV-2026-11-%04d', $request->id),
        'plateNumber' => 'KB 8082 CG',
        'vehicle' => 'Mitsubishi FE 71 N 4X2 MT',
        'driverName' => 'Amirudin',
        'workshop' => 'Bengkel Sinar Jaya',
        'serviceDate' => 'Selasa, 24 November 2026',
        'departedAt' => '09.30',
        'returnedAt' => '14.10',
        'submittedAt' => '24 Nov 2026, 08.40',
        'serviceTypes' => ['Service AC'],
        'approvedAt' => '24 Nov 2026, 09.12',
        'approverName' => 'Hendra',
        'approverRole' => 'Supervisor',
        'printedAt' => '1 Des 2026, 16.50',
    ]);
});

test('a return on a later day shows its date as well', function () {
    $request = completedServiceRequest(['returned_at' => '2026-11-25 10:05:00']);

    expect(ServiceRequestPdf::data($request)['returnedAt'])->toBe('25 Nov 2026, 10.05');
});

test('an admin can download the PDF of a completed request', function () {
    $request = completedServiceRequest();

    assertPdfDownload(
        $this->actingAs(superAdmin())->get("/service-requests/{$request->id}/pdf"),
        'pengajuan-service-kb-8082-cg-2026-11-24.pdf',
    );
});

test('the admin PDF is only available once the request is completed', function () {
    $approved = ServiceRequest::factory()->approved()->create();

    $this->actingAs(superAdmin())->get("/service-requests/{$approved->id}/pdf")->assertForbidden();
});

test('the owner and supervisors can download the PDF through the driver API', function () {
    $request = completedServiceRequest();

    assertPdfDownload(
        $this->withToken(DriverToken::issue($this->driver)['token'])->get("/api/driver/service-requests/{$request->id}/pdf"),
        'pengajuan-service-kb-8082-cg-2026-11-24.pdf',
    );

    app('auth')->forgetGuards();
    $this->withToken(DriverToken::issue($this->supervisor)['token'])->get("/api/driver/service-requests/{$request->id}/pdf")->assertOk();
});

test('other drivers and unfinished requests cannot be downloaded through the driver API', function () {
    $request = completedServiceRequest();
    $pending = ServiceRequest::factory()->for($this->driver)->create();
    $other = Driver::factory()->create();

    $this->withToken(DriverToken::issue($this->driver)['token'])
        ->getJson("/api/driver/service-requests/{$pending->id}/pdf")
        ->assertForbidden()
        ->assertJsonPath('message', ServiceRequestPdf::NOT_COMPLETED_MESSAGE);

    app('auth')->forgetGuards();
    $this->withToken(DriverToken::issue($other)['token'])
        ->getJson("/api/driver/service-requests/{$request->id}/pdf")
        ->assertForbidden();
});
