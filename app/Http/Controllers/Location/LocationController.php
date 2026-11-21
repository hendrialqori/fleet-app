<?php

namespace App\Http\Controllers\Location;

use App\Http\Controllers\Controller;
use App\Http\Requests\Location\DeleteLocationRequest;
use App\Http\Requests\Location\LocationRequest;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LocationController extends Controller
{
    public function index(): Response
    {
        $locations = Location::query()
            ->withCount('vehicles')
            ->orderBy('name')
            ->get(['id', 'name', 'address', 'created_at'])
            ->map(fn (Location $location) => [
                'id' => $location->id,
                'name' => $location->name,
                'address' => $location->address,
                'vehicles_count' => $location->vehicles_count,
                'created_at' => $location->created_at?->toIso8601String(),
            ]);

        return Inertia::render('location', [
            'locations' => $locations,
        ]);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        Location::create($request->safe()->only(['name', 'address']));

        return to_route('locations.index');
    }

    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        $location->update($request->safe()->only(['name', 'address']));

        return to_route('locations.index');
    }

    /**
     * Lokasi yang masih dipakai kendaraan ditolak di DeleteLocationRequest.
     */
    public function destroy(DeleteLocationRequest $request, Location $location): RedirectResponse
    {
        $location->delete();

        return to_route('locations.index');
    }
}
