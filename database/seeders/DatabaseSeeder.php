<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Di produksi hanya data induk. Akun contoh dan riwayat 60 hari
     * memakai kata sandi publik, jadi hanya untuk lokal dan demo.
     * Akun pemilik produksi dibuat dengan `php artisan zyngga:pemilik`.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->call(DataIndukSeeder::class);
            $this->command?->warn('Produksi: hanya data induk. Buat akun pemilik dengan `php artisan zyngga:pemilik`.');

            return;
        }

        $this->call([
            IndukSeeder::class,
            RiwayatSeeder::class,
        ]);
    }
}
