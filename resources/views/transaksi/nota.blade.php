@extends('layouts.app')
@section('judul', 'Transaksi tersimpan')
@section('keterangan', 'Nota '.$transaksi->nomor_nota.'. Stok bahan sudah disesuaikan.')
@section('kelas-kepala', 'mx-auto max-w-md')

@section('isi')
    <div class="mx-auto max-w-md">
        <div class="nota rounded-t-2xl px-6 pb-9 pt-6 shadow-[0_1px_0_var(--color-garis)]">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-mark.png') }}" alt="" class="h-10 w-auto">
                <p class="leading-tight"><span class="block font-extrabold text-jingga-tua">Zyngga Laundry</span><span class="text-sm text-tinta-2">Cabang {{ $transaksi->cabang->nama }}</span></p>
            </div>
            <p class="mt-4 text-xl font-bold tabular-nums tracking-tight">{{ $transaksi->nomor_nota }}</p>
            <p class="text-sm text-tinta-2">{{ $transaksi->tanggal->translatedFormat('l, j F Y, H.i') }}</p>

            <dl class="mt-5 space-y-2 border-y border-dashed border-garis py-4 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-tinta-2">Pelanggan</dt><dd class="text-right font-semibold">{{ $transaksi->pelanggan->nama }}</dd></div>
                @if ($transaksi->pelanggan->no_telepon)
                    <div class="flex justify-between gap-4"><dt class="text-tinta-2">Telepon</dt><dd class="text-right font-semibold tabular-nums">{{ $transaksi->pelanggan->no_telepon }}</dd></div>
                @endif
                <div class="flex justify-between gap-4"><dt class="text-tinta-2">Layanan</dt><dd class="text-right font-semibold">{{ $transaksi->layanan->nama }}</dd></div>
                @if ($transaksi->parfum)
                    <div class="flex justify-between gap-4"><dt class="text-tinta-2">Parfum</dt><dd class="text-right font-semibold">{{ $transaksi->parfum->nama }}</dd></div>
                @endif
                <div class="flex justify-between gap-4"><dt class="text-tinta-2">{{ $transaksi->layanan->satuan === 'kg' ? 'Berat' : 'Jumlah' }}</dt><dd class="text-right font-semibold tabular-nums">{{ angka($transaksi->berat) }} {{ $transaksi->layanan->satuan }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-tinta-2">Bayar</dt>
                    <dd class="text-right font-semibold">{{ $transaksi->metode_bayar === 'cash' ? 'Cash' : 'Transfer' }}
                        @if ($transaksi->status_bayar === 'belum') <span class="lencana lencana-awas ml-1">Belum dibayar</span> @endif
                    </dd>
                </div>
            </dl>

            <div class="mt-4 flex items-baseline justify-between">
                <span class="text-sm text-tinta-2">Total</span>
                <span class="text-3xl font-bold tabular-nums tracking-tight">{{ rupiah($transaksi->nilai) }}</span>
            </div>

            <div class="mt-6">
                <h2 class="text-sm font-bold">Stok yang terpotong</h2>
                @if ($potongan->isEmpty())
                    <p class="mt-1 text-sm text-tinta-2">Layanan ini tidak memakai sabun atau parfum, jadi stok tidak berubah.</p>
                @else
                    <ul class="mt-2 space-y-2">
                        @foreach ($potongan as $m)
                            @php $stok = (float) ($sisa[$m->bahan_id] ?? 0); @endphp
                            <li class="flex items-center justify-between gap-3 rounded-xl bg-latar px-3.5 py-2.5 text-sm">
                                <span class="font-semibold">{{ $m->bahan->nama }}</span>
                                <span class="text-right tabular-nums">
                                    <span class="font-bold">−{{ angka($m->jumlah, 4) }} {{ $m->bahan->satuan }}</span>
                                    <span class="block text-xs {{ $stok <= $m->bahan->batas_minimum ? 'font-semibold text-bahaya' : 'text-tinta-2' }}">sisa {{ angka($stok) }} {{ $m->bahan->satuan }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <p class="mt-5 text-xs text-tinta-3">Dicatat oleh {{ $transaksi->user->nama }}</p>
        </div>

        <div class="mt-6 grid gap-2 sm:grid-cols-2">
            <a href="{{ route('transaksi.buat') }}" class="tombol">Transaksi baru</a>
            <a href="{{ route('transaksi.ubah', $transaksi) }}" class="tombol-sekunder">Ubah data transaksi</a>
            <a href="{{ route('persediaan', ['cabang' => $transaksi->cabang_id]) }}" class="tombol-sekunder sm:col-span-2">Lihat persediaan</a>
        </div>
    </div>
@endsection
