<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Cabang yang dipakai untuk menyaring data: pilihan pengguna bila ia
     * boleh melihat cabang itu, selain itu semua cabang yang boleh ia lihat.
     *
     * @return array<int, int>
     */
    protected function cabangTerpilih(Request $request): array
    {
        $boleh = $request->user()->cabangIds();
        $pilih = (int) $request->query('cabang');

        return $pilih && in_array($pilih, $boleh, true) ? [$pilih] : $boleh;
    }

    protected function harusBolehCabang(Request $request, int $cabangId): void
    {
        abort_unless($request->user()->bolehCabang($cabangId), 403);
    }

    /** Cabang dari form; pengguna cabang selalu dipaksa ke cabangnya sendiri. */
    protected function cabangUntukCatat(Request $request): int
    {
        $user = $request->user();

        return $user->bolehSemuaCabang() ? (int) $request->input('cabang_id') : (int) $user->cabang_id;
    }
}
