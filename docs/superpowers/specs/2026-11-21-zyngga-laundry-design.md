# Desain: Sistem Operasional & Persediaan Zyngga Laundry

Tanggal: 21 November 2026
Status: menunggu persetujuan

## 1. Maksud

Zyngga Laundry (cabang Sukapura dan Sukabirus) sudah punya aplikasi order
dan status cucian. Yang belum ada: pencatatan stok bahan yang berjalan
sendiri, cara mengetahui bahan dipakai berlebihan, dan dasbor yang bisa
dibuka pemilik tanpa datang ke cabang.

Saat ini stok dilaporkan manual lewat pesan teks tiap Senin ("Laporan
Harian Stock Materials": stok awal, pemakaian, stok akhir, barang masuk,
total). Purwarupa ini menggantikan hitungan manual itu dan menambahkan
pembanding: berapa bahan yang *seharusnya* terpakai menurut berat cucian.

## 2. Sasaran, bukan sasaran, yang harus dihindari

**Sasaran**

- Admin mencatat transaksi (berat cucian) → stok sabun dan parfum terpotong
  otomatis.
- Koordinator mencatat barang masuk dan hasil hitung fisik mingguan.
- Sistem membandingkan konsumsi estimasi dengan konsumsi aktual dan
  menerbitkan peringatan bila selisihnya melewati ambang.
- Pemilik melihat omzet, tren konsumsi, dan peringatan dua cabang dari
  telepon atau komputer.
- Setiap mutasi stok bisa ditelusuri: sumbernya apa, siapa yang mencatat.

**Bukan sasaran**

- Order, status cucian, antar-jemput (sudah ada di aplikasi lain).
- Pengeluaran harian, kas, petty cash.
- Ubah atau hapus transaksi yang sudah tersimpan. Koreksi stok dilakukan
  lewat stok opname. Satu-satunya pengecualian: menandai transaksi "belum
  bayar" menjadi lunas.
- Integrasi dengan aplikasi order yang sudah ada.
- Reset password lewat email, registrasi mandiri.
- Hosting dan deployment. Purwarupa dijalankan lokal (`php artisan
  serve`). Aplikasinya Laravel standar sehingga bisa dipasang di server
  nanti, tetapi itu pekerjaan terpisah. (Keputusan pembuat.)

**Kriteria selesai (dari permintaan pemilik)**

1. Input satu transaksi → stok berkurang otomatis dan terlihat di halaman
   persediaan.
2. Login dengan peran berbeda → menu dan data yang tampil berbeda.
3. Dasbor menampilkan grafik dari data seed, bukan data statis.
4. Peringatan penyimpangan benar-benar muncul dari data seed.
5. Setiap mutasi menyimpan referensi sumber dan user pencatat sehingga
   bisa ditelusuri.

**Yang harus dihindari**

- `persediaan.stok_akhir` diisi atau diubah langsung dari antarmuka.
- Peran yang mencatat transaksi bisa mengubah rasio atau ambang.
- Dasbor menampilkan angka statis, atau peringatan disisipkan langsung
  oleh seeder tanpa melewati logika deteksi.
- Form transaksi yang panjang. Penggunanya awam teknologi.

## 3. Batasan

- Laravel (versi stabil terbaru) + MySQL + Chart.js. Antarmuka bahasa
  Indonesia, responsif, mobile-first.
- Lingkungan lokal: PHP 8.5, Composer 2.9, Node 25, MySQL 9.6 (Homebrew).
- Nama tabel dan kolom berbahasa Indonesia mengikuti spek.

## 4. Pendekatan

Tiga cara menaruh logika pemotongan stok dipertimbangkan:

| Cara | Kelebihan | Kekurangan |
|---|---|---|
| **A. Kelas layanan (service) dalam satu transaksi basis data** — dipilih | Satu pintu untuk semua perubahan stok, mudah diuji, mudah dijelaskan | Harus disiplin: tidak ada kode lain yang menulis ke `persediaan` |
| B. Observer/event pada model `Transaksi` | Otomatis saat model tersimpan | Alur tersembunyi, sulit dilacak, rawan terlewat saat insert massal |
| C. Trigger MySQL | Dijamin di level basis data | Logika terpecah di luar Laravel, sulit diuji dan dipindah |

