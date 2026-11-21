<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\Layanan;
use App\Models\Pengaturan;
use App\Models\RasioPenggunaan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Parameter sistem. Seluruh rute di sini hanya untuk pemilik. */
class PengaturanController extends Controller
{
    public function index(): View
    {
        return view('pengaturan.index', [
            'ambang' => Pengaturan::ambangPenyimpangan(),
            'bahan' => Bahan::orderBy('id')->get(),
            'layanan' => Layanan::orderBy('id')->get(),
            'rasio' => RasioPenggunaan::all()->keyBy(fn ($r) => $r->bahan_id.'-'.$r->layanan_id),
            'pengguna' => User::with('cabang')->orderBy('id')->get(),
            'cabang' => Cabang::orderBy('id')->get(),
        ]);
    }

    public function ambang(Request $request): RedirectResponse
    {
        $nilai = angka_dari_teks($request->input('ambang'));
        if ($nilai === null || $nilai <= 0 || $nilai > 100) {
            throw ValidationException::withMessages(['ambang' => 'Ambang harus di antara 0 dan 100 persen.']);
        }

        Pengaturan::atur(Pengaturan::AMBANG_PENYIMPANGAN, $nilai);

        return back()->with('pesan', 'Ambang penyimpangan diubah menjadi '.angka($nilai).' %.');
    }

    /** Kotak kosong berarti layanan itu tidak memakai bahan tersebut. */
    public function rasio(Request $request): RedirectResponse
    {
        $request->validate(['rasio' => ['required', 'array'], 'rasio.*' => ['array'], 'rasio.*.*' => ['nullable', 'string', 'max:10']]);

        $bahanIds = Bahan::pluck('id')->all();
        $layananIds = Layanan::pluck('id')->all();
        $baru = [];

        foreach ($request->input('rasio') as $bahanId => $perLayanan) {
            foreach ($perLayanan as $layananId => $teks) {
                if (! in_array((int) $bahanId, $bahanIds, true) || ! in_array((int) $layananId, $layananIds, true)) {
                    continue;
                }
                if ($teks === null || trim($teks) === '') {
                    $baru[] = [(int) $bahanId, (int) $layananId, null];

                    continue;
                }
                $nilai = angka_dari_teks($teks);
                if ($nilai === null || $nilai < 0 || $nilai > 1000) {
                    throw ValidationException::withMessages(["rasio.$bahanId.$layananId" => 'Rasio harus berupa angka 0 sampai 1000 ml.']);
                }
                $baru[] = [(int) $bahanId, (int) $layananId, $nilai];
            }
        }

        foreach ($baru as [$bahanId, $layananId, $nilai]) {
            $kunci = ['bahan_id' => $bahanId, 'layanan_id' => $layananId];
            if ($nilai === null || $nilai == 0.0) {
                RasioPenggunaan::where($kunci)->delete();
            } else {
                RasioPenggunaan::updateOrCreate($kunci, ['jumlah_per_kg' => $nilai]);
            }
        }

        return back()->with('pesan', 'Rasio penggunaan bahan disimpan. Berlaku untuk transaksi berikutnya.');
    }

    public function bahan(Request $request, Bahan $bahan): RedirectResponse
    {
        $batas = angka_dari_teks($request->input('batas_minimum'));
        $isi = angka_dari_teks($request->input('isi_per_satuan_ml'));

        if ($batas === null || $batas < 0) {
            throw ValidationException::withMessages(["batas_minimum_{$bahan->id}" => 'Batas minimum harus angka nol atau lebih.']);
        }
        if ($isi === null || $isi <= 0) {
            throw ValidationException::withMessages(["isi_per_satuan_ml_{$bahan->id}" => 'Isi per satuan harus lebih dari nol.']);
        }

        $bahan->update(['batas_minimum' => $batas, 'isi_per_satuan_ml' => $isi]);

        return back()->with('pesan', "Pengaturan {$bahan->nama} disimpan.");
    }
}
