<?php

namespace App\Notifications\Channels;

use App\Models\PushSubscription;
use App\Models\User;
use App\Support\WebPush;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Saluran notifikasi browser (Web Push) ke semua perangkat user. Notifikasi yang memakainya
 * menyediakan toWebPush($notifiable): array{payload: array, options?: array}.
 * Langganan yang sudah mati (404/410) dihapus; kegagalan lain hanya dicatat di log.
 */
class WebPushChannel
{
    public function send(User $notifiable, Notification $notification): void
    {
        if (! WebPush::enabled() || ! method_exists($notification, 'toWebPush')) {
            return;
        }

        $subscriptions = $notifiable->pushSubscriptions()->get(['id', 'endpoint', 'p256dh', 'auth'])->keyBy('id');
        if ($subscriptions->isEmpty()) {
            return;
        }

        $message = $notification->toWebPush($notifiable);
        $results = WebPush::send($subscriptions, $message['payload'], $message['options'] ?? []);

        $expired = array_keys(array_filter($results, fn (array $result) => $result['expired']));
        PushSubscription::whereKey($expired)->delete();

        foreach ($results as $id => $result) {
            if (! $result['ok'] && ! $result['expired']) {
                Log::warning('Web Push gagal dikirim', ['push_subscription_id' => $id, 'notification' => $notification::class] + $result);
            }
        }
    }
}
