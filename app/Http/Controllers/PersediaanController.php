<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\MutasiStok;
use App\Models\Persediaan;
use App\Services\OpnameService;
use App\Services\StokService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PersediaanController extends Controller
{
    public function index(Request $request): View
    {
        $sampai = $this->tanggal($request->query('sampai')) ?? CarbonImmutable::today();
        $dari = $this->tanggal($request->query('dari')) ?? CarbonImmutable::today()->startOfWeek();
        if ($dari->greaterThan($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $cabangIds = $this->cabangTerpilih($request);
        $awal = $dari->startOfDay()->format('Y-m-d H:i:s');

        // Semua kolom dihitung dari mutasi_stok. Tidak ada angka yang diketik.
        $rekap = MutasiStok::query()
            ->whereIn('cabang_id', $cabangIds)
            ->where('tanggal', '<=', $sampai->endOfDay())
            ->selectRaw("cabang_id, bahan_id,
                SUM(CASE WHEN tanggal < ? THEN (CASE WHEN jenis = 'masuk' THEN jumlah ELSE -jumlah END) ELSE 0 END) AS stok_awal,
                SUM(CASE WHEN tanggal >= ? AND jenis = 'masuk' AND sumber <> 'opname' THEN jumlah ELSE 0 END) AS masuk,
                SUM(CASE WHEN tanggal >= ? AND jenis = 'keluar' AND sumber = 'transaksi' THEN jumlah ELSE 0 END) AS terpakai,
                SUM(CASE WHEN tanggal >= ? AND sumber = 'opname' THEN (CASE WHEN jenis = 'keluar' THEN jumlah ELSE -jumlah END) ELSE 0 END) AS selisih_opname",
                [$awal, $awal, $awal, $awal])
            ->groupBy('cabang_id', 'bahan_id')
            ->get()
            ->keyBy(fn ($r) => $r->cabang_id.'-'.$r->bahan_id);

        $bahan = Bahan::orderBy('id')->get();
        $cabang = Cabang::whereIn('id', $cabangIds)->orderBy('id')->get();

        $tabel = $cabang->map(fn ($c) => [
            'cabang' => $c,
            'baris' => $bahan->map(function ($b) use ($c, $rekap) {
                $r = $rekap->get($c->id.'-'.$b->id);
                $awal = (float) ($r->stok_awal ?? 0);
                $masuk = (float) ($r->masuk ?? 0);
                $terpakai = (float) ($r->terpakai ?? 0);
                $selisih = (float) ($r->selisih_opname ?? 0);

                return [
                    'bahan' => $b,
                    'stok_awal' => $awal,
                    'masuk' => $masuk,
                    'terpakai' => $terpakai,
                    'selisih_opname' => $selisih,
                    'stok_akhir' => round($awal + $masuk - $terpakai - $selisih, 4),
                ];
            }),
        ]);

        return view('persediaan.index', [
            'tabel' => $tabel,
            'semuaCabang' => Cabang::whereIn('id', $request->user()->cabangIds())->orderBy('id')->get(),
            'dari' => $dari,
            'sampai' => $sampai,
        ]);
    }

    public function mutasi(Request $request, Cabang $cabang, Bahan $bahan): View
    {
        $this->harusBolehCabang($request, $cabang->id);

        return view('persediaan.mutasi', [
            'cabang' => $cabang,
            'bahan' => $bahan,
            'stok' => Persediaan::where('cabang_id', $cabang->id)->where('bahan_id', $bahan->id)->value('stok_akhir') ?? 0,
            'mutasi' => MutasiStok::with('user')
                ->where('cabang_id', $cabang->id)
                ->where('bahan_id', $bahan->id)
                ->when($request->query('sumber'), fn ($q, $s) => $q->where('sumber', $s))
                ->orderByDesc('tanggal')->orderByDesc('id')
                ->paginate(30)->withQueryString(),
        ]);
    }

    public function formMasuk(Request $request): View
    {
        return view('persediaan.masuk', $this->pilihan($request));
    }

    public function simpanMasuk(Request $request, StokService $stok): RedirectResponse
    {
        $request->validate([
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
            'bahan_id' => ['required', 'integer', 'exists:bahan,id'],
            'jumlah' => ['required', 'string', 'max:12'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $cabangId = $this->cabangUntukCatat($request);
        $jumlah = angka_dari_teks($request->input('jumlah'));

        if (! $cabangId) {
            throw ValidationException::withMessages(['cabang_id' => 'Pilih cabang.']);
        }
        if ($jumlah === null || $jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah harus berupa angka lebih dari nol.']);
        }

        $mutasi = $stok->terima($cabangId, (int) $request->input('bahan_id'), $jumlah, $request->user(), null, $request->input('keterangan'));
        $bahan = Bahan::find($mutasi->bahan_id);

        return redirect()->route('persediaan', ['cabang' => $cabangId])
            ->with('pesan', sprintf('Stok masuk tercatat: %s +%s %s (%s).', $bahan->nama, angka($jumlah), $bahan->satuan, $mutasi->referensi_sumber));
    }

    public function formOpname(Request $request): View
    {
        return view('persediaan.opname', $this->pilihan($request));
    }

    public function simpanOpname(Request $request, OpnameService $opname): RedirectResponse
    {
        $request->validate([
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
            'stok_fisik' => ['required', 'array'],
            'stok_fisik.*' => ['nullable', 'string', 'max:12'],
        ]);

        $cabangId = $this->cabangUntukCatat($request);
        if (! $cabangId) {
            throw ValidationException::withMessages(['cabang_id' => 'Pilih cabang.']);
        }

        $isian = [];
        foreach ($request->input('stok_fisik') as $bahanId => $teks) {
            if ($teks === null || trim($teks) === '') {
                continue;
            }
            $nilai = angka_dari_teks($teks);
            if ($nilai === null || $nilai < 0 || ! Bahan::whereKey($bahanId)->exists()) {
                throw ValidationException::withMessages(["stok_fisik.$bahanId" => 'Isi dengan angka nol atau lebih.']);
            }
            $isian[(int) $bahanId] = $nilai;
        }

        if (! $isian) {
            throw ValidationException::withMessages(['stok_fisik' => 'Isi stok fisik minimal satu bahan.']);
        }

        $hasil = DB::transaction(fn () => collect($isian)->map(
            fn ($nilai, $bahanId) => $opname->catat($cabangId, $bahanId, $nilai, $request->user())
        ));

        $menyimpang = $hasil->filter(
            fn ($o) => $o->persen_penyimpangan !== null && abs($o->persen_penyimpangan) > \App\Models\Pengaturan::ambangPenyimpangan()
        )->count();

        return redirect()->route('persediaan', ['cabang' => $cabangId])->with('pesan', sprintf(
            'Stok opname tersimpan untuk %d bahan.%s',
            $hasil->count(),
            $menyimpang ? " $menyimpang bahan melewati ambang penyimpangan. Lihat halaman Peringatan." : ' Tidak ada penyimpangan di atas ambang.',
        ));
    }

    private function pilihan(Request $request): array
    {
        return [
            'cabang' => Cabang::whereIn('id', $request->user()->cabangIds())->orderBy('id')->get(),
            'bahan' => Bahan::orderBy('id')->get(),
            'cabangDipilih' => (int) ($request->query('cabang') ?: old('cabang_id')),
        ];
    }

    private function tanggal(?string $teks): ?CarbonImmutable
    {
        try {
            return $teks ? CarbonImmutable::createFromFormat('Y-m-d', $teks)->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
