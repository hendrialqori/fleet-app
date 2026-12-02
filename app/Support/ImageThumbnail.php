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

    /**
     * Foto lebih besar dari ini dilewati agar decoding tidak menghabiskan memori PHP (±4 byte per piksel).
     */
    private const MAX_SOURCE_PIXELS = 60_000_000;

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
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        try {
            $contents = Storage::disk(self::DISK)->get($path);
            $size = $contents === null ? false : getimagesizefromstring($contents);

            if ($size === false || $size[0] * $size[1] > self::MAX_SOURCE_PIXELS) {
                return null;
            }

            $image = imagecreatefromstring($contents);

            if ($image === false) {
                return null;
            }

            if ($size[2] === IMAGETYPE_JPEG) {
                $image = self::applyOrientation($image, $contents);
            }
            $width = imagesx($image);
            $height = imagesy($image);
            $scale = min(1, self::MAX_SIZE / max($width, $height));

            $thumbnail = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
            // Latar putih untuk PNG/WEBP transparan, karena JPEG tidak punya transparansi
            imagefill($thumbnail, 0, 0, imagecolorallocate($thumbnail, 255, 255, 255));
            imagecopyresampled($thumbnail, $image, 0, 0, 0, 0, imagesx($thumbnail), imagesy($thumbnail), $width, $height);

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

    /**
     * Putar foto sesuai orientasi EXIF kamera HP (browser melakukannya otomatis untuk foto asli, GD tidak).
     */
    private static function applyOrientation(\GdImage $image, string $contents): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($contents));
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }
}
