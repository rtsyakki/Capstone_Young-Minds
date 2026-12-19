<div>
    <label for="{{ $awalan }}-nama" class="label">Nama</label>
    <input id="{{ $awalan }}-nama" name="nama" value="{{ $u?->nama }}" required maxlength="100" class="isian isian-kecil">
</div>
<div>
    <label for="{{ $awalan }}-email" class="label">Email</label>
    <input id="{{ $awalan }}-email" name="email" type="email" value="{{ $u?->email }}" required class="isian isian-kecil" autocomplete="off">
</div>
<div>
    <label for="{{ $awalan }}-password" class="label">Kata sandi</label>
    <input id="{{ $awalan }}-password" name="password" type="password" @if (! $u) required @endif minlength="8" class="isian isian-kecil" autocomplete="new-password"
        placeholder="{{ $u ? 'Kosongkan bila tetap' : 'Minimal 8 huruf' }}">
</div>
<div>
    <label for="{{ $awalan }}-peran" class="label">Peran</label>
    <select id="{{ $awalan }}-peran" name="peran" class="isian isian-kecil">
        @foreach (\App\Models\User::LABEL_PERAN as $kunci => $label)
            <option value="{{ $kunci }}" @selected(($u?->peran ?? \App\Models\User::KOORDINATOR) === $kunci)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div>
    <label for="{{ $awalan }}-cabang" class="label">Cabang</label>
    <select id="{{ $awalan }}-cabang" name="cabang_id" class="isian isian-kecil">
        <option value="">Semua cabang</option>
        @foreach ($cabang as $c)
            <option value="{{ $c->id }}" @selected($u?->cabang_id === $c->id)>{{ $c->nama }}</option>
        @endforeach
    </select>
</div>
