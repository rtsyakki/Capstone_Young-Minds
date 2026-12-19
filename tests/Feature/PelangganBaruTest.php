<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Services\DasborService;
use App\Services\TransaksiService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PelangganBaruTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->induk();

        // Rabu, 16 Desember 2026: 7 hari terakhir mulai 10 Des, bulan ini mulai 1 Des.
        Carbon::setTestNow('2026-12-16 15:00:00');
    }

    private function transaksi(string $tanggal, string $nama, ?string $telepon, ?string $jenisKelamin, string $cabang = 'SKP'): Transaksi
    {
        return app(TransaksiService::class)->simpan([
            'nama_pelanggan' => $nama,
            'no_telepon' => $telepon,
            'jenis_kelamin' => $jenisKelamin,
            'cabang_id' => $this->cabang($cabang)->id,
            'layanan_id' => $this->layanan('KLO')->id,
            'parfum_id' => $this->bahan('PRF-NGT')->id,
            'berat' => 1,
            'metode_bayar' => 'cash',
        ], $this->pengguna('pemilik'), CarbonImmutable::parse($tanggal));
    }

    /** @return array<string, array{label: string, total: int, L: int, P: int, tidak_diketahui: int}> */
    private function periode(array $cabang = ['SKP', 'SKB']): array
    {
        $ids = array_map(fn ($kode) => $this->cabang($kode)->id, $cabang);

        return collect(app(DasborService::class)->pelangganBaru($ids)['periode'])->keyBy('label')->all();
    }

    public function test_nomor_telepon_dinormalkan(): void
    {
        foreach (['0812-3456-789', '+62 812 3456 789', '62812345 6789', '812.3456.789', '(0812) 3456789'] as $nomor) {
            $this->assertSame('08123456789', telepon_normal($nomor), $nomor);
        }
        $this->assertNull(telepon_normal(''));
        $this->assertNull(telepon_normal(null));
    }

    public function test_pelanggan_dengan_format_nomor_berbeda_dihitung_sekali(): void
    {
        $this->transaksi('2026-12-16 08:00', 'Bu Ani', '0812-3456-789', 'P');
        $this->transaksi('2026-12-16 09:00', 'Bu Ani', '+62 812 3456 789', 'P');
        $this->transaksi('2026-12-16 10:00', 'Bu Ani', '628123456789', 'P', 'SKB');

        $this->assertSame(1, Pelanggan::where('nama', 'Bu Ani')->count());
        $this->assertSame(1, $this->periode()['Hari ini']['total']);
    }

    public function test_pelanggan_lama_tidak_dihitung_baru(): void
    {
        $this->transaksi('2026-11-20 08:00', 'Pak Budi', '081100000001', 'L');
        $this->transaksi('2026-12-16 08:00', 'Pak Budi', '0811 0000 0001', 'L');

        $periode = $this->periode();
        $this->assertSame(0, $periode['Hari ini']['total']);
        $this->assertSame(0, $periode['Bulan ini']['total']);
    }

    public function test_periode_dan_rincian_jenis_kelamin(): void
    {
        $this->transaksi('2026-12-16 08:00', 'Bu Ani', '081200000001', 'P');
        $this->transaksi('2026-12-16 09:00', 'Pak Budi', '081200000002', 'L');
        $this->transaksi('2026-12-12 09:00', 'Bu Citra', '081200000003', 'P');
        $this->transaksi('2026-12-02 09:00', 'Pak Dedi', '081200000004', 'L');
        $this->transaksi('2026-11-30 09:00', 'Bu Eka', '081200000005', 'P');

        // Data lama sebelum ada kolom jenis kelamin.
        $this->transaksi('2026-12-15 09:00', 'Mas Fajar', '081200000006', null);

        $periode = $this->periode();
        $this->assertSame(['label' => 'Hari ini', 'total' => 2, 'L' => 1, 'P' => 1, 'tidak_diketahui' => 0], $periode['Hari ini']);
        $this->assertSame(['label' => '7 hari terakhir', 'total' => 4, 'L' => 1, 'P' => 2, 'tidak_diketahui' => 1], $periode['7 hari terakhir']);
        $this->assertSame(['label' => 'Bulan ini', 'total' => 5, 'L' => 2, 'P' => 2, 'tidak_diketahui' => 1], $periode['Bulan ini']);
        $this->assertSame('Tidak diketahui', Pelanggan::where('nama', 'Mas Fajar')->sole()->labelJenisKelamin());
    }

    public function test_saringan_cabang_memakai_cabang_transaksi_pertama(): void
    {
        $this->transaksi('2026-12-16 08:00', 'Bu Ani', '081200000001', 'P', 'SKP');
        $this->transaksi('2026-12-16 10:00', 'Bu Ani', '081200000001', 'P', 'SKB');
        $this->transaksi('2026-12-16 09:00', 'Pak Budi', '081200000002', 'L', 'SKB');

        $this->assertSame(1, $this->periode(['SKP'])['Hari ini']['total']);
        $this->assertSame(1, $this->periode(['SKB'])['Hari ini']['total']);
        $this->assertSame(2, $this->periode()['Hari ini']['total']);
    }

    public function test_deret_harian_30_hari(): void
    {
        $this->transaksi('2026-12-16 08:00', 'Bu Ani', '081200000001', 'P');
        $this->transaksi('2026-12-14 08:00', 'Pak Budi', '081200000002', 'L');
        $this->transaksi('2026-12-14 09:00', 'Bu Citra', '081200000003', 'P');

        $harian = app(DasborService::class)->pelangganBaru([$this->cabang('SKP')->id])['harian'];

        $this->assertCount(30, $harian['tanggal']);
        $this->assertSame('2026-11-17', $harian['tanggal'][0]);
        $this->assertSame([2, 0, 1], array_slice($harian['jumlah'], -3));
    }

    public function test_bagian_pelanggan_baru_hanya_di_dasbor_pemilik(): void
    {
        $this->transaksi('2026-12-16 08:00', 'Bu Ani', '081200000001', 'P', 'SKB');

        $this->actingAs($this->pengguna('pemilik'))->get('/dasbor')
            ->assertOk()->assertSee('Pelanggan Baru')->assertSee('grafik-pelanggan-baru')
            ->assertViewHas('pelangganBaru', fn ($p) => $p['periode'][0]['total'] === 1);

        $this->get('/dasbor?cabang='.$this->cabang('SKP')->id)
            ->assertViewHas('pelangganBaru', fn ($p) => $p['periode'][0]['total'] === 0);

        foreach (['koordinator.sukabirus', 'keuangan'] as $email) {
            $this->actingAs($this->pengguna($email))->get('/dasbor')->assertOk()->assertDontSee('Pelanggan Baru');
        }
    }

    public function test_jenis_kelamin_tersimpan_dari_form_transaksi(): void
    {
        $this->actingAs($this->pengguna('koordinator.sukapura'))->post('/transaksi', [
            'nama_pelanggan' => 'Pak Budi', 'no_telepon' => '0812 0000 0002', 'jenis_kelamin' => 'L',
            'layanan_id' => $this->layanan('KLO')->id, 'parfum_id' => $this->bahan('PRF-NGT')->id,
            'berat' => '2', 'metode_bayar' => 'cash',
        ])->assertRedirect();

        $pelanggan = Pelanggan::where('nama', 'Pak Budi')->sole();
        $this->assertSame('L', $pelanggan->jenis_kelamin);
        $this->assertSame('081200000002', $pelanggan->telepon_normal);
        $this->assertSame('Laki-laki', $pelanggan->labelJenisKelamin());
    }

    public function test_migrasi_mengisi_nomor_normal_pelanggan_lama(): void
    {
        $migrasi = require database_path('migrations/2026_12_19_210211_tambah_jenis_kelamin_dan_telepon_normal_ke_pelanggan.php');
        $migrasi->down();

        $lama = Pelanggan::create(['nama' => 'Bu Lama', 'no_telepon' => '+62 813-1111-2222']);
        $tanpaNomor = Pelanggan::create(['nama' => 'Pak Tanpa Nomor', 'no_telepon' => null]);

        $migrasi->up();

        $this->assertSame('081311112222', $lama->refresh()->telepon_normal);
        $this->assertNull($lama->jenis_kelamin);
        $this->assertNull($tanpaNomor->refresh()->telepon_normal);
    }
}