Dipilih A. Aturan "stok_akhir selalu akumulasi mutasi" paling mudah dijaga
bila hanya ada satu fungsi yang boleh menulis mutasi dan persediaan.

Pilihan lain (keputusan pembuat, bukan permintaan pemilik):

- Tampilan: Blade + Tailwind CSS, dibundel Vite. Tanpa Livewire/Inertia.
  Form biasa, paling sederhana untuk purwarupa.
- Chart.js dipasang lewat npm dan dibundel, bukan CDN.
- Login ditulis manual (satu controller). Tanpa Breeze, karena tidak ada
  registrasi dan reset password.
- Hak akses: kolom `peran` pada `users` + middleware rute + pembatasan
  cabang di query.

## 5. Sumber angka konsumsi aktual

Potongan otomatis = berat × rasio. Estimasi = berat × rasio. Keduanya
identik, jadi tidak bisa dibandingkan. Angka aktual diambil dari **stok
opname**: koordinator menghitung stok fisik (kebiasaan saat ini: tiap
Senin) dan memasukkan angkanya.

Untuk tiap cabang dan bahan, saat opname dicatat:

```
periode           = sejak opname sebelumnya (atau mutasi pertama) s.d. sekarang
estimasi          = jumlah mutasi keluar bersumber transaksi dalam periode
selisih           = stok_sistem − stok_fisik
konsumsi_aktual   = estimasi + selisih
penyimpangan (%)  = selisih / estimasi × 100
```

- `selisih > 0` → mutasi keluar bersumber `opname`; `selisih < 0` → mutasi
  masuk bersumber `opname`. Setelah itu stok sistem = stok fisik.
- `|penyimpangan| > ambang` → terbit peringatan jenis `penyimpangan`.
  Arah (lebih boros / lebih hemat) ditampilkan.
- Estimasi 0 (tidak ada transaksi) → tidak ada perhitungan persen, tidak
  ada peringatan.

## 6. Satuan

Mengikuti laporan asli, bukan spek awal (kg):

| Bahan | Satuan stok | Isi per satuan |
|---|---|---|
| Sabun | kompan | 5.000 ml (asumsi; bisa diubah pemilik) |
| Parfum Zyngga Nagita / Takis / Exotic / Sweaty | liter | 1.000 ml |

Rasio tetap dalam ml per kg cucian. Potongan stok:

```
jumlah_keluar = berat × rasio_ml ÷ isi_per_satuan_ml
```

Contoh: 10 kg, parfum Nagita → sabun 250 ml = 0,05 kompan; Nagita 50 ml =
0,05 liter.

## 7. Basis data

Sepuluh tabel dari spek, dengan tambahan yang ditandai **(+)**.

- **cabang**: kode (unik), nama, alamat
- **pelanggan**: nama, alamat, no_telepon
- **layanan**: kode, nama, satuan (kg / pcs / pasang), tarif
- **bahan**: kode, nama, **kategori (+)** (sabun / parfum), satuan,
  **isi_per_satuan_ml (+)**, batas_minimum
- **rasio_penggunaan**: bahan_id, layanan_id, jumlah_per_kg (ml); unik per
  pasangan
- **transaksi**: nomor_nota (unik), tanggal, cabang_id, pelanggan_id,
  layanan_id, **parfum_id (+)** (→ bahan, boleh kosong), berat, nilai,
  metode_bayar (cash / tf), status_bayar (lunas / belum), **user_id (+)**
- **mutasi_stok**: tanggal, cabang_id, bahan_id, jenis (masuk / keluar),
  jumlah (selalu positif), **sumber (+)** (saldo_awal / penerimaan /
  transaksi / opname), referensi_sumber (nomor nota, nomor penerimaan,
  atau nomor opname), user_id, **keterangan (+)**
- **persediaan**: cabang_id, bahan_id, stok_akhir, updated_at; unik per
  pasangan
- **stok_opname (+)**: nomor, tanggal, cabang_id, bahan_id, periode_mulai,
  periode_selesai, stok_sistem, stok_fisik, selisih, estimasi_konsumsi,
  konsumsi_aktual, persen_penyimpangan, user_id
