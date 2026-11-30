<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Aksi menu lonceng untuk notifikasi milik user yang login.
 */
class NotificationController extends Controller
{
    /**
     * Tandai satu notifikasi dibaca lalu buka halaman tujuannya (atau kembali bila tidak ada).
     */
    public function read(Request $request, string $notification): RedirectResponse
    {
        // Lewat relasi user agar notifikasi milik user lain dianggap tidak ada (404)
        $notification = $request->user()->notifications()->findOrFail($notification);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        // Hanya path di aplikasi ini ("/..."), bukan URL luar atau "//host"
        return is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//')
            ? redirect($url)
            : back();
    }

    /**
     * Tandai semua notifikasi yang belum dibaca sebagai dibaca.
     */
    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
