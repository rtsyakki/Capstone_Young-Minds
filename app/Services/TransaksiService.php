<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\Layanan;
use App\Models\MutasiStok;
use App\Models\Pelanggan;
use App\Models\RasioPenggunaan;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan transaksi dan memotong stok bahan dalam satu transaksi basis
 * data. Bila satu langkah gagal, semuanya batal: tidak ada nota tanpa
 * mutasi, tidak ada mutasi tanpa nota.
 */
class TransaksiService
{
    public function __construct(private StokService $stok) {}

    /**
     * @param  array{nama_pelanggan?: string, pelanggan_id?: int, alamat?: ?string, no_telepon?: ?string,
     *     jenis_kelamin?: ?string, cabang_id: int, layanan_id: int, parfum_id?: ?int, berat: float|string,
     *     metode_bayar: string, belum_bayar?: bool}  $data
     */
    public function simpan(array $data, User $user, ?CarbonInterface $tanggal = null): Transaksi
    {
        $tanggal ??= now();

        $berat = angka_dari_teks($data['berat'] ?? null);
        if ($berat === null || $berat <= 0) {
            throw ValidationException::withMessages(['berat' => 'Berat harus berupa angka lebih dari nol.']);
        }
        $berat = round($berat, 2);

        $layanan = Layanan::findOrFail($data['layanan_id']);
        $rasio = RasioPenggunaan::with('bahan')->where('layanan_id', $layanan->id)->get();

        $butuhParfum = $rasio->contains(fn ($r) => $r->bahan->kategori === Bahan::PARFUM);
        $parfumId = $butuhParfum ? ($data['parfum_id'] ?? null) : null;

        if ($butuhParfum) {
            $parfumSah = $parfumId && $rasio->contains(
                fn ($r) => $r->bahan_id === (int) $parfumId && $r->bahan->kategori === Bahan::PARFUM
            );
            if (! $parfumSah) {
                throw ValidationException::withMessages(['parfum_id' => 'Pilih parfum untuk layanan ini.']);
            }
        }

        return DB::transaction(function () use ($data, $user, $tanggal, $berat, $layanan, $rasio, $parfumId) {
            $cabang = Cabang::findOrFail($data['cabang_id']);
            $pelangganId = $data['pelanggan_id'] ?? $this->pelanggan($data)->id;

            $transaksi = Transaksi::create([
                'nomor_nota' => $this->nomorNota($cabang, $tanggal),
                'tanggal' => $tanggal,
                'cabang_id' => $cabang->id,
                'pelanggan_id' => $pelangganId,
                'layanan_id' => $layanan->id,
                'parfum_id' => $parfumId,
                'berat' => $berat,
                'nilai' => round($berat * $layanan->tarif, 2),
                'metode_bayar' => $data['metode_bayar'],
                'status_bayar' => empty($data['belum_bayar']) ? 'lunas' : 'belum',
                'user_id' => $user->id,
            ]);

            foreach ($rasio as $r) {
                // Parfum hanya dipotong untuk varian yang dipilih pelanggan.
                if ($r->bahan->kategori === Bahan::PARFUM && $r->bahan_id !== (int) $parfumId) {
                    continue;
                }

                // berat (kg) x rasio (ml/kg) = ml, lalu diubah ke satuan stok.
                $jumlah = $berat * $r->jumlah_per_kg / $r->bahan->isi_per_satuan_ml;
                if (round($jumlah, 4) <= 0) {
                    continue;
                }

                $this->stok->catat(
                    $cabang->id, $r->bahan_id, MutasiStok::KELUAR, $jumlah,
                    MutasiStok::SUMBER_TRANSAKSI, $transaksi->nomor_nota, $user->id, $tanggal,
                );
            }

            return $transaksi;
        });
    }

    /** Mutasi stok yang dihasilkan sebuah nota. */
    public function potongan(Transaksi $transaksi): Collection
    {
        return MutasiStok::with('bahan')
            ->where('sumber', MutasiStok::SUMBER_TRANSAKSI)
            ->where('referensi_sumber', $transaksi->nomor_nota)
            ->orderBy('id')
            ->get();
    }

    /**
     * Ubah data yang tidak memengaruhi stok: pelanggan dan pembayaran.
     * Berat, layanan, parfum, dan cabang sengaja tidak bisa diubah karena
     * stoknya sudah terpotong dan menjadi dasar estimasi stok opname.
     *
     * @param  array{nama_pelanggan: string, alamat?: ?string, no_telepon?: ?string, jenis_kelamin?: ?string,
     *     metode_bayar: string, status_bayar: string}  $data
     */
    public function perbaruiData(Transaksi $transaksi, array $data): Transaksi
    {
        return DB::transaction(function () use ($transaksi, $data) {
            $transaksi->update([
                'pelanggan_id' => $this->pelanggan($data)->id,
                'metode_bayar' => $data['metode_bayar'],
                'status_bayar' => $data['status_bayar'],
            ]);

            return $transaksi;
        });
    }

    /**
     * Pelanggan lama dipakai ulang bila nama dan nomor teleponnya sama
     * (nomor dibandingkan setelah dinormalkan). Pelanggan lama yang belum
     * punya nomor dilengkapi nomornya, bukan dibuat ulang.
     */
    private function pelanggan(array $data): Pelanggan
    {
        $nama = trim((string) ($data['nama_pelanggan'] ?? ''));
        if ($nama === '') {
            throw ValidationException::withMessages(['nama_pelanggan' => 'Nama pelanggan wajib diisi.']);
        }

        $telepon = trim((string) ($data['no_telepon'] ?? '')) ?: null;
        $teleponNormal = telepon_normal($telepon);
        $alamat = trim((string) ($data['alamat'] ?? '')) ?: null;
        $jenisKelamin = $data['jenis_kelamin'] ?? null;

        $pelanggan = Pelanggan::where('nama', $nama)
            ->when($teleponNormal, fn ($q) => $q->where('telepon_normal', $teleponNormal))
            ->first();

        if (! $pelanggan && $teleponNormal) {
            $pelanggan = Pelanggan::where('nama', $nama)->whereNull('telepon_normal')->first();
        }

        if (! $pelanggan) {
            return Pelanggan::create([
                'nama' => $nama,
                'alamat' => $alamat,
                'no_telepon' => $telepon,
                'telepon_normal' => $teleponNormal,
                'jenis_kelamin' => $jenisKelamin,
            ]);
        }

        $ubah = array_filter([
            'alamat' => $alamat && $pelanggan->alamat !== $alamat ? $alamat : null,
            'no_telepon' => $teleponNormal && ! $pelanggan->telepon_normal ? $telepon : null,
            'telepon_normal' => $teleponNormal && ! $pelanggan->telepon_normal ? $teleponNormal : null,
            'jenis_kelamin' => $jenisKelamin && $pelanggan->jenis_kelamin !== $jenisKelamin ? $jenisKelamin : null,
        ]);

        if ($ubah) {
            $pelanggan->update($ubah);
        }

        return $pelanggan;
    }

    /** Contoh: ZL-SKP-20261121-0001, berurut per cabang per hari. */
    private function nomorNota(Cabang $cabang, CarbonInterface $tanggal): string
    {
        $prefix = sprintf('ZL-%s-%s-', $cabang->kode, $tanggal->format('Ymd'));

        $terakhir = Transaksi::where('nomor_nota', 'like', $prefix.'%')
            ->lockForUpdate()
            ->max('nomor_nota');

        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }
}
