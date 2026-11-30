<?php

return [

    // Mematikan pengiriman tanpa menghapus kunci (mis. di staging)
    'enabled' => (bool) env('WEBPUSH_ENABLED', true),

    /*
    | Kunci VAPID (base64url), buat sekali dengan `php artisan webpush:vapid`.
    | Mengganti kunci membuat semua langganan lama tidak berlaku.
    */
    'public_key' => env('VAPID_PUBLIC_KEY'),
    'private_key' => env('VAPID_PRIVATE_KEY'),

    // Kontak pengirim untuk layanan push: mailto:... atau https://... (Apple menolak alamat contoh)
    'subject' => env('VAPID_SUBJECT'),

];
