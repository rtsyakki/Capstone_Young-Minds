<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rasio_penggunaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bahan_id')->constrained('bahan');
            $table->foreignId('layanan_id')->constrained('layanan');
            // ml bahan per satu satuan layanan (kg cucian).
            $table->decimal('jumlah_per_kg', 8, 2);
            $table->timestamps();
            $table->unique(['bahan_id', 'layanan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rasio_penggunaan');
    }
};
