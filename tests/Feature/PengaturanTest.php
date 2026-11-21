<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\RasioPenggunaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengaturanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->induk();
    }

    private function rasioSabun(): ?float
    {
        return RasioPenggunaan::where('bahan_id', $this->bahan('SBN')->id)
            ->where('layanan_id', $this->layanan('KLO')->id)->value('jumlah_per_kg');
    }

    public function test_pemilik_mengubah_ambang(): void
    {
        $this->actingAs($this->pengguna('pemilik'))->put('/pengaturan/ambang', ['ambang' => '12,5'])->assertRedirect();

        $this->assertSame(12.5, Pengaturan::ambangPenyimpangan());
    }

    public function test_ambang_tidak_sah_ditolak(): void
    {
        $this->actingAs($this->pengguna('pemilik'));

        foreach (['0', '-5', '150', 'abc'] as $nilai) {
            $this->put('/pengaturan/ambang', ['ambang' => $nilai])->assertSessionHasErrors('ambang');
        }

        $this->assertSame(10.0, Pengaturan::ambangPenyimpangan());
    }

    public function test_pemilik_mengubah_rasio(): void
    {
        $sabun = $this->bahan('SBN')->id;
        $kiloan = $this->layanan('KLO')->id;
        $satuan = $this->layanan('SAT')->id;

        $this->actingAs($this->pengguna('pemilik'))
            ->put('/pengaturan/rasio', ['rasio' => [$sabun => [$kiloan => '30', $satuan => '8']]])
            ->assertRedirect();

        $this->assertSame(30.0, $this->rasioSabun());
        $this->assertSame(8.0, RasioPenggunaan::where('bahan_id', $sabun)->where('layanan_id', $satuan)->value('jumlah_per_kg'));

        // Dikosongkan = layanan tidak lagi memakai bahan itu.
        $this->put('/pengaturan/rasio', ['rasio' => [$sabun => [$satuan => '']]]);
        $this->assertFalse(RasioPenggunaan::where('bahan_id', $sabun)->where('layanan_id', $satuan)->exists());
    }

    public function test_pemilik_mengubah_bahan(): void
    {
        $this->actingAs($this->pengguna('pemilik'))
            ->put('/pengaturan/bahan/'.$this->bahan('SBN')->id, ['batas_minimum' => '6', 'isi_per_satuan_ml' => '20000'])
            ->assertRedirect();

        $bahan = $this->bahan('SBN');
        $this->assertSame(6.0, $bahan->batas_minimum);
        $this->assertSame(20000.0, $bahan->isi_per_satuan_ml);
    }

    public function test_menyimpan_ulang_halaman_tanpa_mengubah_apa_pun_tidak_merusak_nilai(): void
    {
        // Nilai awal kotak isian tidak boleh memakai titik ribuan ("5.000"),
        // karena titik dibaca sebagai desimal saat disimpan.
        $this->actingAs($this->pengguna('pemilik'))->get('/pengaturan')
            ->assertOk()
            ->assertSee('value="5000"', false)
            ->assertDontSee('value="5.000"', false);

        $this->assertSame('5000', angka_isian(5000.0));
        $this->assertSame('12,5', angka_isian(12.5));
        $this->assertSame(5000.0, angka_dari_teks(angka_isian(5000.0)));
        $this->assertSame(12.5, angka_dari_teks(angka_isian(12.5)));
    }

    public function test_peran_pencatat_tidak_bisa_mengubah_parameter(): void
    {
        $sabun = $this->bahan('SBN')->id;
        $kiloan = $this->layanan('KLO')->id;

        foreach (['admin.sukapura', 'koordinator.sukapura', 'keuangan'] as $email) {
            $this->actingAs($this->pengguna($email));

            $this->put('/pengaturan/ambang', ['ambang' => '50'])->assertForbidden();
            $this->put('/pengaturan/rasio', ['rasio' => [$sabun => [$kiloan => '1']]])->assertForbidden();
            $this->put("/pengaturan/bahan/$sabun", ['batas_minimum' => '0', 'isi_per_satuan_ml' => '1'])->assertForbidden();
            $this->post('/pengaturan/pengguna', [
                'nama' => 'Penyusup', 'email' => 'x@zyngga.test', 'password' => 'rahasia123', 'peran' => 'pemilik',
            ])->assertForbidden();
        }

        $this->assertSame(10.0, Pengaturan::ambangPenyimpangan());
        $this->assertSame(25.0, $this->rasioSabun());
        $this->assertSame(5.0, $this->bahan('SBN')->batas_minimum);
        $this->assertFalse(User::where('email', 'x@zyngga.test')->exists());
    }

    public function test_pemilik_menambah_dan_mengubah_pengguna(): void
    {
        $this->actingAs($this->pengguna('pemilik'))->post('/pengaturan/pengguna', [
            'nama' => 'Admin Baru', 'email' => 'baru@zyngga.test', 'password' => 'rahasia123',
            'peran' => 'admin', 'cabang_id' => $this->cabang('SKB')->id,
        ])->assertRedirect();

        $baru = User::where('email', 'baru@zyngga.test')->sole();
        $this->assertSame('admin', $baru->peran);
        $this->assertSame($this->cabang('SKB')->id, $baru->cabang_id);

        $this->put("/pengaturan/pengguna/{$baru->id}", [
            'nama' => 'Admin Baru', 'email' => 'baru@zyngga.test', 'password' => '', 'peran' => 'keuangan',
            'cabang_id' => $this->cabang('SKB')->id,
        ])->assertRedirect();

        $baru->refresh();
        $this->assertSame('keuangan', $baru->peran);
        $this->assertNull($baru->cabang_id, 'Keuangan tidak terikat cabang.');

        $this->post('/logout');
        $this->post('/login', ['email' => 'baru@zyngga.test', 'password' => 'rahasia123'])->assertRedirect(route('dasbor'));
    }

    public function test_admin_tanpa_cabang_ditolak(): void
    {
        $this->actingAs($this->pengguna('pemilik'))->post('/pengaturan/pengguna', [
            'nama' => 'Tanpa Cabang', 'email' => 'tc@zyngga.test', 'password' => 'rahasia123', 'peran' => 'admin',
        ])->assertSessionHasErrors('cabang_id');
    }

    public function test_pemilik_tidak_bisa_menonaktifkan_diri_sendiri_atau_pemilik_terakhir(): void
    {
        $pemilik = $this->pengguna('pemilik');
        $this->actingAs($pemilik);

        $this->patch("/pengaturan/pengguna/{$pemilik->id}/aktif")->assertSessionHasErrors('pengguna');
        $this->assertTrue($pemilik->refresh()->aktif);

        $this->put("/pengaturan/pengguna/{$pemilik->id}", [
            'nama' => $pemilik->nama, 'email' => $pemilik->email, 'peran' => 'admin', 'cabang_id' => $this->cabang('SKP')->id,
        ])->assertSessionHasErrors('pengguna');
        $this->assertSame('pemilik', $pemilik->refresh()->peran);
    }

    public function test_pemilik_menonaktifkan_admin(): void
    {
        $admin = $this->pengguna('admin.sukapura');

        $this->actingAs($this->pengguna('pemilik'))->patch("/pengaturan/pengguna/{$admin->id}/aktif")->assertRedirect();
        $this->assertFalse($admin->refresh()->aktif);

        // Sesi yang masih terbuka ikut ditutup.
        $this->actingAs($admin)->get('/transaksi/baru')->assertRedirect(route('login'));
    }
}
