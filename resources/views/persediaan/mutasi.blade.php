@extends('layouts.app')
@section('judul', 'Riwayat '.$bahan->nama)
@section('keterangan', 'Cabang '.$cabang->nama.'. Setiap baris mencatat sumber dan siapa yang mencatat.')

@section('kembali')
    <a href="{{ route('persediaan', ['cabang' => $cabang->id]) }}" class="tautan">Kembali ke persediaan</a>
@endsection

@section('aksi')
    <p class="rounded-2xl border border-garis bg-kertas px-5 py-2.5 text-sm text-tinta-2">Stok sekarang <span class="ml-1 text-2xl font-bold tabular-nums text-tinta">{{ angka($stok) }}</span> {{ $bahan->satuan }}</p>
@endsection

@php
    $labelSumber = ['saldo_awal' => 'Saldo awal', 'penerimaan' => 'Stok masuk', 'transaksi' => 'Transaksi', 'opname' => 'Stok opname'];
@endphp

@section('isi')
    <nav class="kelompok-tab" aria-label="Saring sumber">
        <a href="{{ request()->url() }}" class="tab" @if (! request('sumber')) aria-current="page" @endif>Semua</a>
        @foreach ($labelSumber as $kunci => $label)
            <a href="{{ request()->url() }}?sumber={{ $kunci }}" class="tab" @if (request('sumber') === $kunci) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="kartu mt-4 overflow-x-auto">
        <table class="tabel min-w-[40rem]">
            <thead>
                <tr><th>Waktu</th><th>Jenis</th><th class="angka">Jumlah ({{ $bahan->satuan }})</th><th>Sumber</th><th>Referensi</th><th>Pencatat</th></tr>
            </thead>
            <tbody>
                @forelse ($mutasi as $m)
                    <tr>
                        <td class="whitespace-nowrap text-tinta-2">{{ $m->tanggal->translatedFormat('j M Y, H.i') }}</td>
                        <td><span class="lencana {{ $m->jenis === 'masuk' ? 'lencana-baik' : 'lencana-netral' }}">{{ $m->jenis === 'masuk' ? 'Masuk' : 'Keluar' }}</span></td>
                        <td class="angka font-semibold">{{ $m->jenis === 'masuk' ? '+' : '−' }}{{ angka($m->jumlah, 4) }}</td>
                        <td>{{ $labelSumber[$m->sumber] ?? $m->sumber }}@if ($m->keterangan)<span class="block text-xs text-tinta-2">{{ $m->keterangan }}</span>@endif</td>
                        <td class="whitespace-nowrap tabular-nums">{{ $m->referensi_sumber }}</td>
                        <td class="whitespace-nowrap">{{ $m->user->nama }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-tinta-2">Belum ada mutasi untuk bahan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $mutasi->links('bagian.halaman') }}</div>
@endsection
