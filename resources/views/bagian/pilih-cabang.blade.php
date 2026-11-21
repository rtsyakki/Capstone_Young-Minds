{{-- Pemilik memilih cabang; koordinator terkunci pada cabangnya. --}}
@if ($cabang->count() > 1)
    <fieldset>
        <legend class="label">Cabang</legend>
        <div class="grid grid-cols-2 gap-2">
            @foreach ($cabang as $c)
                <label class="pilihan">
                    <input type="radio" name="cabang_id" value="{{ $c->id }}" @checked(($cabangDipilih ?: $cabang->first()->id) == $c->id)>
                    {{ $c->nama }}
                </label>
            @endforeach
        </div>
        @error('cabang_id') <p class="galat">{{ $message }}</p> @enderror
    </fieldset>
@else
    <div class="flex items-center justify-between rounded-xl bg-nila-muda px-4 py-3 text-sm">
        <span class="text-nila">Cabang</span>
        <span class="font-bold text-nila">{{ $cabang->first()?->nama }}</span>
    </div>
@endif
