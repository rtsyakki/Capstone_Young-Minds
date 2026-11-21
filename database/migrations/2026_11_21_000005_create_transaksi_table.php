<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_nota', 30)->unique();
            $table->dateTime('tanggal');
            $table->foreignId('cabang_id')->constrained('cabang');
            $table->foreignId('pelanggan_id')->constrained('pelanggan');
            $table->foreignId('layanan_id')->constrained('layanan');
            $table->foreignId('parfum_id')->nullable()->constrained('bahan');
            $table->decimal('berat', 8, 2);
            $table->decimal('nilai', 12, 2);
            // cash | tf
            $table->string('metode_bayar', 10);
            // lunas | belum
            $table->string('status_bayar', 10)->default('lunas');
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
            $table->index(['cabang_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