- **peringatan**: tanggal, cabang_id, **bahan_id (+)**, jenis (penyimpangan
  / stok_minimum), nilai_penyimpangan, **periode_mulai, periode_selesai
  (+)**, **keterangan (+)**, status_tindak_lanjut (baru /
  ditindaklanjuti), **ditindaklanjuti_oleh, ditindaklanjuti_pada,
  catatan_tindak_lanjut (+)**
- **pengaturan (+)**: kunci, nilai. Isi awal: `ambang_penyimpangan_persen
  = 10`
- **users**: nama, email, password, peran (pemilik / koordinator / admin /
  keuangan), cabang_id (kosong untuk pemilik dan keuangan)

## 8. Aturan bisnis

**Satu pintu stok.** `StokService::catat()` adalah satu-satunya kode yang
menulis `mutasi_stok` dan `persediaan`. Dalam satu transaksi basis data:
kunci baris persediaan, sisipkan mutasi, tambah/kurangi `stok_akhir`,
periksa batas minimum.

**Simpan transaksi.** `TransaksiService::simpan()`:

1. Cari atau buat pelanggan dari nama + nomor telepon.
2. `nilai = berat × tarif`, dihitung di server.
3. Nomor nota otomatis: `ZL-{kode cabang}-{yyyymmdd}-{urut 4 digit}`.
4. Untuk tiap rasio pada layanan itu: bahan kategori sabun selalu
   dipotong; bahan kategori parfum hanya dipotong bila sama dengan
   `parfum_id` transaksi.
5. Layanan tanpa baris rasio (satuan, sepatu) tidak memotong stok.

Semua langkah dalam satu transaksi basis data: gagal satu, batal semua.

**Stok kurang.** Transaksi tetap tersimpan dan stok boleh minus. Cucian
tetap dikerjakan; yang salah catatannya, bukan penjualannya. Stok minus
ditampilkan merah. Tidak ada peringatan khusus untuk stok minus: satu
aturan saja, yaitu peringatan stok minimum di bawah ini, yang sudah
terbit lebih dulu saat stok melewati batas. (Keputusan pembuat.)

**Status bayar.** Default lunas. Bila "belum bayar" dicentang, transaksi
tersimpan berstatus belum. Admin (cabang sendiri) dan pemilik bisa menekan
"Tandai lunas" di daftar transaksi; hanya status itu yang berubah. Omzet
di dasbor dan rekap menghitung semua transaksi (nilai penjualan), dan
rekap menampilkan subtotal yang belum dibayar. (Keputusan pembuat.)

**Stok masuk.** Koordinator atau pemilik mencatat penerimaan → mutasi
masuk bersumber `penerimaan`, nomor `TRM-{cabang}-{yyyymmdd}-{urut}`.

**Peringatan stok minimum.** Terbit saat stok *melewati* batas: sebelum
mutasi di atas `batas_minimum`, sesudahnya sama atau di bawah. Tidak
terbit berulang selama stok masih di bawah batas.

**Parameter.** Rasio, ambang, batas minimum, dan isi per satuan disimpan
di basis data dan hanya bisa diubah pemilik.

## 9. Hak akses

| Modul | Pemilik | Koordinator | Admin | Keuangan |
|---|---|---|---|---|
| Dasbor | 2 cabang | cabang sendiri | – | 2 cabang, tanpa kotak peringatan |
| Input transaksi | ya (pilih cabang) | – | cabang sendiri | – |
| Rekap transaksi | 2 cabang | – | milik sendiri hari ini | 2 cabang, baca saja |
| Persediaan + riwayat mutasi | 2 cabang | cabang sendiri | – | – |
| Stok masuk, stok opname | ya | cabang sendiri | – | – |
| Peringatan + tindak lanjut | 2 cabang | cabang sendiri | – | – |
| Pengaturan | ya | – | – | – |

Dijaga di tiga lapis: menu hanya menampilkan yang boleh, middleware rute
menolak (403) akses langsung lewat URL, dan query dibatasi `cabang_id`
pengguna. Cabang pada form admin dan koordinator terkunci.

Setelah login: admin ke input transaksi, peran lain ke dasbor.

## 10. Halaman

