# Zyngga Laundry — Rencana Implementasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Purwarupa web pencatatan stok otomatis, deteksi penyimpangan konsumsi bahan, dan dasbor pemilik untuk dua cabang Zyngga Laundry.

**Architecture:** Laravel monolit dengan Blade. Semua perubahan stok lewat `StokService::catat()` di dalam transaksi basis data; `TransaksiService` dan `OpnameService` memanggilnya. Hak akses lewat kolom `users.peran`, middleware `peran`, dan pembatasan `cabang_id` di query.

**Tech Stack:** Laravel (stabil terbaru), PHP 8.5, MySQL 9.6, Blade, Tailwind CSS, Chart.js, Vite. Uji: PHPUnit dengan SQLite in-memory.

**Spec:** `docs/superpowers/specs/2026-11-21-zyngga-laundry-design.md`

## Global Constraints

- Antarmuka bahasa Indonesia, mobile-first.
- Nama tabel dan kolom berbahasa Indonesia sesuai spek §7; tiap model menetapkan `$table`.
- Tidak ada kode selain `StokService` yang menulis `mutasi_stok` atau `persediaan`.
- Rasio (ml/kg), ambang (%), batas minimum, isi per satuan (ml) dibaca dari basis data, tidak di-hardcode.
- `jumlah` dan `stok_akhir`: `decimal(12,4)`, dibulatkan 4 angka. `berat`: `decimal(8,2)`. Uang: `decimal(12,2)`.
- Nilai enum (string): peran `pemilik|koordinator|admin|keuangan`; jenis mutasi `masuk|keluar`; sumber `saldo_awal|penerimaan|transaksi|opname`; jenis peringatan `penyimpangan|stok_minimum`; status `baru|ditindaklanjuti`; metode `cash|tf`; status bayar `lunas|belum`; kategori bahan `sabun|parfum`.
- Tanpa commit git kecuali pemilik meminta.

## Review Focus

1. Berat ditulis dengan koma ("3,5"), nol, negatif, atau bukan angka → koma diterima sebagai desimal; sisanya ditolak dengan pesan Indonesia. (Task 4)
2. Admin mengirim `cabang_id` cabang lain lewat form yang diubah → server memakai cabang pengguna, bukan isian. (Task 6)
3. Opname saat belum ada transaksi di periode itu (estimasi 0) → tersimpan, persen kosong, tanpa peringatan, tanpa pembagian nol. (Task 5)
4. Layanan kiloan tanpa pilihan parfum → ditolak; layanan satuan/sepatu dengan parfum terisi → parfum diabaikan, stok tidak terpotong. (Task 4)
5. Pemilik menghapus akunnya sendiri atau pemilik terakhir → ditolak. (Task 9)

Di luar uji otomatis: tombol simpan dinonaktifkan setelah ditekan agar ketukan ganda tidak membuat dua nota.

---

## Struktur berkas

```
app/Models/            Cabang Pelanggan Layanan Bahan RasioPenggunaan Transaksi
                       MutasiStok Persediaan StokOpname Peringatan Pengaturan User
app/Services/          StokService TransaksiService OpnameService DasborService
app/Http/Middleware/   CekPeran
app/Http/Controllers/  AuthController DasborController TransaksiController
                       PersediaanController PeringatanController
                       PengaturanController PenggunaController
database/migrations/   satu berkas per tabel
database/seeders/      DatabaseSeeder IndukSeeder RiwayatSeeder
resources/views/       layouts/app  auth/login  dasbor/index
                       transaksi/{buat,index}  persediaan/{index,mutasi}
                       peringatan/index  pengaturan/index
resources/js/          app.js dasbor.js
tests/Feature/         StokServiceTest TransaksiServiceTest OpnameServiceTest
                       HakAksesTest PengaturanTest
```

## Task 1: Scaffold + migrasi + model

- [ ] Nyalakan MySQL, buat basis data `zyngga_laundry`, `composer create-project laravel/laravel`, atur `.env` (MySQL, `APP_LOCALE=id`, zona `Asia/Jakarta`).
- [ ] Migrasi 12 tabel sesuai spek §7 dengan foreign key dan indeks unik (`cabang.kode`, `transaksi.nomor_nota`, `persediaan(cabang_id,bahan_id)`, `rasio_penggunaan(bahan_id,layanan_id)`, `pengaturan.kunci`). Indeks `transaksi(cabang_id,tanggal)` dan `mutasi_stok(cabang_id,bahan_id,tanggal)`.
- [ ] Model + relasi. `User`: `bolehSemuaCabang(): bool` (pemilik, keuangan), `punyaPeran(string ...$peran): bool`. `Pengaturan::ambil(string $kunci, mixed $default = null)` dan `Pengaturan::atur(string $kunci, mixed $nilai): void`.
- [ ] Verifikasi: `php artisan migrate:fresh` tanpa galat.

