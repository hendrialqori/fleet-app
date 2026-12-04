<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\DriverLog;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Rentang grafik log harian (hari, termasuk hari ini); pilihan 7 hari diambil dari ujungnya di halaman.
     */
    private const CHART_DAYS = 30;

    /**
     * Jumlah baris maksimal di setiap daftar.
     */
    private const LIST_LIMIT = 8;

    /**
     * Jumlah aktivitas terbaru yang ditampilkan.
     */
    private const ACTIVITY_LIMIT = 10;

    /**
     * Ringkasan dashboard. Setiap bagian hanya dihitung & dikirim jika user punya permission-nya,
     * selain itu bernilai null dan tidak ditampilkan.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $today = now()->startOfDay();

        // Setiap bagian berupa closure: dihitung saat halaman dibuka, tetapi dilewati saat reload sebagian
        // yang tidak memintanya (polling lonceng notifikasi setiap 30 detik memakai only: ['notifications'])
        return Inertia::render('dashboard', [
            'today' => $today->toDateString(),
            'logs' => fn () => $user->allows('driver-logs:read') ? $this->logSummary($today) : null,
            'idle_vehicles' => fn () => $user->allows('vehicles:read') ? $this->idleVehicles($today) : null,
            'pending_drivers' => fn () => $user->allows('drivers:update') ? $this->pendingDrivers() : null,
            // Aktivitas semua user & driver hanya untuk super admin
            'recent_activity' => fn () => $user->isSuperAdmin() ? $this->recentActivity() : null,
        ]);
    }

    /**
     * Aktivitas terbaru dari semua pelaku (user & driver), terbaru di atas.
     *
     * @return array{data: Collection<int, array<string, mixed>>, total: int}
     */
    private function recentActivity(): array
    {
        $logs = ActivityLog::query()
            ->latest('created_at')
            ->latest('id')
            ->limit(self::ACTIVITY_LIMIT)
            ->get(['id', 'actor_type', 'action', 'module', 'description', 'created_at'])
            ->map(fn (ActivityLog $log) => [
                'id' => $log->id,
                'actor_type' => $log->actor_type,
                'action' => $log->action,
                'module' => $log->module,
                'description' => $log->description,
                'created_at' => $log->created_at->toIso8601String(),
            ]);

        return ['data' => $logs, 'total' => ActivityLog::count()];
    }

    /**
     * Kartu ringkasan hari ini, grafik log harian, dan daftar log belum lengkap hari ini.
     *
     * @return array<string, mixed>
     */
    private function logSummary(Carbon $today): array
    {
        // Relasi pengemudi & kendaraan hanya dimuat untuk baris daftar "belum lengkap" di bawah, bukan untuk semua log 30 hari
        $logs = DriverLog::query()
            ->whereDayFrom('created_at', $today->copy()->subDays(self::CHART_DAYS - 1))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'driver_id', 'vehicle_id', 'created_at', ...DriverLog::PHOTO_COLUMNS]);

        $byDate = $logs->groupBy(fn (DriverLog $log) => $log->created_at->toDateString());
        $todayLogs = $byDate->get($today->toDateString(), new EloquentCollection);

        // Log hari ini yang foto wajibnya belum lengkap (log hari sebelumnya tidak ditampilkan)
        $incomplete = $todayLogs->reject(fn (DriverLog $log) => $log->isComplete());
        $incompleteList = $incomplete->take(self::LIST_LIMIT)->load(['driver:id,fullname', 'vehicle:id,plate_number']);

        return [
            'summary' => [
                'logged' => $todayLogs->count(),
                'incomplete' => $incomplete->count(),
                'refueled' => $todayLogs->filter(fn (DriverLog $log) => $log->isRefueled())->count(),
                'vehicles_used' => $todayLogs->pluck('vehicle_id')->filter()->unique()->count(),
                'vehicles_total' => Vehicle::count(),
            ],
            // Satu baris per hari (urut lama -> baru), termasuk hari tanpa log
            'daily' => collect(range(self::CHART_DAYS - 1, 0))->map(function (int $daysAgo) use ($today, $byDate) {
                $date = $today->copy()->subDays($daysAgo)->toDateString();
                /** @var Collection<int, DriverLog> $dayLogs */
                $dayLogs = $byDate->get($date, collect());
                $complete = $dayLogs->filter(fn (DriverLog $log) => $log->isComplete())->count();

                return ['date' => $date, 'complete' => $complete, 'incomplete' => $dayLogs->count() - $complete];
            }),
            'incomplete' => [
                'data' => $incompleteList->map(fn (DriverLog $log) => [
                    'id' => $log->id,
                    'date' => $log->created_at->toDateString(),
                    'created_at' => $log->created_at->toIso8601String(),
                    'driver_name' => $log->driver?->fullname,
                    'plate_number' => $log->vehicle?->plate_number,
                    'missing' => $log->missingPhotos(),
                ])->values(),
                'total' => $incomplete->count(),
            ],
        ];
    }

    /**
     * Kendaraan idle hari ini: belum ada log hari ini untuk kendaraan itu yang sudah mengunggah foto odometer awal
     * (tanda kendaraan mulai jalan). Yang belum pernah dipakai di urutan pertama, lalu yang paling lama tidak dipakai.
     *
     * @return array{data: Collection<int, array<string, mixed>>, total: int}
     */
    private function idleVehicles(Carbon $today): array
    {
        $startedDriving = fn (Builder $log) => $log->whereNotNull('odometer_start_photo');

        $idle = Vehicle::query()
            ->whereDoesntHave('driverLogs', fn (Builder $log) => $startedDriving($log)->whereDayBetween('created_at', $today));

        $vehicles = (clone $idle)
            // Terakhir dipakai = log terakhir dengan foto odometer awal
            ->withMax(['driverLogs as last_used_at' => $startedDriving], 'created_at')
            // NULL (belum pernah dipakai) berada di urutan pertama pada ASC, di MySQL maupun SQLite
            ->orderBy('last_used_at')
            ->orderBy('plate_number')
            ->limit(self::LIST_LIMIT)
            ->with('location:id,name')
            ->get(['id', 'plate_number', 'brand_model', 'location_id'])
            ->map(fn (Vehicle $vehicle) => [
                'id' => $vehicle->id,
                'plate_number' => $vehicle->plate_number,
                'brand_model' => $vehicle->brand_model,
                'location' => $vehicle->location?->name,
                'last_used' => $vehicle->last_used_at ? Carbon::parse($vehicle->last_used_at)->toDateString() : null,
            ]);

        return ['data' => $vehicles, 'total' => $idle->count()];
    }

    /**
     * Pengemudi yang mendaftar tetapi belum diaktifkan, terbaru di atas.
     *
     * @return array{data: Collection<int, array<string, mixed>>, total: int}
     */
    private function pendingDrivers(): array
    {
        $pending = Driver::query()->whereNull('verified_at');

        return [
            'data' => (clone $pending)
                ->latest()
                ->limit(self::LIST_LIMIT)
                ->get(['id', 'username', 'fullname', 'created_at'])
                ->map(fn (Driver $driver) => [
                    'id' => $driver->id,
                    'username' => $driver->username,
                    'fullname' => $driver->fullname,
                    'created_at' => $driver->created_at->toIso8601String(),
                ]),
            'total' => $pending->count(),
        ];
    }
}
