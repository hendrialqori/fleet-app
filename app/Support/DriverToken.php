<?php

namespace App\Support;

use App\Models\Driver;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Throwable;

/**
 * Membuat dan membaca token JWT (HS256) untuk login driver di aplikasi PWA.
 */
class DriverToken
{
    private const ALGORITHM = 'HS256';

    /**
     * Penanda agar token driver tidak tertukar dengan token jenis lain di masa depan.
     */
    private const AUDIENCE = 'driver';

    /**
     * @return array{token: string, expires_in: int}
     */
    public static function issue(Driver $driver): array
    {
        $ttlSeconds = config('jwt.ttl') * 60;
        $now = now()->getTimestamp();

        $token = JWT::encode([
            'iss' => config('app.url'),
            'aud' => self::AUDIENCE,
            'sub' => (string) $driver->getKey(),
            'iat' => $now,
            'exp' => $now + $ttlSeconds,
        ], self::secret(), self::ALGORITHM);

        return ['token' => $token, 'expires_in' => $ttlSeconds];
    }

    /**
     * ID driver dari token, atau null jika token tidak valid, kedaluwarsa, atau bukan token driver.
     */
    public static function driverId(string $token): ?int
    {
        // Cek iat/exp memakai jam aplikasi (sama dengan saat token dibuat di issue()), bukan time() sistem
        JWT::$timestamp = now()->getTimestamp();

        try {
            $payload = JWT::decode($token, new Key(self::secret(), self::ALGORITHM));
        } catch (Throwable) {
            return null;
        } finally {
            JWT::$timestamp = null;
        }

        if (($payload->aud ?? null) !== self::AUDIENCE || ! is_numeric($payload->sub ?? null)) {
            return null;
        }

        return (int) $payload->sub;
    }

    private static function secret(): string
    {
        return (string) config('jwt.secret');
    }
}
