<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Parameter sistem yang bisa diubah pemilik dari antarmuka. */
class Pengaturan extends Model
{
    public const AMBANG_PENYIMPANGAN = 'ambang_penyimpangan_persen';

    protected $table = 'pengaturan';

    protected $guarded = [];

    public static function ambil(string $kunci, mixed $default = null): mixed
    {
        return static::where('kunci', $kunci)->value('nilai') ?? $default;
    }

    public static function atur(string $kunci, mixed $nilai): void
    {
        static::updateOrCreate(['kunci' => $kunci], ['nilai' => (string) $nilai]);
    }

    public static function ambangPenyimpangan(): float
    {
        return (float) static::ambil(self::AMBANG_PENYIMPANGAN, 10);
    }
}
