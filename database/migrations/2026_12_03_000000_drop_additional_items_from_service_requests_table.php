<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur "Tambahan setelah service" dihapus: pekerjaan tambahan diajukan sebagai pengajuan service baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn('additional_items');
        });
    }

    /**
     * Kolom dikembalikan kosong; isi lamanya tidak bisa dipulihkan.
     */
    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->json('additional_items')->nullable()->after('service_types');
        });
    }
};
