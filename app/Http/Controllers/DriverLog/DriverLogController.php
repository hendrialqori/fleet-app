<?php

namespace App\Http\Controllers\DriverLog;

use App\Http\Controllers\Controller;
use App\Http\Requests\DriverLog\DriverLogIndexRequest;
use App\Http\Requests\DriverLog\StoreDriverLogRequest;
use App\Http\Requests\DriverLog\UpdateDriverLogRequest;
use App\Models\Driver;
use App\Models\DriverLog;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DriverLogController extends Controller
{
    /**
     * Jumlah log per halaman.
     */
    private const PER_PAGE = 15;

    /**
     * Daftar log dengan filter tanggal, no polisi & status pengisian BBM serta pagination,
     * semuanya diproses di server dari query string.
     */
    public function index(DriverLogIndexRequest $request): Response|RedirectResponse
    {
        $filters = $request->filters();

        // Filter tanggal & kendaraan; jumlah per tab dihitung dari sini agar badge tab mengikuti filter
        $filtered = fn (): Builder => DriverLog::query()
            ->createdBetween($filters['from'], $filters['to'])
            ->forPlates($filters['plates']);

        $total = $filtered()->count();
        $refueled = $filtered()->refueled()->count();

        $logs = $filtered()
            ->when($filters['tab'] !== 'all', fn (Builder $query) => $query->refueled($filters['tab'] === 'refueled'))
            ->with(['vehicle:id,plate_number', 'driver:id,fullname'])
            // Terbaru di atas mengikuti kolom "Tanggal buat"
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['id', 'driver_id', 'vehicle_id', ...DriverLog::PHOTO_COLUMNS, 'fuel_receipt_uploaded_at', 'created_at', 'updated_at'])
            ->withQueryString();

        // Halaman di luar jangkauan (mis. setelah menghapus log terakhir di halaman terakhir) -> halaman terakhir
        if ($logs->isEmpty() && $logs->currentPage() > 1 && $logs->total() > 0) {
            return to_route('driver-logs.index', [...$request->query(), 'page' => $logs->lastPage()]);
        }

        return Inertia::render('driver-log', [
            'logs' => [
                'data' => collect($logs->items())->map(fn (DriverLog $log) => [
                    'id' => $log->id,
                    'created_at' => $log->created_at->toIso8601String(),
                    'updated_at' => $log->updated_at->toIso8601String(),
                    'driver_name' => $log->driver?->fullname,
                    'plate_number' => $log->vehicle?->plate_number,
                    'refueled' => $log->isRefueled(),
                    'photos' => $log->photoUrls(),
                    'fuel_receipt_uploaded_at' => $log->fuel_receipt_uploaded_at?->toIso8601String(),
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
     * pada tanggal itu ditolak di StoreDriverLogRequest; fotonya diganti lewat update()).
     * Kembali ke halaman sebelumnya agar halaman & filter yang sedang dibuka tetap sama.
     */
    public function store(StoreDriverLogRequest $request): RedirectResponse
    {
        $loggedAt = $request->loggedAt();

        $log = new DriverLog(['driver_id' => (int) $request->validated('driver_id')]);
        // Semua waktu mengikuti waktu kegiatan yang dipilih, bukan waktu admin menginput
        $log->created_at = $loggedAt;
        $log->updated_at = $loggedAt;

        $vehicleId = Vehicle::where('plate_number', $request->validated('plate_number'))->value('id');

        $log->saveUpload($vehicleId, $request->photos(), $loggedAt);

        return back();
    }

    /**
     * Ganti/isi foto log (pengemudi, no polisi & waktu tetap). Foto lama yang diganti dihapus.
     */
    public function update(UpdateDriverLogRequest $request, DriverLog $driverLog): RedirectResponse
    {
        $driverLog->saveUpload(null, $request->photos());

        return back();
    }

    /**
     * Hapus log beserta fotonya, lalu kembali ke halaman sebelumnya
     * agar halaman & filter yang sedang dibuka tetap sama.
     */
    public function destroy(DriverLog $driverLog): RedirectResponse
    {
        $driverLog->delete();

        $photos = array_filter($driverLog->only(DriverLog::PHOTO_COLUMNS));
        Storage::disk('public')->delete(array_values($photos));

        return back();
    }
}
