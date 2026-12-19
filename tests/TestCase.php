<?php

namespace Tests;

use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\Layanan;
use App\Models\Pengaturan;
use App\Models\Persediaan;
use App\Models\User;
use Database\Seeders\IndukSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Uji tidak bergantung pada hasil `npm run build`. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /** Data induk yang sama dengan aplikasi, tanpa riwayat transaksi. */
    protected function induk(): void
    {
        $this->seed(IndukSeeder::class);
    }

    protected function cabang(string $kode): Cabang
    {
        return Cabang::where('kode', $kode)->firstOrFail();
    }

    protected function bahan(string $kode): Bahan
    {
        return Bahan::where('kode', $kode)->firstOrFail();
    }

    protected function layanan(string $kode): Layanan
    {
        return Layanan::where('kode', $kode)->firstOrFail();
    }

    protected function pengguna(string $email): User
    {
        return User::where('email', $email.'@zyngga.test')->firstOrFail();
    }

    protected function stok(string $kodeCabang, string $kodeBahan): float
    {
        return (float) Persediaan::where('cabang_id', $this->cabang($kodeCabang)->id)
            ->where('bahan_id', $this->bahan($kodeBahan)->id)
            ->value('stok_akhir');
    }

    protected function ambang(float $persen): void
    {
        Pengaturan::atur(Pengaturan::AMBANG_PENYIMPANGAN, $persen);
    }
}