## Task 2: Seeder data induk

- [ ] `IndukSeeder`: cabang SKP/SKB; layanan KLO (kg, 5000), SAT (pcs, 10000), SPT (pasang, 25000); bahan SBN (sabun, kompan, 5000 ml, min 5), PRF-NGT / PRF-TKS / PRF-EXO / PRF-SWT (parfum, liter, 1000 ml, min 1); rasio KLO: sabun 25, tiap parfum 5; pengaturan ambang 10; 6 pengguna; 80 pelanggan.
- [ ] Verifikasi: `php artisan migrate:fresh --seed`, hitung baris tiap tabel.

## Task 3: StokService

**Produces:**
`StokService::catat(int $cabangId, int $bahanId, string $jenis, float $jumlah, string $sumber, string $referensi, int $userId, ?CarbonInterface $tanggal = null, ?string $keterangan = null): MutasiStok`
`StokService::terima(int $cabangId, int $bahanId, float $jumlah, User $user, ?CarbonInterface $tanggal = null, ?string $keterangan = null): MutasiStok` — nomor `TRM-{kode}-{yyyymmdd}-{urut 4 digit}`.

- [ ] Uji `StokServiceTest`:
  - `masuk_menambah_persediaan`: terima 20 → `stok_akhir` 20, satu mutasi `masuk` bersumber `penerimaan` dengan `user_id`.
  - `keluar_mengurangi_persediaan`: stok 20, keluar 0,05 → 19,95.
  - `stok_boleh_minus`: stok 0,01, keluar 0,05 → −0,04, tanpa exception.
  - `peringatan_minimum_terbit_sekali_saat_melewati_batas`: batas 5, stok 5,02; keluar 0,05 → 1 peringatan `stok_minimum`; keluar 0,05 lagi → tetap 1; terima 10 lalu turun lagi ke ≤5 → 2.
  - `jumlah_nol_atau_negatif_ditolak` → `InvalidArgumentException`.
- [ ] Implementasi: `DB::transaction`, `lockForUpdate` pada baris persediaan (buat bila belum ada), sisip mutasi, perbarui stok, cek batas (sebelum > min dan sesudah ≤ min, hanya jenis `keluar`).

## Task 4: TransaksiService

**Produces:** `TransaksiService::simpan(array $data, User $user, ?CarbonInterface $tanggal = null): Transaksi`
`$data`: `nama_pelanggan, alamat?, no_telepon?, cabang_id, layanan_id, parfum_id?, berat, metode_bayar, belum_bayar?`.
`TransaksiService::potongan(Transaksi $t): Collection` — mutasi milik nota itu (untuk layar konfirmasi).

- [ ] Uji `TransaksiServiceTest`:
  - `kiloan_memotong_sabun_dan_parfum_terpilih`: 10 kg, Nagita → sabun −0,05 kompan, Nagita −0,05 liter, Takis tetap; dua mutasi `keluar` bersumber `transaksi`, `referensi_sumber` = nomor nota, `user_id` = pencatat.
  - `nilai_dihitung_dari_tarif`: 10 kg × 5000 = 50000.
  - `nomor_nota_berurut_per_cabang_per_hari`: `ZL-SKP-{yyyymmdd}-0001`, lalu `-0002`.
  - `satuan_tidak_memotong_stok`.
  - `kiloan_tanpa_parfum_ditolak` (ValidationException); `parfum_diabaikan_untuk_satuan`.
  - `pelanggan_lama_dipakai_ulang` (nama + telepon sama → satu baris).
  - `rasio_diubah_mengubah_potongan`: sabun 30 ml → 10 kg memotong 0,06.
  - `gagal_di_tengah_membatalkan_semua`: paksa galat pada mutasi kedua → tidak ada transaksi, tidak ada mutasi.
- [ ] Implementasi sesuai spek §8.

## Task 5: OpnameService

