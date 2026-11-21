@extends('layouts.app')
@section('judul', 'Peringatan')
@section('keterangan', $jumlahBaru ? $jumlahBaru.' peringatan belum ditindaklanjuti.' : 'Semua peringatan sudah ditindaklanjuti.')

@section('isi')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="kelompok-tab" aria-label="Saring status">
            @foreach (['baru' => 'Belum ditindaklanjuti', 'ditindaklanjuti' => 'Sudah', 'semua' => 'Semua'] as $kunci => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $kunci, 'page' => null]) }}" class="tab" @if ($status === $kunci) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            @if ($cabang->count() > 1)
                <select name="cabang" class="isian isian-kecil w-auto" aria-label="Cabang" onchange="this.form.submit()">
                    <option value="">Semua cabang</option>
                    @foreach ($cabang as $c)
                        <option value="{{ $c->id }}" @selected(request('cabang') == $c->id)>{{ $c->nama }}</option>
                    @endforeach
                </select>
            @endif
            <select name="jenis" class="isian isian-kecil w-auto" aria-label="Jenis" onchange="this.form.submit()">
                <option value="">Semua jenis</option>
                <option value="penyimpangan" @selected(request('jenis') === 'penyimpangan')>Penyimpangan konsumsi</option>
                <option value="stok_minimum" @selected(request('jenis') === 'stok_minimum')>Stok minimum</option>
            </select>
        </form>
    </div>

    <ul class="mt-5 grid gap-4 xl:grid-cols-2">
        @forelse ($peringatan as $p)
            <li class="kartu p-5">
                <div class="flex gap-3.5">
                    @include('bagian.peringatan-ikon', ['jenis' => $p->jenis])
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <h2 class="font-bold">
                                {{ $p->jenis === 'penyimpangan' ? 'Penyimpangan konsumsi' : 'Stok minimum' }}: {{ $p->bahan->nama }}
                            </h2>
                            @if ($p->jenis === 'penyimpangan')
                                <span class="lencana lencana-bahaya tabular-nums">{{ $p->nilai_penyimpangan > 0 ? '+' : '−' }}{{ angka(abs($p->nilai_penyimpangan)) }} %</span>
                            @endif
                        </div>
                        <p class="mt-0.5 text-sm text-tinta-2">
                            <span class="mr-1 inline-block size-2 rounded-full {{ $p->cabang->kode === 'SKP' ? 'bg-skp' : 'bg-skb' }}"></span>
                            Cabang {{ $p->cabang->nama }}, {{ $p->tanggal->translatedFormat('l, j F Y') }}
                            @if ($p->periode_mulai)
                                (periode {{ $p->periode_mulai->translatedFormat('j M') }} sampai {{ $p->periode_selesai->translatedFormat('j M') }})
                            @endif
                        </p>
                        <p class="mt-2 text-sm">{{ $p->keterangan }}</p>

                        @if ($p->status_tindak_lanjut === 'ditindaklanjuti')
                            <div class="mt-3 rounded-xl bg-baik-muda px-3.5 py-2.5 text-sm text-baik">
                                <p class="font-semibold">Sudah ditindaklanjuti oleh {{ $p->penindak?->nama ?? 'pengguna' }}, {{ $p->ditindaklanjuti_pada?->translatedFormat('j F Y, H.i') }}</p>
                                @if ($p->catatan_tindak_lanjut) <p class="mt-0.5">{{ $p->catatan_tindak_lanjut }}</p> @endif
                            </div>
                        @else
                            <details class="mt-3">
                                <summary class="tombol-sekunder tombol-kecil inline-flex list-none [&::-webkit-details-marker]:hidden">Tandai sudah ditindaklanjuti</summary>
                                <form method="POST" action="{{ route('peringatan.tindak-lanjut', $p) }}" class="mt-3 space-y-3">
                                    @csrf @method('PATCH')
                                    <div>
                                        <label for="catatan-{{ $p->id }}" class="label">Apa yang sudah dilakukan?</label>
                                        <textarea id="catatan-{{ $p->id }}" name="catatan" rows="2" maxlength="500" class="isian" placeholder="Contoh: takaran dicek ulang bersama admin"></textarea>
                                    </div>
                                    <button class="tombol tombol-kecil">Simpan tindak lanjut</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </div>
            </li>
        @empty
            <li class="kartu px-5 py-12 text-center text-tinta-2 xl:col-span-2">
                {{ $status === 'baru' ? 'Tidak ada peringatan yang menunggu. Peringatan baru muncul setelah stok opname atau saat stok menyentuh batas minimum.' : 'Tidak ada peringatan untuk saringan ini.' }}
            </li>
        @endforelse
    </ul>

    <div class="mt-5">{{ $peringatan->links('bagian.halaman') }}</div>
@endsection
