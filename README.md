# Zyngga Laundry — Sistem Operasional & Persediaan

Purwarupa pencatatan stok bahan otomatis, deteksi penyimpangan konsumsi,
dan dasbor pemilik untuk dua cabang Zyngga Laundry (Sukapura dan
Sukabirus).

Aplikasi ini **tidak** mengurus order dan status cucian; itu sudah ada di
aplikasi lain. Yang ada di sini: stok sabun dan parfum yang terpotong
sendiri tiap transaksi, pembanding antara pemakaian seharusnya dan
pemakaian nyata, dan dasbor yang bisa dibuka dari telepon.

Laravel 13, MySQL, Blade, Tailwind CSS, Chart.js.

## Menjalankan

Butuh PHP 8.4+, Composer, Node 20.19+, dan MySQL.

```bash
composer install
npm install
cp .env.example .env        # lewati bila .env sudah ada
php artisan key:generate    # lewati bila APP_KEY sudah terisi
```

Buat basis data `zyngga_laundry` di MySQL, sesuaikan `DB_USERNAME` dan
`DB_PASSWORD` di `.env`, lalu:

```bash
php artisan migrate:fresh --seed   # ± 25 detik, membuat riwayat 60 hari
npm run build
php artisan serve
```

Buka http://localhost:8000.

Uji otomatis (memakai SQLite di memori, tidak menyentuh MySQL):

```bash
php artisan test
```

## Akun contoh

Semua akun memakai kata sandi `zyngga123`.

| Peran | Email | Cabang |
|---|---|---|
| Pemilik | `pemilik@zyngga.test` | kedua cabang |
| Admin Keuangan | `keuangan@zyngga.test` | kedua cabang |
| Koordinator Cabang | `koordinator.sukapura@zyngga.test` | Sukapura |
| Koordinator Cabang | `koordinator.sukabirus@zyngga.test` | Sukabirus |

Ini akun untuk demo. Di produksi (`APP_ENV=production`) seeder tidak
membuat akun ini maupun riwayat 60 hari; lihat bagian Pasang di server.

## Pasang di server

Untuk VPS Ubuntu 22.04/24.04 yang masih kosong, cukup satu perintah
sebagai root:

```bash
curl -fsSLO https://raw.githubusercontent.com/rtsyakki/Capstone_Young-Minds/main/deploy/pasang-server.sh
sudo bash pasang-server.sh
```

Skrip memasang Nginx, PHP 8.4 (PPA ondrej), MySQL, Node 22 untuk build,
membuat basis data dengan kata sandi acak, menjalankan migrasi dan data
induk, lalu meminta sertifikat HTTPS Let's Encrypt. Tanpa domain, alamatnya
`https://<ip-dengan-strip>.sslip.io`, misalnya `103-10-20-30.sslip.io`. Bila
sudah punya domain, arahkan record A ke IP VPS lalu jalankan dengan
`DOMAIN=laundry.contoh.com`.

Setelah itu:

1. Buat akun pemilik: `cd /var/www/zyngga && sudo -u zyngga php artisan zyngga:pemilik`
2. Masuk, buat akun koordinator cabang dan admin keuangan di Pengaturan.
3. Catat stok awal tiap bahan per cabang lewat Persediaan → Stok Masuk.

Memasang versi baru setelah `git push`: `sudo bash /var/www/zyngga/deploy/perbarui.sh`
(basis data dicadangkan dulu). Cadangan harian ada di `/var/backups/zyngga`,
disimpan 14 hari.

Di produksi semua tautan dipaksa HTTPS dan `migrate:fresh`/`db:wipe`
ditolak supaya data tidak terhapus tak sengaja.

## Hak akses

| Modul | Pemilik | Koordinator cabang | Admin keuangan |
|---|---|---|---|
| Dasbor | 2 cabang, termasuk Pelanggan Baru | cabang sendiri | 2 cabang, tanpa peringatan |
| Input & ubah transaksi | 2 cabang (pilih cabang) | cabang sendiri | – |
| Rekap transaksi | 2 cabang | cabang sendiri | 2 cabang, baca saja |
| Persediaan, stok masuk, stok opname | 2 cabang (pilih cabang) | cabang sendiri | – |
| Peringatan | 2 cabang | cabang sendiri | – |
| Pengaturan (pengguna, rasio, ambang) | ya | – | – |

Dijaga di tiga lapis: menu, middleware rute (`peran:`), dan pembatasan
`cabang_id` di query. Koordinator tidak punya rute untuk mengubah rasio
atau ambang. Ubah transaksi hanya untuk data pelanggan dan pembayaran;
berat, layanan, parfum, dan cabang terkunci karena sudah memotong stok.
Satu cabang hanya boleh punya satu koordinator aktif; untuk mengganti,
nonaktifkan koordinator lama dulu di Pengaturan.

## Cara kerja

### Potong stok otomatis

Setiap transaksi tersimpan membuat mutasi stok keluar:

```
jumlah keluar = berat (kg) × rasio (ml/kg) ÷ isi per satuan (ml)
```

