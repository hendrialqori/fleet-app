<?php

namespace App\Http\Controllers\Location;

use App\Http\Controllers\Controller;
use App\Http\Requests\Location\DeleteLocationRequest;
use App\Http\Requests\Location\LocationIndexRequest;
use App\Http\Requests\Location\LocationRequest;
use App\Models\Location;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LocationController extends Controller
{
    private const PER_PAGE = 15;

    /**
     * Daftar lokasi dengan pencarian dan pagination di server.
     */
    public function index(LocationIndexRequest $request): Response|RedirectResponse
    {
        $filters = $request->filters();

        $locations = Location::query()
            ->search($filters['q'])
            ->withCount('vehicles')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE, ['id', 'name', 'address', 'created_at'])
            ->withQueryString();

        if (Pagination::isOutOfRange($locations)) {
            return to_route('locations.index', [...$request->query(), 'page' => $locations->lastPage()]);
        }

        return Inertia::render('location', [
            'locations' => Pagination::props($locations, fn (Location $location) => [
                'id' => $location->id,
                'name' => $location->name,
                'address' => $location->address,
                'vehicles_count' => $location->vehicles_count,
                'created_at' => $location->created_at?->toIso8601String(),
            ]),
            'filters' => $filters,
        ]);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        Location::create($request->safe()->only(['name', 'address']));

        return back(fallback: route('locations.index'));
    }

    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        $location->update($request->safe()->only(['name', 'address']));

        return back(fallback: route('locations.index'));
    }

    /**
     * Lokasi yang masih dipakai kendaraan ditolak di DeleteLocationRequest.
     */
    public function destroy(DeleteLocationRequest $request, Location $location): RedirectResponse
    {
        $location->delete();

        return back(fallback: route('locations.index'));
    }
}
