<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\Pengaturan;
use App\Models\Peringatan;
use App\Models\StokOpname;
use App\Models\Transaksi;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Semua angka dasbor dihitung dari tabel transaksi, stok_opname, dan peringatan. */
class DasborService
{
    /** Kg kiloan, jumlah nota, dan omzet hari ini per cabang, dengan pembanding kemarin. */
    public function ringkasHariIni(array $cabangIds): Collection
    {
        $hariIni = CarbonImmutable::today();
        $data = $this->perHari($cabangIds, $hariIni->subDay(), $hariIni);

        return Cabang::whereIn('id', $cabangIds)->orderBy('id')->get()->map(function ($c) use ($data, $hariIni) {
            $kosong = ['kg' => 0.0, 'jumlah' => 0, 'omzet' => 0.0];

            return [
                'cabang' => $c,
                'hari_ini' => $data[$c->id][$hariIni->toDateString()] ?? $kosong,
                'kemarin' => $data[$c->id][$hariIni->subDay()->toDateString()] ?? $kosong,
            ];
        });
    }

    /**
     * Deret harian per cabang untuk grafik.
     *
     * @return array{tanggal: array<int, string>, seri: array<int, array<string, mixed>>}
     */
    public function transaksiHarian(array $cabangIds, int $hari = 30): array
    {
        $sampai = CarbonImmutable::today();
        $dari = $sampai->subDays($hari - 1);
        $data = $this->perHari($cabangIds, $dari, $sampai);

        $tanggal = [];
        for ($t = $dari; $t->lessThanOrEqualTo($sampai); $t = $t->addDay()) {
            $tanggal[] = $t->toDateString();
        }

        $seri = Cabang::whereIn('id', $cabangIds)->orderBy('id')->get()->map(fn ($c) => [
            'kode' => $c->kode,
            'nama' => $c->nama,
            'kg' => array_map(fn ($t) => $data[$c->id][$t]['kg'] ?? 0, $tanggal),
            'jumlah' => array_map(fn ($t) => $data[$c->id][$t]['jumlah'] ?? 0, $tanggal),
            'omzet' => array_map(fn ($t) => $data[$c->id][$t]['omzet'] ?? 0, $tanggal),
        ])->all();

        return ['tanggal' => $tanggal, 'seri' => $seri];
    }

    /**
     * Estimasi vs konsumsi aktual per stok opname, per cabang per bahan.
     * "Semua parfum" menjumlahkan keempat varian.
     */
    public function trenKonsumsi(array $cabangIds, int $minggu = 8): array
    {
        $ambang = Pengaturan::ambangPenyimpangan();
        $opname = StokOpname::with('bahan')
            ->whereIn('cabang_id', $cabangIds)
            ->where('tanggal', '>=', CarbonImmutable::today()->subWeeks($minggu + 1))
            ->orderBy('tanggal')
            ->get();

        $hasil = [];
        foreach (Cabang::whereIn('id', $cabangIds)->orderBy('id')->get() as $c) {
            $milik = $opname->where('cabang_id', $c->id);
            $kelompok = [];

            foreach (Bahan::orderBy('id')->get() as $b) {
                $kelompok[] = $this->deret($b->nama, $b->satuan, $milik->where('bahan_id', $b->id), $ambang, $minggu);
            }

            $parfum = $milik->filter(fn ($o) => $o->bahan->kategori === Bahan::PARFUM);
            array_splice($kelompok, 1, 0, [$this->deret('Semua parfum', 'liter', $parfum, $ambang, $minggu)]);

            $hasil[] = ['kode' => $c->kode, 'nama' => $c->nama, 'bahan' => $kelompok];
        }

        return ['ambang' => $ambang, 'cabang' => $hasil];
    }

    public function peringatanAktif(array $cabangIds, int $batas = 5): array
    {
        $kueri = fn () => Peringatan::whereIn('cabang_id', $cabangIds)->where('status_tindak_lanjut', Peringatan::BARU);

        return [
            'jumlah' => $kueri()->count(),
            'daftar' => $kueri()->with(['cabang', 'bahan'])->orderByDesc('tanggal')->limit($batas)->get(),
        ];
    }

    /** @return array<int, array<string, array{kg: float, jumlah: int, omzet: float}>> */
    private function perHari(array $cabangIds, CarbonImmutable $dari, CarbonImmutable $sampai): array
    {
        $baris = Transaksi::query()
            ->join('layanan', 'layanan.id', '=', 'transaksi.layanan_id')
            ->whereIn('transaksi.cabang_id', $cabangIds)
            ->whereBetween('transaksi.tanggal', [$dari->startOfDay(), $sampai->endOfDay()])
            ->selectRaw("transaksi.cabang_id, DATE(transaksi.tanggal) AS hari,
                SUM(CASE WHEN layanan.satuan = 'kg' THEN transaksi.berat ELSE 0 END) AS kg,
                COUNT(*) AS jumlah, SUM(transaksi.nilai) AS omzet")
            ->groupBy('transaksi.cabang_id', 'hari')
            ->get();

        $hasil = [];
        foreach ($baris as $b) {
            $hasil[$b->cabang_id][$b->hari] = [
                'kg' => round((float) $b->kg, 2),
                'jumlah' => (int) $b->jumlah,
                'omzet' => (float) $b->omzet,
            ];
        }

        return $hasil;
    }

    private function deret(string $nama, string $satuan, Collection $opname, float $ambang, int $minggu): array
    {
        $perTanggal = $opname->groupBy(fn ($o) => $o->tanggal->toDateString())->sortKeys()->take(-$minggu);

        $titik = $perTanggal->map(function ($grup, $tanggal) use ($ambang) {
            $estimasi = round($grup->sum('estimasi_konsumsi'), 2);
            $aktual = round($grup->sum('konsumsi_aktual'), 2);
            $persen = $estimasi > 0 ? round(($aktual - $estimasi) / $estimasi * 100, 1) : null;

            return [
                'tanggal' => $tanggal,
                'mulai' => $grup->min('periode_mulai')->toDateString(),
                'estimasi' => $estimasi,
                'aktual' => $aktual,
                'persen' => $persen,
                'menyimpang' => $persen !== null && abs($persen) > $ambang,
            ];
        })->values()->all();

        return ['nama' => $nama, 'satuan' => $satuan, 'titik' => $titik];
    }
}
