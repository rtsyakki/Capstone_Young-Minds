<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bahan extends Model
{
    public const SABUN = 'sabun';

    public const PARFUM = 'parfum';

    protected $table = 'bahan';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'isi_per_satuan_ml' => 'float',
            'batas_minimum' => 'float',
        ];
    }
}
