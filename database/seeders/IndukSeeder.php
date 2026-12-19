<?php

namespace Database\Seeders;

use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data induk ditambah akun dan pelanggan contoh untuk demo dan uji.
 * Jangan dijalankan di produksi: semua akun memakai kata sandi yang
 * tercantum di README.
 */
class IndukSeeder extends Seeder
{
    /** Kata sandi semua akun contoh. Tercantum juga di README. */
    public const KATA_SANDI = 'zyngga123';

    public function run(): void
    {
        $this->call(DataIndukSeeder::class);

        $skp = Cabang::where('kode', 'SKP')->firstOrFail();
        $skb = Cabang::where('kode', 'SKB')->firstOrFail();

        $pengguna = [
            ['Hj. Zyngga Rahmawati', 'pemilik@zyngga.test', User::PEMILIK, null],
            ['Dimas Prasetyo', 'keuangan@zyngga.test', User::KEUANGAN, null],
            ['Rina Marlina', 'koordinator.sukapura@zyngga.test', User::KOORDINATOR, $skp->id],
            ['Asep Saepudin', 'koordinator.sukabirus@zyngga.test', User::KOORDINATOR, $skb->id],
        ];
        foreach ($pengguna as [$nama, $email, $peran, $cabangId]) {
            User::create([
                'nama' => $nama, 'email' => $email, 'password' => self::KATA_SANDI,
                'peran' => $peran, 'cabang_id' => $cabangId,
            ]);
        }

        $this->pelanggan();
    }

    private function pelanggan(): void
    {
        $depan = ['Andi', 'Budi', 'Citra', 'Dewi', 'Eka', 'Fajar', 'Gita', 'Hendra', 'Indah', 'Joko',
            'Kartika', 'Lukman', 'Maya', 'Nanda', 'Oki', 'Putri', 'Rizky', 'Sari', 'Taufik', 'Wulan'];
        $belakang = ['Saputra', 'Lestari', 'Hidayat', 'Permana'];
        $jalan = ['Jl. Sukapura', 'Jl. Sukabirus', 'Gg. PGA', 'Jl. Telekomunikasi', 'Gg. Demang', 'Jl. Mangga Dua'];

        $baris = [];
        $urut = 0;
        foreach ($belakang as $b) {
            foreach ($depan as $d) {
                $urut++;
                $telepon = '0812'.str_pad((string) (34500000 + $urut * 7919), 8, '0', STR_PAD_LEFT);
                $baris[] = [
                    'nama' => "$d $b",
                    'alamat' => $jalan[$urut % count($jalan)].' No. '.(($urut * 7) % 120 + 1),
                    'no_telepon' => $telepon,
                    'telepon_normal' => $telepon,
                    'jenis_kelamin' => in_array($d, ['Citra', 'Dewi', 'Gita', 'Indah', 'Kartika', 'Maya', 'Putri', 'Sari', 'Wulan'], true)
                        ? Pelanggan::PEREMPUAN : Pelanggan::LAKI_LAKI,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }
        Pelanggan::insert($baris);
    }
}
