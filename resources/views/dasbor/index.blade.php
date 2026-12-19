@extends('layouts.app')
@section('judul', 'Dasbor')
@section('keterangan', 'Omzet, konsumsi bahan, dan peringatan dari data yang dicatat cabang.')

@php
    $total = [
        'omzet' => $ringkas->sum(fn ($r) => $r['hari_ini']['omzet']),
        'kg' => $ringkas->sum(fn ($r) => $r['hari_ini']['kg']),
        'jumlah' => $ringkas->sum(fn ($r) => $r['hari_ini']['jumlah']),
    ];

    // [teks, kelas lencana] dibanding kemarin.
    $banding = function (float $kini, float $lalu) {
        if ($lalu <= 0) {
            return null;
        }
        $persen = round(($kini - $lalu) / $lalu * 100);
        if ($persen == 0) {
            return ['Sama dengan kemarin', 'lencana-netral'];
        }

        return [($persen > 0 ? 'Naik ' : 'Turun ').angka(abs($persen), 0).' % dari kemarin', $persen > 0 ? 'lencana-baik' : 'lencana-awas'];
    };

    $banyakCabang = $ringkas->count() > 1;
    $kolom = ($banyakCabang ? $ringkas->count() : 0) + ($peringatan !== null ? 1 : 0);
    $kisi = [1 => '', 2 => 'lg:grid-cols-2', 3 => 'md:grid-cols-2 xl:grid-cols-3'][$kolom] ?? '';
@endphp

