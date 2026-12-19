<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pelanggan extends Model
{
    public const LAKI_LAKI = 'L';

    public const PEREMPUAN = 'P';

    public const LABEL_JENIS_KELAMIN = [
        self::LAKI_LAKI => 'Laki-laki',
        self::PEREMPUAN => 'Perempuan',
    ];

    protected $table = 'pelanggan';

    protected $guarded = [];

    /** Data lama tanpa jenis kelamin tampil "Tidak diketahui". */
    public function labelJenisKelamin(): string
    {
        return self::LABEL_JENIS_KELAMIN[$this->jenis_kelamin] ?? 'Tidak diketahui';
    }
}
