@php
    use App\Models\Peringatan;
    use App\Models\User;

    $user = auth()->user();
    $ikon = [
        'dasbor' => 'M3 12l9-8 9 8M5 10v10h5v-6h4v6h5V10',
        'baru' => 'M12 5v14M5 12h14',
        'rekap' => 'M6 3h12v18l-3-2-3 2-3-2-3 2V3zM9 8h6M9 12h6',
        'stok' => 'M8 3h8v3l2 3v12H6V9l2-3V3zM6 13h12',
        'peringatan' => 'M12 3l10 18H2L12 3zM12 10v5M12 18h.01',
        'pengaturan' => 'M4 7h10M18 7h2M4 17h2M10 17h10M14 4v6M6 14v6',
    ];

    // [kunci, label, label pendek, url, pola rute, peran, kelompok]
    $menu = collect([
        ['dasbor', 'Dasbor', 'Dasbor', route('dasbor'), 'dasbor', [User::PEMILIK, User::KOORDINATOR, User::KEUANGAN], 'Ringkasan'],
        ['baru', 'Input transaksi', 'Input', route('transaksi.buat'), 'transaksi.buat|transaksi.nota|transaksi.ubah', [User::PEMILIK, User::KOORDINATOR], 'Transaksi'],
        ['rekap', 'Rekap transaksi', 'Rekap', route('transaksi.index'), 'transaksi.index', [User::PEMILIK, User::KOORDINATOR, User::KEUANGAN], 'Transaksi'],
        ['stok', 'Persediaan', 'Stok', route('persediaan'), 'persediaan*', [User::PEMILIK, User::KOORDINATOR], 'Bahan'],
        ['peringatan', 'Peringatan', 'Peringatan', route('peringatan'), 'peringatan*', [User::PEMILIK, User::KOORDINATOR], 'Bahan'],
        ['pengaturan', 'Pengaturan', 'Pengaturan', route('pengaturan'), 'pengaturan*', [User::PEMILIK], 'Sistem'],
    ])->filter(fn ($m) => $user->punyaPeran(...$m[5]))->values();

    $aktif = fn ($pola) => request()->routeIs(...explode('|', $pola));

    $peringatanBaru = $user->punyaPeran(User::PEMILIK, User::KOORDINATOR)
        ? Peringatan::whereIn('cabang_id', $user->cabangIds())->where('status_tindak_lanjut', Peringatan::BARU)->count()
        : 0;

    $bawah = $menu->count() > 5 ? $menu->take(4) : $menu;
    $sisa = $menu->count() > 5 ? $menu->slice(4) : collect();
    $inisial = collect(explode(' ', preg_replace('/^(Hj?\.|Dr\.|Ir\.)\s*/i', '', $user->nama)))
        ->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->join('');
    $lingkup = $user->cabang?->nama ? 'Cabang '.$user->cabang->nama : 'Sukapura dan Sukabirus';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#293991">
    <title>@yield('judul', 'Zyngga Laundry') | Zyngga Laundry</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('kepala')
