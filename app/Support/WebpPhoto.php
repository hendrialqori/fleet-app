<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Simpan foto upload sebagai WebP terkompres: sisi terpanjang paling besar MAX_SIZE piksel, kualitas QUALITY,
 * orientasi EXIF sudah diterapkan dan metadata (termasuk lokasi GPS) terbuang. Foto kamera HP 3–5 MB
 * biasanya menjadi ±150–400 KB. Butuh GD dengan dukungan WebP; jika tidak bisa (GD tanpa WebP,
 * gambar rusak/terlalu besar), file aslinya yang disimpan agar upload tetap berhasil.
 */
final class WebpPhoto
{
    /**
     * Sisi terpanjang dalam piksel: cukup untuk membaca nota/odometer saat diperbesar di layar.
     */
    public const MAX_SIZE = 1600;

    public const QUALITY = 80;

    private const DISK = 'public';

    /**
     * Simpan foto di $folder (disk "public"); mengembalikan path file yang tersimpan.
     */
    public static function store(UploadedFile $file, string $folder): string
    {
        $webp = self::encode((string) $file->get());

        if ($webp === null) {
            return $file->store($folder, self::DISK);
        }

        $path = $folder.'/'.Str::random(40).'.webp';
        Storage::disk(self::DISK)->put($path, $webp);

        return $path;
    }

    /**
     * Isi file gambar menjadi WebP terkompres; null jika tidak bisa.
     */
    public static function encode(string $contents): ?string
    {
        if (! function_exists('imagewebp')) {
            return null;
        }

        try {
            $image = RasterImage::decode($contents);

            if ($image === null) {
                return null;
            }

            $resized = RasterImage::scaleDown($image, self::MAX_SIZE);

            ob_start();
            $encoded = imagewebp($resized, null, self::QUALITY);
            $webp = (string) ob_get_clean();

            return $encoded && $webp !== '' ? $webp : null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
