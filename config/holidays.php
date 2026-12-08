<?php

/**
 * Sumber data hari libur nasional Indonesia yang terpisah dari logika inti absensi.
 * Admin tetap dapat menambah/mengubah/menghapus tanggal merah lewat menu Kalender Libur,
 * sementara file ini menjadi sumber bawaan otomatis (offline/fallback) serta daftar endpoint API.
 */
return [
    // Tanggal merah tetap setiap tahun (format MM-DD => Judul)
    'tanggal_tetap_tahunan' => [
        '01-01' => 'Tahun Baru Masehi',
        '05-01' => 'Hari Buruh Internasional',
        '06-01' => 'Hari Lahir Pancasila',
        '08-17' => 'Hari Kemerdekaan Republik Indonesia',
        '12-25' => 'Hari Raya Natal',
    ],

    // Daftar hari libur nasional resmi per tahun (format kunci tanggal lengkap YYYY-MM-DD)
    'nasional_per_tahun' => [
        2026 => [
            '2026-01-01' => 'Tahun Baru 2026 Masehi',
            '2026-01-16' => 'Isra Mikraj Nabi Muhammad SAW',
            '2026-02-17' => 'Tahun Baru Imlek 2577 Kongzili',
            '2026-03-19' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)',
            '2026-03-21' => 'Hari Raya Idulfitri 1447 Hijriah',
            '2026-03-22' => 'Hari Raya Idulfitri 1447 Hijriah',
            '2026-04-03' => 'Wafat Yesus Kristus',
            '2026-04-05' => 'Kebangkitan Yesus Kristus (Paskah)',
            '2026-05-01' => 'Hari Buruh Internasional',
            '2026-05-14' => 'Kenaikan Yesus Kristus',
            '2026-05-27' => 'Hari Raya Iduladha 1447 Hijriah',
            '2026-05-31' => 'Hari Raya Waisak 2570 BE',
            '2026-06-01' => 'Hari Lahir Pancasila',
            '2026-06-18' => 'Tahun Baru Islam 1448 Hijriah',
            '2026-08-17' => 'Hari Kemerdekaan Republik Indonesia',
            '2026-09-27' => 'Maulid Nabi Muhammad SAW',
            '2026-12-25' => 'Hari Raya Natal',
        ],
        2027 => [
            '2027-01-01' => 'Tahun Baru 2027 Masehi',
            '2027-01-05' => 'Isra Mikraj Nabi Muhammad SAW (1448 H)',
            '2027-02-06' => 'Tahun Baru Imlek 2578 Kongzili',
            '2027-03-08' => 'Hari Suci Nyepi (Tahun Baru Saka 1949)',
            '2027-03-10' => 'Hari Raya Idulfitri 1448 Hijriah',
            '2027-03-11' => 'Hari Raya Idulfitri 1448 Hijriah',
            '2027-03-26' => 'Wafat Yesus Kristus',
            '2027-03-28' => 'Kebangkitan Yesus Kristus (Paskah)',
            '2027-05-01' => 'Hari Buruh Internasional',
            '2027-05-06' => 'Kenaikan Yesus Kristus',
            '2027-05-17' => 'Hari Raya Iduladha 1448 Hijriah',
            '2027-05-20' => 'Hari Raya Waisak 2571 BE',
            '2027-06-01' => 'Hari Lahir Pancasila',
            '2027-06-06' => 'Tahun Baru Islam 1449 Hijriah',
            '2027-08-15' => 'Maulid Nabi Muhammad SAW',
            '2027-08-17' => 'Hari Kemerdekaan Republik Indonesia',
            '2027-12-25' => 'Hari Raya Natal',
            '2027-12-26' => 'Isra Mikraj Nabi Muhammad SAW (1449 H)',
        ],
    ],

    // Endpoint API publik libur nasional Indonesia ({year} diganti angka tahun 4 digit)
    'api_endpoints' => [
        'https://api-harilibur.vercel.app/api?year={year}',
        'https://dayoffapi.vercel.app/api?year={year}',
        'https://libur.deno.dev/api?year={year}',
    ],
];
