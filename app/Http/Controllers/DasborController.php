<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\User;
use App\Services\DasborService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DasborController extends Controller
{
    public function __invoke(Request $request, DasborService $dasbor): View
    {
        $user = $request->user();
        $cabangIds = $user->cabangIds();
        $lihatPeringatan = $user->punyaPeran(User::PEMILIK, User::KOORDINATOR);
        $pelangganBaru = $user->punyaPeran(User::PEMILIK) ? $dasbor->pelangganBaru($this->cabangTerpilih($request)) : null;

        return view('dasbor.index', [
            'ringkas' => $dasbor->ringkasHariIni($cabangIds),
            'peringatan' => $lihatPeringatan ? $dasbor->peringatanAktif($cabangIds) : null,
            'grafik' => [
                'harian' => $dasbor->transaksiHarian($cabangIds, 30),
                'konsumsi' => $dasbor->trenKonsumsi($cabangIds, 8),
                'pelangganBaru' => $pelangganBaru['harian'] ?? null,
            ],
            'pelangganBaru' => $pelangganBaru,
            'cabang' => Cabang::whereIn('id', $cabangIds)->orderBy('id')->get(),
        ]);
    }
}
