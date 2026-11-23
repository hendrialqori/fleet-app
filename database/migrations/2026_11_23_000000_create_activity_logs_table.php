<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log aktivitas pelaku (user admin, driver) dalam bentuk kalimat.
 * Tanpa foreign key: pelaku bisa dari tabel users atau drivers, dan log tetap ada walau pelakunya dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('actor_type', 20);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->string('action', 30);
            $table->string('module', 50);
            $table->string('description', 500);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['actor_type', 'actor_id', 'created_at']);
            $table->index(['module', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
