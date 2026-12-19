<fieldset>
    <legend class="label">Jenis kelamin pelanggan</legend>
    <div class="grid grid-cols-2 gap-2">
        @foreach (\App\Models\Pelanggan::LABEL_JENIS_KELAMIN as $kode => $label)
            <label class="pilihan">
                <input type="radio" name="jenis_kelamin" value="{{ $kode }}" required @checked($terpilih === $kode)>
                {{ $label }}
            </label>
        @endforeach
    </div>
    @error('jenis_kelamin') <p class="galat">{{ $message }}</p> @enderror
</fieldset>
