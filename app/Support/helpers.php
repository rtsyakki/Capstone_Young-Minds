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
