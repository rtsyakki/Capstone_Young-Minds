<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Peringatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeringatanController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', Peringatan::BARU);
        $cabangIds = $this->cabangTerpilih($request);

        return view('peringatan.index', [
            'peringatan' => Peringatan::with(['cabang', 'bahan', 'penindak'])
                ->whereIn('cabang_id', $cabangIds)
                ->when($status !== 'semua', fn ($q) => $q->where('status_tindak_lanjut', $status))
                ->when($request->query('jenis'), fn ($q, $j) => $q->where('jenis', $j))
                ->orderByDesc('tanggal')->orderByDesc('id')
                ->paginate(20)->withQueryString(),
            'jumlahBaru' => Peringatan::whereIn('cabang_id', $request->user()->cabangIds())
                ->where('status_tindak_lanjut', Peringatan::BARU)->count(),
            'cabang' => Cabang::whereIn('id', $request->user()->cabangIds())->orderBy('id')->get(),
            'status' => $status,
        ]);
    }

    public function tindakLanjut(Request $request, Peringatan $peringatan): RedirectResponse
    {
        $this->harusBolehCabang($request, $peringatan->cabang_id);

        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:500']]);

        $peringatan->update([
            'status_tindak_lanjut' => Peringatan::DITINDAKLANJUTI,
            'ditindaklanjuti_oleh' => $request->user()->id,
            'ditindaklanjuti_pada' => now(),
            'catatan_tindak_lanjut' => $data['catatan'] ?? null,
        ]);

        return back()->with('pesan', 'Peringatan ditandai sudah ditindaklanjuti.');
    }
}
