@extends('layouts.app')
@section('judul', 'Tambah stok masuk')
@section('keterangan', 'Catat bahan yang baru diterima dari pemilik.')
@section('kelas-kepala', 'mx-auto max-w-2xl')

@section('kembali')
    <a href="{{ route('persediaan') }}" class="tautan">Kembali ke persediaan</a>
@endsection

@section('isi')
    <div class="mx-auto max-w-2xl">
        <form method="POST" action="{{ route('persediaan.masuk.simpan') }}" class="kartu space-y-5 p-5 sm:p-6" novalidate>
            @csrf
            @include('bagian.pilih-cabang')

            <fieldset>
                <legend class="label">Bahan</legend>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach ($bahan as $b)
                        <label class="pilihan flex-col">
                            <input type="radio" name="bahan_id" value="{{ $b->id }}" data-satuan="{{ $b->satuan }}" @checked(old('bahan_id', $bahan->first()->id) == $b->id)>
                            <span>{{ \Illuminate\Support\Str::after($b->nama, 'Zyngga ') }}</span>
                            <span class="text-xs font-medium opacity-75">{{ $b->satuan }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div>
                <label for="jumlah" class="label">Jumlah diterima</label>
                <div class="relative">
                    <input id="jumlah" name="jumlah" value="{{ old('jumlah') }}" required inputmode="decimal" autocomplete="off" class="isian pr-20 text-xl font-bold tabular-nums" placeholder="0">
                    <span id="satuan-jumlah" class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm font-semibold text-tinta-2"></span>
                </div>
                @error('jumlah') <p class="galat">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="keterangan" class="label">Keterangan</label>
                <input id="keterangan" name="keterangan" value="{{ old('keterangan') }}" class="isian" placeholder="Boleh dikosongkan">
            </div>

            <button class="tombol w-full">Simpan stok masuk</button>
        </form>
    </div>
@endsection

@push('skrip')
<script>
    (() => {
        const satuan = document.getElementById('satuan-jumlah');
        const perbarui = () => {
            satuan.textContent = document.querySelector('input[name="bahan_id"]:checked')?.dataset.satuan ?? '';
        };
        document.addEventListener('change', perbarui);
        perbarui();
    })();
</script>
@endpush
