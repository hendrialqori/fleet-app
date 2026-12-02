<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengajuan service kendaraan dari aplikasi PWA driver.
     * Status diturunkan dari timestamp: approved_at null = belum di-approve,
     * approved_at terisi = disetujui, completed_at terisi = selesai.
     */
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            // Salinan plat saat pengajuan, agar riwayat tetap terbaca walau kendaraan dihapus/diubah
            $table->string('plate_number');
            // Pengaju sekaligus driver kendaraan
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->date('service_date');
            $table->dateTime('departed_at')->nullable();
            // Diisi saat pengajuan diselesaikan; bisa di tanggal lain (kendaraan menginap di bengkel)
            $table->dateTime('returned_at')->nullable();
            $table->string('workshop_name')->nullable();
            $table->text('complaint');
            // Key dari ServiceRequest::SERVICE_TYPES, contoh ["ganti-oli", "service-ac"]
            $table->json('service_types')->nullable();
            // Pekerjaan di luar pengajuan, contoh ["Isi ulang freon AC"]; urutan array = nomor urut
            $table->json('additional_items')->nullable();
            $table->timestamp('approved_at')->nullable();
            // Approver dari admin app (users) atau supervisor-driver dari PWA (drivers); hanya salah satu terisi
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by_driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            // Salinan nama approver, tetap tampil walau akunnya dihapus
            $table->string('approver_name')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['driver_id', 'service_date']);
            $table->index('approved_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_requests');
    }
};
