<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\Pelanggan;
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

    /**
     * Pelanggan baru: pelanggan yang transaksi pertamanya (di cabang mana pun)
     * jatuh pada periode itu. Pelanggan dikenali dari nomor telepon yang sudah
     * dinormalkan; data lama tanpa nomor dikenali dari baris pelanggannya.
     * Saringan cabang memakai cabang tempat transaksi pertama terjadi, jadi
     * jumlah semua cabang sama dengan Sukapura ditambah Sukabirus.
     *
     * @param  array<int, int>  $cabangIds
     * @return array{periode: array<int, array{label: string, total: int, L: int, P: int, tidak_diketahui: int}>,
     *     harian: array{tanggal: array<int, string>, jumlah: array<int, int>}}
     */
    public function pelangganBaru(array $cabangIds, int $hari = 30): array
    {
        $hariIni = CarbonImmutable::today();
        $pertama = $this->transaksiPertamaPelanggan()
            ->filter(fn ($p) => in_array($p['cabang_id'], $cabangIds, true));

        $hitung = function (CarbonImmutable $dari, string $label) use ($pertama, $hariIni) {
            $baru = $pertama->filter(fn ($p) => $p['tanggal'] >= $dari->toDateString() && $p['tanggal'] <= $hariIni->toDateString());

            return [
                'label' => $label,
                'total' => $baru->count(),
                Pelanggan::LAKI_LAKI => $baru->where('jenis_kelamin', Pelanggan::LAKI_LAKI)->count(),
                Pelanggan::PEREMPUAN => $baru->where('jenis_kelamin', Pelanggan::PEREMPUAN)->count(),
                'tidak_diketahui' => $baru->whereNull('jenis_kelamin')->count(),
            ];
        };

        $perTanggal = $pertama->countBy('tanggal');
        $tanggal = [];
        for ($t = $hariIni->subDays($hari - 1); $t->lessThanOrEqualTo($hariIni); $t = $t->addDay()) {
            $tanggal[] = $t->toDateString();
        }

        return [
            'periode' => [
                $hitung($hariIni, 'Hari ini'),
                $hitung($hariIni->subDays(6), '7 hari terakhir'),
                $hitung($hariIni->startOfMonth(), 'Bulan ini'),
            ],
            'harian' => [
                'tanggal' => $tanggal,
                'jumlah' => array_map(fn ($t) => $perTanggal[$t] ?? 0, $tanggal),
            ],
        ];
    }

    /**
     * Tanggal, cabang, dan jenis kelamin transaksi pertama tiap pelanggan.
     *
     * @return Collection<string, array{tanggal: string, cabang_id: int, jenis_kelamin: ?string}>
     */
    private function transaksiPertamaPelanggan(): Collection
    {
        $awal = Transaksi::query()
            ->selectRaw('pelanggan_id, cabang_id, MIN(tanggal) AS pertama')
            ->groupBy('pelanggan_id', 'cabang_id')
            ->get();

        $pelanggan = Pelanggan::whereIn('id', $awal->pluck('pelanggan_id')->unique())
            ->get(['id', 'telepon_normal', 'jenis_kelamin', 'updated_at'])
            ->keyBy('id');
        $kunci = fn ($id) => $pelanggan[$id]->telepon_normal ?: 'id:'.$id;

        // Jenis kelamin terbaru yang terisi di antara baris pelanggan bernomor sama.
        $jenisKelamin = $pelanggan->whereNotNull('jenis_kelamin')->sortBy('updated_at')
            ->mapWithKeys(fn ($p) => [$kunci($p->id) => $p->jenis_kelamin]);

        return $awal->sortBy('pertama')
            ->groupBy(fn ($baris) => $kunci($baris->pelanggan_id))
            ->map(fn ($baris, $k) => [
                'tanggal' => substr((string) $baris->first()->pertama, 0, 10),
                'cabang_id' => (int) $baris->first()->cabang_id,
                'jenis_kelamin' => $jenisKelamin[$k] ?? null,
            ]);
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