Contoh: 10 kg kiloan dengan parfum Takis memotong sabun 250 ml = 0,05
kompan dan Takis 50 ml = 0,05 liter. Sabun selalu dipotong; parfum hanya
varian yang dipilih.

Transaksi, mutasi, dan pembaruan persediaan berjalan dalam satu transaksi
basis data. Gagal satu, batal semua.

### Satu pintu stok

`App\Services\StokService::catat()` adalah satu-satunya kode yang menulis
ke `mutasi_stok` dan `persediaan`. Karena itu `persediaan.stok_akhir`
selalu sama dengan akumulasi mutasi, dan tidak ada form yang bisa
mengisinya langsung. Setiap mutasi menyimpan sumber (`saldo_awal`,
`penerimaan`, `transaksi`, `opname`), nomor referensi, dan pengguna
pencatat. Semuanya terlihat di Persediaan → Riwayat.

### Deteksi penyimpangan

Potongan otomatis selalu sama dengan estimasi, jadi pemakaian nyata hanya
bisa diketahui dari hitungan fisik. Koordinator mengisi **stok opname**
(kebiasaan saat ini: tiap Senin):

```
estimasi        = total potongan otomatis sejak opname sebelumnya
selisih         = stok sistem − stok fisik
konsumsi aktual = estimasi + selisih
penyimpangan    = selisih ÷ estimasi × 100 %
```

Bila penyimpangan melewati ambang (awal 10 %, bisa diubah pemilik),
terbit peringatan. Selisihnya dicatat sebagai mutasi bersumber `opname`
sehingga stok sistem kembali sama dengan stok fisik.

Form stok opname sengaja tidak menampilkan stok sistem, supaya angka yang
diisi benar-benar hasil hitung.

### Peringatan stok minimum

Terbit sekali saat stok melewati batas minimum (sebelumnya di atas,
sesudahnya sama atau di bawah). Tidak berulang selama stok masih di bawah
batas.

## Data seed

- Dua cabang, tiga layanan (kiloan Rp 5.000/kg, satuan, sepatu), lima
  bahan (sabun per kompan, empat parfum per liter).
- Rasio awal: sabun 25 ml/kg, tiap parfum 5 ml/kg, hanya untuk kiloan.
- 60 hari transaksi: Sukapura 300–400 kg/hari, Sukabirus 200–250 kg/hari.
  Selasa–Kamis lebih sepi, Jumat–Minggu naik.
- Tiap Senin: stok opname lalu kiriman bahan.
- Lima opname sengaja menyimpang (empat boros 15–24 %, satu lebih hemat
  13 %) dan tiga kiriman sengaja kurang. Peringatan muncul dari logika
  deteksi yang sama dengan antarmuka; seeder tidak menyisipkan peringatan
  langsung.

Seeder memakai benih acak tetap dan tanggal relatif terhadap hari
dijalankan, jadi hasilnya sama tiap kali di hari yang sama.

## Asumsi yang perlu dicek

- **1 kompan sabun = 5 liter.** Disimpulkan dari laporan mingguan (7
  kompan seminggu untuk ±200 kg per hari). Ubah di Pengaturan → Bahan.
- **Batas minimum**: sabun 5 kompan, parfum 1 liter per varian.
- **Tarif**: kiloan Rp 5.000/kg, satuan Rp 10.000/pcs, sepatu Rp
  25.000/pasang.
- **Rasio parfum 5 ml/kg** mengikuti permintaan awal. Laporan asli
  menunjukkan pemakaian nyata lebih dekat ke 2,5–3,5 ml/kg.
- **Volume harian** mengikuti permintaan awal; laporan harian Sukapura
  pada hari Rabu mencatat 139,65 kg.
- Layanan satuan dan sepatu tidak memotong stok bahan.
- Stok boleh minus: transaksi tetap tersimpan walau stok di sistem habis.

## Belum termasuk

- Ubah atau hapus transaksi (hanya bisa menandai lunas). Koreksi stok
  lewat stok opname.
- Pengeluaran harian, kas, dan petty cash.
- Reset kata sandi lewat email. Pemilik mengganti kata sandi dari
  Pengaturan.

## Peta kode

```
app/Services/StokService.php        satu pintu perubahan stok
app/Services/TransaksiService.php   simpan transaksi + potong stok
app/Services/OpnameService.php      stok opname + deteksi penyimpangan
app/Services/DasborService.php      angka dan deret grafik dasbor
app/Http/Middleware/CekPeran.php    pembatasan rute per peran
database/seeders/DataIndukSeeder.php cabang, layanan, bahan, rasio (aman di produksi)
database/seeders/IndukSeeder.php    data induk + akun dan pelanggan contoh
database/seeders/RiwayatSeeder.php  riwayat 60 hari lewat service
docs/superpowers/specs/             dokumen desain
tests/Feature/                      68 uji: stok, transaksi, opname, akses, produksi
deploy/                             skrip pasang server, perbarui, cadangan
```
