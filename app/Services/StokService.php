<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\MutasiStok;
use App\Models\Peringatan;
use App\Models\Persediaan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Satu-satunya pintu perubahan stok.
 *
 * Setiap perubahan stok dicatat sebagai baris mutasi_stok, lalu
 * persediaan.stok_akhir digeser sebesar mutasi itu. Tidak ada kode lain
 * yang boleh menulis ke dua tabel tersebut, sehingga stok_akhir selalu
 * sama dengan akumulasi mutasi.
 */
class StokService
{
    public function catat(
        int $cabangId,
        int $bahanId,
        string $jenis,
        float $jumlah,
        string $sumber,
        string $referensi,
        int $userId,
        ?CarbonInterface $tanggal = null,
        ?string $keterangan = null,
    ): MutasiStok {
        if (! in_array($jenis, [MutasiStok::MASUK, MutasiStok::KELUAR], true)) {
            throw new InvalidArgumentException("Jenis mutasi tidak dikenal: $jenis");
        }

        $jumlah = round($jumlah, 4);
        if ($jumlah <= 0) {
            throw new InvalidArgumentException('Jumlah mutasi harus lebih dari nol.');
        }

        $tanggal ??= now();

        return DB::transaction(function () use ($cabangId, $bahanId, $jenis, $jumlah, $sumber, $referensi, $userId, $tanggal, $keterangan) {
            Persediaan::firstOrCreate(
                ['cabang_id' => $cabangId, 'bahan_id' => $bahanId],
                ['stok_akhir' => 0],
            );

            // Kunci baris agar dua transaksi bersamaan tidak saling menimpa.
            $persediaan = Persediaan::where('cabang_id', $cabangId)
                ->where('bahan_id', $bahanId)
                ->lockForUpdate()
                ->first();

            $mutasi = MutasiStok::create([
                'tanggal' => $tanggal,
                'cabang_id' => $cabangId,
                'bahan_id' => $bahanId,
                'jenis' => $jenis,
                'jumlah' => $jumlah,
                'sumber' => $sumber,
                'referensi_sumber' => $referensi,
                'user_id' => $userId,
                'keterangan' => $keterangan,
            ]);

            $sebelum = (float) $persediaan->stok_akhir;
            $sesudah = round($jenis === MutasiStok::MASUK ? $sebelum + $jumlah : $sebelum - $jumlah, 4);

            $persediaan->stok_akhir = $sesudah;
            $persediaan->updated_at = $tanggal;
            $persediaan->save();

            if ($jenis === MutasiStok::KELUAR) {
                $this->periksaBatasMinimum($cabangId, $bahanId, $sebelum, $sesudah, $tanggal);
            }

            return $mutasi;
        });
    }

    /** Penerimaan bahan dari pemilik: mutasi masuk dengan nomor penerimaan. */
    public function terima(
        int $cabangId,
        int $bahanId,
        float $jumlah,
        User $user,
        ?CarbonInterface $tanggal = null,
        ?string $keterangan = null,
    ): MutasiStok {
        $tanggal ??= now();

        return DB::transaction(function () use ($cabangId, $bahanId, $jumlah, $user, $tanggal, $keterangan) {
            $nomor = $this->nomorBerikut('TRM', $cabangId, $tanggal, MutasiStok::SUMBER_PENERIMAAN);

            return $this->catat(
                $cabangId, $bahanId, MutasiStok::MASUK, $jumlah,
                MutasiStok::SUMBER_PENERIMAAN, $nomor, $user->id, $tanggal, $keterangan,
            );
        });
    }

    /**
     * Peringatan terbit saat stok melewati batas minimum: sebelumnya di
     * atas batas, sesudahnya sama atau di bawah. Selama stok masih di
     * bawah batas, mutasi berikutnya tidak menerbitkan peringatan lagi.
     */
    private function periksaBatasMinimum(int $cabangId, int $bahanId, float $sebelum, float $sesudah, CarbonInterface $tanggal): void
    {
        $bahan = Bahan::find($bahanId);
        $batas = (float) $bahan->batas_minimum;

        if ($sebelum > $batas && $sesudah <= $batas) {
            Peringatan::create([
                'tanggal' => $tanggal,
                'cabang_id' => $cabangId,
                'bahan_id' => $bahanId,
                'jenis' => Peringatan::STOK_MINIMUM,
                'keterangan' => sprintf(
                    'Stok %s tersisa %s %s, batas minimum %s %s.',
                    $bahan->nama,
                    angka($sesudah), $bahan->satuan,
                    angka($batas), $bahan->satuan,
                ),
                'status_tindak_lanjut' => Peringatan::BARU,
            ]);
        }
    }

    /** Nomor urut harian per cabang, contoh TRM-SKP-20261121-0001. */
    private function nomorBerikut(string $awalan, int $cabangId, CarbonInterface $tanggal, string $sumber): string
    {
        $kode = Cabang::whereKey($cabangId)->value('kode');
        $prefix = sprintf('%s-%s-%s-', $awalan, $kode, $tanggal->format('Ymd'));

        $terakhir = MutasiStok::where('sumber', $sumber)
            ->where('referensi_sumber', 'like', $prefix.'%')
            ->max('referensi_sumber');

        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }
}
