<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#293991">
    <title>Masuk | Zyngga Laundry</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-kertas">
    <div class="grid min-h-dvh lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
        {{-- Panel brand: komputer --}}
        <div class="relative hidden overflow-hidden bg-nila text-white lg:flex lg:flex-col lg:justify-center lg:px-16 xl:px-24">
            <div class="relative z-10 max-w-lg">
                <h1 class="text-4xl font-bold leading-tight tracking-tight xl:text-5xl">Stok bahan tercatat sendiri, tiap kali cucian ditimbang.</h1>
                <p class="mt-5 text-lg text-white/75">Pantau omzet, pemakaian sabun dan parfum, serta peringatan cabang Sukapura dan Sukabirus dari mana saja.</p>
            </div>
            @include('bagian.ombak', ['kelas' => 'absolute inset-x-0 bottom-0 h-56 w-full'])
        </div>

        <main class="flex flex-col justify-center px-5 py-10 sm:px-10">
            <div class="mx-auto w-full max-w-sm">
                <img src="{{ asset('images/logo-zyngga.png') }}" alt="Zyngga Laundry Services" width="560" height="713" class="mx-auto h-44 w-auto sm:h-52">

                <h2 class="mt-8 text-2xl font-bold tracking-tight">Masuk</h2>
                <p class="mt-1 text-sm text-tinta-2">Gunakan akun yang diberikan pemilik.</p>

                <form method="POST" action="{{ route('login.masuk') }}" class="mt-6">
                    @csrf
                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="isian" inputmode="email">
                        @error('email') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="mt-4">
                        <label for="password" class="label">Kata sandi</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password" class="isian">
                        @error('password') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <label class="mt-4 flex items-center gap-2.5 text-sm text-tinta-2">
                        <input type="checkbox" name="ingat" value="1" class="size-5 rounded accent-nila">
                        Tetap masuk di perangkat ini
                    </label>
                    <button class="tombol mt-6 w-full">Masuk</button>
                </form>

                <p class="mt-6 text-center text-sm text-tinta-2">Lupa kata sandi? Hubungi pemilik untuk mengganti.</p>
            </div>
        </main>
    </div>
</body>
</html>
