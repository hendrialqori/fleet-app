<?php

namespace App\Models\Concerns;

/**
 * Bagian bersama langganan Web Push user admin (PushSubscription) dan driver (DriverPushSubscription):
 * kolom endpoint, endpoint_hash, p256dh, auth, user_agent.
 */
trait IsPushSubscription
{
    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }

    /**
     * Nama perangkat yang mudah dibaca dari user agent, contoh "Chrome di Windows".
     */
    public function deviceLabel(): string
    {
        $agent = (string) $this->user_agent;

        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Browser',
        };

        $os = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };

        return $os ? "{$browser} di {$os}" : $browser;
    }
}
