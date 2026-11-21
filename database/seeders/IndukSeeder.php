<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Pengaturan;
use App\Models\RasioPenggunaan;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Data induk: cabang, layanan, bahan, rasio, parameter, pengguna, pelanggan. */
class IndukSeeder extends Seeder
{
    /** Kata sandi semua akun contoh. Tercantum juga di README. */
    public const KATA_SANDI = 'zyngga123';

    public function run(): void
    {
        $skp = Cabang::create(['kode' => 'SKP', 'nama' => 'Sukapura', 'alamat' => 'Jl. Sukapura, Dayeuhkolot, Kab. Bandung']);
        $skb = Cabang::create(['kode' => 'SKB', 'nama' => 'Sukabirus', 'alamat' => 'Jl. Sukabirus, Dayeuhkolot, Kab. Bandung']);

        $kiloan = Layanan::create(['kode' => 'KLO', 'nama' => 'Cuci Kiloan', 'satuan' => 'kg', 'tarif' => 5000]);
        Layanan::create(['kode' => 'SAT', 'nama' => 'Cuci Satuan', 'satuan' => 'pcs', 'tarif' => 10000]);
        Layanan::create(['kode' => 'SPT', 'nama' => 'Cuci Sepatu', 'satuan' => 'pasang', 'tarif' => 25000]);

        // Sabun dicatat per kompan (asumsi 5 liter), parfum per liter.
        $sabun = Bahan::create([
            'kode' => 'SBN', 'nama' => 'Sabun', 'kategori' => Bahan::SABUN,
            'satuan' => 'kompan', 'isi_per_satuan_ml' => 5000, 'batas_minimum' => 5,
        ]);
        RasioPenggunaan::create(['bahan_id' => $sabun->id, 'layanan_id' => $kiloan->id, 'jumlah_per_kg' => 25]);

        $parfum = [
            'PRF-NGT' => 'Zyngga Nagita',
            'PRF-TKS' => 'Zyngga Takis',
            'PRF-EXO' => 'Zyngga Exotic',
            'PRF-SWT' => 'Zyngga Sweaty',
        ];
        foreach ($parfum as $kode => $nama) {
            $bahan = Bahan::create([
                'kode' => $kode, 'nama' => $nama, 'kategori' => Bahan::PARFUM,
                'satuan' => 'liter', 'isi_per_satuan_ml' => 1000, 'batas_minimum' => 1,
            ]);
            RasioPenggunaan::create(['bahan_id' => $bahan->id, 'layanan_id' => $kiloan->id, 'jumlah_per_kg' => 5]);
        }

        Pengaturan::atur(Pengaturan::AMBANG_PENYIMPANGAN, 10);

        $pengguna = [
            ['Hj. Zyngga Rahmawati', 'pemilik@zyngga.test', User::PEMILIK, null],
            ['Dimas Prasetyo', 'keuangan@zyngga.test', User::KEUANGAN, null],
            ['Rina Marlina', 'koordinator.sukapura@zyngga.test', User::KOORDINATOR, $skp->id],
            ['Asep Saepudin', 'koordinator.sukabirus@zyngga.test', User::KOORDINATOR, $skb->id],
            ['Siti Nurhaliza', 'admin.sukapura@zyngga.test', User::ADMIN, $skp->id],
            ['Yuni Kartika', 'admin.sukabirus@zyngga.test', User::ADMIN, $skb->id],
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
                $baris[] = [
                    'nama' => "$d $b",
                    'alamat' => $jalan[$urut % count($jalan)].' No. '.(($urut * 7) % 120 + 1),
                    'no_telepon' => '0812'.str_pad((string) (34500000 + $urut * 7919), 8, '0', STR_PAD_LEFT),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }
        Pelanggan::insert($baris);
    }
}
