<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DriverLog\DriverTodayLogRequest;
use App\Models\Driver;
use App\Models\DriverLog;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\DriverLogCreated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

/**
 * Log aktivitas hari ini untuk aplikasi PWA pengemudi: satu log per pengemudi per hari,
 * berisi no polisi dan 4 kotak foto yang bisa diisi bertahap.
 */
class DriverTodayLogController extends Controller
{
    /**
     * Log hari ini (untuk menampilkan kotak foto yang sudah terisi), atau null jika belum ada.
     */
    public function show(Request $request): JsonResponse
    {
        /** @var Driver $driver */
        $driver = $request->user('driver');

        $log = DriverLog::query()
            ->with('vehicle:id,plate_number')
            ->forDriverOn($driver->id, today())
            ->first();

        return response()->json(['log' => $log ? $this->logData($log) : null]);
    }

    /**
     * Buat log hari ini (upload pertama) atau perbarui: no polisi dan foto yang dikirim
     * mengisi/mengganti nilai sebelumnya, foto yang tidak dikirim tetap. 201 saat log baru dibuat.
     */
    public function store(DriverTodayLogRequest $request): JsonResponse
    {
        /** @var Driver $driver */
        $driver = $request->user('driver');

        // created_at log baru = waktu upload pertama hari ini
        $log = $request->todayLog() ?? new DriverLog(['driver_id' => $driver->id]);
        $isNew = ! $log->exists;

        $vehicleId = $request->filled('plate_number')
            ? Vehicle::where('plate_number', $request->validated('plate_number'))->value('id')
            : null;

        $log->saveUpload($vehicleId, $request->photos(), fuelReceiptUploadedAt: $request->fuelReceiptUploadedAt());

        // Beri tahu admin (lonceng + notifikasi browser, lewat queue), hanya saat log hari ini pertama kali dibuat
        if ($isNew) {
            Notification::send(User::allowedTo('driver-logs:read')->get(), new DriverLogCreated($log));
        }

        return response()->json(['log' => $this->logData($log->load('vehicle:id,plate_number'))], $isNew ? 201 : 200);
    }

    /**
     * @return array<string, mixed>
     */
    private function logData(DriverLog $log): array
    {
        return [
            'id' => $log->id,
            'plate_number' => $log->vehicle?->plate_number,
            'refueled' => $log->isRefueled(),
            'photos' => $log->photoUrls(),
            'fuel_receipt_uploaded_at' => $log->fuel_receipt_uploaded_at?->toIso8601String(),
            // Waktu upload pertama hari ini & perubahan terakhir
            'created_at' => $log->created_at->toIso8601String(),
            'updated_at' => $log->updated_at->toIso8601String(),
        ];
    }
}
