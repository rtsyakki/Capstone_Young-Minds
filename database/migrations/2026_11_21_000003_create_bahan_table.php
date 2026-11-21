<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bahan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama');
            // sabun | parfum. Parfum hanya dipotong bila dipilih di transaksi.
            $table->string('kategori', 10);
            // Satuan stok: kompan, liter.
            $table->string('satuan', 10);
            // Isi satu satuan stok dalam ml, untuk mengubah rasio (ml/kg) ke satuan stok.
            $table->decimal('isi_per_satuan_ml', 10, 2);
            $table->decimal('batas_minimum', 12, 4);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bahan');
    }
};
