<?php

if (! function_exists('angka')) {
    /** Angka gaya Indonesia: koma desimal, titik ribuan, nol di belakang dibuang. */
    function angka(float|int|string|null $nilai, int $desimal = 2): string
    {
        if ($nilai === null || $nilai === '') {
            return '–';
        }

        $teks = number_format((float) $nilai, $desimal, ',', '.');

        if ($desimal > 0) {
            $teks = rtrim(rtrim($teks, '0'), ',');
        }

        return $teks === '-0' ? '0' : $teks;
    }
}

if (! function_exists('angka_isian')) {
    /**
     * Angka untuk nilai awal kotak isian: koma desimal tanpa titik ribuan,
     * supaya "5000" tidak tampil "5.000" lalu terbaca 5 saat disimpan lagi.
     */
    function angka_isian(float|int|string|null $nilai, int $desimal = 4): string
    {
        if ($nilai === null || $nilai === '') {
            return '';
        }

        $teks = number_format((float) $nilai, $desimal, ',', '');

        return $desimal > 0 ? rtrim(rtrim($teks, '0'), ',') : $teks;
    }
}

if (! function_exists('rupiah')) {
    function rupiah(float|int|string|null $nilai): string
    {
        return 'Rp '.number_format((float) $nilai, 0, ',', '.');
    }
}

if (! function_exists('angka_dari_teks')) {
    /** Terima "3,5" maupun "3.5" dari form. Kembalikan null bila bukan angka. */
    function angka_dari_teks(mixed $teks): ?float
    {
        if (is_int($teks) || is_float($teks)) {
            return (float) $teks;
        }

        $teks = str_replace(',', '.', trim((string) $teks));

        return is_numeric($teks) ? (float) $teks : null;
    }
}

if (! function_exists('telepon_normal')) {
    /**
     * Nomor telepon dalam satu bentuk supaya pelanggan yang sama dikenali:
     * spasi, strip, dan tanda baca dibuang; awalan +62, 62, atau 8 menjadi 0.
     * Contoh: "+62 812-3456-789", "62812345678 9", "0812 3456 789" → "08123456789".
     */
    function telepon_normal(?string $nomor): ?string
    {
        $angka = preg_replace('/\D+/', '', (string) $nomor);

        if ($angka === '') {
            return null;
        }

        if (str_starts_with($angka, '62')) {
            $angka = '0'.substr($angka, 2);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '0'.$angka;
        }

        return substr($angka, 0, 20);
    }
}
