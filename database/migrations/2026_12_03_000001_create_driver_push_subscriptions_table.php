<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Langganan Web Push aplikasi PWA driver (satu baris per HP/browser), terpisah dari push_subscriptions milik user admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->text('endpoint');
            // sha256 endpoint: kolom text tidak bisa diberi unique index di MySQL
            $table->char('endpoint_hash', 64)->unique();
            $table->string('p256dh', 120);
            $table->string('auth', 40);
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_push_subscriptions');
    }
};
