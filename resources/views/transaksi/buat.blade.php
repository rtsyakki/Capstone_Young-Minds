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
                        <div class="relative" id="kotak-pelanggan">
                            <input id="nama_pelanggan" name="nama_pelanggan" value="{{ old('nama_pelanggan') }}" required autocomplete="off" class="isian"
                                placeholder="Ketik nama atau nomor telepon" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="saran-pelanggan">
                            <ul id="saran-pelanggan" role="listbox" aria-label="Pelanggan lama" hidden
                                class="absolute inset-x-0 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-xl border border-garis bg-kertas py-1 shadow-lg"></ul>
                        </div>
                        <p id="info-pelanggan" class="mt-1.5 text-xs text-tinta-2">Pelanggan lama muncul saat diketik. Pilih untuk mengisi alamat, telepon, dan jenis kelamin otomatis.</p>
                        @error('nama_pelanggan') <p class="galat">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="alamat" class="label">Alamat</label>
                        <input id="alamat" name="alamat" value="{{ old('alamat') }}" class="isian" placeholder="Boleh dikosongkan">
                    </div>
                    <div>
                        <label for="no_telepon" class="label">Nomor telepon</label>
                        <input id="no_telepon" name="no_telepon" value="{{ old('no_telepon') }}" required maxlength="20" class="isian" inputmode="tel" autocomplete="off" placeholder="08xx">
                        @error('no_telepon') <p class="galat">{{ $message }}</p> @enderror
                    </div>
                </div>

                @include('bagian.jenis-kelamin', ['terpilih' => old('jenis_kelamin')])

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
                                <a href="{{ route('transaksi.ubah', $t) }}" class="tautan text-xs">Ubah</a>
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

        // Pelanggan lama: cari dari nama atau nomor, lalu isi datanya sekaligus.
        const nama = form.querySelector('#nama_pelanggan');
        const saran = document.getElementById('saran-pelanggan');
        const info = document.getElementById('info-pelanggan');
        const teksInfo = info.textContent;
        const labelJenisKelamin = { L: 'Laki-laki', P: 'Perempuan' };
        const digit = (teks) => (teks ?? '').replace(/\D+/g, '').replace(/^62/, '0').replace(/^8/, '08');
        let hasil = [];
        let sorot = -1;

        const tutup = () => {
            saran.hidden = true;
            nama.setAttribute('aria-expanded', 'false');
            nama.removeAttribute('aria-activedescendant');
            sorot = -1;
        };

        const pilih = (p) => {
            nama.value = p.nama;
            form.querySelector('#alamat').value = p.alamat ?? '';
            form.querySelector('#no_telepon').value = p.no_telepon ?? '';
            form.querySelectorAll('input[name="jenis_kelamin"]').forEach((r) => {
                r.checked = r.value === p.jenis_kelamin;
            });
            info.textContent = 'Data pelanggan lama terisi. Periksa lagi bila ada yang berubah.';
            info.classList.add('text-baik', 'font-semibold');
            tutup();
        };

        const tandai = (i) => {
            sorot = i;
            saran.querySelectorAll('[role="option"]').forEach((el, n) => {
                el.setAttribute('aria-selected', String(n === i));
                el.classList.toggle('bg-nila-muda', n === i);
                if (n === i) {
                    el.scrollIntoView({ block: 'nearest' });
                    nama.setAttribute('aria-activedescendant', el.id);
                }
            });
        };

        const tampilkan = () => {
            const kata = nama.value.trim().toLowerCase();
            const angka = digit(kata);
            hasil = kata.length < 1 ? [] : pelanggan.filter((p) =>
                p.nama.toLowerCase().includes(kata) || (angka.length >= 3 && digit(p.no_telepon).includes(angka)),
            ).slice(0, 8);

            saran.replaceChildren(...hasil.map((p, i) => {
                const li = document.createElement('li');
                li.id = 'saran-' + i;
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', 'false');
                li.className = 'cursor-pointer px-4 py-2.5 hover:bg-latar';
                const judul = document.createElement('span');
                judul.className = 'block text-sm font-semibold';
                judul.textContent = p.nama;
                const rinci = document.createElement('span');
                rinci.className = 'block truncate text-xs text-tinta-2';
                rinci.textContent = [p.no_telepon, labelJenisKelamin[p.jenis_kelamin], p.alamat].filter(Boolean).join(' · ') || 'Tanpa nomor telepon';
                li.append(judul, rinci);
                // mousedown supaya terpilih sebelum kotak isian kehilangan fokus.
                li.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    pilih(p);
                });
                return li;
            }));

            const ada = hasil.length > 0;
            saran.hidden = !ada;
            nama.setAttribute('aria-expanded', String(ada));
            sorot = -1;
        };

        nama.addEventListener('input', () => {
            info.textContent = teksInfo;
            info.classList.remove('text-baik', 'font-semibold');
            tampilkan();
        });
        nama.addEventListener('focus', tampilkan);
        nama.addEventListener('blur', tutup);
        nama.addEventListener('keydown', (e) => {
            if (saran.hidden) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                tandai((sorot + 1) % hasil.length);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                tandai((sorot - 1 + hasil.length) % hasil.length);
            } else if (e.key === 'Enter' && sorot >= 0) {
                e.preventDefault();
                pilih(hasil[sorot]);
            } else if (e.key === 'Escape') {
                tutup();
            }
        });
    })();
</script>
@endpush
