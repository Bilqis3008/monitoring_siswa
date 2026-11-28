<?php

namespace App\Support;

/**
 * Bantuan format nomor HP Indonesia.
 */
class NomorHp
{
    /**
     * Ubah ke format 62xxxxxxxxxx. Mengembalikan null jika tidak valid.
     * Contoh: "0812-3456-7890", "+62 812 3456 7890", "812345678901" -> "6281234567890".
     */
    public static function normalisasi(?string $nomor): ?string
    {
        $angka = preg_replace('/\D/', '', (string) $nomor);

        if (str_starts_with($angka, '0')) {
            $angka = '62'.substr($angka, 1);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '62'.$angka;
        }

        // Nomor seluler Indonesia: 62 8xx, total 10-15 digit.
        return preg_match('/^628\d{7,12}$/', $angka) ? $angka : null;
    }

    /** Samarkan untuk log/tampilan, mis. 6281234567890 -> 6281******890. */
    public static function samarkan(?string $nomor): string
    {
        $angka = preg_replace('/\D/', '', (string) $nomor);

        if (strlen($angka) < 8) {
            return '***';
        }

        return substr($angka, 0, 4).str_repeat('*', strlen($angka) - 7).substr($angka, -3);
    }
}
