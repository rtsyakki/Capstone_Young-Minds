<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persediaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabang_id')->constrained('cabang');
            $table->foreignId('bahan_id')->constrained('bahan');
            // Akumulasi mutasi. Hanya ditulis oleh StokService.
            $table->decimal('stok_akhir', 12, 4)->default(0);
            $table->timestamp('updated_at')->nullable();
            $table->unique(['cabang_id', 'bahan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persediaan');
    }
};
