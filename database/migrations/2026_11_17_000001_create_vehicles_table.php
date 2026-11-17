<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            // Nomor polisi dalam format baku, contoh "KB 8082 CG" (lihat VehicleRequest)
            $table->string('plate_number', 20)->unique();
            // Merek dan model, contoh "Mitsubishi FE 71 N 4X2 MT"
            $table->string('brand_model');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
