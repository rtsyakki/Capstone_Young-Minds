<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Jenis kelamin pelanggan (L/P) dan nomor telepon yang sudah dinormalkan
 * untuk mengenali pelanggan yang sama. Keduanya boleh kosong supaya data
 * lama tetap sah; jenis kelamin kosong tampil "Tidak diketahui".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->string('jenis_kelamin', 1)->nullable()->after('no_telepon');
            $table->string('telepon_normal', 20)->nullable()->after('jenis_kelamin')->index();
        });

        DB::table('pelanggan')->whereNotNull('no_telepon')->orderBy('id')->chunkById(500, function ($baris) {
            foreach ($baris as $p) {
                DB::table('pelanggan')->where('id', $p->id)->update(['telepon_normal' => telepon_normal($p->no_telepon)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->dropIndex(['telepon_normal']);
            $table->dropColumn(['jenis_kelamin', 'telepon_normal']);
        });
    }
};
