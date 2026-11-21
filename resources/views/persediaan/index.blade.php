@extends('layouts.app')
@section('judul', 'Persediaan')
@section('keterangan', $dari->translatedFormat('j F Y').' sampai '.$sampai->translatedFormat('j F Y'))

@section('aksi')
    <a href="{{ route('persediaan.masuk', ['cabang' => request('cabang')]) }}" class="tombol flex-1 px-4 sm:flex-none sm:px-6">Tambah stok masuk</a>
    <a href="{{ route('persediaan.opname', ['cabang' => request('cabang')]) }}" class="tombol-sekunder flex-1 px-4 sm:flex-none sm:px-6">Stok opname</a>
@endsection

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
        @include('bagian.saring-cabang', ['cabang' => $semuaCabang])
        <button class="tombol tombol-kecil">Tampilkan</button>
    </form>

    @foreach ($tabel as $blok)
        <section class="mt-5">
            {{-- Komputer: tabel --}}
            <div class="kartu hidden md:block">
                <div class="kartu-kepala">
                    <h2 class="judul-bagian flex items-center gap-2.5">
                        <span class="size-3 rounded-full {{ $blok['cabang']->kode === 'SKP' ? 'bg-skp' : 'bg-skb' }}"></span>
                        {{ $blok['cabang']->nama }}
                    </h2>
                    <span class="text-sm text-tinta-2">Dihitung dari catatan mutasi. Kolom terpakai terisi dari transaksi, tidak bisa diketik.</span>
                </div>
                <div class="overflow-x-auto">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>Bahan</th>
                            <th class="angka">Stok awal</th>
                            <th class="angka">Masuk</th>
                            <th class="angka">Terpakai</th>
                            <th class="angka">Selisih opname</th>
                            <th class="angka">Stok akhir</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($blok['baris'] as $b)
                            @php $rendah = $b['stok_akhir'] <= $b['bahan']->batas_minimum; @endphp
                            <tr>
                                <td>
                                    <span class="font-semibold">{{ $b['bahan']->nama }}</span>
                                    <span class="block text-xs text-tinta-2">per {{ $b['bahan']->satuan }}, batas minimum {{ angka($b['bahan']->batas_minimum) }}</span>
                                </td>
                                <td class="angka">{{ angka($b['stok_awal']) }}</td>
                                <td class="angka">{{ $b['masuk'] > 0 ? '+'.angka($b['masuk']) : '0' }}</td>
                                <td class="angka">{{ $b['terpakai'] > 0 ? '−'.angka($b['terpakai']) : '0' }}</td>
                                <td class="angka">{{ $b['selisih_opname'] == 0 ? '0' : ($b['selisih_opname'] > 0 ? '−' : '+').angka(abs($b['selisih_opname'])) }}</td>
                                <td class="angka">
                                    <span class="text-base font-bold {{ $b['stok_akhir'] < 0 ? 'text-bahaya' : '' }}">{{ angka($b['stok_akhir']) }}</span>
                                    @if ($rendah) <span class="lencana lencana-bahaya ml-1">Di bawah batas</span> @endif
                                </td>
                                <td class="text-right"><a href="{{ route('persediaan.mutasi', [$blok['cabang'], $b['bahan']]) }}" class="tautan">Riwayat</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>

            {{-- Telepon: satu kartu per bahan --}}
            <h2 class="flex items-center gap-2 text-lg font-bold md:hidden">
                <span class="size-3 rounded-full {{ $blok['cabang']->kode === 'SKP' ? 'bg-skp' : 'bg-skb' }}"></span>
                {{ $blok['cabang']->nama }}
            </h2>
            <ul class="mt-3 grid gap-3 sm:grid-cols-2 md:hidden">
                @foreach ($blok['baris'] as $b)
                    @php $rendah = $b['stok_akhir'] <= $b['bahan']->batas_minimum; @endphp
                    <li class="kartu p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-bold">{{ $b['bahan']->nama }}</p>
                                <p class="text-xs text-tinta-2">per {{ $b['bahan']->satuan }}, batas minimum {{ angka($b['bahan']->batas_minimum) }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-2xl font-bold tabular-nums leading-none {{ $b['stok_akhir'] < 0 ? 'text-bahaya' : '' }}">{{ angka($b['stok_akhir']) }}</p>
                                <p class="mt-1 text-xs text-tinta-2">stok akhir</p>
                            </div>
                        </div>
                        @if ($rendah) <p class="lencana lencana-bahaya mt-2">Di bawah batas minimum</p> @endif
                        <dl class="mt-3 grid grid-cols-4 gap-2 border-t border-garis-2 pt-3 text-center text-xs">
                            <div><dt class="text-tinta-2">Awal</dt><dd class="mt-0.5 text-sm font-semibold tabular-nums">{{ angka($b['stok_awal']) }}</dd></div>
                            <div><dt class="text-tinta-2">Masuk</dt><dd class="mt-0.5 text-sm font-semibold tabular-nums">{{ angka($b['masuk']) }}</dd></div>
                            <div><dt class="text-tinta-2">Terpakai</dt><dd class="mt-0.5 text-sm font-semibold tabular-nums">{{ angka($b['terpakai']) }}</dd></div>
                            <div><dt class="text-tinta-2">Opname</dt><dd class="mt-0.5 text-sm font-semibold tabular-nums">{{ $b['selisih_opname'] == 0 ? '0' : ($b['selisih_opname'] > 0 ? '−' : '+').angka(abs($b['selisih_opname'])) }}</dd></div>
                        </dl>
                        <a href="{{ route('persediaan.mutasi', [$blok['cabang'], $b['bahan']]) }}" class="tautan mt-3 inline-block">Lihat riwayat mutasi</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
@endsection
