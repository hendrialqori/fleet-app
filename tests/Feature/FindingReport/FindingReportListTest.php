<?php

use App\Models\FindingReport;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());
    $this->travelTo('2026-12-15 10:00:00');
});

function findingReportCreatedAt(string $createdAt): FindingReport
{
    $report = FindingReport::factory()->create();
    $report->forceFill(['created_at' => $createdAt])->save();

    return $report;
}

test('the report list shows the current month by default', function () {
    findingReportCreatedAt('2026-12-01 08:00:00');
    findingReportCreatedAt('2026-11-30 08:00:00');

    $this->get('/finding-reports')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('reports.data', 1)
            ->where('filters', ['from' => '2026-12-01', 'to' => '2026-12-31'])
            ->where('has_reports', true));
});

test('reports can be listed for every date or for a chosen range', function () {
    findingReportCreatedAt('2026-12-01 08:00:00');
    findingReportCreatedAt('2026-11-20 08:00:00');
    findingReportCreatedAt('2026-10-05 08:00:00');

    $this->get('/finding-reports?range=all')
        ->assertInertia(fn (Assert $page) => $page
            ->has('reports.data', 3)
            ->where('filters', ['from' => null, 'to' => null]));

    $this->get('/finding-reports?from=2026-11-01&to=2026-11-30')
        ->assertInertia(fn (Assert $page) => $page
            ->has('reports.data', 1)
            ->where('filters', ['from' => '2026-11-01', 'to' => '2026-11-30']));
});

test('an empty range still tells the page that reports exist', function () {
    findingReportCreatedAt('2026-10-05 08:00:00');

    $this->get('/finding-reports')
        ->assertInertia(fn (Assert $page) => $page
            ->has('reports.data', 0)
            ->where('has_reports', true));
});

test('reports are paginated on the server', function () {
    foreach (range(1, 16) as $day) {
        findingReportCreatedAt(sprintf('2026-12-%02d 08:00:00', $day % 15 + 1));
    }

    $this->get('/finding-reports?page=2')
        ->assertInertia(fn (Assert $page) => $page
            ->has('reports.data', 1)
            ->where('reports.total', 16));
});

test('deleting a report returns to the range that was open', function () {
    $report = findingReportCreatedAt('2026-11-20 08:00:00');

    $this->from('/finding-reports?range=all')
        ->delete("/finding-reports/{$report->id}")
        ->assertRedirect('/finding-reports?range=all');
});
