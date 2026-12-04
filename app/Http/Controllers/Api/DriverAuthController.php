<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Driver\DriverLoginRequest;
use App\Models\Driver;
use App\Models\ServiceRequest;
use App\Support\ActivityLogger;
use App\Support\DriverToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Login aplikasi PWA driver dengan token JWT (header "Authorization: Bearer <token>").
 */
class DriverAuthController extends Controller
{
    public function login(DriverLoginRequest $request): JsonResponse
    {
        $driver = $request->authenticate();
        ['token' => $token, 'expires_in' => $expiresIn] = DriverToken::issue($driver);

        // Login dengan token belum mengisi guard, jadi pelakunya dikirim langsung.
        // Logout driver tidak dicatat: token stateless, logout hanya menghapus token di PWA.
        ActivityLogger::log('login', 'auth', 'login ke aplikasi driver', $driver);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $expiresIn,
            'driver' => $this->driverData($driver),
        ]);
    }

    /**
     * Data driver pemilik token.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'driver' => $this->driverData($request->user('driver')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function driverData(Driver $driver): array
    {
        return [
            'id' => $driver->id,
            'username' => $driver->username,
            'fullname' => $driver->fullname,
            'position' => $driver->position,
            'photo_url' => $driver->photo ? Storage::disk('public')->url($driver->photo) : null,
            // Untuk menampilkan/menyembunyikan aksi di PWA, contoh "service-requests:approve" (Driver::permissionKeys())
            'permissions' => $driver->permissionKeys(),
            // Badge "Perlu approve": pengajuan driver biasa yang menunggu keputusan (pengajuan supervisor diputuskan admin); null jika bukan supervisor
            'pending_approval_count' => $driver->isSupervisor()
                ? ServiceRequest::pending()->forSupervisorApproval()->count()
                : null,
        ];
    }
}
