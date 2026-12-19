@extends('layouts.app')
@section('judul', 'Ubah transaksi')
@section('keterangan', 'Nota '.$transaksi->nomor_nota.'. Hanya data pelanggan dan pembayaran yang bisa diubah.')
@section('kembali')
    <a href="{{ route('transaksi.nota', $transaksi) }}" class="tautan text-sm">Kembali ke nota</a>
@endsection

@section('isi')
    @php $pelanggan = $transaksi->pelanggan; @endphp
    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_22rem] xl:grid-cols-[minmax(0,1fr)_26rem]">
        <form method="POST" action="{{ route('transaksi.perbarui', $transaksi) }}" class="kartu" novalidate>
            @csrf
            @method('PUT')

            <div class="space-y-5 p-5 sm:p-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="nama_pelanggan" class="label">Nama pelanggan</label>
                        <input id="nama_pelanggan" name="nama_pelanggan" value="{{ old('nama_pelanggan', $pelanggan->nama) }}" required maxlength="100" autocomplete="off" class="isian">
                        @error('nama_pelanggan') <p class="galat">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="alamat" class="label">Alamat</label>
                        <input id="alamat" name="alamat" value="{{ old('alamat', $pelanggan->alamat) }}" class="isian" placeholder="Boleh dikosongkan">
                    </div>
                    <div>
                        <label for="no_telepon" class="label">Nomor telepon</label>
                        <input id="no_telepon" name="no_telepon" value="{{ old('no_telepon', $pelanggan->no_telepon) }}" required maxlength="20" class="isian" inputmode="tel" autocomplete="off" placeholder="08xx">
                        @error('no_telepon') <p class="galat">{{ $message }}</p> @enderror
                    </div>
                </div>

                @include('bagian.jenis-kelamin', ['terpilih' => old('jenis_kelamin', $pelanggan->jenis_kelamin)])

                <div class="grid gap-4 sm:grid-cols-2">
                    <fieldset>
                        <legend class="label">Metode bayar</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="pilihan"><input type="radio" name="metode_bayar" value="cash" @checked(old('metode_bayar', $transaksi->metode_bayar) === 'cash')> Cash</label>
                            <label class="pilihan"><input type="radio" name="metode_bayar" value="tf" @checked(old('metode_bayar', $transaksi->metode_bayar) === 'tf')> Transfer</label>
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend class="label">Status bayar</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="pilihan"><input type="radio" name="status_bayar" value="lunas" @checked(old('status_bayar', $transaksi->status_bayar) === 'lunas')> Lunas</label>
                            <label class="pilihan"><input type="radio" name="status_bayar" value="belum" @checked(old('status_bayar', $transaksi->status_bayar) === 'belum')> Belum</label>
                        </div>
                    </fieldset>
                </div>
            </div>

            <div class="flex flex-col gap-3 rounded-b-2xl border-t border-garis bg-latar/60 p-5 sm:flex-row sm:items-center sm:justify-end sm:px-6">
                <a href="{{ route('transaksi.nota', $transaksi) }}" class="tombol-sekunder w-full sm:w-auto">Batal</a>
                <button class="tombol w-full sm:w-auto sm:min-w-56">Simpan perubahan</button>
            </div>
        </form>

        <section class="kartu" aria-labelledby="judul-terkunci">
            <div class="kartu-kepala">
                <h2 id="judul-terkunci" class="judul-bagian">Tidak bisa diubah</h2>
            </div>
            <dl class="space-y-2 p-5 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-tinta-2">Cabang</dt><dd class="text-right font-semibold">{{ $transaksi->cabang->nama }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-tinta-2">Tanggal</dt><dd class="text-right font-semibold">{{ $transaksi->tanggal->translatedFormat('j M Y, H.i') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-tinta-2">Layanan</dt><dd class="text-right font-semibold">{{ $transaksi->layanan->nama }}</dd></div>
                @if ($transaksi->parfum)
                    <div class="flex justify-between gap-4"><dt class="text-tinta-2">Parfum</dt><dd class="text-right font-semibold">{{ $transaksi->parfum->nama }}</dd></div>
                @endif
                <div class="flex justify-between gap-4"><dt class="text-tinta-2">{{ $transaksi->layanan->satuan === 'kg' ? 'Berat' : 'Jumlah' }}</dt><dd class="text-right font-semibold tabular-nums">{{ angka($transaksi->berat) }} {{ $transaksi->layanan->satuan }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-tinta-2">Total</dt><dd class="text-right font-semibold tabular-nums">{{ rupiah($transaksi->nilai) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-tinta-2">Dicatat oleh</dt><dd class="text-right font-semibold">{{ $transaksi->user->nama }}</dd></div>
            </dl>
            <p class="border-t border-garis-2 px-5 py-4 text-xs text-tinta-2">Berat, layanan, parfum, dan cabang sudah memotong stok bahan, jadi dikunci. Bila salah, hubungi pemilik.</p>
        </section>
    </div>
@endsection
