<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengaturan > Profil: data akun user yang login, ubah nama, dan ganti password. Terbuka untuk semua user.
 */
class ProfileSettingsController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('settings/profile', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles()->orderBy('name')->pluck('name'),
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Ubah nama; dicatat otomatis di log aktivitas lewat trait LogsActivity (hanya jika namanya berubah).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->update($request->safe()->only(['name']));

        return back();
    }

    /**
     * Ganti password (cast "hashed" meng-hash otomatis). Password tidak ada di activityFields(),
     * jadi dicatat manual tanpa isinya.
     */
    public function updatePassword(PasswordUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->password = $request->validated('password');
        $user->save();
        $request->clearRateLimit();

        ActivityLogger::log('update', $user->activityModule(), 'mengubah password akunnya');

        return back();
    }
}