**Produces:** `OpnameService::catat(int $cabangId, int $bahanId, float $stokFisik, User $user, ?CarbonInterface $tanggal = null): StokOpname` — nomor `OPN-{kode}-{yyyymmdd}-{urut}`.

- [ ] Uji `OpnameServiceTest`:
  - `selisih_di_atas_ambang_menerbitkan_peringatan`: estimasi 10, stok sistem 30, fisik 28 → selisih 2, aktual 12, penyimpangan 20% → peringatan `penyimpangan` nilai 20, mutasi `keluar` bersumber `opname`, stok jadi 28.
  - `selisih_di_bawah_ambang_tanpa_peringatan`: fisik 29,5 → 5%.
  - `stok_fisik_lebih_banyak_membuat_mutasi_masuk`: fisik 33 → −30%, peringatan nilai −30.
  - `ambang_diubah_mengubah_hasil`: ambang 25 → kasus 20% tidak menerbitkan.
  - `tanpa_transaksi_tidak_ada_persen`: estimasi 0 → `persen_penyimpangan` null, tanpa peringatan.
  - `periode_dimulai_dari_opname_sebelumnya`.
  - `stok_fisik_negatif_ditolak`.
- [ ] Implementasi sesuai spek §5. Selisih 0 → tanpa mutasi.

## Task 6: Seeder riwayat 60 hari

- [ ] `RiwayatSeeder` (benih acak tetap) memanggil ketiga service dengan tanggal mundur: saldo awal, lalu per hari nota 2–8 kg sampai target harian (Sel–Kam ujung bawah, Sen tengah, Jum–Min ujung atas); 6% nota satuan/sepatu; tiap Senin opname lalu penerimaan. Tiga periode boros 14–25%: Sukabirus sabun, Sukapura parfum Exotic, Sukapura sabun.
- [ ] Verifikasi: untuk tiap pasangan cabang-bahan, `stok_akhir` = Σ masuk − Σ keluar; ada ≥3 peringatan `penyimpangan`; total kg harian di dalam rentang spek.

## Task 7: Login, hak akses, layout

- [ ] `AuthController` (form, masuk, keluar), middleware `peran:{daftar}`, rute per spek §9, layout dengan menu per peran.
- [ ] Uji `HakAksesTest`: tamu → login; admin → 403 di `/dasbor`, `/persediaan`, `/peringatan`, `/pengaturan`; koordinator → 403 di `/pengaturan` dan `/transaksi/baru`; keuangan → 200 di `/dasbor` dan `/transaksi`, 403 di `/persediaan`; pemilik → 200 semua; admin SKP mengirim `cabang_id` SKB → transaksi tersimpan di SKP; koordinator SKP tidak melihat baris SKB di persediaan dan peringatan.

## Task 8: Halaman transaksi, persediaan, peringatan

- [ ] Transaksi: form + layar konfirmasi potongan + daftar hari ini + rekap dengan saringan + "Tandai lunas".
- [ ] Persediaan: tabel periode, form stok masuk, form opname, riwayat mutasi.
- [ ] Peringatan: daftar, saringan, tindak lanjut dengan catatan.
- [ ] Uji tambahan di `HakAksesTest`: POST stok masuk oleh koordinator menambah persediaan cabangnya; POST tindak lanjut mengubah status dan mencatat pengguna.

## Task 9: Dasbor + pengaturan

- [ ] `DasborService`: `ringkasHariIni(array $cabangIds)`, `transaksiHarian(array $cabangIds, int $hari = 30)`, `trenKonsumsi(array $cabangIds, int $minggu = 8)`, `peringatanAktif(array $cabangIds, int $batas = 5)`.
- [ ] Dasbor: kartu, dua grafik Chart.js dari JSON yang dirender server, kotak peringatan.
- [ ] Pengaturan: pengguna, rasio, ambang, bahan.
- [ ] Uji `PengaturanTest`: pemilik mengubah rasio dan ambang → tersimpan; admin POST ke rute yang sama → 403 dan nilai tidak berubah; pemilik tidak bisa menghapus dirinya sendiri atau pemilik terakhir.

## Task 10: Verifikasi + README

- [ ] `php artisan test` lulus semua.
- [ ] Peramban: lima kriteria selesai, login tiap peran, tampilan telepon dan komputer.
- [ ] README: cara menjalankan, kredensial 6 akun, ringkasan alur.
