<?php

namespace App\Support;

/**
 * Nomor polisi dalam format baku, dipakai di form kendaraan (admin) dan upload log aktivitas (PWA).
 */
class PlateNumber
{
    /**
     * Format baku: kode wilayah (1-2 huruf), nomor (1-4 angka), dan huruf seri opsional (1-3 huruf),
     * dipisah satu spasi. Contoh "KB 8082 CG", "B 9026 VCF".
     */
    public const PATTERN = '/^[A-Z]{1,2} \d{1,4}( [A-Z]{1,3})?$/';

    /**
     * Bakukan huruf besar dan spasi agar penulisan berbeda dianggap sama,
     * contoh "kb8082cg" / "KB  8082 cg" -> "KB 8082 CG". Format yang tidak dikenali
     * dikembalikan dalam huruf besar tanpa spasi (lalu ditolak oleh validasi PATTERN).
     */
    public static function normalize(string $value): string
    {
        $compact = strtoupper(preg_replace('/\s+/', '', $value));

        return preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/', $compact, $parts)
            ? trim("{$parts[1]} {$parts[2]} {$parts[3]}")
            : $compact;
    }
}
