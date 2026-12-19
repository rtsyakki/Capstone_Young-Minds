<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\User;
use App\Services\StokService;
use App\Services\TransaksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MigrasiPeranAdminTest extends TestCase
{
    use RefreshDatabase;

    private function jalankanMigrasi(): void
    {
        $migrasi = require database_path('migrations/2026_12_19_210210_ubah_peran_admin_menjadi_koordinator.php');
        $migrasi->up();
    }

    public function test_admin_lama_menjadi_koordinator_di_cabang_yang_sama_tanpa_dihapus(): void
    {
        $this->induk();
        app(StokService::class)->terima($this->cabang('SKP')->id, $this->bahan('SBN')->id, 20, $this->pengguna('pemilik'));

        // Akun admin lama yang sudah mencatat transaksi sebelum peran dihapus.
        $admin = User::factory()->create(['email' => 'admin.lama@zyngga.test', 'peran' => 'admin', 'cabang_id' => $this->cabang('SKP')->id]);
        $nota = app(TransaksiService::class)->simpan([
            'nama_pelanggan' => 'Bu Ani', 'no_telepon' => '081200000001', 'cabang_id' => $this->cabang('SKP')->id,
            'layanan_id' => $this->layanan('KLO')->id, 'parfum_id' => $this->bahan('PRF-NGT')->id,
            'berat' => 10, 'metode_bayar' => 'cash',
        ], $admin);
        $jumlahPengguna = User::count();

        $this->jalankanMigrasi();

        $admin->refresh();
        $this->assertSame(User::KOORDINATOR, $admin->peran);
        $this->assertSame($this->cabang('SKP')->id, $admin->cabang_id);
        $this->assertFalse($admin->aktif, 'Sukapura sudah punya koordinator aktif.');
        $this->assertTrue($this->pengguna('koordinator.sukapura')->aktif);
        $this->assertSame($jumlahPengguna, User::count());
        $this->assertSame(0, User::where('peran', 'admin')->count());
        $this->assertSame($admin->id, Transaksi::find($nota->id)->user_id);
        $this->assertSame(User::KEUANGAN, $this->pengguna('keuangan')->peran, 'Admin keuangan tidak tersentuh.');
    }

    public function test_admin_di_cabang_tanpa_koordinator_aktif_menjadi_koordinator_aktif(): void
    {
        $this->induk();
        $this->pengguna('koordinator.sukabirus')->update(['aktif' => false]);
        $pertama = User::factory()->create(['peran' => 'admin', 'cabang_id' => $this->cabang('SKB')->id]);
        $kedua = User::factory()->create(['peran' => 'admin', 'cabang_id' => $this->cabang('SKB')->id]);

        $this->jalankanMigrasi();

        $this->assertTrue($pertama->refresh()->aktif);
        $this->assertFalse($kedua->refresh()->aktif, 'Hanya satu koordinator aktif per cabang.');
        $this->assertSame(1, User::where('peran', User::KOORDINATOR)->where('cabang_id', $this->cabang('SKB')->id)->where('aktif', true)->count());

        $this->actingAs($pertama)->get('/transaksi/baru')->assertOk();
    }
}
