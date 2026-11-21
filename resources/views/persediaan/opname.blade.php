@extends('layouts.app')
@section('judul', 'Stok opname')
@section('keterangan', 'Hitung bahan yang benar-benar ada di cabang, lalu isi angkanya. Sistem membandingkannya dengan pemakaian yang seharusnya.')
@section('kelas-kepala', 'mx-auto max-w-2xl')

@section('kembali')
    <a href="{{ route('persediaan') }}" class="tautan">Kembali ke persediaan</a>
@endsection

@section('isi')
    <div class="mx-auto max-w-2xl">
        <form method="POST" action="{{ route('persediaan.opname.simpan') }}" class="kartu space-y-5 p-5 sm:p-6" novalidate>
            @csrf
            @include('bagian.pilih-cabang')

            <fieldset>
                <legend class="label">Stok fisik hasil hitung</legend>
                <p class="mb-3 text-sm text-tinta-2">Bahan yang tidak dihitung boleh dikosongkan. Jerigen yang sudah dipakai sebagian ditulis pecahan, misalnya 3,5.</p>
                <div class="space-y-3">
                    @foreach ($bahan as $b)
                        <div class="flex items-center gap-3">
                            <label for="fisik-{{ $b->id }}" class="flex-1 text-sm font-semibold">{{ $b->nama }}</label>
                            <div class="relative w-40">
                                <input id="fisik-{{ $b->id }}" name="stok_fisik[{{ $b->id }}]" value="{{ old('stok_fisik.'.$b->id) }}" inputmode="decimal" autocomplete="off" class="isian pr-16 text-right font-bold tabular-nums" placeholder="–">
                                <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-semibold text-tinta-2">{{ $b->satuan }}</span>
                            </div>
                        </div>
                        @error('stok_fisik.'.$b->id) <p class="galat text-right">{{ $message }}</p> @enderror
                    @endforeach
                </div>
                @error('stok_fisik') <p class="galat">{{ $message }}</p> @enderror
            </fieldset>

            <button class="tombol w-full">Simpan stok opname</button>
        </form>
    </div>
@endsection
