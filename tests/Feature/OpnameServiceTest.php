<?php

namespace Tests\Feature;

use App\Models\MutasiStok;
use App\Models\Peringatan;
use App\Models\StokOpname;
use App\Services\OpnameService;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OpnameServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->induk();
    }

    /** Stok sistem 30 kompan dengan estimasi konsumsi 10 kompan. */
    private function siapkan(): void
    {
        $stok = app(StokService::class);
        $koordinator = $this->pengguna('koordinator.sukapura');

        $stok->terima($this->cabang('SKP')->id, $this->bahan('SBN')->id, 40, $koordinator, now()->subDays(7));
        $stok->catat(
            $this->cabang('SKP')->id, $this->bahan('SBN')->id, MutasiStok::KELUAR, 10,
            MutasiStok::SUMBER_TRANSAKSI, 'ZL-UJI', $koordinator->id, now()->subDays(3),
        );
    }

    private function opname(float $fisik, $tanggal = null): StokOpname
    {
        return app(OpnameService::class)->catat(
            $this->cabang('SKP')->id, $this->bahan('SBN')->id, $fisik,
            $this->pengguna('koordinator.sukapura'), $tanggal,
        );
    }

    public function test_selisih_di_atas_ambang_menerbitkan_peringatan(): void
    {
        $this->siapkan();

        $opname = $this->opname(28);

        $this->assertSame(30.0, $opname->stok_sistem);
        $this->assertSame(2.0, $opname->selisih);
        $this->assertSame(10.0, $opname->estimasi_konsumsi);
        $this->assertSame(12.0, $opname->konsumsi_aktual);
        $this->assertSame(20.0, $opname->persen_penyimpangan);

        $this->assertSame(28.0, $this->stok('SKP', 'SBN'), 'Stok sistem disamakan dengan stok fisik.');

        $mutasi = MutasiStok::where('sumber', 'opname')->sole();
        $this->assertSame('keluar', $mutasi->jenis);
        $this->assertSame(2.0, $mutasi->jumlah);
        $this->assertSame($opname->nomor, $mutasi->referensi_sumber);

        $peringatan = Peringatan::where('jenis', 'penyimpangan')->sole();
        $this->assertSame(20.0, $peringatan->nilai_penyimpangan);
        $this->assertSame($opname->id, $peringatan->stok_opname_id);
        $this->assertSame('baru', $peringatan->status_tindak_lanjut);
    }

    public function test_selisih_di_bawah_ambang_tanpa_peringatan(): void
    {
        $this->siapkan();

        $opname = $this->opname(29.5);

        $this->assertSame(5.0, $opname->persen_penyimpangan);
        $this->assertSame(0, Peringatan::where('jenis', 'penyimpangan')->count());
    }

    public function test_persis_di_ambang_tidak_menerbitkan_peringatan(): void
    {
        $this->siapkan();

        $this->opname(29);

        $this->assertSame(0, Peringatan::where('jenis', 'penyimpangan')->count());
    }

    public function test_stok_fisik_lebih_banyak_membuat_mutasi_masuk(): void
    {
        $this->siapkan();

        $opname = $this->opname(33);

        $this->assertSame(-30.0, $opname->persen_penyimpangan);
        $this->assertSame('masuk', MutasiStok::where('sumber', 'opname')->sole()->jenis);
        $this->assertSame(33.0, $this->stok('SKP', 'SBN'));
        $this->assertSame(-30.0, Peringatan::where('jenis', 'penyimpangan')->sole()->nilai_penyimpangan);
    }

    public function test_ambang_diubah_mengubah_hasil(): void
    {
        $this->siapkan();
        $this->ambang(25);

        $this->opname(28);

        $this->assertSame(0, Peringatan::where('jenis', 'penyimpangan')->count());
    }

    public function test_tanpa_transaksi_tidak_ada_persen(): void
    {
        app(StokService::class)->terima(
            $this->cabang('SKP')->id, $this->bahan('SBN')->id, 10, $this->pengguna('koordinator.sukapura'),
        );

        $opname = $this->opname(9);

        $this->assertNull($opname->persen_penyimpangan);
        $this->assertSame(0.0, $opname->estimasi_konsumsi);
        $this->assertSame(0, Peringatan::where('jenis', 'penyimpangan')->count());
        $this->assertSame(9.0, $this->stok('SKP', 'SBN'));
    }

    public function test_selisih_nol_tanpa_mutasi(): void
    {
        $this->siapkan();

        $this->opname(30);

        $this->assertSame(0, MutasiStok::where('sumber', 'opname')->count());
    }

    public function test_periode_dimulai_dari_opname_sebelumnya(): void
    {
        $this->siapkan();
        $pertama = $this->opname(30, now()->subDays(2));

        app(StokService::class)->catat(
            $this->cabang('SKP')->id, $this->bahan('SBN')->id, MutasiStok::KELUAR, 4,
            MutasiStok::SUMBER_TRANSAKSI, 'ZL-UJI-2', $this->pengguna('koordinator.sukapura')->id, now()->subDay(),
        );

        $kedua = $this->opname(25);

        $this->assertTrue($kedua->periode_mulai->equalTo($pertama->tanggal));
        $this->assertSame(4.0, $kedua->estimasi_konsumsi, 'Hanya transaksi setelah opname pertama.');
        $this->assertSame(25.0, $kedua->persen_penyimpangan);
    }

    public function test_stok_fisik_negatif_ditolak(): void
    {
        $this->siapkan();

        $this->expectException(ValidationException::class);

        $this->opname(-1);
    }
}
