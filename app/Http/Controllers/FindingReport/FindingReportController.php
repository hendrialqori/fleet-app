<?php

namespace App\Http\Controllers\FindingReport;

use App\Http\Controllers\Controller;
use App\Http\Requests\FindingReport\FindingReportRequest;
use App\Models\Driver;
use App\Models\FindingReport;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class FindingReportController extends Controller
{
    public function index(): Response
    {
        $reports = FindingReport::query()
            ->latest()
            ->get(['id', 'file_path', 'created_at'])
            ->map(fn (FindingReport $report) => [
                'id' => $report->id,
                'file_name' => $report->displayName(),
                'period' => $report->period(),
                'file_url' => Storage::disk('public')->url($report->file_path),
                'created_at' => $report->created_at?->toIso8601String(),
            ]);

        return Inertia::render('finding-reports-fleet', [
            'reports' => $reports,
            // Pilihan di form temuan (isi PDF berupa teks, jadi cukup nama/no polisi)
            'vehicles' => Vehicle::orderBy('plate_number')->pluck('plate_number'),
            'drivers' => Driver::orderBy('fullname')->pluck('fullname'),
        ]);
    }

    public function store(FindingReportRequest $request): RedirectResponse
    {
        $file = $request->file('file');

        // Nama asli dipertahankan agar nama & periode bisa ditampilkan; penanda unik mencegah file tertimpa
        $baseName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'laporan-temuan';
        $fileName = $baseName.'-'.Str::random(FindingReport::SUFFIX_LENGTH).'.pdf';

        FindingReport::create([
            'file_path' => $file->storeAs(FindingReport::DIRECTORY, $fileName, 'public'),
        ]);

        return to_route('finding-reports.index');
    }

    public function destroy(FindingReport $findingReport): RedirectResponse
    {
        $findingReport->delete();

        Storage::disk('public')->delete($findingReport->file_path);

        return to_route('finding-reports.index');
    }
}
