<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Akun driver untuk login di aplikasi PWA driver (autentikasi JWT, bukan session),
     * jadi tidak ada kolom remember_token.
     */
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
            $table->string('fullname');
            // null = belum aktif; diisi admin saat driver diverifikasi
            $table->timestamp('verified_at')->nullable();
            $table->string('password');
            // Path file di disk "public", opsional
            $table->string('photo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
