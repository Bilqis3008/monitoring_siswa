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
    // Bisa diubah lewat .env, mis. ABSENSI_HARI_KERJA=1,2,3,4,5,6 (Senin-Sabtu).
    'hari_kerja' => array_map('intval', explode(',', env('ABSENSI_HARI_KERJA', '1,2,3,4,5'))),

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

    // Pengajuan izin/sakit (disetujui admin).
    'izin' => [
        // Boleh mengajukan untuk tanggal yang sudah lewat paling lama N hari (mis. sakit kemarin).
        'mundur_maks_hari' => (int) env('ABSENSI_IZIN_MUNDUR_MAKS_HARI', 7),
        // Boleh mengajukan untuk tanggal ke depan paling jauh N hari.
        'maju_maks_hari' => (int) env('ABSENSI_IZIN_MAJU_MAKS_HARI', 30),
        // Satu pengajuan paling lama N hari kalender.
        'durasi_maks_hari' => (int) env('ABSENSI_IZIN_DURASI_MAKS_HARI', 14),
        // Ukuran lampiran surat/foto (KB).
        'lampiran_maks_kb' => 2048,
    ],

];
