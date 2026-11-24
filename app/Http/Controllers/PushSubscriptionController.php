<?php

namespace App\Http\Controllers;

use App\Http\Requests\PushSubscription\DestroyPushSubscriptionRequest;
use App\Http\Requests\PushSubscription\StorePushSubscriptionRequest;
use App\Models\PushSubscription;
use App\Support\WebPush;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Langganan notifikasi browser (Web Push) untuk user admin yang login. Dipanggil dengan fetch, bukan Inertia.
 */
class PushSubscriptionController extends Controller
{
    /**
     * Simpan atau perbarui langganan browser ini. Endpoint yang sudah terdaftar dipindahkan ke user
     * yang login, agar notifikasi user sebelumnya tidak muncul di browser yang kini dipakai orang lain.
     */
    public function store(StorePushSubscriptionRequest $request): Response
    {
        $endpoint = $request->validated('endpoint');

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashEndpoint($endpoint)],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $endpoint,
                'p256dh' => $request->validated('keys.p256dh'),
                'auth' => $request->validated('keys.auth'),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ],
        );

        return response()->noContent();
    }

    /**
     * Hapus langganan browser ini (hanya milik user yang login).
     */
    public function destroy(DestroyPushSubscriptionRequest $request): Response
    {
        $request->user()->pushSubscriptions()
            ->where('endpoint_hash', PushSubscription::hashEndpoint($request->validated('endpoint')))
            ->delete();

        return response()->noContent();
    }

    /**
     * Hapus satu perangkat dari halaman Pengaturan (mis. browser yang sudah tidak dipakai).
     */
    public function destroyDevice(Request $request, int $pushSubscription): RedirectResponse
    {
        // Lewat relasi user agar perangkat milik user lain dianggap tidak ada (404)
        $request->user()->pushSubscriptions()->findOrFail($pushSubscription)->delete();

        return to_route('settings.notifications');
    }

    /**
     * Kirim notifikasi uji ke semua perangkat user yang login, langsung (tanpa queue) agar hasilnya terlihat.
     * Perangkat yang langganannya sudah mati dihapus.
     */
    public function test(Request $request): JsonResponse
    {
        $subscriptions = $request->user()->pushSubscriptions()->get(['id', 'endpoint', 'p256dh', 'auth'])->keyBy('id');

        if ($subscriptions->isEmpty() || ! WebPush::enabled()) {
            return response()->json(['sent' => 0, 'failed' => 0, 'expired' => 0]);
        }

        $results = collect(WebPush::send($subscriptions, [
            'title' => 'Notifikasi uji',
            'body' => 'Notifikasi browser Fleet App sudah aktif di perangkat ini.',
            'url' => route('settings.notifications'),
            'tag' => 'test',
        ], ['TTL' => 300]));

        PushSubscription::whereKey($results->filter(fn (array $result) => $result['expired'])->keys())->delete();

        return response()->json([
            'sent' => $results->where('ok', true)->count(),
            'failed' => $results->filter(fn (array $result) => ! $result['ok'] && ! $result['expired'])->count(),
            'expired' => $results->where('expired', true)->count(),
        ]);
    }
}
