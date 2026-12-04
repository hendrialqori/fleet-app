<?php

namespace App\Http\Controllers\FindingReport;

use App\Http\Controllers\Controller;
use App\Http\Requests\FindingReport\FindingReportIndexRequest;
use App\Http\Requests\FindingReport\FindingReportRequest;
use App\Models\Driver;
use App\Models\FindingReport;
use App\Models\Vehicle;
use App\Support\Pagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class FindingReportController extends Controller
{
    private const PER_PAGE = 15;

    /**
     * Daftar laporan (terbaru di atas) dengan filter rentang tanggal dibuat dan pagination di server.
     */
    public function index(FindingReportIndexRequest $request): Response|RedirectResponse
    {
        $filters = $request->filters();

        $reports = FindingReport::query()
            ->when($filters['from'] !== null, fn (Builder $query) => $query->whereDayBetween('created_at', $filters['from'], $filters['to']))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['id', 'file_path', 'created_at'])
            ->withQueryString();

        if (Pagination::isOutOfRange($reports)) {
            return to_route('finding-reports.index', [...$request->query(), 'page' => $reports->lastPage()]);
        }

        return Inertia::render('finding-reports-fleet', [
            'reports' => Pagination::props($reports, fn (FindingReport $report) => [
                'id' => $report->id,
                'file_name' => $report->displayName(),
                'period' => $report->period(),
                'file_url' => Storage::disk('public')->url($report->file_path),
                'created_at' => $report->created_at?->toIso8601String(),
            ]),
            'filters' => $filters,
            // Closure: tidak dihitung saat reload sebagian (filter, polling lonceng) yang tidak memintanya
            // Belum ada laporan sama sekali (bukan karena filter tanggal)
            'has_reports' => fn () => FindingReport::query()->exists(),
            // Pilihan di form temuan (isi PDF berupa teks, jadi cukup nama/no polisi)
            'vehicles' => fn () => Vehicle::orderBy('plate_number')->pluck('plate_number'),
            'drivers' => fn () => Driver::orderBy('fullname')->pluck('fullname'),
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

        return back(fallback: route('finding-reports.index'));
    }

    public function destroy(FindingReport $findingReport): RedirectResponse
    {
        $findingReport->delete();

        Storage::disk('public')->delete($findingReport->file_path);

        return back(fallback: route('finding-reports.index'));
    }
}
