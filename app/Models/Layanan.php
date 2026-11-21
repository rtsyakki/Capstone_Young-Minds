<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Layanan extends Model
{
    protected $table = 'layanan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tarif' => 'float'];
    }

    public function rasio(): HasMany
    {
        return $this->hasMany(RasioPenggunaan::class);
    }

    /** Layanan yang memotong parfum mewajibkan pilihan parfum di form. */
    public function memakaiParfum(): bool
    {
        return $this->rasio()->whereHas('bahan', fn ($q) => $q->where('kategori', Bahan::PARFUM))->exists();
    }
}
