<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Log aktivitas harian pengemudi, diisi dari aplikasi PWA (satu log per pengemudi per hari).
     * Tidak ada kolom status: "mengisi BBM" ditentukan dari ada/tidaknya foto nota BBM.
     */
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            // Pengemudi yang dihapus tidak ikut menghapus log
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            // Tanggal log (zona waktu aplikasi); bersama driver_id unik = satu log per pengemudi per hari
            $table->date('log_date');
            // Waktu upload pertama hari itu
            $table->timestamp('recorded_at')->index();
            // Kendaraan yang dihapus tidak ikut menghapus log; no polisi tampil "-"
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            // Path foto di disk "public" (folder activity-logs/), opsional dan diunggah bertahap
            $table->string('fuel_from_zero_photo')->nullable();
            $table->string('odometer_start_photo')->nullable();
            $table->string('odometer_end_photo')->nullable();
            $table->string('fuel_receipt_photo')->nullable();
            $table->timestamps();

            $table->unique(['driver_id', 'log_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
