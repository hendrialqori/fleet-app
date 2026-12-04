<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foto pengajuan service: dokumentasi (saat mengajukan) dan bukti service (setelah di-approve).
     */
    public function up(): void
    {
        Schema::create('service_request_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            // ServiceRequestPhoto::TYPES: documentation | proof (string, bukan enum, agar mudah ditambah)
            $table->string('type', 20);
            // Disk public, service-requests/Y-m/; thumbnail di thumbs/ sebelahnya (ImageThumbnail::pathFor)
            $table->string('path');
            $table->timestamps();

            $table->index(['service_request_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_request_photos');
    }
};
