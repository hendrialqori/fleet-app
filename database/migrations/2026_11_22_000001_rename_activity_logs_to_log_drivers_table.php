<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * activity_logs menjadi log_drivers (nama activity log disiapkan untuk log aktivitas semua user):
     * - log_date & recorded_at dihapus; created_at menjadi waktu kegiatan (upload pertama), updated_at waktu perubahan terakhir.
     *   Aturan satu log per pengemudi per hari kini dicek di aplikasi berdasarkan tanggal created_at.
     * - fuel_receipt_uploaded_at: waktu foto nota BBM terakhir diunggah.
     * - permission resource "activity-logs" ikut diganti menjadi "driver-logs".
     */
    public function up(): void
    {
        Schema::rename('activity_logs', 'log_drivers');

        // recorded_at yang tanggalnya sama dengan log_date adalah waktu upload pertama; yang berbeda sudah tertimpa
        // ON UPDATE CURRENT_TIMESTAMP (sebelum migration 2026_11_21_000000), jadi created_at-nya dipertahankan
        DB::table('log_drivers')
            ->whereRaw('DATE(recorded_at) = DATE(log_date)')
            ->update(['created_at' => DB::raw('recorded_at')]);

        Schema::table('log_drivers', function (Blueprint $table) {
            // Pencarian log per pengemudi per hari; sekaligus index untuk foreign key driver_id (sebelumnya dari unique)
            $table->index(['driver_id', 'created_at']);
            $table->index('created_at');
            $table->timestamp('fuel_receipt_uploaded_at')->nullable()->after('fuel_receipt_photo');
        });

        Schema::table('log_drivers', function (Blueprint $table) {
            // Nama index lama mengikuti nama tabel sebelum di-rename
            $table->dropUnique('activity_logs_driver_id_log_date_unique');
            $table->dropIndex('activity_logs_recorded_at_index');
        });

        Schema::table('log_drivers', function (Blueprint $table) {
            $table->dropColumn(['log_date', 'recorded_at']);
        });

        DB::table('permissions')->where('resource', 'activity-logs')->update(['resource' => 'driver-logs']);
    }

    public function down(): void
    {
        DB::table('permissions')->where('resource', 'driver-logs')->update(['resource' => 'activity-logs']);

        Schema::table('log_drivers', function (Blueprint $table) {
            $table->date('log_date')->nullable()->after('driver_id');
            $table->timestamp('recorded_at')->nullable()->after('log_date');
        });

        DB::table('log_drivers')->update([
            'log_date' => DB::raw('DATE(created_at)'),
            'recorded_at' => DB::raw('created_at'),
        ]);

        Schema::table('log_drivers', function (Blueprint $table) {
            $table->date('log_date')->nullable(false)->change();
            $table->timestamp('recorded_at')->useCurrent()->change();
            $table->unique(['driver_id', 'log_date'], 'activity_logs_driver_id_log_date_unique');
            $table->index('recorded_at', 'activity_logs_recorded_at_index');
        });

        Schema::table('log_drivers', function (Blueprint $table) {
            $table->dropIndex(['driver_id', 'created_at']);
            $table->dropIndex(['created_at']);
            $table->dropColumn('fuel_receipt_uploaded_at');
        });

        Schema::rename('log_drivers', 'activity_logs');
    }
};
