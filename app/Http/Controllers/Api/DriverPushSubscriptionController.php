<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PushSubscription\DestroyPushSubscriptionRequest;
use App\Http\Requests\PushSubscription\StorePushSubscriptionRequest;
use App\Models\Driver;
use App\Models\DriverPushSubscription;
use App\Support\WebPush;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Langganan Web Push HP/browser aplikasi PWA driver. Validasi sama dengan langganan admin
 * (StorePushSubscriptionRequest: hanya layanan push resmi). Lihat docs/api/driver-notifications.md.
 */
class DriverPushSubscriptionController extends Controller
{
    /**
     * Kunci publik VAPID untuk pushManager.subscribe({ applicationServerKey }); null jika Web Push belum diatur.
     */
    public function publicKey(): JsonResponse
    {
        return response()->json(['public_key' => WebPush::enabled() ? WebPush::publicKey() : null]);
    }

    /**
     * Simpan atau perbarui langganan HP ini. Endpoint yang sudah terdaftar dipindahkan ke driver yang login,
     * agar notifikasi driver sebelumnya tidak muncul di HP yang kini dipakai driver lain.
     */
    public function store(StorePushSubscriptionRequest $request): Response
    {
        $endpoint = $request->validated('endpoint');

        DriverPushSubscription::updateOrCreate(
            ['endpoint_hash' => DriverPushSubscription::hashEndpoint($endpoint)],
            [
                'driver_id' => $this->driver($request)->id,
                'endpoint' => $endpoint,
                'p256dh' => $request->validated('keys.p256dh'),
                'auth' => $request->validated('keys.auth'),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ],
        );

        return response()->noContent();
    }

    /**
     * Hapus langganan HP ini (hanya milik driver yang login), mis. saat logout atau notifikasi dimatikan.
     */
    public function destroy(DestroyPushSubscriptionRequest $request): Response
    {
        $this->driver($request)->pushSubscriptions()
            ->where('endpoint_hash', DriverPushSubscription::hashEndpoint($request->validated('endpoint')))
            ->delete();

        return response()->noContent();
    }

    /**
     * Kirim push uji ke semua HP driver yang login, langsung (tanpa queue) agar hasilnya terlihat.
     * Langganan yang sudah mati dihapus.
     */
    public function test(Request $request): JsonResponse
    {
        $driver = $this->driver($request);
        $subscriptions = $driver->pushSubscriptions()->get(['id', 'endpoint', 'p256dh', 'auth'])->keyBy('id');

        if ($subscriptions->isEmpty() || ! WebPush::enabled()) {
            return response()->json(['sent' => 0, 'failed' => 0, 'expired' => 0]);
        }

        $results = collect(WebPush::send($subscriptions, [
            'title' => 'Notifikasi uji',
            'body' => 'Notifikasi aplikasi Fleet Driver sudah aktif di HP ini.',
            'type' => 'test',
            'service_request_id' => null,
            'tag' => 'test',
        ], ['TTL' => 300]));

        $driver->pushSubscriptions()->whereKey($results->filter(fn (array $result) => $result['expired'])->keys())->delete();

        return response()->json([
            'sent' => $results->where('ok', true)->count(),
            'failed' => $results->filter(fn (array $result) => ! $result['ok'] && ! $result['expired'])->count(),
            'expired' => $results->where('expired', true)->count(),
        ]);
    }

    private function driver(Request $request): Driver
    {
        /** @var Driver */
        return $request->user('driver');
    }
}
