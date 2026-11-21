<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RasioPenggunaan extends Model
{
    protected $table = 'rasio_penggunaan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['jumlah_per_kg' => 'float'];
    }

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class);
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class);
    }
}
