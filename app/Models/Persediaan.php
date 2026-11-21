<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * stok_akhir adalah akumulasi mutasi_stok dan hanya ditulis oleh
 * App\Services\StokService. Tidak ada form yang mengisinya.
 */
class Persediaan extends Model
{
    public const CREATED_AT = null;

    protected $table = 'persediaan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['stok_akhir' => 'float'];
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class);
    }
}
