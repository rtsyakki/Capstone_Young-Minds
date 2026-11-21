@extends('layouts.app')
@section('judul', 'Pengaturan')
@section('keterangan', 'Hanya pemilik yang bisa membuka halaman ini. Admin dan koordinator tidak bisa mengubah rasio maupun ambang.')

@section('isi')
    <div class="grid items-start gap-5 xl:grid-cols-3">
        <section class="kartu" aria-labelledby="judul-ambang">
            <div class="kartu-kepala"><h2 id="judul-ambang" class="judul-bagian">Ambang penyimpangan</h2></div>
            <div class="p-5">
                <p class="text-sm text-tinta-2">Peringatan terbit bila pemakaian hasil stok opname berbeda dari estimasi lebih dari angka ini.</p>
                <form method="POST" action="{{ route('pengaturan.ambang') }}" class="mt-4 flex flex-wrap items-end gap-3">
                    @csrf @method('PUT')
                    <div>
                        <label for="ambang" class="label">Ambang</label>
                        <div class="relative w-32">
                            <input id="ambang" name="ambang" value="{{ old('ambang', angka_isian($ambang)) }}" inputmode="decimal" class="isian pr-10 font-bold tabular-nums">
                            <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm font-semibold text-tinta-2">%</span>
                        </div>
                    </div>
                    <button class="tombol">Simpan ambang</button>
                </form>
            </div>
        </section>

        <section class="kartu min-w-0 xl:col-span-2" aria-labelledby="judul-rasio">
            <div class="kartu-kepala">
                <h2 id="judul-rasio" class="judul-bagian">Rasio penggunaan bahan</h2>
                <span class="text-sm text-tinta-2">Mililiter bahan per satu satuan layanan</span>
            </div>
            <form method="POST" action="{{ route('pengaturan.rasio') }}">
                @csrf @method('PUT')
                <div class="overflow-x-auto">
                    <table class="tabel min-w-[28rem]">
                        <thead>
                            <tr>
                                <th>Bahan</th>
                                @foreach ($layanan as $l)
                                    <th>{{ $l->nama }}<span class="block font-normal">ml per {{ $l->satuan }}</span></th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bahan as $b)
                                <tr>
                                    <td class="font-semibold whitespace-nowrap">{{ $b->nama }}</td>
                                    @foreach ($layanan as $l)
                                        @php $r = $rasio->get($b->id.'-'.$l->id); @endphp
                                        <td>
                                            <input name="rasio[{{ $b->id }}][{{ $l->id }}]" value="{{ old("rasio.{$b->id}.{$l->id}", $r ? angka_isian($r->jumlah_per_kg) : '') }}"
                                                inputmode="decimal" class="isian isian-kecil w-24 text-right tabular-nums" placeholder="–" aria-label="Rasio {{ $b->nama }} untuk {{ $l->nama }}">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-garis-2 p-5">
                    <p class="text-sm text-tinta-2">Kosongkan bila layanan tidak memakai bahan itu.</p>
                    <button class="tombol">Simpan rasio</button>
                </div>
            </form>
        </section>
    </div>

    <section class="kartu mt-5" aria-labelledby="judul-bahan">
        <div class="kartu-kepala">
            <h2 id="judul-bahan" class="judul-bagian">Bahan</h2>
            <span class="text-sm text-tinta-2">Batas minimum memicu peringatan stok. Isi per satuan mengubah mililiter menjadi satuan stok.</span>
        </div>
        <div class="grid gap-x-8 px-5 md:grid-cols-2 2xl:grid-cols-3">
            @foreach ($bahan as $b)
                <form method="POST" action="{{ route('pengaturan.bahan', $b) }}" class="border-b border-garis-2 py-4">
                    @csrf @method('PUT')
                    <p class="font-semibold">{{ $b->nama }} <span class="lencana lencana-netral ml-1">per {{ $b->satuan }}</span></p>
                    <div class="mt-3 flex items-end gap-3">
                        <div class="min-w-0 flex-1">
                            <label for="batas-{{ $b->id }}" class="label">Batas minimum</label>
                            <input id="batas-{{ $b->id }}" name="batas_minimum" value="{{ angka_isian($b->batas_minimum) }}" inputmode="decimal" class="isian isian-kecil text-right tabular-nums">
                        </div>
                        <div class="min-w-0 flex-1">
                            <label for="isi-{{ $b->id }}" class="label">Isi 1 {{ $b->satuan }} (ml)</label>
                            <input id="isi-{{ $b->id }}" name="isi_per_satuan_ml" value="{{ angka_isian($b->isi_per_satuan_ml) }}" inputmode="numeric" class="isian isian-kecil text-right tabular-nums">
                        </div>
                        <button class="tombol-sekunder tombol-kecil">Simpan</button>
                    </div>
                </form>
            @endforeach
        </div>
    </section>

    <section class="kartu mt-5" aria-labelledby="judul-pengguna">
        <div class="kartu-kepala">
            <h2 id="judul-pengguna" class="judul-bagian">Pengguna dan peran</h2>
            <span class="text-sm text-tinta-2">Pengguna tidak dihapus supaya nama pencatat di riwayat tetap ada.</span>
        </div>

        <ul class="divide-y divide-garis-2">
            @foreach ($pengguna as $u)
                @php
                    $inisialU = collect(explode(' ', preg_replace('/^(Hj?\.|Dr\.|Ir\.)\s*/i', '', $u->nama)))
                        ->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->join('');
                @endphp
                <li class="px-5 py-3.5">
                    <details class="group">
                        <summary class="flex cursor-pointer list-none flex-wrap items-center gap-x-4 gap-y-2 [&::-webkit-details-marker]:hidden">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-nila-muda text-sm font-bold text-nila" aria-hidden="true">{{ $inisialU }}</span>
                            <span class="min-w-0 flex-1 basis-40">
                                <span class="block font-semibold {{ $u->aktif ? '' : 'text-tinta-3 line-through' }}">{{ $u->nama }}</span>
                                <span class="block truncate text-sm text-tinta-2">{{ $u->email }}</span>
                            </span>
                            <span class="lencana lencana-nila">{{ $u->labelPeran() }}</span>
                            <span class="w-28 whitespace-nowrap text-sm text-tinta-2">{{ $u->cabang?->nama ?? 'Semua cabang' }}</span>
                            @if ($u->aktif)
                                <span class="lencana lencana-baik">Aktif</span>
                            @else
                                <span class="lencana lencana-awas">Nonaktif</span>
                            @endif
                            <span class="tautan group-open:hidden">Ubah</span>
                            <span class="tautan hidden group-open:inline">Tutup</span>
                        </summary>

                        <div class="mt-4 rounded-xl bg-latar/70 p-4">
                            <form method="POST" action="{{ route('pengguna.ubah', $u) }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[repeat(5,minmax(0,1fr))_auto]">
                                @csrf @method('PUT')
                                @include('pengaturan.isian-pengguna', ['u' => $u, 'awalan' => 'u'.$u->id])
                                <div class="flex items-end"><button class="tombol tombol-kecil w-full">Simpan</button></div>
                            </form>
                            <form method="POST" action="{{ route('pengguna.aktif', $u) }}" class="mt-3">
                                @csrf @method('PATCH')
                                <button class="cursor-pointer text-sm font-semibold underline-offset-2 hover:underline {{ $u->aktif ? 'text-bahaya' : 'text-langit-tua' }}">
                                    {{ $u->aktif ? 'Nonaktifkan akun ini' : 'Aktifkan kembali akun ini' }}
                                </button>
                            </form>
                        </div>
                    </details>
                </li>
            @endforeach
        </ul>

        <div class="rounded-b-2xl border-t border-garis bg-latar/60 p-5">
            <h3 class="text-sm font-bold">Tambah pengguna</h3>
            <form method="POST" action="{{ route('pengguna.simpan') }}" class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-[repeat(5,minmax(0,1fr))_auto]">
                @csrf
                @include('pengaturan.isian-pengguna', ['u' => null, 'awalan' => 'baru'])
                <div class="flex items-end"><button class="tombol tombol-kecil w-full">Tambah pengguna</button></div>
            </form>
        </div>
    </section>
@endsection
