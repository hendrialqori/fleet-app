<?php

use App\Support\WebPush;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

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
