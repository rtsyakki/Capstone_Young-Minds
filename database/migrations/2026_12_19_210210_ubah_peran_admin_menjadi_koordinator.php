<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Peran "admin" (pencatat transaksi cabang) dihapus karena orangnya sama
 * dengan koordinator cabang. Akun admin tidak dihapus supaya transaksi dan
 * mutasi lama tetap menunjuk pencatatnya; perannya diubah menjadi
 * koordinator di cabang yang sama. Peran "keuangan" tidak disentuh.
 *
 * Satu cabang hanya boleh punya satu koordinator aktif. Bila cabangnya
 * sudah punya koordinator aktif (atau admin tidak punya cabang), akun
 * bekas admin dinonaktifkan. Pemilik bisa menukarnya di Pengaturan.
 */
return new class extends Migration
{
    public function up(): void
    {
        $admin = DB::table('users')->where('peran', 'admin')->orderBy('id')->get(['id', 'nama', 'cabang_id', 'aktif']);

        foreach ($admin as $a) {
            $koordinatorAktif = $a->cabang_id === null ? null : DB::table('users')
                ->where('peran', 'koordinator')
                ->where('cabang_id', $a->cabang_id)
                ->where('aktif', true)
                ->value('id');

            $tetapAktif = $a->aktif && $a->cabang_id !== null && $koordinatorAktif === null;

            DB::table('users')->where('id', $a->id)->update([
                'peran' => 'koordinator',
                'aktif' => $tetapAktif ? $a->aktif : false,
                'updated_at' => now(),
            ]);

            if ($a->aktif && ! $tetapAktif) {
                Log::warning($a->cabang_id === null
                    ? "Migrasi peran: bekas admin #{$a->id} ({$a->nama}) tidak punya cabang, akun dinonaktifkan."
                    : "Migrasi peran: bekas admin #{$a->id} ({$a->nama}) dinonaktifkan karena cabang #{$a->cabang_id} sudah punya koordinator aktif #{$koordinatorAktif}.");
            }
        }
    }

    /** Tidak dibalik: setelah migrasi tidak bisa dibedakan mana yang dulu admin. */
    public function down(): void {}
};
