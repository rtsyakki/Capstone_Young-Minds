<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokOpname extends Model
{
    protected $table = 'stok_opname';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'periode_mulai' => 'datetime',
            'periode_selesai' => 'datetime',
            'stok_sistem' => 'float',
            'stok_fisik' => 'float',
            'selisih' => 'float',
            'estimasi_konsumsi' => 'float',
            'konsumsi_aktual' => 'float',
            'persen_penyimpangan' => 'float',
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
