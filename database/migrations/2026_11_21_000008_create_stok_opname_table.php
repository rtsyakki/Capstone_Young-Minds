<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_opname', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->unique();
            $table->dateTime('tanggal');
            $table->foreignId('cabang_id')->constrained('cabang');
            $table->foreignId('bahan_id')->constrained('bahan');
            $table->dateTime('periode_mulai');
            $table->dateTime('periode_selesai');
            $table->decimal('stok_sistem', 12, 4);
            $table->decimal('stok_fisik', 12, 4);
            // stok_sistem - stok_fisik. Positif = terpakai lebih dari estimasi.
            $table->decimal('selisih', 12, 4);
            $table->decimal('estimasi_konsumsi', 12, 4);
            $table->decimal('konsumsi_aktual', 12, 4);
            // Kosong bila estimasi 0.
            $table->decimal('persen_penyimpangan', 8, 2)->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
            $table->index(['cabang_id', 'bahan_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_opname');
    }
};
