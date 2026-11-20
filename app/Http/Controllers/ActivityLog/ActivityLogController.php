<?php

namespace App\Http\Controllers\ActivityLog;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActivityLog\ActivityLogIndexRequest;
use App\Http\Requests\ActivityLog\StoreActivityLogRequest;
use App\Http\Requests\ActivityLog\UpdateActivityLogRequest;
use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    /**
     * Jumlah log per halaman.
     */
    private const PER_PAGE = 15;

    /**
     * Daftar log dengan filter tanggal, no polisi & status pengisian BBM serta pagination,
     * semuanya diproses di server dari query string.
     */
    public function index(ActivityLogIndexRequest $request): Response|RedirectResponse
    {
        $filters = $request->filters();

        // Filter tanggal & kendaraan; jumlah per tab dihitung dari sini agar badge tab mengikuti filter
        $filtered = fn (): Builder => ActivityLog::query()
            ->recordedBetween($filters['from'], $filters['to'])
            ->forPlates($filters['plates']);

        $total = $filtered()->count();
        $refueled = $filtered()->refueled()->count();

        $logs = $filtered()
            ->when($filters['tab'] !== 'all', fn (Builder $query) => $query->refueled($filters['tab'] === 'refueled'))
            ->with(['vehicle:id,plate_number', 'driver:id,fullname'])
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['id', 'driver_id', 'recorded_at', 'vehicle_id', ...ActivityLog::PHOTO_COLUMNS])
            ->withQueryString();

        // Halaman di luar jangkauan (mis. setelah menghapus log terakhir di halaman terakhir) -> halaman terakhir
        if ($logs->isEmpty() && $logs->currentPage() > 1 && $logs->total() > 0) {
            return to_route('activity-logs.index', [...$request->query(), 'page' => $logs->lastPage()]);
        }

        return Inertia::render('log-activity-driver', [
            'logs' => [
                'data' => collect($logs->items())->map(fn (ActivityLog $log) => [
                    'id' => $log->id,
                    'recorded_at' => $log->recorded_at->toIso8601String(),
                    'driver_name' => $log->driver?->fullname,
                    'plate_number' => $log->vehicle?->plate_number,
                    'refueled' => $log->isRefueled(),
                    'photos' => $log->photoUrls(),
                ]),
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
                'from' => $logs->firstItem(),
                'to' => $logs->lastItem(),
            ],
            'counts' => [
                'all' => $total,
                'refueled' => $refueled,
                'not-refueled' => $total - $refueled,
            ],
            'filters' => $filters,
            // Pilihan filter no polisi & form tambah log
            'vehicles' => Vehicle::orderBy('plate_number')->pluck('plate_number'),
            // Pilihan pengemudi di form tambah log
            'drivers' => Driver::orderBy('fullname')->get(['id', 'fullname']),
        ]);
    }

    /**
     * Tambah log baru dari admin untuk pengemudi yang kendala upload di PWA (log yang sudah ada
     * pada tanggal itu ditolak di StoreActivityLogRequest; fotonya diganti lewat update()).
     * Kembali ke halaman sebelumnya agar halaman & filter yang sedang dibuka tetap sama.
     */
    public function store(StoreActivityLogRequest $request): RedirectResponse
    {
        $recordedAt = $request->recordedAt();

        $log = new ActivityLog([
            'driver_id' => (int) $request->validated('driver_id'),
            'log_date' => $recordedAt->toDateString(),
            'recorded_at' => $recordedAt,
        ]);

        $vehicleId = Vehicle::where('plate_number', $request->validated('plate_number'))->value('id');

        $log->saveUpload($vehicleId, $request->photos());

        return back();
    }

    /**
     * Ganti/isi foto log (pengemudi, no polisi & waktu tetap). Foto lama yang diganti dihapus.
     */
    public function update(UpdateActivityLogRequest $request, ActivityLog $activityLog): RedirectResponse
    {
        $activityLog->saveUpload(null, $request->photos());

        return back();
    }

    /**
     * Hapus log beserta fotonya, lalu kembali ke halaman sebelumnya
     * agar halaman & filter yang sedang dibuka tetap sama.
     */
    public function destroy(ActivityLog $activityLog): RedirectResponse
    {
        $activityLog->delete();

        $photos = array_filter($activityLog->only(ActivityLog::PHOTO_COLUMNS));
        Storage::disk('public')->delete(array_values($photos));

        return back();
    }
}
