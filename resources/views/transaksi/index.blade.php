@extends('layouts.app')
@section('judul', 'Rekap transaksi')
@section('keterangan', $dari->translatedFormat('j F Y').' sampai '.$sampai->translatedFormat('j F Y'))

@section('isi')
    <form method="GET" class="kartu flex flex-wrap items-end gap-3 p-4 sm:p-5">
        <div>
            <label for="dari" class="label">Dari</label>
            <input id="dari" type="date" name="dari" value="{{ $dari->toDateString() }}" class="isian isian-kecil">
        </div>
        <div>
            <label for="sampai" class="label">Sampai</label>
            <input id="sampai" type="date" name="sampai" value="{{ $sampai->toDateString() }}" class="isian isian-kecil">
        </div>
        @include('bagian.saring-cabang')
        <div>
            <label for="status" class="label">Status bayar</label>
            <select id="status" name="status" class="isian isian-kecil min-w-32">
                <option value="">Semua</option>
                <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                <option value="belum" @selected(request('status') === 'belum')>Belum dibayar</option>
            </select>
        </div>
        <button class="tombol tombol-kecil">Tampilkan</button>
    </form>

    <dl class="mt-5 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
        <div class="kartu p-4 sm:p-5"><dt class="text-sm text-tinta-2">Omzet</dt><dd class="mt-1 text-xl font-bold tabular-nums tracking-tight sm:text-2xl">{{ rupiah($ringkas->omzet) }}</dd>
            <dd class="mt-1 text-xs text-tinta-2">Cash {{ rupiah($ringkas->cash) }}, transfer {{ rupiah($ringkas->tf) }}</dd></div>
        <div class="kartu p-4 sm:p-5"><dt class="text-sm text-tinta-2">Kiloan</dt><dd class="mt-1 text-xl font-bold tabular-nums tracking-tight sm:text-2xl">{{ angka($ringkas->kg) }} kg</dd></div>
        <div class="kartu p-4 sm:p-5"><dt class="text-sm text-tinta-2">Jumlah nota</dt><dd class="mt-1 text-xl font-bold tabular-nums tracking-tight sm:text-2xl">{{ angka($ringkas->jumlah, 0) }}</dd></div>
        <div class="kartu p-4 sm:p-5"><dt class="text-sm text-tinta-2">Belum dibayar</dt><dd class="mt-1 text-xl font-bold tabular-nums tracking-tight sm:text-2xl {{ $ringkas->belum > 0 ? 'text-awas' : '' }}">{{ rupiah($ringkas->belum) }}</dd></div>
    </dl>

    <div class="kartu mt-5 overflow-x-auto">
        <table class="tabel min-w-[48rem]">
            <thead>
                <tr>
                    <th>Nota</th><th>Cabang</th><th>Pelanggan</th><th>Layanan</th>
                    <th class="angka">Berat</th><th class="angka">Nilai</th><th>Bayar</th><th>Pencatat</th>
                    @if ($bolehUbah) <th><span class="sr-only">Aksi</span></th> @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $t)
                    <tr>
                        <td class="whitespace-nowrap">
                            <span class="font-semibold tabular-nums">{{ $t->nomor_nota }}</span>
                            <span class="block text-xs text-tinta-2">{{ $t->tanggal->translatedFormat('j M Y, H.i') }}</span>
                        </td>
                        <td>{{ $t->cabang->nama }}</td>
                        <td class="whitespace-nowrap">{{ $t->pelanggan->nama }}</td>
                        <td>{{ $t->layanan->nama }}@if ($t->parfum)<span class="block whitespace-nowrap text-xs text-tinta-2">{{ $t->parfum->nama }}</span>@endif</td>
                        <td class="angka">{{ angka($t->berat) }} {{ $t->layanan->satuan }}</td>
                        <td class="angka font-semibold">{{ rupiah($t->nilai) }}</td>
                        <td class="whitespace-nowrap">
                            {{ $t->metode_bayar === 'cash' ? 'Cash' : 'Transfer' }}
                            @if ($t->status_bayar === 'belum')
                                <span class="lencana lencana-awas ml-1">Belum</span>
                                @if ($bolehUbah)
                                    <form method="POST" action="{{ route('transaksi.lunas', $t) }}" class="mt-1">
                                        @csrf @method('PATCH')
                                        <button class="tautan text-xs">Tandai lunas</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-tinta-2">{{ $t->user->nama }}</td>
                        @if ($bolehUbah)
                            <td class="text-right"><a href="{{ route('transaksi.ubah', $t) }}" class="tautan">Ubah</a></td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $bolehUbah ? 9 : 8 }}" class="py-8 text-center text-tinta-2">Tidak ada transaksi pada rentang ini. Coba ubah tanggal atau cabang.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $transaksi->links('bagian.halaman') }}</div>
@endsection
