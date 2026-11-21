<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\Layanan;
use App\Models\MutasiStok;
use App\Models\Pelanggan;
use App\Models\Peringatan;
use App\Models\Persediaan;
use App\Models\StokOpname;
use App\Models\User;
use App\Services\OpnameService;
use App\Services\StokService;
use App\Services\TransaksiService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Riwayat 60 hari: transaksi harian, penerimaan bahan dan stok opname
 * tiap Senin.
 *
 * Semua data dibuat lewat service yang sama dengan antarmuka. Peringatan
 * tidak disisipkan langsung: ia terbit dari logika deteksi karena
 * beberapa opname sengaja diberi stok fisik yang lebih sedikit.
 */
class RiwayatSeeder extends Seeder
{
    private const HARI = 60;

    /** Rentang kg kiloan per hari: [sepi (Sel-Kam), sedang (Sen), ramai (Jum-Min)]. */
    private const VOLUME = [
        'SKP' => ['sepi' => [300, 330], 'sedang' => [330, 362], 'ramai' => [365, 400]],
        'SKB' => ['sepi' => [200, 215], 'sedang' => [215, 231], 'ramai' => [233, 250]],
    ];

    /** Rata-rata kg per minggu, untuk menakar kiriman bahan. */
    private const KG_MINGGUAN = ['SKP' => 2450, 'SKB' => 1575];

    /** Peluang (persen) pelanggan memilih tiap parfum. */
    private const MINAT_PARFUM = ['PRF-NGT' => 34, 'PRF-EXO' => 26, 'PRF-SWT' => 22, 'PRF-TKS' => 18];

    /**
     * Opname dengan konsumsi menyimpang, per Senin ke-n (mulai 0).
     * Nilai = bagian dari estimasi; 0.18 berarti terpakai 18% lebih banyak.
     */
    private const MENYIMPANG = [
        'SKB|SBN|2' => 0.18,
        'SKP|PRF-EXO|4' => 0.24,
        'SKP|PRF-SWT|5' => -0.13,
        'SKP|SBN|6' => 0.15,
        'SKB|PRF-NGT|7' => 0.21,
    ];

    /** Kiriman bahan yang kurang, supaya stok menyentuh batas minimum. */
    private const KIRIMAN_KURANG = ['SKP|SBN|3', 'SKB|PRF-EXO|5', 'SKP|PRF-NGT|7'];

    private StokService $stok;

    private TransaksiService $transaksi;

    private OpnameService $opname;

    public function run(): void
    {
        mt_srand(20261121);

        $this->stok = app(StokService::class);
        $this->transaksi = app(TransaksiService::class);
        $this->opname = app(OpnameService::class);

        $sekarang = CarbonImmutable::now();
        $mulai = $sekarang->startOfDay()->subDays(self::HARI - 1);

        $cabang = Cabang::orderBy('id')->get();
        $bahan = Bahan::orderBy('id')->get();
        $layanan = Layanan::all()->keyBy('kode');
        $pelangganIds = Pelanggan::pluck('id')->all();
        $pemilik = User::where('peran', User::PEMILIK)->first();

        foreach ($cabang as $c) {
            $admin = User::where('peran', User::ADMIN)->where('cabang_id', $c->id)->first();
            $koordinator = User::where('peran', User::KOORDINATOR)->where('cabang_id', $c->id)->first();

            // Saldo awal sebelum hari pertama.
            foreach ($bahan as $b) {
                $this->stok->catat(
                    $c->id, $b->id, MutasiStok::MASUK, $this->bulatKiriman($b, $this->target($c, $b)),
                    MutasiStok::SUMBER_SALDO_AWAL, 'SALDO-AWAL-'.$c->kode, $pemilik->id,
                    $mulai->setTime(6, 0), 'Stok saat sistem mulai dipakai',
                );
            }

            $seninKe = 0;
            for ($i = 0; $i < self::HARI; $i++) {
                $hari = $mulai->addDays($i);

                DB::transaction(function () use ($hari, $i, $c, $bahan, $layanan, $pelangganIds, $admin, $koordinator, $sekarang, &$seninKe) {
                    if ($hari->isMonday() && $i > 0) {
                        $this->seninPagi($c, $bahan, $koordinator, $hari, $seninKe);
                        $seninKe++;
                    }

                    $this->transaksiSehari($c, $layanan, $bahan, $pelangganIds, $admin, $hari, $sekarang);
                });
            }

            $this->command?->info("  {$c->nama}: riwayat selesai.");
        }

        $this->tindakLanjutiYangLama($sekarang);
    }

