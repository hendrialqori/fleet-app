<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Http\Requests\Driver\DriverIndexRequest;
use App\Http\Requests\Driver\DriverRequest;
use App\Models\Driver;
use App\Support\ActiveCounts;
use App\Support\Pagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DriverController extends Controller
{
    /**
     * Folder foto driver di disk "public".
     */
    private const PHOTO_DIR = 'drivers';

    private const PER_PAGE = 15;

    /**
     * Daftar driver dengan filter status aktif, pencarian, dan pagination di server.
     */
    public function index(DriverIndexRequest $request): Response|RedirectResponse
    {
        $filters = $request->filters();

        // Jumlah per tab dihitung dari hasil pencarian agar badge tab mengikuti filter
        $filtered = fn (): Builder => Driver::query()->search($filters['q']);

        $drivers = $filtered()
            ->when($filters['tab'] !== 'all', fn (Builder $query) => $query->verified($filters['tab'] === 'active'))
            ->orderBy('fullname')
            ->orderBy('id')
            ->paginate(self::PER_PAGE, ['id', 'username', 'fullname', 'position', 'password', 'verified_at', 'photo', 'created_at'])
            ->withQueryString();

        if (Pagination::isOutOfRange($drivers)) {
            return to_route('drivers.index', [...$request->query(), 'page' => $drivers->lastPage()]);
        }

        return Inertia::render('driver', [
            'drivers' => Pagination::props($drivers, fn (Driver $driver) => [
                'id' => $driver->id,
                'username' => $driver->username,
                'fullname' => $driver->fullname,
                'position' => $driver->position,
                // Plain text, ditampilkan di form edit agar admin bisa melihat/memberi tahu driver
                'password' => $driver->password,
                'verified_at' => $driver->verified_at?->toIso8601String(),
                'photo_url' => $driver->photo ? Storage::disk('public')->url($driver->photo) : null,
                'created_at' => $driver->created_at?->toIso8601String(),
            ]),
            // Closure: tidak dihitung saat reload sebagian (mis. polling lonceng) yang tidak memintanya
            'counts' => fn () => ActiveCounts::of($filtered(), 'verified_at'),
            'filters' => $filters,
        ]);
    }

    public function store(DriverRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['username', 'fullname', 'position', 'password']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store(self::PHOTO_DIR, 'public');
        }

        Driver::create($data);

        return back(fallback: route('drivers.index'));
    }

    public function update(DriverRequest $request, Driver $driver): RedirectResponse
    {
        $oldPhoto = $driver->photo;

        $driver->fill($request->safe()->only(['username', 'fullname', 'position']));

        // Password hanya diganti jika diisi; disimpan apa adanya (plain text)
        if ($request->filled('password')) {
            $driver->password = $request->validated('password');
        }

        if ($request->hasFile('photo')) {
            $driver->photo = $request->file('photo')->store(self::PHOTO_DIR, 'public');
        } elseif ($request->boolean('remove_photo')) {
            $driver->photo = null;
        }

        $driver->save();

        // File lama dihapus setelah data tersimpan agar tidak hilang jika penyimpanan gagal
        if ($oldPhoto && $oldPhoto !== $driver->photo) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return back(fallback: route('drivers.index'));
    }

    public function destroy(Driver $driver): RedirectResponse
    {
        $driver->delete();

        if ($driver->photo) {
            Storage::disk('public')->delete($driver->photo);
        }

        return back(fallback: route('drivers.index'));
    }
}
