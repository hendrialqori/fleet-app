<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Thumbnail JPEG kecil untuk foto di disk "public" (butuh ekstensi GD), dipakai tabel agar browser
 * tidak memuat & men-decode foto kamera HP berukuran penuh. Thumbnail disimpan di folder "thumbs"
 * di samping fotonya: "driver-logs/2026-11/abc.jpg" -> "driver-logs/2026-11/thumbs/abc.jpg".
 * Jika thumbnail tidak bisa dibuat (mis. GD tidak aktif), url() memakai foto aslinya.
 */
final class ImageThumbnail
{
    /**
     * Sisi terpanjang thumbnail dalam piksel (cukup tajam untuk thumbnail tabel di layar retina).
     */
    public const MAX_SIZE = 240;

    public const QUALITY = 75;

    private const DISK = 'public';

    public static function pathFor(string $path): string
    {
        $directory = pathinfo($path, PATHINFO_DIRNAME);

        return ($directory === '.' ? '' : $directory.'/').'thumbs/'.pathinfo($path, PATHINFO_FILENAME).'.jpg';
    }

    /**
     * Buat (atau timpa) thumbnail foto; mengembalikan path-nya, atau null jika gagal.
     */
    public static function create(string $path): ?string
    {
        try {
            $contents = Storage::disk(self::DISK)->get($path);
            $image = $contents === null ? null : RasterImage::decode($contents);

            if ($image === null) {
                return null;
            }

            // Latar putih untuk PNG/WEBP transparan, karena JPEG tidak punya transparansi
            $thumbnail = RasterImage::scaleDown($image, self::MAX_SIZE, flatten: true);

            ob_start();
            imagejpeg($thumbnail, null, self::QUALITY);
            $jpeg = (string) ob_get_clean();

            $thumbnailPath = self::pathFor($path);
            Storage::disk(self::DISK)->put($thumbnailPath, $jpeg);

            return $thumbnailPath;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * URL thumbnail jika sudah ada, selain itu URL foto aslinya; null jika tidak ada foto.
     */
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $disk = Storage::disk(self::DISK);
        $thumbnailPath = self::pathFor($path);

        return $disk->url($disk->exists($thumbnailPath) ? $thumbnailPath : $path);
    }

    /**
     * Hapus foto beserta thumbnail-nya.
     *
     * @param  list<string>  $paths
     */
    public static function deleteWithOriginals(array $paths): void
    {
        $paths = array_values(array_filter($paths));

        Storage::disk(self::DISK)->delete([...$paths, ...array_map(self::pathFor(...), $paths)]);
    }
}
