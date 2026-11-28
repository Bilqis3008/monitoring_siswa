<?php

/*
|--------------------------------------------------------------------------
| Aturan Absensi
|--------------------------------------------------------------------------
|
| Semua aturan jam dan hari absensi dikumpulkan di sini supaya tidak
| tersebar sebagai angka "ajaib" di controller. Nilai bisa diubah lewat
| .env tanpa menyentuh kode, misalnya:
|
|   ABSENSI_MASUK_MULAI=06:30
|   ABSENSI_MASUK_TEPAT_WAKTU=07:45
|   ABSENSI_MASUK_TUTUP=12:00
|   ABSENSI_PULANG_MULAI=16:00
|   ABSENSI_PULANG_TUTUP=17:00
|
| Format jam: HH:MM (24 jam). Batas bersifat inklusif, artinya absen
| pada menit 07:45 masih dihitung tepat waktu.
|
*/

return [

    // Zona waktu acuan absensi (WIB).
    'timezone' => env('ABSENSI_TIMEZONE', 'Asia/Jakarta'),

    // Hari kerja dalam format ISO: 1 = Senin ... 7 = Minggu.
    'hari_kerja' => [1, 2, 3, 4, 5],

    'masuk' => [
        // Sebelum jam ini absen masuk ditolak.
        'mulai' => env('ABSENSI_MASUK_MULAI', '06:30'),
        // Sampai jam ini status "hadir"; lewat dari ini status "terlambat".
        'tepat_waktu' => env('ABSENSI_MASUK_TEPAT_WAKTU', '07:45'),
        // Lewat dari jam ini absen masuk ditutup.
        'tutup' => env('ABSENSI_MASUK_TUTUP', '12:00'),
    ],

    'pulang' => [
        'mulai' => env('ABSENSI_PULANG_MULAI', '16:00'),
        'tutup' => env('ABSENSI_PULANG_TUTUP', '17:00'),
    ],

];
