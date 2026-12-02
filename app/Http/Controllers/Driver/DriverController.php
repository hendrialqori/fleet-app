<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Http\Requests\Driver\DriverRequest;
use App\Models\Driver;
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

    public function index(): Response
    {
        $drivers = Driver::query()
            ->orderBy('fullname')
            ->get(['id', 'username', 'fullname', 'position', 'password', 'verified_at', 'photo', 'created_at'])
            ->map(fn (Driver $driver) => [
                'id' => $driver->id,
                'username' => $driver->username,
                'fullname' => $driver->fullname,
                'position' => $driver->position,
                // Plain text, ditampilkan di form edit agar admin bisa melihat/memberi tahu driver
                'password' => $driver->password,
                'verified_at' => $driver->verified_at?->toIso8601String(),
                'photo_url' => $driver->photo ? Storage::disk('public')->url($driver->photo) : null,
                'created_at' => $driver->created_at?->toIso8601String(),
            ]);

        return Inertia::render('driver', [
            'drivers' => $drivers,
        ]);
    }

    public function store(DriverRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['username', 'fullname', 'position', 'password']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store(self::PHOTO_DIR, 'public');
        }

        Driver::create($data);

        return to_route('drivers.index');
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

        return to_route('drivers.index');
    }

    public function destroy(Driver $driver): RedirectResponse
    {
        $driver->delete();

        if ($driver->photo) {
            Storage::disk('public')->delete($driver->photo);
        }

        return to_route('drivers.index');
    }
}
