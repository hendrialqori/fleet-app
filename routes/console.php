<?php

use App\Models\DriverLog;
use App\Support\ImageThumbnail;
use App\Support\WebPush;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('webpush:vapid', function () {
    $keys = WebPush::generateKeys();

    $this->line('Salin ke .env (cukup sekali; mengganti kunci membuat semua langganan lama tidak berlaku):');
    $this->newLine();
    $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
    $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);
})->purpose('Buat pasangan kunci VAPID untuk Web Push');

Artisan::command('driver-logs:thumbnails {--force : Buat ulang thumbnail yang sudah ada}', function () {
    if (! function_exists('imagecreatefromstring')) {
        $this->error('Ekstensi PHP GD belum aktif, thumbnail tidak bisa dibuat.');

        return 1;
    }

    $created = 0;
    $failed = 0;

    DriverLog::query()->select(['id', ...DriverLog::PHOTO_COLUMNS])->chunkById(100, function ($logs) use (&$created, &$failed) {
        foreach ($logs as $log) {
            foreach (array_filter($log->only(DriverLog::PHOTO_COLUMNS)) as $path) {
                if (! $this->option('force') && Storage::disk('public')->exists(ImageThumbnail::pathFor($path))) {
                    continue;
                }

                ImageThumbnail::create($path) ? $created++ : $failed++;
            }
        }
    });

    $this->info("Thumbnail dibuat: {$created}, gagal (file hilang / bukan gambar / terlalu besar): {$failed}.");

    return 0;
})->purpose('Buat thumbnail foto log aktivitas pengemudi yang belum punya thumbnail');
