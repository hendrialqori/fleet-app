<?php

namespace App\Support;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\HandlerStack;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush as Client;
use RuntimeException;
use Throwable;

/**
 * Pembungkus minishlink/web-push untuk mengirim notifikasi Web Push ke PWA driver.
 *
 * Langganan berupa array atau objek dengan `endpoint`, `p256dh`, `auth`
 * (bentuk PushSubscription.toJSON() di browser, `keys.p256dh` / `keys.auth`, juga diterima).
 */
class WebPush
{
    /** Host layanan push resmi; endpoint lain ditolak agar server tidak bisa disuruh POST ke mana saja (SSRF). */
    private const ALLOWED_HOSTS = ['fcm.googleapis.com', 'android.googleapis.com', 'updates.push.services.mozilla.com'];

    private const ALLOWED_HOST_SUFFIXES = ['.push.services.mozilla.com', '.push.apple.com', '.notify.windows.com'];

    /** Handler Guzzle pengganti, hanya untuk tes (lihat fakeHttp()). */
    private static ?HandlerStack $handler = null;

    /**
     * Ganti pengiriman HTTP di tes, mis. HandlerStack::create(new MockHandler([...])); null = kembali normal.
     */
    public static function fakeHttp(?HandlerStack $handler): void
    {
        self::$handler = $handler;
    }

    public static function enabled(): bool
    {
        return (bool) config('webpush.enabled')
            && filled(config('webpush.public_key'))
            && filled(config('webpush.private_key'))
            && filled(config('webpush.subject'));
    }

    /**
     * Kunci publik VAPID untuk `applicationServerKey` di browser.
     */
    public static function publicKey(): ?string
    {
        return config('webpush.public_key') ?: null;
    }

    /**
     * @return array{publicKey: string, privateKey: string}
     */
    public static function generateKeys(): array
    {
        return VAPID::createVapidKeys();
    }

    /**
     * Kirim satu pesan ke banyak langganan. Hasil berindeks sama dengan $subscriptions;
     * `expired` true (404/410) berarti langganan sudah mati dan sebaiknya dihapus.
     *
     * @param  iterable<array-key, array<string, mixed>|object>  $subscriptions
     * @param  array<string, mixed>  $payload  dibaca service worker, mis. ['title' => ..., 'body' => ..., 'url' => ...]
     * @param  array{TTL?: int, urgency?: string, topic?: string}  $options
     * @return array<array-key, array{ok: bool, expired: bool, status: int, error: ?string}>
     */
    public static function send(iterable $subscriptions, array $payload, array $options = []): array
    {
        if (! self::enabled()) {
            throw new RuntimeException('Web Push belum diatur: isi VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY, dan VAPID_SUBJECT.');
        }

        $client = new Client(
            ['VAPID' => [
                'subject' => config('webpush.subject'),
                'publicKey' => config('webpush.public_key'),
                'privateKey' => config('webpush.private_key'),
            ]],
            $options + ['TTL' => 3600, 'urgency' => 'normal'],
            // sendRequest() PSR-18 milik Guzzle tidak mengikuti redirect, jadi cek endpoint tidak bisa dilewati
            new GuzzleClient(['handler' => self::$handler, 'timeout' => 10, 'connect_timeout' => 5]),
        );
        $client->setReuseVAPIDHeaders(true);

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $results = [];
        $queued = [];

        foreach ($subscriptions as $key => $subscription) {
            $endpoint = data_get($subscription, 'endpoint');
            $p256dh = data_get($subscription, 'p256dh') ?? data_get($subscription, 'keys.p256dh');
            $auth = data_get($subscription, 'auth') ?? data_get($subscription, 'keys.auth');

            // Kunci rusak membuat enkripsi gagal untuk seluruh batch, jadi disaring di sini
            if (! self::isValidEndpoint($endpoint) || ! self::isValidKeys($p256dh, $auth)) {
                $results[$key] = self::result(0, 'Endpoint atau kunci langganan tidak valid.');

                continue;
            }

            $client->queueNotification(new Subscription(
                $endpoint,
                $p256dh,
                $auth,
                'aes128gcm',
            ), $json);
            $results[$key] = null; // tempat hasil, menjaga urutan masukan
            $queued[] = $key;
        }

        // flush() mengirim berurutan sesuai antrean, jadi laporan ke-n milik $queued[n]
        try {
            $i = 0;
            foreach ($client->flush() as $report) {
                $results[$queued[$i++]] = self::result((int) $report->getResponse()?->getStatusCode(), $report->isSuccess() ? null : $report->getReason());
            }
        } catch (Throwable $e) {
            // mis. kunci langganan rusak saat dienkripsi: sisa antrean dianggap gagal
            foreach ($queued as $key) {
                $results[$key] ??= self::result(0, $e->getMessage());
            }
        }

        return $results;
    }

    /**
     * Endpoint langganan aman dikirimi: https, port 443, dan host milik layanan push resmi.
     */
    public static function isValidEndpoint(mixed $url): bool
    {
        if (! is_string($url) || strlen($url) > 1000 || preg_match('/[\x00-\x20\x7f]/', $url)) {
            return false;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https' || empty($parts['host']) || empty($parts['path'])
            || isset($parts['user']) || isset($parts['pass']) || (isset($parts['port']) && $parts['port'] !== 443)) {
            return false;
        }

        $host = strtolower($parts['host']);

        return in_array($host, self::ALLOWED_HOSTS, true)
            || collect(self::ALLOWED_HOST_SUFFIXES)->contains(fn ($suffix) => str_ends_with($host, $suffix));
    }

    /**
     * Bentuk kunci langganan benar: p256dh titik P-256 65 byte (awalan 0x04), auth 16 byte.
     */
    public static function isValidKeys(mixed $p256dh, mixed $auth): bool
    {
        $point = self::b64uDecode($p256dh);

        return $point !== null && strlen($point) === 65 && $point[0] === "\x04"
            && strlen((string) self::b64uDecode($auth)) === 16;
    }

    private static function b64uDecode(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^[A-Za-z0-9_-]+=*$/', $value)) {
            return null;
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }

    /**
     * @return array{ok: bool, expired: bool, status: int, error: ?string}
     */
    private static function result(int $status, ?string $error): array
    {
        return [
            'ok' => $status >= 200 && $status < 300,
            'expired' => in_array($status, [404, 410], true),
            'status' => $status,
            'error' => $error,
        ];
    }
}
