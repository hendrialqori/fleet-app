<?php

namespace App\Http\Controllers\DriverLog;

use App\Http\Controllers\Controller;
use App\Http\Requests\DriverLog\DriverLogIndexRequest;
use App\Http\Requests\DriverLog\StoreDriverLogRequest;
use App\Http\Requests\DriverLog\UpdateDriverLogRequest;
use App\Models\Driver;
use App\Models\DriverLog;
use App\Models\Vehicle;
use App\Support\Pagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $logs = $filtered()
            ->when($filters['tab'] !== 'all', fn (Builder $query) => $query->refueled($filters['tab'] === 'refueled'))
            ->with(['vehicle:id,plate_number', 'driver:id,fullname'])
            // Terbaru di atas mengikuti kolom "Tanggal buat"
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['id', 'driver_id', 'vehicle_id', ...DriverLog::PHOTO_COLUMNS, 'fuel_receipt_uploaded_at', 'created_at', 'updated_at'])
            ->withQueryString();

        // Halaman di luar jangkauan (mis. setelah menghapus log terakhir di halaman terakhir) -> halaman terakhir
        if (Pagination::isOutOfRange($logs)) {
            return to_route('driver-logs.index', [...$request->query(), 'page' => $logs->lastPage()]);
        }

        return Inertia::render('driver-log', [
            'logs' => Pagination::props($logs, fn (DriverLog $log) => [
                'id' => $log->id,
                'created_at' => $log->created_at->toIso8601String(),
                'updated_at' => $log->updated_at->toIso8601String(),
                'driver_name' => $log->driver?->fullname,
                'plate_number' => $log->vehicle?->plate_number,
                'refueled' => $log->isRefueled(),
                // Foto asli untuk pratinjau & detail, thumbnail kecil untuk tabel
                'photos' => $log->photoUrls(),
                'thumbnails' => $log->thumbnailUrls(),
                'fuel_receipt_uploaded_at' => $log->fuel_receipt_uploaded_at?->toIso8601String(),
            ]),
            // Closure: tidak dihitung saat reload sebagian (mis. polling lonceng) yang tidak memintanya
            'counts' => fn () => $this->counts($filtered()),
            'filters' => $filters,
            // Pilihan filter no polisi & form tambah log; tidak dimuat ulang saat filter/halaman berganti
            'vehicles' => fn () => Vehicle::orderBy('plate_number')->pluck('plate_number'),
            // Pilihan pengemudi di form tambah log
            'drivers' => fn () => Driver::orderBy('fullname')->get(['id', 'fullname']),
        ]);
    }

    /**
     * Jumlah log per tab dalam satu query (bukan satu query per tab).
     *
     * @param  Builder<DriverLog>  $query
     * @return array{all: int, refueled: int, not-refueled: int}
     */
    private function counts(Builder $query): array
    {
        // Sama dengan DriverLog::scopeRefueled(): mengisi BBM = ada foto nota BBM
        $row = $query->toBase()
            ->selectRaw('count(*) as total')
            ->selectRaw('sum(case when fuel_receipt_photo is not null then 1 else 0 end) as refueled')
            ->first();

        $total = (int) $row->total;
        $refueled = (int) $row->refueled;

        return ['all' => $total, 'refueled' => $refueled, 'not-refueled' => $total - $refueled];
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
     * Unduh satu foto log ukuran asli (Content-Disposition: attachment) dengan nama file yang mudah dikenali,
     * contoh "nota-bbm_KB-8082-CG_2026-12-03.jpg". 404 jika foto belum diunggah atau file-nya hilang.
     *
     * @param  string  $photo  key DriverLog::PHOTO_FIELDS (dibatasi di route)
     */
    public function downloadPhoto(DriverLog $driverLog, string $photo): StreamedResponse
    {
        $path = $driverLog->{DriverLog::PHOTO_FIELDS[$photo]};

        abort_unless($path && Storage::disk('public')->exists($path), 404, 'Foto tidak ditemukan.');

        return Storage::disk('public')->download($path, $driverLog->photoDownloadName($photo));
    }

    /**
     * Hapus log beserta fotonya, lalu kembali ke halaman sebelumnya
     * agar halaman & filter yang sedang dibuka tetap sama.
     */
    public function destroy(DriverLog $driverLog): RedirectResponse
    {
        $driverLog->delete();

        $driverLog->deletePhotoFiles();

        return back();
    }
}