</head>
<body class="min-h-dvh">
    <a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-kertas focus:px-3 focus:py-2">Langsung ke isi</a>

    {{-- Bilah samping: komputer --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-garis bg-kertas lg:flex">
        <a href="{{ $user->beranda() }}" class="flex items-center gap-3 px-5 pb-5 pt-6">
            <img src="{{ asset('images/logo-mark.png') }}" alt="" width="44" height="46" class="h-11 w-auto">
            <span class="leading-tight">
                <span class="block text-xl font-extrabold tracking-tight text-jingga-tua">Zyngga</span>
                <span class="block text-xs font-medium text-tinta-2">Laundry Services</span>
            </span>
        </a>

        <nav class="flex-1 overflow-y-auto px-3 pb-4" aria-label="Menu utama">
            @foreach ($menu->groupBy(fn ($m) => $m[6]) as $kelompok => $butir)
                <p class="px-3 pb-1.5 pt-4 text-xs font-semibold text-tinta-3">{{ $kelompok }}</p>
                @foreach ($butir as [$kunci, $label, $pendek, $url, $pola])
                    <a href="{{ $url }}" @if ($aktif($pola)) aria-current="page" @endif
                        class="relative mb-0.5 flex h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold transition-colors {{ $aktif($pola) ? 'bg-nila-muda text-nila' : 'text-tinta-2 hover:bg-latar hover:text-tinta' }}">
                        @if ($aktif($pola))
                            <span class="absolute inset-y-2.5 -left-3 w-1 rounded-r-full bg-jingga"></span>
                        @endif
                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ikon[$kunci] }}"/></svg>
                        <span class="flex-1">{{ $label }}</span>
                        @if ($kunci === 'peringatan' && $peringatanBaru)
                            <span class="rounded-full bg-jingga px-2 py-0.5 text-xs font-bold text-tinta">{{ $peringatanBaru }}</span>
                        @endif
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="border-t border-garis p-4">
            <div class="flex items-center gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-nila-muda text-sm font-bold text-nila" aria-hidden="true">{{ $inisial }}</span>
                <div class="min-w-0 leading-tight">
                    <p class="truncate text-sm font-semibold">{{ $user->nama }}</p>
                    <p class="truncate text-xs text-tinta-2">{{ $user->labelPeran() }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button class="tombol-sekunder tombol-kecil w-full">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="lg:pl-64">
        {{-- Bilah atas --}}
        <header class="sticky top-0 z-20 border-b border-garis bg-kertas/95 backdrop-blur">
            <div class="mx-auto flex h-16 w-full max-w-[1360px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-10">
                <a href="{{ $user->beranda() }}" class="flex items-center gap-2.5 lg:hidden">
                    <img src="{{ asset('images/logo-mark.png') }}" alt="" width="36" height="37" class="h-9 w-auto">
                    <span class="text-lg font-extrabold tracking-tight text-jingga-tua">Zyngga</span>
                </a>
                <p class="hidden text-sm text-tinta-2 lg:block">
                    {{ now()->translatedFormat('l, j F Y') }}
                    <span class="lencana lencana-nila ml-2">{{ $lingkup }}</span>
                </p>
                <div class="flex items-center gap-3">
                    <div class="hidden text-right leading-tight sm:block lg:hidden">
                        <p class="text-sm font-semibold">{{ $user->nama }}</p>
                        <p class="text-xs text-tinta-2">{{ $user->labelPeran() }}</p>
                    </div>
                    <div class="hidden items-center gap-3 lg:flex">
                        <div class="text-right leading-tight">
                            <p class="text-sm font-semibold">{{ $user->nama }}</p>
                            <p class="text-xs text-tinta-2">{{ $user->labelPeran() }}</p>
                        </div>
                        <span class="flex size-10 items-center justify-center rounded-full bg-nila text-sm font-bold text-white" aria-hidden="true">{{ $inisial }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
                        @csrf
                        <button class="tombol-sekunder tombol-kecil">Keluar</button>
                    </form>
                </div>
            </div>
        </header>

        <main id="isi" class="mx-auto w-full max-w-[1360px] px-4 pt-6 sm:px-6 lg:px-10 lg:pb-14 lg:pt-8 {{ $menu->count() > 1 ? 'pb-28' : 'pb-10' }}">
            {{-- Kepala halaman: judul, keterangan, dan tombol aksi --}}
            <div class="mb-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-4 @yield('kelas-kepala')">
                <div class="min-w-0">
                    @hasSection('kembali')
                        <div class="mb-2">@yield('kembali')</div>
                    @endif
                    <h1 class="judul-halaman">@yield('judul')</h1>
                    @hasSection('keterangan')
                        <p class="mt-1 max-w-[70ch] text-sm text-tinta-2 sm:text-base">@yield('keterangan')</p>
                    @endif
                </div>
                @hasSection('aksi')
                    <div class="flex w-full gap-2 sm:w-auto">@yield('aksi')</div>
                @endif
            </div>

            @if (session('pesan'))
                <div role="status" class="mb-5 flex items-start gap-2.5 rounded-xl border border-baik/25 bg-baik-muda px-4 py-3 text-sm font-medium text-baik">
                    <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>
                    <span>{{ session('pesan') }}</span>
                </div>
            @endif
            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-xl border border-bahaya/25 bg-bahaya-muda px-4 py-3 text-sm font-medium text-bahaya">
                    <p class="font-semibold">Belum tersimpan. Periksa lagi:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($errors->all() as $galat)
                            <li>{{ $galat }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('isi')
        </main>
    </div>

    {{-- Bilah bawah: telepon dan tablet --}}
    @if ($menu->count() > 1)
        <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-garis bg-kertas pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Menu utama">
            @if ($sisa->isNotEmpty())
                <div id="menu-lainnya" class="hidden border-b border-garis p-2">
                    @foreach ($sisa as [$kunci, $label, $pendek, $url, $pola])
                        <a href="{{ $url }}" class="flex h-12 items-center gap-3 rounded-xl px-3 text-sm font-semibold {{ $aktif($pola) ? 'bg-nila-muda text-nila' : 'text-tinta' }}">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ikon[$kunci] }}"/></svg>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            @endif
            <div class="mx-auto flex max-w-2xl">
                @foreach ($bawah as [$kunci, $label, $pendek, $url, $pola])
                    <a href="{{ $url }}" @if ($aktif($pola)) aria-current="page" @endif
                        class="relative flex h-16 min-w-0 flex-1 flex-col items-center justify-center gap-1 px-1 text-center text-[11px] font-semibold leading-tight {{ $aktif($pola) ? 'text-nila' : 'text-tinta-2' }}">
                        @if ($aktif($pola))
                            <span class="absolute inset-x-6 top-0 h-1 rounded-b-full bg-jingga"></span>
                        @endif
                        <span class="relative">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ikon[$kunci] }}"/></svg>
                            @if ($kunci === 'peringatan' && $peringatanBaru)
                                <span class="absolute -right-2.5 -top-1.5 min-w-4.5 rounded-full bg-jingga-tua px-1 text-center text-[10px] font-bold leading-4.5 text-white">{{ $peringatanBaru }}</span>
                            @endif
                        </span>
                        <span class="max-w-full truncate">{{ $pendek }}</span>
                    </a>
                @endforeach
                @if ($sisa->isNotEmpty())
                    <button type="button" data-buka="menu-lainnya" aria-expanded="false" aria-controls="menu-lainnya"
                        class="flex h-16 flex-1 cursor-pointer flex-col items-center justify-center gap-1 text-[11px] font-semibold {{ $sisa->contains(fn ($m) => $aktif($m[4])) ? 'text-nila' : 'text-tinta-2' }}">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                        Lainnya
                    </button>
                @endif
            </div>
        </nav>
    @endif

    @stack('skrip')
</body>
</html>
