<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\MutasiStok;
use App\Models\Pengaturan;
use App\Models\Peringatan;
use App\Models\Persediaan;
use App\Models\StokOpname;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stok opname: hasil hitung fisik dibandingkan dengan stok sistem.
 *
 * Potongan otomatis selalu sama dengan estimasi (berat x rasio), jadi
 * konsumsi aktual hanya bisa diketahui dari hitungan fisik.
 *
 *   estimasi        = total potongan otomatis sejak opname sebelumnya
 *   selisih         = stok sistem - stok fisik
 *   konsumsi aktual = estimasi + selisih
 *   penyimpangan    = selisih / estimasi x 100
 *
 * Selisih dicatat sebagai mutasi bersumber "opname" sehingga stok sistem
 * kembali sama dengan stok fisik. Bila penyimpangan melampaui ambang,
 * terbit peringatan.
 */
class OpnameService
{
    public function __construct(private StokService $stok) {}

    public function catat(int $cabangId, int $bahanId, float $stokFisik, User $user, ?CarbonInterface $tanggal = null): StokOpname
    {
        if ($stokFisik < 0) {
            throw ValidationException::withMessages(['stok_fisik' => 'Stok fisik tidak boleh kurang dari nol.']);
        }

        $tanggal ??= now();
        $stokFisik = round($stokFisik, 4);

        return DB::transaction(function () use ($cabangId, $bahanId, $stokFisik, $user, $tanggal) {
            $bahan = Bahan::findOrFail($bahanId);

            $sebelumnya = StokOpname::where('cabang_id', $cabangId)
                ->where('bahan_id', $bahanId)
                ->where('tanggal', '<=', $tanggal)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->first();

            $mutasi = fn () => MutasiStok::where('cabang_id', $cabangId)
                ->where('bahan_id', $bahanId)
                ->where('tanggal', '<=', $tanggal)
                ->when($sebelumnya, fn ($q) => $q->where('tanggal', '>', $sebelumnya->tanggal));

            $periodeMulai = $sebelumnya?->tanggal ?? $mutasi()->min('tanggal') ?? $tanggal;

            $estimasi = round((float) $mutasi()
                ->where('jenis', MutasiStok::KELUAR)
                ->where('sumber', MutasiStok::SUMBER_TRANSAKSI)
                ->sum('jumlah'), 4);

            $stokSistem = (float) (Persediaan::where('cabang_id', $cabangId)
                ->where('bahan_id', $bahanId)
                ->value('stok_akhir') ?? 0);

            $selisih = round($stokSistem - $stokFisik, 4);
            $persen = $estimasi > 0 ? round($selisih / $estimasi * 100, 2) : null;

            $opname = StokOpname::create([
                'nomor' => $this->nomor($cabangId, $tanggal),
                'tanggal' => $tanggal,
                'cabang_id' => $cabangId,
                'bahan_id' => $bahanId,
                'periode_mulai' => $periodeMulai,
                'periode_selesai' => $tanggal,
                'stok_sistem' => $stokSistem,
                'stok_fisik' => $stokFisik,
                'selisih' => $selisih,
                'estimasi_konsumsi' => $estimasi,
                'konsumsi_aktual' => round($estimasi + $selisih, 4),
                'persen_penyimpangan' => $persen,
                'user_id' => $user->id,
            ]);

            if ($selisih != 0.0) {
                $this->stok->catat(
                    $cabangId, $bahanId,
                    $selisih > 0 ? MutasiStok::KELUAR : MutasiStok::MASUK,
                    abs($selisih),
                    MutasiStok::SUMBER_OPNAME, $opname->nomor, $user->id, $tanggal,
                    'Penyesuaian hasil hitung fisik',
                );
            }

            $ambang = Pengaturan::ambangPenyimpangan();
            if ($persen !== null && abs($persen) > $ambang) {
                Peringatan::create([
                    'tanggal' => $tanggal,
                    'cabang_id' => $cabangId,
                    'bahan_id' => $bahanId,
                    'jenis' => Peringatan::PENYIMPANGAN,
                    'nilai_penyimpangan' => $persen,
                    'periode_mulai' => $periodeMulai,
                    'periode_selesai' => $tanggal,
                    'stok_opname_id' => $opname->id,
                    'keterangan' => sprintf(
                        'Konsumsi %s %s %s %% dari estimasi (estimasi %s, aktual %s %s; ambang %s %%).',
                        $bahan->nama,
                        $persen > 0 ? 'lebih tinggi' : 'lebih rendah',
                        angka(abs($persen)),
                        angka($estimasi), angka($estimasi + $selisih), $bahan->satuan,
                        angka($ambang),
                    ),
                    'status_tindak_lanjut' => Peringatan::BARU,
                ]);
            }

            return $opname;
        });
    }

    /** Contoh: OPN-SKP-20261116-0001. */
    private function nomor(int $cabangId, CarbonInterface $tanggal): string
    {
        $kode = Cabang::whereKey($cabangId)->value('kode');
        $prefix = sprintf('OPN-%s-%s-', $kode, $tanggal->format('Ymd'));

        $terakhir = StokOpname::where('nomor', 'like', $prefix.'%')->lockForUpdate()->max('nomor');
        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }
}