    /** Senin pagi: hitung fisik dulu, lalu terima kiriman dari pemilik. */
    private function seninPagi(Cabang $c, $bahan, User $koordinator, CarbonImmutable $hari, int $seninKe): void
    {
        foreach ($bahan as $n => $b) {
            $waktu = $hari->setTime(7, 0)->addMinutes($n);
            $kunci = "{$c->kode}|{$b->kode}|$seninKe";

            $sistem = (float) Persediaan::where('cabang_id', $c->id)->where('bahan_id', $b->id)->value('stok_akhir');
            $terakhir = StokOpname::where('cabang_id', $c->id)->where('bahan_id', $b->id)->max('tanggal');
            $estimasi = (float) MutasiStok::where('cabang_id', $c->id)->where('bahan_id', $b->id)
                ->where('sumber', MutasiStok::SUMBER_TRANSAKSI)
                ->when($terakhir, fn ($q) => $q->where('tanggal', '>', $terakhir))
                ->sum('jumlah');

            // Minggu biasa: selisih kecil karena takaran tidak pernah persis.
            $bagian = self::MENYIMPANG[$kunci] ?? $this->acak(-0.03, 0.04);
            $fisik = max(0, round($sistem - $estimasi * $bagian, 2));

            $this->opname->catat($c->id, $b->id, $fisik, $koordinator, $waktu);

            $kurang = $this->target($c, $b) - $fisik;
            if (in_array($kunci, self::KIRIMAN_KURANG, true)) {
                $kurang *= 0.55;
            }
            $kiriman = $this->bulatKiriman($b, $kurang);
            if ($kiriman > 0) {
                $this->stok->terima($c->id, $b->id, $kiriman, $koordinator, $waktu->addMinutes(30), 'Kiriman mingguan dari pemilik');
            }
        }
    }

    private function transaksiSehari(Cabang $c, $layanan, $bahan, array $pelangganIds, User $admin, CarbonImmutable $hari, CarbonImmutable $sekarang): void
    {
        $buka = $hari->setTime(8, 0);
        $tutup = $hari->setTime(20, 0);
        $bagianHari = 1.0;

        if ($hari->isSameDay($sekarang)) {
            if ($sekarang->lessThan($buka->addMinutes(15))) {
                return;
            }
            $tutup = $sekarang->min($tutup);
            $bagianHari = max(0.05, $buka->diffInMinutes($tutup) / 720);
        }

        $ramai = match ($hari->dayOfWeek) {
            2, 3, 4 => 'sepi',
            1 => 'sedang',
            default => 'ramai',
        };
        [$min, $maks] = self::VOLUME[$c->kode][$ramai];
        $targetKg = round($this->acak($min, $maks) * $bagianHari, 2);

        // Pecah target harian menjadi nota 2-8 kg.
        $nota = [];
        $sisa = $targetKg;
        while ($sisa > 0) {
            $kg = round($this->acak(2, 8), 2);
            if ($sisa - $kg < 2) {
                $kg = round($sisa, 2);
            }
            $nota[] = ['layanan' => 'KLO', 'jumlah' => $kg];
            $sisa = round($sisa - $kg, 2);
        }
        for ($n = (int) round(mt_rand(3, 8) * $bagianHari); $n > 0; $n--) {
            $nota[] = ['layanan' => 'SAT', 'jumlah' => mt_rand(1, 4)];
        }
        for ($n = (int) round(mt_rand(0, 3) * $bagianHari); $n > 0; $n--) {
            $nota[] = ['layanan' => 'SPT', 'jumlah' => mt_rand(1, 2)];
        }

        $menit = [];
        $rentang = max(1, (int) $buka->diffInMinutes($tutup));
        foreach ($nota as $_) {
            $menit[] = mt_rand(0, $rentang - 1);
        }
        sort($menit);
        shuffle($nota);

        $parfum = $bahan->where('kategori', Bahan::PARFUM)->keyBy('kode');
        $baru = $hari->greaterThanOrEqualTo($sekarang->startOfDay()->subDays(2));

        foreach ($nota as $n => $baris) {
            $this->transaksi->simpan([
                'pelanggan_id' => $pelangganIds[mt_rand(0, count($pelangganIds) - 1)],
                'cabang_id' => $c->id,
                'layanan_id' => $layanan[$baris['layanan']]->id,
                'parfum_id' => $baris['layanan'] === 'KLO' ? $parfum[$this->pilihParfum()]->id : null,
                'berat' => $baris['jumlah'],
                'metode_bayar' => mt_rand(1, 100) <= 30 ? 'cash' : 'tf',
                'belum_bayar' => $baru && mt_rand(1, 100) <= 6,
            ], $admin, $buka->addMinutes($menit[$n])->addSeconds(mt_rand(0, 59)));
        }
    }

