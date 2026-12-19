<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\Layanan;
use App\Models\Pengaturan;
use App\Models\RasioPenggunaan;
use Illuminate\Database\Seeder;

/**
 * Data induk yang dibutuhkan aplikasi: cabang, layanan, bahan, rasio, dan
 * ambang penyimpangan. Tanpa pengguna dan tanpa data contoh, jadi aman
 * untuk produksi.
 *
 * Boleh dijalankan ulang: baris yang sudah ada tidak ditimpa, sehingga
 * tarif atau rasio yang sudah diubah pemilik tetap.
 */
class DataIndukSeeder extends Seeder
{
    public function run(): void
    {
        Cabang::firstOrCreate(['kode' => 'SKP'], ['nama' => 'Sukapura', 'alamat' => 'Jl. Sukapura, Dayeuhkolot, Kab. Bandung']);
        Cabang::firstOrCreate(['kode' => 'SKB'], ['nama' => 'Sukabirus', 'alamat' => 'Jl. Sukabirus, Dayeuhkolot, Kab. Bandung']);

        $kiloan = Layanan::firstOrCreate(['kode' => 'KLO'], ['nama' => 'Cuci Kiloan', 'satuan' => 'kg', 'tarif' => 5000]);
        Layanan::firstOrCreate(['kode' => 'SAT'], ['nama' => 'Cuci Satuan', 'satuan' => 'pcs', 'tarif' => 10000]);
        Layanan::firstOrCreate(['kode' => 'SPT'], ['nama' => 'Cuci Sepatu', 'satuan' => 'pasang', 'tarif' => 25000]);

        // Sabun dicatat per kompan (asumsi 5 liter), parfum per liter.
        $sabun = Bahan::firstOrCreate(['kode' => 'SBN'], [
            'nama' => 'Sabun', 'kategori' => Bahan::SABUN,
            'satuan' => 'kompan', 'isi_per_satuan_ml' => 5000, 'batas_minimum' => 5,
        ]);
        RasioPenggunaan::firstOrCreate(['bahan_id' => $sabun->id, 'layanan_id' => $kiloan->id], ['jumlah_per_kg' => 25]);

        $parfum = [
            'PRF-NGT' => 'Zyngga Nagita',
            'PRF-TKS' => 'Zyngga Takis',
            'PRF-EXO' => 'Zyngga Exotic',
            'PRF-SWT' => 'Zyngga Sweaty',
        ];
        foreach ($parfum as $kode => $nama) {
            $bahan = Bahan::firstOrCreate(['kode' => $kode], [
                'nama' => $nama, 'kategori' => Bahan::PARFUM,
                'satuan' => 'liter', 'isi_per_satuan_ml' => 1000, 'batas_minimum' => 1,
            ]);
            RasioPenggunaan::firstOrCreate(['bahan_id' => $bahan->id, 'layanan_id' => $kiloan->id], ['jumlah_per_kg' => 5]);
        }

        if (Pengaturan::ambil(Pengaturan::AMBANG_PENYIMPANGAN) === null) {
            Pengaturan::atur(Pengaturan::AMBANG_PENYIMPANGAN, 10);
        }
    }
}
