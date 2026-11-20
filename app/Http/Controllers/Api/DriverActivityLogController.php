<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActivityLog\DriverActivityLogRequest;
use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Log aktivitas hari ini untuk aplikasi PWA pengemudi: satu log per pengemudi per hari,
 * berisi no polisi dan 4 kotak foto yang bisa diisi bertahap.
 */
class DriverActivityLogController extends Controller
{
    /**
     * Log hari ini (untuk menampilkan kotak foto yang sudah terisi), atau null jika belum ada.
     */
    public function show(Request $request): JsonResponse
    {
        /** @var Driver $driver */
        $driver = $request->user('driver');

        $log = ActivityLog::query()
            ->with('vehicle:id,plate_number')
            ->forDriverOn($driver->id, today())
            ->first();

        return response()->json(['log' => $log ? $this->logData($log) : null]);
    }

    /**
     * Buat log hari ini (upload pertama) atau perbarui: no polisi dan foto yang dikirim
     * mengisi/mengganti nilai sebelumnya, foto yang tidak dikirim tetap. 201 saat log baru dibuat.
     */
    public function store(DriverActivityLogRequest $request): JsonResponse
    {
        /** @var Driver $driver */
        $driver = $request->user('driver');

        $log = $request->todayLog() ?? new ActivityLog([
            'driver_id' => $driver->id,
            'log_date' => today()->toDateString(),
            'recorded_at' => now(),
        ]);
        $isNew = ! $log->exists;

        $vehicleId = $request->filled('plate_number')
            ? Vehicle::where('plate_number', $request->validated('plate_number'))->value('id')
            : null;

        $log->saveUpload($vehicleId, $request->photos());

        return response()->json(['log' => $this->logData($log->load('vehicle:id,plate_number'))], $isNew ? 201 : 200);
    }

    /**
     * @return array<string, mixed>
     */
    private function logData(ActivityLog $log): array
    {
        return [
            'id' => $log->id,
            'log_date' => $log->log_date->toDateString(),
            'plate_number' => $log->vehicle?->plate_number,
            'refueled' => $log->isRefueled(),
            'photos' => $log->photoUrls(),
            'recorded_at' => $log->recorded_at->toIso8601String(),
            'updated_at' => $log->updated_at?->toIso8601String(),
        ];
    }
}
