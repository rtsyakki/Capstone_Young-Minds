<?php

namespace Tests\Feature;

use App\Models\MutasiStok;
use App\Models\Pelanggan;
use App\Models\RasioPenggunaan;
use App\Models\Transaksi;
use App\Services\StokService;
use App\Services\TransaksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class TransaksiServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->induk();

        $stok = app(StokService::class);
        $koordinator = $this->pengguna('koordinator.sukapura');
        foreach (['SBN' => 20, 'PRF-NGT' => 5, 'PRF-TKS' => 5] as $kode => $jumlah) {
            $stok->terima($this->cabang('SKP')->id, $this->bahan($kode)->id, $jumlah, $koordinator);
        }
    }

    private function simpan(array $ubah = []): Transaksi
    {
        return app(TransaksiService::class)->simpan(array_merge([
            'nama_pelanggan' => 'Bu Ani',
            'alamat' => 'Jl. Sukapura No. 1',
            'no_telepon' => '081200000001',
            'cabang_id' => $this->cabang('SKP')->id,
            'layanan_id' => $this->layanan('KLO')->id,
            'parfum_id' => $this->bahan('PRF-NGT')->id,
            'berat' => 10,
            'metode_bayar' => 'cash',
        ], $ubah), $this->pengguna('koordinator.sukapura'));
    }

    public function test_kiloan_memotong_sabun_dan_parfum_terpilih(): void
    {
        $transaksi = $this->simpan();

        // 10 kg x 25 ml = 250 ml = 0,05 kompan; 10 kg x 5 ml = 50 ml = 0,05 liter.
        $this->assertSame(19.95, $this->stok('SKP', 'SBN'));
        $this->assertSame(4.95, $this->stok('SKP', 'PRF-NGT'));
        $this->assertSame(5.0, $this->stok('SKP', 'PRF-TKS'));

        $mutasi = MutasiStok::where('sumber', 'transaksi')->get();
        $this->assertCount(2, $mutasi);
        foreach ($mutasi as $m) {
            $this->assertSame('keluar', $m->jenis);
            $this->assertSame($transaksi->nomor_nota, $m->referensi_sumber);
            $this->assertSame($this->pengguna('koordinator.sukapura')->id, $m->user_id);
            $this->assertSame(0.05, $m->jumlah);
        }
    }

    public function test_nilai_dihitung_dari_tarif(): void
    {
        $this->assertSame(50000.0, $this->simpan()->nilai);
    }

    public function test_nomor_nota_berurut_per_cabang_per_hari(): void
    {
        $hari = now()->format('Ymd');

        $this->assertSame("ZL-SKP-$hari-0001", $this->simpan()->nomor_nota);
        $this->assertSame("ZL-SKP-$hari-0002", $this->simpan()->nomor_nota);
        $this->assertSame("ZL-SKB-$hari-0001", $this->simpan(['cabang_id' => $this->cabang('SKB')->id])->nomor_nota);
    }

    public function test_satuan_tidak_memotong_stok(): void
    {
        $this->simpan(['layanan_id' => $this->layanan('SAT')->id, 'parfum_id' => null, 'berat' => 3]);

        $this->assertSame(20.0, $this->stok('SKP', 'SBN'));
        $this->assertSame(0, MutasiStok::where('sumber', 'transaksi')->count());
    }

    public function test_parfum_diabaikan_untuk_satuan(): void
    {
        $transaksi = $this->simpan(['layanan_id' => $this->layanan('SAT')->id, 'berat' => 3]);

        $this->assertNull($transaksi->parfum_id);
        $this->assertSame(5.0, $this->stok('SKP', 'PRF-NGT'));
    }

    public function test_kiloan_tanpa_parfum_ditolak(): void
    {
        try {
            $this->simpan(['parfum_id' => null]);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('parfum_id', $e->errors());
        }

        $this->assertSame(0, Transaksi::count());
    }

    public function test_sabun_tidak_bisa_dipilih_sebagai_parfum(): void
    {
        $this->expectException(ValidationException::class);

        $this->simpan(['parfum_id' => $this->bahan('SBN')->id]);
    }

    public function test_berat_dengan_koma_diterima(): void
    {
        $transaksi = $this->simpan(['berat' => '3,5']);

        $this->assertSame(3.5, $transaksi->berat);
        $this->assertSame(17500.0, $transaksi->nilai);
    }

    public function test_berat_nol_negatif_atau_bukan_angka_ditolak(): void
    {
        foreach ([0, -2, 'abc', ''] as $berat) {
            try {
                $this->simpan(['berat' => $berat]);
                $this->fail("Berat '$berat' seharusnya ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('berat', $e->errors());
            }
        }

        $this->assertSame(0, Transaksi::count());
    }

    public function test_pelanggan_lama_dipakai_ulang(): void
    {
        $this->simpan();
        $this->simpan();

        $this->assertSame(1, Pelanggan::where('nama', 'Bu Ani')->count());
    }

    public function test_belum_bayar_tersimpan(): void
    {
        $this->assertSame('lunas', $this->simpan()->status_bayar);
        $this->assertSame('belum', $this->simpan(['belum_bayar' => true])->status_bayar);
    }

    public function test_rasio_diubah_mengubah_potongan(): void
    {
        RasioPenggunaan::where('bahan_id', $this->bahan('SBN')->id)->update(['jumlah_per_kg' => 30]);

        $this->simpan();

        // 10 kg x 30 ml = 300 ml = 0,06 kompan.
        $this->assertSame(19.94, $this->stok('SKP', 'SBN'));
    }

    public function test_isi_per_satuan_diubah_mengubah_potongan(): void
    {
        $this->bahan('SBN')->update(['isi_per_satuan_ml' => 20000]);

        $this->simpan();

        $this->assertSame(19.9875, $this->stok('SKP', 'SBN'));
    }

    public function test_gagal_di_tengah_membatalkan_semua(): void
    {
        // Mutasi pertama (sabun) berhasil, mutasi kedua (parfum) gagal.
        $this->app->bind(StokService::class, fn () => new class extends StokService
        {
            private int $panggilan = 0;

            public function catat(...$argumen): MutasiStok
            {
                if (++$this->panggilan === 2) {
                    throw new RuntimeException('Gagal buatan.');
                }

                return parent::catat(...$argumen);
            }
        });

        try {
            $this->simpan();
            $this->fail('Seharusnya gagal.');
        } catch (RuntimeException) {
        }

        $this->assertSame(0, Transaksi::count());
        $this->assertSame(0, MutasiStok::where('sumber', 'transaksi')->count());
        $this->assertSame(20.0, $this->stok('SKP', 'SBN'));
    }

    public function test_potongan_mengembalikan_mutasi_nota(): void
    {
        $transaksi = $this->simpan();
        $this->simpan();

        $this->assertCount(2, app(TransaksiService::class)->potongan($transaksi));
    }
}
