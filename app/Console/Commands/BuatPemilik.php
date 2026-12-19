<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Membuat akun pemilik di server, atau mengatur ulang kata sandinya.
 *
 * Kata sandi selalu ditanyakan secara tersembunyi, tidak lewat opsi, supaya
 * tidak tersimpan di riwayat shell. Pengguna lain dibuat pemilik dari
 * menu Pengaturan.
 */
#[Signature('zyngga:pemilik {--nama= : Nama lengkap pemilik} {--email= : Email untuk masuk}')]
#[Description('Buat akun pemilik atau atur ulang kata sandinya')]
class BuatPemilik extends Command
{
    private const PANJANG_MINIMUM = 12;

    public function handle(): int
    {
        $email = $this->option('email') ?: $this->ask('Email pemilik');

        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:150']])->fails()) {
            $this->error('Email tidak valid.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($user && ! $this->confirm("{$email} sudah terdaftar. Jadikan pemilik aktif dan ganti kata sandinya?")) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        $nama = $user?->nama ?? ($this->option('nama') ?: $this->ask('Nama lengkap'));

        if (blank($nama)) {
            $this->error('Nama wajib diisi.');

            return self::FAILURE;
        }

        $sandi = (string) $this->secret('Kata sandi (minimal '.self::PANJANG_MINIMUM.' karakter)');

        if (mb_strlen($sandi) < self::PANJANG_MINIMUM) {
            $this->error('Kata sandi terlalu pendek.');

            return self::FAILURE;
        }

        if ($sandi !== $this->secret('Ulangi kata sandi')) {
            $this->error('Kata sandi tidak sama.');

            return self::FAILURE;
        }

        $data = ['nama' => $nama, 'password' => $sandi, 'peran' => User::PEMILIK, 'cabang_id' => null, 'aktif' => true];

        if ($user) {
            $user->update($data);
            $this->info("Akun {$email} sekarang pemilik aktif dengan kata sandi baru.");
        } else {
            User::create($data + ['email' => $email]);
            $this->info("Akun pemilik {$email} dibuat.");
        }

        return self::SUCCESS;
    }
}
