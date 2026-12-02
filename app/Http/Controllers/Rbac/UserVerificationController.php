<?php

namespace App\Http\Controllers\Rbac;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class UserVerificationController extends Controller
{
    /**
     * Aktifkan (verifikasi) user secara manual oleh admin.
     * User yang sudah terverifikasi tidak diubah, jadi tanggal verifikasi awal tetap tersimpan.
     */
    public function store(User $user): RedirectResponse
    {
        if ($user->email_verified_at === null) {
            // email_verified_at sengaja tidak ada di $fillable, jadi diisi lewat forceFill
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return back(fallback: route('users.index'));
    }

    /**
     * Nonaktifkan user: hapus tanda verifikasinya sehingga kembali "Belum aktif".
     */
    public function destroy(User $user): RedirectResponse
    {
        $user->forceFill(['email_verified_at' => null])->save();

        return back(fallback: route('users.index'));
    }
}
