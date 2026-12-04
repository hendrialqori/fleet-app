<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index untuk query yang sering dijalankan:
     * - log_drivers (vehicle_id, created_at): kendaraan idle & "terakhir dipakai" di dashboard, filter no polisi log.
     * - service_requests (service_date): daftar pengajuan di admin (urut & filter tanggal service); index yang ada
     *   diawali driver_id sehingga hanya terpakai untuk daftar milik satu driver di PWA.
     * - finding_reports (created_at): daftar laporan temuan (urut & filter tanggal dibuat).
     */
    public function up(): void
    {
        Schema::table('log_drivers', function (Blueprint $table) {
            $table->index(['vehicle_id', 'created_at']);
        });

        Schema::table('service_requests', function (Blueprint $table) {
            $table->index('service_date');
        });

        Schema::table('finding_reports', function (Blueprint $table) {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('log_drivers', function (Blueprint $table) {
            $table->dropIndex(['vehicle_id', 'created_at']);
        });

        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropIndex(['service_date']);
        });

        Schema::table('finding_reports', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });
    }
};
