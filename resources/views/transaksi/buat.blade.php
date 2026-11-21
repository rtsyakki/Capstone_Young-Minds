@extends('layouts.app')
@section('judul', 'Input transaksi')
@section('keterangan', 'Stok sabun dan parfum terpotong sendiri setelah transaksi disimpan.')

@section('isi')
    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_22rem] xl:grid-cols-[minmax(0,1fr)_26rem]">
        <form method="POST" action="{{ route('transaksi.simpan') }}" class="kartu" id="form-transaksi" novalidate>
            @csrf

            <div class="space-y-5 p-5 sm:p-6">
                @if ($cabang->count() > 1)
                    <fieldset>
                        <legend class="label">Cabang</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach ($cabang as $c)
                                <label class="pilihan">
                                    <input type="radio" name="cabang_id" value="{{ $c->id }}" @checked(old('cabang_id', $cabang->first()->id) == $c->id)>
                                    {{ $c->nama }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @else
                    <div class="flex items-center justify-between rounded-xl bg-nila-muda px-4 py-3 text-sm">
                        <span class="text-nila">Cabang</span>
                        <span class="font-bold text-nila">{{ $cabang->first()?->nama }}</span>
                    </div>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="nama_pelanggan" class="label">Nama pelanggan</label>
                        <input id="nama_pelanggan" name="nama_pelanggan" value="{{ old('nama_pelanggan') }}" list="daftar-pelanggan" required autocomplete="off" class="isian" placeholder="Ketik nama">
                        <datalist id="daftar-pelanggan">
                            @foreach ($pelanggan as $p)
                                <option value="{{ $p->nama }}"></option>
                            @endforeach
                        </datalist>
                        @error('nama_pelanggan') <p class="galat">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="alamat" class="label">Alamat</label>
                        <input id="alamat" name="alamat" value="{{ old('alamat') }}" class="isian" placeholder="Boleh dikosongkan">
                    </div>
                    <div>
                        <label for="no_telepon" class="label">Nomor telepon</label>
                        <input id="no_telepon" name="no_telepon" value="{{ old('no_telepon') }}" class="isian" inputmode="tel" placeholder="Boleh dikosongkan">
                    </div>
                </div>

                <fieldset>
                    <legend class="label">Layanan</legend>
                    <div class="grid gap-2 sm:grid-cols-3">
                        @foreach ($layanan as $l)
                            <label class="pilihan justify-between gap-3 px-4 sm:flex-col sm:justify-center sm:gap-0 sm:px-3">
                                <input type="radio" name="layanan_id" value="{{ $l->id }}" data-satuan="{{ $l->satuan }}" data-tarif="{{ $l->tarif }}" data-parfum="{{ $l->memakai_parfum ? 1 : 0 }}"
                                    @checked(old('layanan_id', $layanan->first()->id) == $l->id)>
                                <span>{{ $l->nama }}</span>
                                <span class="text-xs font-medium opacity-75">{{ rupiah($l->tarif) }}/{{ $l->satuan }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset id="kotak-parfum">
                    <legend class="label">Parfum</legend>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ($parfum as $p)
                            <label class="pilihan">
                                <input type="radio" name="parfum_id" value="{{ $p->id }}" @checked(old('parfum_id') == $p->id)>
                                {{ \Illuminate\Support\Str::after($p->nama, 'Zyngga ') }}
                            </label>
                        @endforeach
                    </div>
                    @error('parfum_id') <p class="galat">{{ $message }}</p> @enderror
                </fieldset>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="berat" class="label"><span id="label-berat">Berat</span></label>
                        <div class="relative">
                            <input id="berat" name="berat" value="{{ old('berat') }}" required inputmode="decimal" autocomplete="off" class="isian pr-16 text-xl font-bold tabular-nums" placeholder="0">
                            <span id="satuan-berat" class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm font-semibold text-tinta-2">kg</span>
                        </div>
                        @error('berat') <p class="galat">{{ $message }}</p> @enderror
                    </div>
                    <fieldset>
                        <legend class="label">Metode bayar</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="pilihan"><input type="radio" name="metode_bayar" value="cash" @checked(old('metode_bayar', 'cash') === 'cash')> Cash</label>
                            <label class="pilihan"><input type="radio" name="metode_bayar" value="tf" @checked(old('metode_bayar') === 'tf')> Transfer</label>
                        </div>
                    </fieldset>
                </div>

                <label class="flex items-center gap-2.5 text-sm text-tinta-2">
                    <input type="checkbox" name="belum_bayar" value="1" @checked(old('belum_bayar')) class="size-5 rounded accent-nila">
                    Belum dibayar
                </label>
            </div>

            <div class="flex flex-col gap-4 rounded-b-2xl border-t border-garis bg-latar/60 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <p class="text-sm text-tinta-2">Total</p>
                    <p id="total" class="text-3xl font-bold tabular-nums tracking-tight">Rp 0</p>
                </div>
                <button class="tombol w-full sm:w-auto sm:min-w-56">Simpan transaksi</button>
            </div>
        </form>

        <section class="kartu lg:sticky lg:top-24" aria-labelledby="judul-hari-ini">
            <div class="kartu-kepala">
                <h2 id="judul-hari-ini" class="judul-bagian">Transaksi Anda hari ini</h2>
                @if ($hariIni->isNotEmpty()) <span class="lencana lencana-nila">{{ $hariIni->count() }} terakhir</span> @endif
            </div>
            @if ($hariIni->isEmpty())
                <p class="p-5 text-sm text-tinta-2">Belum ada. Transaksi yang Anda simpan muncul di sini.</p>
            @else
                <ul class="divide-y divide-garis-2">
                    @foreach ($hariIni as $t)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">{{ $t->pelanggan->nama }}</p>
                                <p class="text-xs text-tinta-2">{{ $t->tanggal->format('H.i') }}, {{ angka($t->berat) }} {{ $t->layanan->satuan }}, {{ $t->metode_bayar === 'cash' ? 'Cash' : 'Transfer' }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-bold tabular-nums">{{ rupiah($t->nilai) }}</p>
                                @if ($t->status_bayar === 'belum')
                                    <form method="POST" action="{{ route('transaksi.lunas', $t) }}" class="mt-0.5">
                                        @csrf @method('PATCH')
                                        <button class="tautan text-xs">Tandai lunas</button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <script type="application/json" id="data-pelanggan">@json($pelanggan)</script>
@endsection

@push('skrip')
<script>
    (() => {
        const form = document.getElementById('form-transaksi');
        const berat = form.querySelector('#berat');
        const total = document.getElementById('total');
        const kotakParfum = document.getElementById('kotak-parfum');
        const labelSatuan = { kg: 'Berat', pcs: 'Jumlah', pasang: 'Jumlah' };
        const pelanggan = JSON.parse(document.getElementById('data-pelanggan').textContent);

        const perbarui = () => {
            const layanan = form.querySelector('input[name="layanan_id"]:checked');
            if (!layanan) return;
            document.getElementById('satuan-berat').textContent = layanan.dataset.satuan;
            document.getElementById('label-berat').textContent = labelSatuan[layanan.dataset.satuan] ?? 'Jumlah';
            kotakParfum.hidden = layanan.dataset.parfum !== '1';
            const angka = parseFloat(berat.value.replace(',', '.'));
            const nilai = Number.isFinite(angka) && angka > 0 ? Math.round(angka * parseFloat(layanan.dataset.tarif)) : 0;
            total.textContent = 'Rp ' + nilai.toLocaleString('id-ID');
        };

        form.addEventListener('input', perbarui);
        form.addEventListener('change', perbarui);
        perbarui();

        // Pelanggan lama: alamat dan nomor terisi sendiri.
        form.querySelector('#nama_pelanggan').addEventListener('change', (e) => {
            const cocok = pelanggan.find((p) => p.nama.toLowerCase() === e.target.value.trim().toLowerCase());
            if (!cocok) return;
            const alamat = form.querySelector('#alamat');
            const telepon = form.querySelector('#no_telepon');
            if (!alamat.value) alamat.value = cocok.alamat ?? '';
            if (!telepon.value) telepon.value = cocok.no_telepon ?? '';
        });
    })();
</script>
@endpush
