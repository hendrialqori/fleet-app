<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penolakan pengajuan (final): oleh supervisor driver di PWA atau user admin, dengan alasan.
     * Nama & asal penolak disalin agar tetap tampil walau akunnya dihapus (seperti approver_*).
     */
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->timestamp('rejected_at')->nullable()->after('approver_role');
            $table->string('rejection_reason', 300)->nullable()->after('rejected_at');
            $table->foreignId('rejected_by_user_id')->nullable()->after('rejection_reason')->constrained('users')->nullOnDelete();
            $table->foreignId('rejected_by_driver_id')->nullable()->after('rejected_by_user_id')->constrained('drivers')->nullOnDelete();
            $table->string('rejector_name')->nullable()->after('rejected_by_driver_id');
            // ServiceRequest::APPROVER_SUPERVISOR | APPROVER_ADMIN
            $table->string('rejector_role', 20)->nullable()->after('rejector_name');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rejected_by_user_id');
            $table->dropConstrainedForeignId('rejected_by_driver_id');
            $table->dropColumn(['rejected_at', 'rejection_reason', 'rejector_name', 'rejector_role']);
        });
    }
};