1. **Login** — email + password.
2. **Input transaksi** — nama pelanggan (dengan saran dari data lama),
   alamat, nomor telepon (opsional), cabang, layanan, parfum, berat,
   metode bayar (Cash / TF), centang "belum bayar". Setelah simpan: nomor
   nota, nilai, dan bahan yang terpotong. Di bawah form: transaksi hari
   ini milik pengguna.
3. **Rekap transaksi** — tabel dengan saringan tanggal dan cabang, total
   kg dan omzet.
4. **Persediaan** — per cabang per bahan untuk periode terpilih: stok
   awal, masuk, terpakai, selisih opname, stok akhir. Tombol "Tambah stok
   masuk" dan "Stok opname". Klik bahan → riwayat mutasi (tanggal, jenis,
   jumlah, sumber, referensi, pencatat). Tidak ada kolom yang bisa diedit.
5. **Dasbor** — kartu hari ini per cabang (kg kiloan, jumlah transaksi,
   omzet); grafik transaksi harian 30 hari per cabang; grafik tren
   konsumsi bahan (estimasi vs aktual per minggu); kotak peringatan aktif.
6. **Peringatan** — daftar dengan saringan status dan jenis; tombol
   "Tandai sudah ditindaklanjuti" dengan catatan.
7. **Pengaturan** — pengguna (tambah, ubah, nonaktifkan lewat hapus),
   rasio per bahan per layanan, ambang penyimpangan, batas minimum dan isi
   per satuan tiap bahan.

Navigasi: bilah bawah di telepon, bilah samping di komputer.

## 11. Data seed

Acak dengan benih tetap, tanggal relatif terhadap hari seeder dijalankan.

- Cabang: SKP Sukapura, SKB Sukabirus.
- Layanan: Cuci Kiloan Rp 5.000/kg (asumsi dari laporan harian), Satuan
  Rp 10.000/pcs, Cuci Sepatu Rp 25.000/pasang (dua terakhir asumsi).
- Bahan: Sabun (batas minimum 5 kompan), empat parfum (batas minimum 1
  liter). Batas 10 dari spek awal tidak dipakai karena satuannya berubah.
- Rasio: sabun 25 ml/kg, tiap parfum 5 ml/kg, hanya untuk Cuci Kiloan.
- Pengguna: pemilik, keuangan, serta koordinator dan admin untuk
  masing-masing cabang (6 akun). Kredensial di README.
- ±80 pelanggan.
- Transaksi 60 hari: Sukapura 300–400 kg/hari, Sukabirus 200–250 kg/hari,
  dipecah jadi nota 2–8 kg. Selasa–Kamis di ujung bawah, Jumat–Minggu di
  ujung atas.
- Tiap Senin: penerimaan bahan dan stok opname per cabang.
- Minggu normal: selisih opname acak ±2–4%. Tiga periode sengaja boros
  (14–25% di atas estimasi) pada cabang dan bahan berbeda.
- Semua transaksi, penerimaan, dan opname seed dijalankan lewat service
  yang sama dengan antarmuka. Peringatan muncul dari logika, bukan
  disisipkan.

## 12. Pengujian

Uji otomatis (feature test) untuk:

- transaksi → mutasi keluar benar, persediaan berkurang, referensi dan
  pencatat tersimpan;
- parfum: hanya varian terpilih yang terpotong;
- stok masuk menambah persediaan;
- peringatan stok minimum terbit sekali saat melewati batas;
- opname di atas ambang → peringatan; di bawah ambang → tidak;
- perubahan ambang mengubah hasil deteksi;
- admin dan koordinator ditolak di pengaturan; pengguna cabang tidak
  melihat data cabang lain.

Lalu pemeriksaan langsung di peramban untuk lima kriteria selesai, dengan
login tiap peran.

## 13. Urutan kerja

Migrasi dan model → seeder data induk (cabang, layanan, bahan, rasio,
pengguna, pelanggan) → service stok, transaksi, opname + ujinya → seeder
transaksi 60 hari (memakai service tadi) → antarmuka → README.

Seeder transaksi digeser ke setelah service karena ia memanggil service
itu; data induk tetap di-seed lebih dulu sesuai urutan yang diminta.

## 14. Diserahkan ke pembuat

Gaya visual, susunan komponen Blade, nama rute, bentuk persis query
dasbor, dan pembagian nota per hari pada seeder.
