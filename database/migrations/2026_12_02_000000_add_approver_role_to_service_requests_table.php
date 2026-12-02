<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Salinan asal approval ("supervisor" / "admin") seperti approver_name, agar label di PWA
     * tetap benar walau akun approver dihapus (FK approved_by_* menjadi null).
     */
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->string('approver_role', 20)->nullable()->after('approver_name');
        });

        DB::table('service_requests')->whereNotNull('approved_by_user_id')->update(['approver_role' => 'admin']);
        DB::table('service_requests')->whereNotNull('approved_by_driver_id')->update(['approver_role' => 'supervisor']);
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn('approver_role');
        });
    }
};
