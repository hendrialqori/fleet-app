<?php

use App\Models\Driver;
use App\Models\FindingReport;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());
});

function fakeReportPdf(string $name = 'form-temuan-monitoring-cartrack-2026-11-20.pdf', int $kilobytes = 200): UploadedFile
{
    return UploadedFile::fake()->create($name, $kilobytes, 'application/pdf');
}

test('guests cannot open the finding report page', function () {
    auth()->logout();

    $this->get('/finding-reports')->assertRedirect('/sign-in');
});

test('report list shows newest reports first with their name, period and file url', function () {
    $older = FindingReport::create(['file_path' => 'finding-reports/form-temuan-monitoring-cartrack-2026-11-01-aaaaaa.pdf']);
    $older->forceFill(['created_at' => now()->subDay()])->save();
    FindingReport::create(['file_path' => 'finding-reports/form-temuan-monitoring-cartrack-2026-11-20-bbbbbb.pdf']);

    // Semua tanggal, karena kemarin bisa saja sudah bulan lalu (filter default bulan berjalan)
    $this->get('/finding-reports?range=all')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('finding-reports-fleet', false) // halaman berada di pages/finding-reports-fleet/index.tsx
            ->has('reports.data', 2)
            ->where('reports.data.0.file_name', 'form-temuan-monitoring-cartrack-2026-11-20.pdf')
            ->where('reports.data.0.period', '2026-11-20')
            ->where('reports.data.0.file_url', fn (string $url) => str_ends_with($url, '/storage/finding-reports/form-temuan-monitoring-cartrack-2026-11-20-bbbbbb.pdf'))
            ->where('reports.data.1.period', '2026-11-01'));
});

test('report form options come from the vehicles and drivers tables', function () {
    Vehicle::factory()->create(['plate_number' => 'KB 8546 YL']);
    Vehicle::factory()->create(['plate_number' => 'B 9026 VCF']);
    Driver::factory()->create(['fullname' => 'SUSILO']);
    Driver::factory()->create(['fullname' => 'ANGGA']);

    $this->get('/finding-reports')
        ->assertInertia(fn (Assert $page) => $page
            ->where('vehicles', ['B 9026 VCF', 'KB 8546 YL'])
            ->where('drivers', ['ANGGA', 'SUSILO']));
});

test('a report pdf can be uploaded and keeps its original name with a unique suffix', function () {
    $this->post('/finding-reports', ['file' => fakeReportPdf()])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/finding-reports');

    $report = FindingReport::sole();

    expect($report->file_path)->toMatch('#^finding-reports/form-temuan-monitoring-cartrack-2026-11-20-[A-Za-z0-9]{6}\.pdf$#')
        ->and($report->displayName())->toBe('form-temuan-monitoring-cartrack-2026-11-20.pdf')
        ->and($report->period())->toBe('2026-11-20');
    Storage::disk('public')->assertExists($report->file_path);
});

test('two reports with the same period do not overwrite each other', function () {
    $this->post('/finding-reports', ['file' => fakeReportPdf()]);
    $this->post('/finding-reports', ['file' => fakeReportPdf()]);

    $paths = FindingReport::pluck('file_path');

    expect($paths)->toHaveCount(2)
        ->and($paths[0])->not->toBe($paths[1]);
    $paths->each(fn (string $path) => Storage::disk('public')->assertExists($path));
});

test('an unsafe file name is turned into a slug', function () {
    $this->post('/finding-reports', ['file' => fakeReportPdf('../Laporan Temuan #1.pdf')])->assertSessionHasNoErrors();

    expect(FindingReport::sole()->file_path)->toMatch('#^finding-reports/laporan-temuan-1-[A-Za-z0-9]{6}\.pdf$#');
});

test('uploading a report validates the file', function (Closure $file) {
    $this->post('/finding-reports', ['file' => $file()])->assertSessionHasErrors('file');

    expect(FindingReport::count())->toBe(0);
})->with([
    'missing file' => [fn () => null],
    'not a pdf' => [fn () => UploadedFile::fake()->create('laporan.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')],
    'larger than 10 MB' => [fn () => fakeReportPdf(kilobytes: 10241)],
]);

test('deleting a report also deletes its pdf file', function () {
    $report = FindingReport::create(['file_path' => 'finding-reports/form-temuan-monitoring-cartrack-2026-11-20-aaaaaa.pdf']);
    Storage::disk('public')->put($report->file_path, 'pdf');

    $this->delete("/finding-reports/{$report->id}")->assertRedirect('/finding-reports');

    expect(FindingReport::find($report->id))->toBeNull();
    Storage::disk('public')->assertMissing($report->file_path);
});
