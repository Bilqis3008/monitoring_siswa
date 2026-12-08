<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Absensi Berkelompok - {{ $user->nama }}</title>
    <link rel="stylesheet" href="{{ public_path('assets/css/siswa/rekapAbsensiKelompok.css') }}">
</head>
<body>
@foreach($months as $monthData)
    @php
        $month = $monthData['month'];
        $year = $monthData['year'];
        $anggota = $monthData['anggota'];
        $daysInMonth = $monthData['daysInMonth'];
        $monthName = $monthData['monthName'];
    @endphp
    <div class="container {{ !$loop->last ? 'page-break' : '' }}">
        <div class="header">
            <h3>{{ $konfigurasi->header_1 ?? 'ABSENSI SISWA MAGANG / PRAKERIN' }}</h3>
            <h3>{{ $konfigurasi->header_2 ?? 'PROGRAM STUDI KEAHLIAN TEKNIK JARINGAN KOMPUTER DAN TELEKOMUNIKASI' }}</h3>
            @if(isset($konfigurasi->header_3))
                <h2>{{ str_replace('{sekolah}', $user->sekolah, $konfigurasi->header_3) }}</h2>
            @endif
            @if(isset($konfigurasi->header_4))
                <p>{{ str_replace('{tahun}', "$year/" . ($year + 1), $konfigurasi->header_4) }}</p>
            @endif
        </div>

        <div class="info-section">
            <div class="info-left">
                <strong>Bulan : {{ $monthName }} {{ $year }}</strong>
            </div>
            <div class="info-right">
                <strong>Nama Instansi / DUDI : {{ $user->perusahaan }}</strong>
            </div>
        </div>

        <div class="rekap-bulan-title">
            REKAP ABSENSI BULAN: {{ $monthName }} {{ $year }}
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th rowspan="2">NO</th>
                    <th rowspan="2">NAMA SISWA</th>
                    <th rowspan="2">L/P</th>
                    <th rowspan="2">Kelas</th>
                    <th colspan="{{ $daysInMonth }}">TANGGAL</th>
                </tr>
                <tr>
                    @for($i = 1; $i <= $daysInMonth; $i++)
                        <th class="day-cell">{{ $i }}</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @php
                    $tz = config('absensi.timezone', 'Asia/Jakarta');
                    $todayYmd = \Carbon\Carbon::now($tz)->toDateString();
                    $aturanRekap = $aturan ?? \App\Services\AturanAbsensi::dariConfig();
                @endphp
                @foreach($anggota as $idx => $sis)
                    @php
                        $absensiByDate = $sis->absensis->keyBy(fn ($a) => \Carbon\Carbon::parse($a->tanggal, $tz)->toDateString());
                        $internStartYmd = $sis->tgl_mulai_magang ? \Carbon\Carbon::parse($sis->tgl_mulai_magang, $tz)->toDateString() : null;
                        $internEndYmd = $sis->tgl_selesai_magang ? \Carbon\Carbon::parse($sis->tgl_selesai_magang, $tz)->toDateString() : null;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="name-cell">{{ $sis->nama }}</td>
                        <td class="text-center">{{ $sis->jenis_kelamin }}</td>
                        <td class="text-center">{{ $sis->kelas }}</td>
                        @for($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
                                $date = \Carbon\Carbon::createFromFormat('Y-m-d', $dateStr, $tz)->startOfDay();
                                $isHolidayOrWeekend = !$aturanRekap->isHariKerja($date);
                                $absen = $absensiByDate->get($dateStr);
                                $statusChar = '';
                                $class = $isHolidayOrWeekend ? 'status-holiday' : '';

                                if ($isHolidayOrWeekend && !$absen) {
                                    $statusChar = 'L';
                                }

                                if ($absen) {
                                    $statusMapping = [
                                        'hadir' => 'H',
                                        'terlambat' => 'H',
                                        'sakit' => 'S',
                                        'izin' => 'I',
                                        'alpa' => 'A'
                                    ];
                                    $statusChar = $statusMapping[$absen->status] ?? strtoupper(substr($absen->status, 0, 1));

                                    if (!$isHolidayOrWeekend) {
                                        $class = 'status-' . strtolower(substr($absen->status, 0, 1));
                                    }
                                } elseif (!$isHolidayOrWeekend && $dateStr < $todayYmd) {
                                    if ($internStartYmd && $dateStr >= $internStartYmd && (!$internEndYmd || $dateStr <= $internEndYmd)) {
                                        $statusChar = 'A';
                                        $class = 'status-a';
                                    }
                                }
                            @endphp
                            <td class="day-cell {{ $class }}">{{ $statusChar }}</td>
                        @endfor
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="holiday-legend">
            <strong>Keterangan:</strong> H = Hadir | I = Izin | S = Sakit | A = Alpa | <span class="legend-holiday-box">L</span> = Libur Nasional / Akhir Pekan (dilewati dari wajib absen)
            @if(!empty($monthData['holidayNotes']))
                <div class="holiday-note-list">
                    <strong>Tanggal Merah Bulan {{ $monthName }} {{ $year }}:</strong>
                    {{ collect($monthData['holidayNotes'])->map(fn ($n) => "{$n['label']} ({$n['date']}) — {$n['title']}")->implode('; ') }}
                </div>
            @endif
        </div>

        <div class="footer">
            <div class="footer-content">
                <p>Palembang, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
                <p>Pembimbing Lapangan</p>
                <br><br><br><br>
                <p><strong>{{ $user->pembimbing->nama ?? '....................................................................' }}</strong></p>
            </div>
            <div class="clr-both"></div>
        </div>
    </div>
@endforeach
</body>
</html>
