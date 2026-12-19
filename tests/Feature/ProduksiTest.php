<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DataIndukSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProduksiTest extends TestCase
{
    use RefreshDatabase;

    private const SANDI = 'sandi-pemilik-kuat';

    public function test_seeder_di_produksi_tidak_membuat_akun_maupun_data_contoh(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        (new DatabaseSeeder)->setContainer($this->app)->__invoke();

        $this->assertSame(2, Cabang::count());
        $this->assertSame(5, Bahan::count());
        $this->assertSame(0, User::count());
        $this->assertSame(0, Pelanggan::count());
        $this->assertSame(0, Transaksi::count());
    }

    public function test_data_induk_boleh_dijalankan_ulang_tanpa_menimpa_perubahan(): void
    {
        $this->seed(DataIndukSeeder::class);
        Layanan::where('kode', 'KLO')->update(['tarif' => 6000]);

        $this->seed(DataIndukSeeder::class);

        $this->assertSame(2, Cabang::count());
        $this->assertSame(6000.0, (float) Layanan::where('kode', 'KLO')->value('tarif'));
    }

    public function test_membuat_akun_pemilik_lalu_bisa_masuk(): void
    {
        $this->artisan('zyngga:pemilik', ['--nama' => 'Pemilik Zyngga', '--email' => 'pemilik@zyngga.id'])
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', self::SANDI)
            ->expectsQuestion('Ulangi kata sandi', self::SANDI)
            ->assertSuccessful();

        $user = User::where('email', 'pemilik@zyngga.id')->firstOrFail();
        $this->assertSame(User::PEMILIK, $user->peran);
        $this->assertTrue($user->aktif);

        $this->post('/login', ['email' => 'pemilik@zyngga.id', 'password' => self::SANDI])->assertRedirect('/dasbor');
    }

    public function test_kata_sandi_pendek_atau_tidak_sama_ditolak(): void
    {
        $this->artisan('zyngga:pemilik', ['--nama' => 'P', '--email' => 'p@zyngga.id'])
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'pendek')
            ->assertFailed();

        $this->artisan('zyngga:pemilik', ['--nama' => 'P', '--email' => 'p@zyngga.id'])
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', self::SANDI)
            ->expectsQuestion('Ulangi kata sandi', self::SANDI.'x')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_email_terdaftar_dijadikan_pemilik_aktif_dengan_sandi_baru(): void
    {
        $lama = User::factory()->create(['email' => 'lama@zyngga.id', 'peran' => User::KOORDINATOR, 'aktif' => false]);

        $this->artisan('zyngga:pemilik', ['--email' => 'lama@zyngga.id'])
            ->expectsConfirmation('lama@zyngga.id sudah terdaftar. Jadikan pemilik aktif dan ganti kata sandinya?', 'yes')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', self::SANDI)
            ->expectsQuestion('Ulangi kata sandi', self::SANDI)
            ->assertSuccessful();

        $lama->refresh();
        $this->assertSame(User::PEMILIK, $lama->peran);
        $this->assertTrue($lama->aktif);
        $this->assertTrue(Hash::check(self::SANDI, $lama->password));
    }
}
