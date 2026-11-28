<?php

/*
|--------------------------------------------------------------------------
| Notifikasi WhatsApp (Fonnte)
|--------------------------------------------------------------------------
|
| URL dan token Fonnte tetap dibaca dari config/services.php (WA_API_URL,
| WA_API_KEY). File ini mengatur MODE pengiriman supaya selama pengembangan
| tidak ada WA sungguhan yang terkirim ke orang tua/guru:
|
|   log  : (default) tidak mengirim apa pun, hanya mencatat di log & tabel.
|   test : SEMUA pesan dialihkan ke WA_TEST_NUMBER (nomor developer sendiri).
|   live : kirim sungguhan ke nomor tujuan. Pakai hanya setelah disetujui.
|
| Mode ini juga berlaku untuk pengingat otomatis ke siswa (scheduler).
|
*/

return [

    'mode' => in_array(env('WA_MODE', 'log'), ['log', 'test', 'live'], true) ? env('WA_MODE', 'log') : 'log',

    'test_number' => env('WA_TEST_NUMBER'),

    // Kode negara untuk Fonnte (wajib string menurut dokumentasi Fonnte).
    'country_code' => '62',

    'timeout' => 15, // detik

];
