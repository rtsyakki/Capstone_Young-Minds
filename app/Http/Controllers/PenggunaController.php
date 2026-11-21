<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Kelola pengguna dan peran. Hanya pemilik. */
class PenggunaController extends Controller
{
    public function simpan(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        User::create($data + ['aktif' => true]);

        return back()->with('pesan', "Pengguna {$data['nama']} ditambahkan.");
    }

    public function ubah(Request $request, User $user): RedirectResponse
    {
        $data = $this->validasi($request, $user);

        if ($user->peran === User::PEMILIK && $data['peran'] !== User::PEMILIK) {
            $this->harusBukanPemilikTerakhir($user, 'Peran pemilik terakhir tidak bisa diubah.');
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return back()->with('pesan', "Data {$user->nama} disimpan.");
    }

    /** Pengguna tidak dihapus supaya nama pencatat di riwayat mutasi tetap ada. */
    public function aktif(Request $request, User $user): RedirectResponse
    {
        if ($user->aktif) {
            if ($user->is($request->user())) {
                throw ValidationException::withMessages(['pengguna' => 'Anda tidak bisa menonaktifkan akun sendiri.']);
            }
            if ($user->peran === User::PEMILIK) {
                $this->harusBukanPemilikTerakhir($user, 'Pemilik terakhir tidak bisa dinonaktifkan.');
            }
        }

        $user->update(['aktif' => ! $user->aktif]);

        return back()->with('pesan', $user->nama.($user->aktif ? ' diaktifkan kembali.' : ' dinonaktifkan.'));
    }

    private function validasi(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'max:100'],
            'peran' => ['required', Rule::in(array_keys(User::LABEL_PERAN))],
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
        ]);

        $perluCabang = in_array($data['peran'], [User::KOORDINATOR, User::ADMIN], true);
        if ($perluCabang && empty($data['cabang_id'])) {
            throw ValidationException::withMessages(['cabang_id' => 'Koordinator dan admin harus punya cabang.']);
        }
        if (! $perluCabang) {
            $data['cabang_id'] = null;
        }

        return $data;
    }

    private function harusBukanPemilikTerakhir(User $user, string $pesan): void
    {
        $lain = User::where('peran', User::PEMILIK)->where('aktif', true)->whereKeyNot($user->id)->exists();

        if (! $lain) {
            throw ValidationException::withMessages(['pengguna' => $pesan]);
        }
    }
}