@section('isi')
    {{-- Ringkasan hari ini --}}
    <section class="kartu overflow-hidden" aria-labelledby="judul-ringkas">
        <div class="relative h-24 overflow-hidden bg-nila sm:h-28">
            @include('bagian.ombak')
        </div>
        <div class="flex flex-col gap-5 px-5 pb-5 lg:flex-row lg:items-end lg:justify-between lg:px-7 lg:pb-6">
            <div class="flex items-end gap-4">
                <span class="relative z-10 -mt-9 flex size-[4.5rem] shrink-0 items-center justify-center rounded-2xl border border-garis bg-kertas p-2 shadow-sm sm:-mt-10">
                    <img src="{{ asset('images/logo-mark.png') }}" alt="" class="h-full w-auto">
                </span>
                <div class="min-w-0 pb-0.5">
                    <h2 id="judul-ringkas" class="text-lg font-bold sm:text-xl">Hari ini{{ $banyakCabang ? ', semua cabang' : ', '.$ringkas->first()['cabang']->nama }}</h2>
                    <p class="text-sm text-tinta-2">{{ now()->translatedFormat('l, j F Y') }}</p>
                </div>
            </div>
            <dl class="grid shrink-0 grid-cols-[auto_auto_auto] divide-x divide-garis rounded-xl border border-garis lg:border-0">
                <div class="px-3 py-3 sm:px-5 lg:py-0 xl:px-7">
                    <dt class="text-xs text-tinta-2 sm:text-sm">Omzet</dt>
                    <dd class="mt-0.5 text-[0.95rem] font-bold whitespace-nowrap tabular-nums tracking-tight sm:text-xl xl:text-2xl">{{ rupiah($total['omzet']) }}</dd>
                </div>
                <div class="px-3 py-3 sm:px-5 lg:py-0 xl:px-7">
                    <dt class="text-xs text-tinta-2 sm:text-sm">Kiloan</dt>
                    <dd class="mt-0.5 text-[0.95rem] font-bold whitespace-nowrap tabular-nums tracking-tight sm:text-xl xl:text-2xl">{{ angka($total['kg']) }} kg</dd>
                </div>
                <div class="px-3 py-3 sm:px-5 lg:py-0 xl:px-7">
                    <dt class="text-xs text-tinta-2 sm:text-sm">Transaksi</dt>
                    <dd class="mt-0.5 text-[0.95rem] font-bold whitespace-nowrap tabular-nums tracking-tight sm:text-xl xl:text-2xl">{{ angka($total['jumlah'], 0) }} nota</dd>
                </div>
            </dl>
        </div>
    </section>

    {{-- Per cabang + peringatan aktif --}}
    @if ($kolom > 0)
        <div class="mt-5 grid gap-5 {{ $kisi }}">
            @if ($banyakCabang)
                @foreach ($ringkas as $r)
                    @php $b = $banding($r['hari_ini']['omzet'], $r['kemarin']['omzet']); @endphp
                    <article class="kartu flex flex-col">
                        <div class="kartu-kepala">
                            <h2 class="judul-bagian flex items-center gap-2.5">
                                <span class="size-3 rounded-full {{ $r['cabang']->kode === 'SKP' ? 'bg-skp' : 'bg-skb' }}"></span>
                                {{ $r['cabang']->nama }}
                            </h2>
                            <span class="text-sm text-tinta-2">Hari ini</span>
                        </div>
                        <div class="flex flex-1 flex-col p-5">
                            <p class="text-sm text-tinta-2">Omzet</p>
                            <p class="mt-1 text-3xl font-bold tabular-nums tracking-tight">{{ rupiah($r['hari_ini']['omzet']) }}</p>
                            @if ($b) <p class="mt-2"><span class="lencana {{ $b[1] }}">{{ $b[0] }}</span></p> @endif
                            <dl class="mt-5 grid grid-cols-2 gap-4 border-t border-garis-2 pt-4">
                                <div>
                                    <dt class="text-sm text-tinta-2">Kiloan</dt>
                                    <dd class="text-xl font-bold tabular-nums">{{ angka($r['hari_ini']['kg']) }} kg</dd>
                                    <dd class="text-xs text-tinta-3">Kemarin {{ angka($r['kemarin']['kg'], 0) }} kg</dd>
                                </div>
                                <div>
                                    <dt class="text-sm text-tinta-2">Transaksi</dt>
                                    <dd class="text-xl font-bold tabular-nums">{{ angka($r['hari_ini']['jumlah'], 0) }} nota</dd>
                                    <dd class="text-xs text-tinta-3">Kemarin {{ angka($r['kemarin']['jumlah'], 0) }} nota</dd>
                                </div>
                            </dl>
                        </div>
                    </article>
                @endforeach
            @endif

            @if ($peringatan !== null)
                <section class="kartu flex flex-col {{ $kolom === 3 ? 'md:col-span-2 xl:col-span-1' : '' }}" aria-labelledby="judul-peringatan">
                    <div class="kartu-kepala">
                        <h2 id="judul-peringatan" class="judul-bagian">
                            Peringatan aktif
                            @if ($peringatan['jumlah']) <span class="lencana lencana-bahaya ml-1 align-middle">{{ $peringatan['jumlah'] }}</span> @endif
                        </h2>
                        <a href="{{ route('peringatan') }}" class="tautan">Lihat semua</a>
                    </div>
                    @if ($peringatan['daftar']->isEmpty())
                        <p class="p-5 text-sm text-tinta-2">Tidak ada peringatan yang menunggu tindak lanjut.</p>
                    @else
                        <ul class="divide-y divide-garis-2 px-5">
                            @foreach ($peringatan['daftar']->take($kolom === 3 ? 3 : 4) as $p)
                                <li class="flex gap-3 py-3.5">
                                    @include('bagian.peringatan-ikon', ['jenis' => $p->jenis])
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold leading-snug">
                                            {{ $p->jenis === 'penyimpangan' ? 'Penyimpangan konsumsi' : 'Stok minimum' }}: {{ $p->bahan->nama }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-tinta-2">
                                            {{ $p->cabang->nama }}, {{ $p->tanggal->translatedFormat('j M Y') }}
                                            @if ($p->jenis === 'penyimpangan')
                                                <span class="lencana lencana-bahaya ml-1 tabular-nums">{{ $p->nilai_penyimpangan > 0 ? '+' : '−' }}{{ angka(abs($p->nilai_penyimpangan), 1) }} %</span>
                                            @endif
                                        </p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif
        </div>
    @endif

    {{-- Pelanggan baru: hanya pemilik --}}
    @if ($pelangganBaru !== null)
        <section class="kartu mt-5 min-w-0" aria-labelledby="judul-pelanggan-baru">
            <div class="kartu-kepala">
                <div>
                    <h2 id="judul-pelanggan-baru" class="judul-bagian">Pelanggan Baru</h2>
                    <p class="text-sm text-tinta-2">Pelanggan yang transaksi pertamanya terjadi pada periode itu, dikenali dari nomor telepon</p>
                </div>
                <form method="GET" class="flex items-end gap-2">
                    @include('bagian.saring-cabang')
                    <button class="tombol tombol-kecil">Tampilkan</button>
                </form>
            </div>
            <dl class="grid gap-3 p-5 sm:grid-cols-3 sm:gap-5">
                @foreach ($pelangganBaru['periode'] as $p)
                    <div class="rounded-xl border border-garis p-4">
                        <dt class="text-sm text-tinta-2">{{ $p['label'] }}</dt>
                        <dd class="mt-1 text-3xl font-bold tabular-nums tracking-tight">{{ angka($p['total'], 0) }} <span class="text-base font-semibold text-tinta-2">pelanggan</span></dd>
                        <dd class="mt-3 flex flex-wrap gap-1.5 border-t border-garis-2 pt-3 text-xs">
                            <span class="lencana lencana-netral">Laki-laki {{ angka($p['L'], 0) }}</span>
                            <span class="lencana lencana-netral">Perempuan {{ angka($p['P'], 0) }}</span>
                            @if ($p['tidak_diketahui'])
                                <span class="lencana lencana-netral">Tidak diketahui {{ angka($p['tidak_diketahui'], 0) }}</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
            <div class="px-5 pb-5">
                <p class="text-sm font-semibold">Tren harian, 30 hari terakhir</p>
                <div class="relative mt-2 h-56 sm:h-64">
                    <canvas id="grafik-pelanggan-baru" role="img" aria-label="Grafik batang jumlah pelanggan baru per hari selama 30 hari terakhir"></canvas>
                </div>
            </div>
        </section>
    @endif

    {{-- Grafik --}}
    <div class="mt-5 grid gap-5 xl:grid-cols-2">
        <section class="kartu min-w-0" aria-labelledby="judul-harian">
            <div class="kartu-kepala">
                <div>
                    <h2 id="judul-harian" class="judul-bagian">Transaksi harian</h2>
                    <p id="keterangan-harian" class="text-sm text-tinta-2">Kilogram cucian kiloan per hari, 30 hari terakhir</p>
                </div>
                <div class="kelompok-tab" role="group" aria-label="Ukuran">
                    <button type="button" class="tab" data-ukuran="kg" aria-pressed="true">Kilogram</button>
                    <button type="button" class="tab" data-ukuran="jumlah" aria-pressed="false">Nota</button>
                    <button type="button" class="tab" data-ukuran="omzet" aria-pressed="false">Omzet</button>
                </div>
            </div>
            <div class="p-5">
                <ul id="legenda-harian" class="flex flex-wrap gap-x-5 gap-y-1 text-sm"></ul>
                <div class="relative mt-2 h-64 sm:h-72">
                    <canvas id="grafik-harian" role="img" aria-label="Grafik garis transaksi harian per cabang selama 30 hari terakhir"></canvas>
                </div>
            </div>
        </section>

        <section class="kartu min-w-0" aria-labelledby="judul-konsumsi">
            <div class="kartu-kepala">
                <div>
                    <h2 id="judul-konsumsi" class="judul-bagian">Tren konsumsi bahan</h2>
                    <p class="text-sm text-tinta-2">Estimasi dibanding hasil stok opname per minggu, ambang {{ angka($grafik['konsumsi']['ambang']) }} %</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <select id="pilih-cabang-konsumsi" class="isian isian-kecil w-auto" aria-label="Cabang" @if (count($grafik['konsumsi']['cabang']) < 2) hidden @endif></select>
                    <select id="pilih-bahan-konsumsi" class="isian isian-kecil w-auto" aria-label="Bahan"></select>
                </div>
            </div>
            <div class="p-5">
                <ul id="legenda-konsumsi" class="flex flex-wrap gap-x-5 gap-y-1 text-sm"></ul>
                <div class="relative mt-2 h-64 sm:h-72">
                    <canvas id="grafik-konsumsi" role="img" aria-label="Grafik garis estimasi dan konsumsi aktual bahan per minggu"></canvas>
                </div>
                <p id="kosong-konsumsi" class="hidden py-6 text-center text-sm text-tinta-2">Belum ada stok opname untuk bahan ini. Grafik terisi setelah koordinator mencatat hitungan fisik.</p>

                <details class="mt-4 border-t border-garis-2 pt-3">
                    <summary class="tautan">Lihat angkanya dalam tabel</summary>
                    <div class="mt-3 overflow-x-auto rounded-xl border border-garis-2">
                        <table class="tabel min-w-[30rem]">
                            <thead><tr><th>Periode</th><th class="angka">Estimasi</th><th class="angka">Aktual</th><th class="angka">Selisih</th><th>Status</th></tr></thead>
                            <tbody id="tabel-konsumsi"></tbody>
                        </table>
                    </div>
                </details>
            </div>
        </section>
    </div>

    <script type="application/json" id="data-dasbor">@json($grafik)</script>
@endsection

@push('kepala')
    @vite('resources/js/dasbor.js')
@endpush
