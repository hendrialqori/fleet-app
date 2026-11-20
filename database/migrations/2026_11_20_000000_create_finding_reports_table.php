<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Laporan temuan disimpan sebagai file PDF yang sudah jadi (dibuat di browser).
     * Nama & periode laporan dibaca dari nama file di file_path.
     */
    public function up(): void
    {
        Schema::create('finding_reports', function (Blueprint $table) {
            $table->id();
            // Path di disk "public", contoh finding-reports/form-temuan-monitoring-cartrack-2026-11-20-aB3x9k.pdf
            $table->string('file_path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finding_reports');
    }
};
