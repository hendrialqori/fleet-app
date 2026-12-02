<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jabatan driver: "driver" atau "supervisor-driver" (lihat Driver::POSITIONS).
     * Driver yang sudah ada otomatis menjadi "driver".
     */
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->string('position', 30)->default('driver')->after('fullname');
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};
