<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jangan membuat baris ini langsung. Gunakan App\Services\StokService::catat()
 * supaya persediaan ikut diperbarui.
 */
class MutasiStok extends Model
{
    public const MASUK = 'masuk';

    public const KELUAR = 'keluar';

    public const SUMBER_SALDO_AWAL = 'saldo_awal';

    public const SUMBER_PENERIMAAN = 'penerimaan';

    public const SUMBER_TRANSAKSI = 'transaksi';

    public const SUMBER_OPNAME = 'opname';

    protected $table = 'mutasi_stok';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'jumlah' => 'float',
        ];
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
