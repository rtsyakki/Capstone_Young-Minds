<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Peringatan extends Model
{
    public const PENYIMPANGAN = 'penyimpangan';

    public const STOK_MINIMUM = 'stok_minimum';

    public const BARU = 'baru';

    public const DITINDAKLANJUTI = 'ditindaklanjuti';

    protected $table = 'peringatan';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'periode_mulai' => 'datetime',
            'periode_selesai' => 'datetime',
            'ditindaklanjuti_pada' => 'datetime',
            'nilai_penyimpangan' => 'float',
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

    public function penindak(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditindaklanjuti_oleh');
    }
}
