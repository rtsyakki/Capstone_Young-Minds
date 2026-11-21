<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Persediaan;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\TransaksiService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function buat(Request $request): View
    {
        $user = $request->user();

        return view('transaksi.buat', [
            'cabang' => Cabang::whereIn('id', $user->cabangIds())->orderBy('id')->get(),
            'layanan' => Layanan::orderBy('id')->get()->each(fn ($l) => $l->memakai_parfum = $l->memakaiParfum()),
            'parfum' => Bahan::where('kategori', Bahan::PARFUM)->orderBy('id')->get(),
            'pelanggan' => Pelanggan::orderBy('nama')->get(['nama', 'alamat', 'no_telepon']),
            'hariIni' => Transaksi::with(['pelanggan', 'layanan', 'cabang'])
                ->where('user_id', $user->id)
                ->where('tanggal', '>=', now()->startOfDay())
                ->orderByDesc('tanggal')
                ->limit(15)
                ->get(),
        ]);
    }

    public function simpan(Request $request, TransaksiService $service): RedirectResponse
    {
        $data = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
            'layanan_id' => ['required', 'integer', 'exists:layanan,id'],
            'parfum_id' => ['nullable', 'integer', 'exists:bahan,id'],
            'berat' => ['required', 'string', 'max:12'],
            'metode_bayar' => ['required', 'in:cash,tf'],
            'belum_bayar' => ['nullable', 'boolean'],
        ]);

        // Admin tidak bisa mencatat untuk cabang lain, apa pun isi formnya.
        $data['cabang_id'] = $this->cabangUntukCatat($request);
        if (! $data['cabang_id']) {
            return back()->withErrors(['cabang_id' => 'Pilih cabang.'])->withInput();
        }

        $transaksi = $service->simpan($data, $request->user());

        return redirect()->route('transaksi.nota', $transaksi)->with('pesan', 'Transaksi tersimpan.');
    }

    public function nota(Request $request, Transaksi $transaksi, TransaksiService $service): View
    {
        $this->harusBolehCabang($request, $transaksi->cabang_id);

        $potongan = $service->potongan($transaksi);
        $sisa = Persediaan::where('cabang_id', $transaksi->cabang_id)
            ->whereIn('bahan_id', $potongan->pluck('bahan_id'))
            ->pluck('stok_akhir', 'bahan_id');

        return view('transaksi.nota', [
            'transaksi' => $transaksi->load(['pelanggan', 'layanan', 'cabang', 'parfum', 'user']),
            'potongan' => $potongan,
            'sisa' => $sisa,
        ]);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $sampai = $this->tanggal($request->query('sampai')) ?? CarbonImmutable::today();
        $dari = $this->tanggal($request->query('dari')) ?? $sampai->subDays(6);
        if ($dari->greaterThan($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $saring = fn () => Transaksi::query()
            ->whereIn('transaksi.cabang_id', $this->cabangTerpilih($request))
            ->whereBetween('transaksi.tanggal', [$dari->startOfDay(), $sampai->endOfDay()])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status_bayar', $s));

        $ringkas = $saring()
            ->join('layanan', 'layanan.id', '=', 'transaksi.layanan_id')
            ->selectRaw("COUNT(*) AS jumlah, COALESCE(SUM(nilai), 0) AS omzet,
                COALESCE(SUM(CASE WHEN layanan.satuan = 'kg' THEN berat ELSE 0 END), 0) AS kg,
                COALESCE(SUM(CASE WHEN status_bayar = 'belum' THEN nilai ELSE 0 END), 0) AS belum,
                COALESCE(SUM(CASE WHEN metode_bayar = 'cash' THEN nilai ELSE 0 END), 0) AS cash,
                COALESCE(SUM(CASE WHEN metode_bayar = 'tf' THEN nilai ELSE 0 END), 0) AS tf")
            ->first();

        return view('transaksi.index', [
            'transaksi' => $saring()->with(['pelanggan', 'layanan', 'cabang', 'parfum', 'user'])
                ->orderByDesc('tanggal')->paginate(25)->withQueryString(),
            'ringkas' => $ringkas,
            'cabang' => Cabang::whereIn('id', $user->cabangIds())->orderBy('id')->get(),
            'dari' => $dari,
            'sampai' => $sampai,
            'bolehLunas' => $user->punyaPeran(User::PEMILIK),
        ]);
    }

    /** Satu-satunya perubahan yang diizinkan pada transaksi tersimpan. */
    public function lunas(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $this->harusBolehCabang($request, $transaksi->cabang_id);

        $transaksi->update(['status_bayar' => 'lunas']);

        return back()->with('pesan', "Nota {$transaksi->nomor_nota} ditandai lunas.");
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
