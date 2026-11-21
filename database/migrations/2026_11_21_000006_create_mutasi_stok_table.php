<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->id();
            $table->dateTime('tanggal');
            $table->foreignId('cabang_id')->constrained('cabang');
            $table->foreignId('bahan_id')->constrained('bahan');
            // masuk | keluar
            $table->string('jenis', 10);
            // Selalu positif, dalam satuan stok bahan.
            $table->decimal('jumlah', 12, 4);
            // saldo_awal | penerimaan | transaksi | opname
            $table->string('sumber', 15);
            // Nomor nota, nomor penerimaan, atau nomor opname.
            $table->string('referensi_sumber', 40)->index();
            $table->foreignId('user_id')->constrained('users');
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->index(['cabang_id', 'bahan_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
    }
};
