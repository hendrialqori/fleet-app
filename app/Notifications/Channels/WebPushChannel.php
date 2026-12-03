<?php

namespace App\Notifications\Channels;

use App\Models\Driver;
use App\Models\User;
use App\Support\WebPush;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Saluran notifikasi Web Push ke semua perangkat penerima: browser user admin (push_subscriptions)
 * atau HP driver di PWA (driver_push_subscriptions). Notifikasi yang memakainya menyediakan
 * toWebPush($notifiable): array{payload: array, options?: array}.
 * Langganan yang sudah mati (404/410) dihapus; kegagalan lain hanya dicatat di log.
 */
class WebPushChannel
{
    public function send(User|Driver $notifiable, Notification $notification): void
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
        if ($expired !== []) {
            $notifiable->pushSubscriptions()->whereKey($expired)->delete();
        }

        foreach ($results as $id => $result) {
            if (! $result['ok'] && ! $result['expired']) {
                Log::warning('Web Push gagal dikirim', [
                    'subscription_id' => $id,
                    'notifiable' => $notifiable::class.':'.$notifiable->getKey(),
                    'notification' => $notification::class,
                ] + $result);
            }
        }
    }
}
