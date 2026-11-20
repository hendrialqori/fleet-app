<?php

return [

    /*
    | Kunci HMAC untuk menandatangani token JWT aplikasi PWA driver (HS256, minimal 32 karakter).
    | Jika JWT_SECRET kosong, APP_KEY yang dipakai. Mengganti kunci membuat semua token lama tidak berlaku.
    */
    'secret' => env('JWT_SECRET') ?: env('APP_KEY'),

    // Masa berlaku token dalam menit (default 7 hari, driver jarang login ulang di lapangan)
    'ttl' => (int) env('JWT_TTL', 60 * 24 * 7),

];
