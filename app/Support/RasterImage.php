<?php

namespace App\Support;

use GdImage;

/**
 * Decode dan perkecil foto dengan GD; dipakai thumbnail (ImageThumbnail), kompresi WebP (WebpPhoto) dan lampiran foto PDF (ServiceRequestPdf).
 */
final class RasterImage
{
    /**
     * Foto lebih besar dari ini dilewati agar decoding tidak menghabiskan memori PHP (±4 byte per piksel).
     */
    private const MAX_SOURCE_PIXELS = 60_000_000;

    /**
     * Decode isi file gambar; foto JPEG diputar sesuai orientasi EXIF kamera HP.
     * Null jika GD tidak aktif, bukan gambar, atau terlalu besar.
     */
    public static function decode(string $contents): ?GdImage
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $size = @getimagesizefromstring($contents);

        if ($size === false || $size[0] * $size[1] > self::MAX_SOURCE_PIXELS) {
            return null;
        }

        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            return null;
        }

        return $size[2] === IMAGETYPE_JPEG ? self::applyOrientation($image, $contents) : $image;
    }

    /**
     * Perkecil agar sisi terpanjang paling besar $maxSize piksel (gambar kecil tidak diperbesar).
     * $flatten: latar putih untuk keluaran JPEG (tidak punya transparansi); selain itu transparansi dipertahankan.
     */
    public static function scaleDown(GdImage $image, int $maxSize, bool $flatten = false): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxSize / max($width, $height));

        $canvas = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));

        if ($flatten) {
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        } else {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        }

        imagecopyresampled($canvas, $image, 0, 0, 0, 0, imagesx($canvas), imagesy($canvas), $width, $height);

        return $canvas;
    }

    /**
     * Masukkan gambar utuh (tidak terpotong) ke kanvas $width × $height berlatar warna $background,
     * di tengah. Dipakai lampiran foto PDF agar kotak foto seragam walau fotonya tegak/mendatar.
     *
     * @param  array{int, int, int}  $background  RGB
     */
    public static function fitInto(GdImage $image, int $width, int $height, array $background = [255, 255, 255]): GdImage
    {
        $scale = min($width / imagesx($image), $height / imagesy($image));
        $fittedWidth = max(1, (int) round(imagesx($image) * $scale));
        $fittedHeight = max(1, (int) round(imagesy($image) * $scale));

        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, ...$background));
        imagecopyresampled(
            $canvas, $image,
            intdiv($width - $fittedWidth, 2), intdiv($height - $fittedHeight, 2), 0, 0,
            $fittedWidth, $fittedHeight, imagesx($image), imagesy($image),
        );

        return $canvas;
    }

    /**
     * Putar foto sesuai orientasi EXIF kamera HP (browser melakukannya otomatis untuk foto asli, GD tidak).
     */
    private static function applyOrientation(GdImage $image, string $contents): GdImage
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
