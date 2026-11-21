{{-- Pilihan cabang untuk pengguna yang boleh melihat lebih dari satu cabang. --}}
@if ($cabang->count() > 1)
    <div>
        <label for="saring-cabang" class="label">Cabang</label>
        <select id="saring-cabang" name="cabang" class="isian isian-kecil min-w-36">
            <option value="">Semua cabang</option>
            @foreach ($cabang as $c)
                <option value="{{ $c->id }}" @selected(request('cabang') == $c->id)>{{ $c->nama }}</option>
            @endforeach
        </select>
    </div>
@endif
