<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom TIMESTAMP NOT NULL pertama tanpa default eksplisit di MySQL/MariaDB (explicit_defaults_for_timestamp = 0)
     * otomatis diberi ON UPDATE CURRENT_TIMESTAMP, sehingga recorded_at ikut berubah setiap log diubah.
     * Dengan default eksplisit (useCurrent) kolom tetap TIMESTAMP tanpa ON UPDATE.
     */
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->timestamp('recorded_at')->useCurrent()->change();
        });
    }

    /**
     * Kembali ke definisi lama yang dibuat MySQL/MariaDB untuk kolom ini.
     */
    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->timestamp('recorded_at')->useCurrent()->useCurrentOnUpdate()->change();
        });
    }
};
