<?php

namespace App\Http\Controllers\Vehicle;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vehicle\VehicleIndexRequest;
use App\Http\Requests\Vehicle\VehicleRequest;
use App\Models\Location;
use App\Models\Vehicle;
use App\Support\Pagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class VehicleController extends Controller
{
    /**
     * Folder foto kendaraan di disk "public".
     */
    private const PHOTO_DIR = 'vehicles';

    private const PER_PAGE = 15;

    /**
     * Daftar kendaraan dengan pencarian, filter lokasi, dan pagination di server.
     */
    public function index(VehicleIndexRequest $request): Response|RedirectResponse
    {
        $filters = $request->filters();

        $vehicles = Vehicle::query()
            ->search($filters['q'])
            ->when($filters['location'] === VehicleIndexRequest::NO_LOCATION, fn (Builder $query) => $query->whereNull('location_id'))
            ->when(ctype_digit($filters['location']), fn (Builder $query) => $query->where('location_id', (int) $filters['location']))
            ->with('location:id,name')
            ->orderBy('plate_number')
            ->orderBy('id')
            ->paginate(self::PER_PAGE, ['id', 'plate_number', 'brand_model', 'location_id', 'photo', 'created_at'])
            ->withQueryString();

        if (Pagination::isOutOfRange($vehicles)) {
            return to_route('vehicles.index', [...$request->query(), 'page' => $vehicles->lastPage()]);
        }

        return Inertia::render('fleet', [
            'vehicles' => Pagination::props($vehicles, fn (Vehicle $vehicle) => [
                'id' => $vehicle->id,
                'plate_number' => $vehicle->plate_number,
                'brand_model' => $vehicle->brand_model,
                'location_id' => $vehicle->location_id,
                'location_name' => $vehicle->location?->name,
                'photo_url' => $vehicle->photo ? Storage::disk('public')->url($vehicle->photo) : null,
                'created_at' => $vehicle->created_at?->toIso8601String(),
            ]),
            'filters' => $filters,
            // Pilihan lokasi di form & filter kendaraan
            // Closure: tidak dimuat ulang saat filter/halaman berganti atau polling lonceng
            'locations' => fn () => Location::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(VehicleRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['plate_number', 'brand_model', 'location_id']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store(self::PHOTO_DIR, 'public');
        }

        Vehicle::create($data);

        return back(fallback: route('vehicles.index'));
    }

    public function update(VehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $oldPhoto = $vehicle->photo;

        $vehicle->fill($request->safe()->only(['plate_number', 'brand_model', 'location_id']));

        if ($request->hasFile('photo')) {
            $vehicle->photo = $request->file('photo')->store(self::PHOTO_DIR, 'public');
        } elseif ($request->boolean('remove_photo')) {
            $vehicle->photo = null;
        }

        $vehicle->save();

        // File lama dihapus setelah data tersimpan agar tidak hilang jika penyimpanan gagal
        if ($oldPhoto && $oldPhoto !== $vehicle->photo) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return back(fallback: route('vehicles.index'));
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        $vehicle->delete();

        if ($vehicle->photo) {
            Storage::disk('public')->delete($vehicle->photo);
        }

        return back(fallback: route('vehicles.index'));
    }
}
