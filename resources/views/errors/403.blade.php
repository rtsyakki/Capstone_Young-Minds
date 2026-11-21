<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tidak ada akses | Zyngga Laundry</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-dvh">
    <main class="mx-auto flex min-h-dvh max-w-md flex-col justify-center px-5">
        <img src="{{ asset('images/logo-mark.png') }}" alt="" class="mb-6 h-16 w-auto self-start">
        <h1 class="judul-halaman">Halaman ini bukan untuk peran Anda</h1>
        <p class="mt-2 text-tinta-2">
            @auth Anda masuk sebagai {{ auth()->user()->labelPeran() }}. Halaman ini hanya bisa dibuka peran lain. @endauth
        </p>
        @auth
            <a href="{{ auth()->user()->beranda() }}" class="tombol mt-6 self-start">Kembali ke halaman utama</a>
        @endauth
    </main>
</body>
</html>