    /** Peringatan lama sudah ditangani; yang dua minggu terakhir masih aktif. */
    private function tindakLanjutiYangLama(CarbonImmutable $sekarang): void
    {
        $catatan = [
            Peringatan::PENYIMPANGAN => [
                'Takaran dicek ulang bersama admin, gelas ukur diganti.',
                'Ada tumpahan saat isi ulang jerigen. Sudah diingatkan.',
                'Dicek ke cabang, takaran per mesin ditempel di dinding.',
            ],
            Peringatan::STOK_MINIMUM => [
                'Kiriman tambahan sudah diantar.',
                'Sudah dipesan ke pemasok, datang besok.',
            ],
        ];

        $lama = Peringatan::where('tanggal', '<', $sekarang->subDays(14))->orderBy('id')->get();
        foreach ($lama as $p) {
            $penindak = User::where('peran', User::KOORDINATOR)->where('cabang_id', $p->cabang_id)->first();
            $pilihan = $catatan[$p->jenis];

            $p->update([
                'status_tindak_lanjut' => Peringatan::DITINDAKLANJUTI,
                'ditindaklanjuti_oleh' => $penindak->id,
                'ditindaklanjuti_pada' => CarbonImmutable::parse($p->tanggal)->addHours(mt_rand(3, 30)),
                'catatan_tindak_lanjut' => $pilihan[$p->id % count($pilihan)],
            ]);
        }
    }

    /** Stok yang dituju setelah kiriman Senin: kebutuhan seminggu + cadangan. */
    private function target(Cabang $c, Bahan $b): float
    {
        $rasio = $b->kategori === Bahan::SABUN ? 25 : 5;
        $bagian = $b->kategori === Bahan::SABUN ? 1 : self::MINAT_PARFUM[$b->kode] / 100;
        $mingguan = self::KG_MINGGUAN[$c->kode] * $bagian * $rasio / $b->isi_per_satuan_ml;

        return $mingguan * 1.30 + $b->batas_minimum;
    }

    /** Sabun dikirim per kompan utuh, parfum per liter dengan dua desimal. */
    private function bulatKiriman(Bahan $b, float $jumlah): float
    {
        if ($jumlah <= 0) {
            return 0;
        }

        return $b->kategori === Bahan::SABUN ? (float) round($jumlah) : round($jumlah, 2);
    }

    private function pilihParfum(): string
    {
        $angka = mt_rand(1, 100);
        foreach (self::MINAT_PARFUM as $kode => $bobot) {
            if (($angka -= $bobot) <= 0) {
                return $kode;
            }
        }

        return array_key_first(self::MINAT_PARFUM);
    }

    private function acak(float $min, float $maks): float
    {
        return $min + mt_rand() / mt_getrandmax() * ($maks - $min);
    }
}
