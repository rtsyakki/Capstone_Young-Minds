<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peringatan', function (Blueprint $table) {
            $table->id();
            $table->dateTime('tanggal');
            $table->foreignId('cabang_id')->constrained('cabang');
            $table->foreignId('bahan_id')->constrained('bahan');
            // penyimpangan | stok_minimum
            $table->string('jenis', 15);
            // Persen penyimpangan; kosong untuk stok_minimum.
            $table->decimal('nilai_penyimpangan', 10, 2)->nullable();
            $table->dateTime('periode_mulai')->nullable();
            $table->dateTime('periode_selesai')->nullable();
            $table->string('keterangan')->nullable();
            $table->foreignId('stok_opname_id')->nullable()->constrained('stok_opname');
            // baru | ditindaklanjuti
            $table->string('status_tindak_lanjut', 20)->default('baru');
            $table->foreignId('ditindaklanjuti_oleh')->nullable()->constrained('users');
            $table->dateTime('ditindaklanjuti_pada')->nullable();
            $table->text('catatan_tindak_lanjut')->nullable();
            $table->timestamps();
            $table->index(['cabang_id', 'status_tindak_lanjut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peringatan');
    }
};
