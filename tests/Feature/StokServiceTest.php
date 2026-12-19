<?php

namespace Tests\Feature;

use App\Models\MutasiStok;
use App\Models\Peringatan;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class StokServiceTest extends TestCase
{
    use RefreshDatabase;

    private StokService $stok;

    protected function setUp(): void
    {
        parent::setUp();
        $this->induk();
        $this->stok = app(StokService::class);
    }

    private function keluar(float $jumlah): void
    {
        $this->stok->catat(
            $this->cabang('SKP')->id, $this->bahan('SBN')->id, MutasiStok::KELUAR, $jumlah,
            MutasiStok::SUMBER_TRANSAKSI, 'UJI', $this->pengguna('koordinator.sukapura')->id,
        );
    }

    private function terima(float $jumlah): MutasiStok
    {
        return $this->stok->terima(
            $this->cabang('SKP')->id, $this->bahan('SBN')->id, $jumlah, $this->pengguna('koordinator.sukapura'),
        );
    }

    public function test_masuk_menambah_persediaan(): void
    {
        $mutasi = $this->terima(20);

        $this->assertSame(20.0, $this->stok('SKP', 'SBN'));
        $this->assertSame('masuk', $mutasi->jenis);
        $this->assertSame('penerimaan', $mutasi->sumber);
        $this->assertSame($this->pengguna('koordinator.sukapura')->id, $mutasi->user_id);
        $this->assertSame('TRM-SKP-'.now()->format('Ymd').'-0001', $mutasi->referensi_sumber);
    }

    public function test_nomor_penerimaan_berurut(): void
    {
        $this->terima(1);

        $this->assertStringEndsWith('-0002', $this->terima(1)->referensi_sumber);
    }

    public function test_keluar_mengurangi_persediaan(): void
    {
        $this->terima(20);
        $this->keluar(0.05);

        $this->assertSame(19.95, $this->stok('SKP', 'SBN'));
    }

    public function test_stok_cabang_lain_tidak_ikut_berubah(): void
    {
        $this->terima(20);

        $this->assertSame(0.0, $this->stok('SKB', 'SBN'));
    }

    public function test_stok_boleh_minus(): void
    {
        $this->terima(0.01);
        $this->keluar(0.05);

        $this->assertSame(-0.04, $this->stok('SKP', 'SBN'));
    }

    public function test_peringatan_minimum_terbit_sekali_saat_melewati_batas(): void
    {
        // Batas minimum sabun: 5 kompan.
        $this->terima(5.02);
        $this->assertSame(0, Peringatan::count());

        $this->keluar(0.05);
        $this->assertSame(1, Peringatan::where('jenis', 'stok_minimum')->count());

        $this->keluar(0.05);
        $this->assertSame(1, Peringatan::count(), 'Tidak terbit lagi selama masih di bawah batas.');

        $this->terima(10);
        $this->keluar(9.95);
        $this->assertSame(2, Peringatan::count(), 'Terbit lagi setelah stok sempat naik di atas batas.');

        $peringatan = Peringatan::first();
        $this->assertSame($this->cabang('SKP')->id, $peringatan->cabang_id);
        $this->assertSame($this->bahan('SBN')->id, $peringatan->bahan_id);
        $this->assertSame('baru', $peringatan->status_tindak_lanjut);
    }

    public function test_stok_persis_di_batas_menerbitkan_peringatan(): void
    {
        $this->terima(6);
        $this->keluar(1);

        $this->assertSame(1, Peringatan::count());
    }

    public function test_jumlah_nol_atau_negatif_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->keluar(0);
    }

    public function test_stok_akhir_sama_dengan_akumulasi_mutasi(): void
    {
        $this->terima(12.5);
        $this->keluar(0.3333);
        $this->keluar(1.25);
        $this->terima(3);

        $masuk = MutasiStok::where('jenis', 'masuk')->sum('jumlah');
        $keluar = MutasiStok::where('jenis', 'keluar')->sum('jumlah');

        $this->assertEqualsWithDelta($masuk - $keluar, $this->stok('SKP', 'SBN'), 0.00001);
    }
}
