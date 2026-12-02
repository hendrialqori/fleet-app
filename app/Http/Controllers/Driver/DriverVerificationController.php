<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use Illuminate\Http\RedirectResponse;

class DriverVerificationController extends Controller
{
    /**
     * Aktifkan driver agar bisa login di aplikasi PWA.
     * Driver yang sudah aktif tidak diubah, jadi tanggal verifikasi awal tetap tersimpan.
     */
    public function store(Driver $driver): RedirectResponse
    {
        if (! $driver->isVerified()) {
            // verified_at sengaja tidak ada di $fillable, jadi diisi lewat forceFill
            $driver->forceFill(['verified_at' => now()])->save();
        }

        return back(fallback: route('drivers.index'));
    }

    /**
     * Nonaktifkan driver: hapus tanda verifikasinya sehingga tidak bisa login.
     */
    public function destroy(Driver $driver): RedirectResponse
    {
        $driver->forceFill(['verified_at' => null])->save();

        return back(fallback: route('drivers.index'));
    }
}
