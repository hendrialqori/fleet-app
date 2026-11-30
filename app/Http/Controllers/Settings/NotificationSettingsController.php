<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengaturan > Notifikasi: notifikasi browser milik user yang login. Terbuka untuk semua user.
 */
class NotificationSettingsController extends Controller
{
    public function index(Request $request): Response
    {
        $devices = $request->user()->pushSubscriptions()
            ->latest('updated_at')
            ->get(['id', 'endpoint', 'user_agent', 'created_at', 'updated_at'])
            ->map(fn (PushSubscription $subscription) => [
                'id' => $subscription->id,
                // Untuk menandai baris "Browser ini" di halaman
                'endpoint' => $subscription->endpoint,
                'label' => $subscription->deviceLabel(),
                'created_at' => $subscription->created_at->toIso8601String(),
                'updated_at' => $subscription->updated_at->toIso8601String(),
            ]);

        return Inertia::render('settings/notifications', ['devices' => $devices]);
    }
}
