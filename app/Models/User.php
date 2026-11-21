<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const PEMILIK = 'pemilik';

    public const KOORDINATOR = 'koordinator';

    public const ADMIN = 'admin';

    public const KEUANGAN = 'keuangan';

    public const LABEL_PERAN = [
        self::PEMILIK => 'Pemilik',
        self::KOORDINATOR => 'Koordinator Cabang',
        self::ADMIN => 'Admin',
        self::KEUANGAN => 'Admin Keuangan',
    ];

    protected $fillable = ['nama', 'email', 'password', 'peran', 'cabang_id', 'aktif'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'cabang_id' => 'integer', 'aktif' => 'boolean'];
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    public function punyaPeran(string ...$peran): bool
    {
        return in_array($this->peran, $peran, true);
    }

    /** Pemilik dan admin keuangan melihat data kedua cabang. */
    public function bolehSemuaCabang(): bool
    {
        return $this->punyaPeran(self::PEMILIK, self::KEUANGAN);
    }

    /**
     * Daftar cabang yang boleh dilihat pengguna ini.
     *
     * @return array<int, int>
     */
    public function cabangIds(): array
    {
        return $this->bolehSemuaCabang()
            ? Cabang::orderBy('id')->pluck('id')->all()
            : array_filter([$this->cabang_id]);
    }

    public function bolehCabang(int $cabangId): bool
    {
        return in_array($cabangId, $this->cabangIds(), true);
    }

    public function labelPeran(): string
    {
        return self::LABEL_PERAN[$this->peran] ?? $this->peran;
    }

    /** Halaman pertama setelah login. */
    public function beranda(): string
    {
        return $this->peran === self::ADMIN ? route('transaksi.buat') : route('dasbor');
    }
}
