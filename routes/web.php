<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DasborController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PeringatanController;
use App\Http\Controllers\PersediaanController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'masuk'])->middleware('throttle:10,1')->name('login.masuk');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->to(request()->user()->beranda()));
    Route::post('/logout', [AuthController::class, 'keluar'])->name('logout');

    // Dasbor: pemilik dan keuangan (dua cabang), koordinator (cabangnya).
    Route::get('/dasbor', DasborController::class)->middleware('peran:pemilik,koordinator,keuangan')->name('dasbor');

    // Mencatat dan mengubah transaksi: koordinator (cabangnya) dan pemilik (dua cabang).
    Route::middleware('peran:pemilik,koordinator')->group(function () {
        Route::get('/transaksi/baru', [TransaksiController::class, 'buat'])->name('transaksi.buat');
        Route::post('/transaksi', [TransaksiController::class, 'simpan'])->name('transaksi.simpan');
        Route::get('/transaksi/{transaksi}/nota', [TransaksiController::class, 'nota'])->name('transaksi.nota');
        Route::get('/transaksi/{transaksi}/ubah', [TransaksiController::class, 'ubah'])->name('transaksi.ubah');
        Route::put('/transaksi/{transaksi}', [TransaksiController::class, 'perbarui'])->name('transaksi.perbarui');
        Route::patch('/transaksi/{transaksi}/lunas', [TransaksiController::class, 'lunas'])->name('transaksi.lunas');
    });

    // Rekap transaksi: koordinator hanya cabangnya; keuangan baca saja.
    Route::get('/transaksi', [TransaksiController::class, 'index'])->middleware('peran:pemilik,koordinator,keuangan')->name('transaksi.index');

    // Persediaan dan peringatan: pemilik dan koordinator.
    Route::middleware('peran:pemilik,koordinator')->group(function () {
        Route::get('/persediaan', [PersediaanController::class, 'index'])->name('persediaan');
        Route::get('/persediaan/masuk', [PersediaanController::class, 'formMasuk'])->name('persediaan.masuk');
        Route::post('/persediaan/masuk', [PersediaanController::class, 'simpanMasuk'])->name('persediaan.masuk.simpan');
        Route::get('/persediaan/opname', [PersediaanController::class, 'formOpname'])->name('persediaan.opname');
        Route::post('/persediaan/opname', [PersediaanController::class, 'simpanOpname'])->name('persediaan.opname.simpan');
        Route::get('/persediaan/{cabang}/{bahan}', [PersediaanController::class, 'mutasi'])->name('persediaan.mutasi');

        Route::get('/peringatan', [PeringatanController::class, 'index'])->name('peringatan');
        Route::patch('/peringatan/{peringatan}/tindak-lanjut', [PeringatanController::class, 'tindakLanjut'])->name('peringatan.tindak-lanjut');
    });

    // Pengguna, rasio, dan ambang: hanya pemilik.
    Route::middleware('peran:pemilik')->prefix('pengaturan')->group(function () {
        Route::get('/', [PengaturanController::class, 'index'])->name('pengaturan');
        Route::put('/ambang', [PengaturanController::class, 'ambang'])->name('pengaturan.ambang');
        Route::put('/rasio', [PengaturanController::class, 'rasio'])->name('pengaturan.rasio');
        Route::put('/bahan/{bahan}', [PengaturanController::class, 'bahan'])->name('pengaturan.bahan');
        Route::post('/pengguna', [PenggunaController::class, 'simpan'])->name('pengguna.simpan');
        Route::put('/pengguna/{user}', [PenggunaController::class, 'ubah'])->name('pengguna.ubah');
        Route::patch('/pengguna/{user}/aktif', [PenggunaController::class, 'aktif'])->name('pengguna.aktif');
    });
});
