<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * Master kendaraan untuk aplikasi PWA pengemudi: dipakai memilih no polisi sebelum upload log hari ini.
 */
class DriverVehicleController extends Controller
{
    /**
     * Semua kendaraan (tidak dipaginasi), urut no polisi, langsung berupa array.
     */
    public function index(): JsonResponse
    {
        $vehicles = Vehicle::query()
            ->select(['id', 'plate_number', 'brand_model', 'location_id', 'photo'])
            ->with('location:id,name')
            ->orderBy('plate_number')
            ->get()
            ->map(fn (Vehicle $vehicle) => [
                'id' => $vehicle->id,
                'plate_number' => $vehicle->plate_number,
                'brand_model' => $vehicle->brand_model,
                'location' => $vehicle->location
                    ? ['id' => $vehicle->location->id, 'name' => $vehicle->location->name]
                    : null,
                'photo_url' => $vehicle->photo ? Storage::disk('public')->url($vehicle->photo) : null,
            ]);

        return response()->json($vehicles);
    }
}
