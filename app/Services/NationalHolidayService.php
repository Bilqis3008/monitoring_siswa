<?php

namespace App\Services;

use App\Models\AttendanceSetting;
use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Menyediakan data hari libur nasional Indonesia (API + fallback bawaan SKB 3 Menteri)
 * serta sinkronisasi otomatis agar tanggal merah langsung aktif di sistem absensi.
 */
class NationalHolidayService
{
    /**
     * Daftar hari libur nasional Indonesia resmi per tahun dari config/holidays.php (format tanggal YYYY-MM-DD).
     *
     * @return array<int, array{date: string, title: string, description: string}>
     */
    public function liburBawaanTahun(int $year): array
    {
        $perTahun = (array) config('holidays.nasional_per_tahun', []);
        $rows = [];

        if (isset($perTahun[$year]) && is_array($perTahun[$year])) {
            foreach ($perTahun[$year] as $dateStr => $title) {
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $dateStr)) {
                    $rows[] = ['date' => (string) $dateStr, 'title' => (string) $title];
                }
            }
        } else {
            $tetap = (array) config('holidays.tanggal_tetap_tahunan', []);
            foreach ($tetap as $mmdd => $title) {
                $dateStr = sprintf('%04d-%s', $year, $mmdd);
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
                    $rows[] = [
                        'date' => $dateStr,
                        'title' => str_replace('Masehi', "{$year} Masehi", (string) $title),
                    ];
                }
            }
        }

        return array_map(fn (array $row) => [
            'date' => $row['date'],
            'title' => $row['title'],
            'description' => 'Hari Libur Nasional Indonesia',
        ], $rows);
    }

    /**
     * Pastikan seluruh tahun pada rentang tanggal YYYY-MM-DD sudah tersinkron ke tabel holidays.
     */
    public function ensureRangeSynced(string $startDate, string $endDate): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            return;
        }

        $startYear = (int) substr($startDate, 0, 4);
        $endYear = (int) substr($endDate, 0, 4);
        if ($endYear < $startYear) {
            return;
        }

        for ($y = $startYear; $y <= $endYear; $y++) {
            $this->ensureYearSynced($y);
        }
    }

    /**
     * Pastikan kalender libur nasional untuk tahun tertentu sudah terisi otomatis di database.
     * Hanya berjalan otomatis satu kali per tahun agar penghapusan manual oleh admin tetap dihormati.
     */
    public function ensureYearSynced(int $year): void
    {
        if ($year < 2020 || $year > 2035) {
            return;
        }

        // Hindari memodifikasi DB secara implisit atau melakukan HTTP keluar saat PHPUnit berjalan.
        if (function_exists('app') && app()->runningUnitTests()) {
            return;
        }

        try {
            if (! Schema::hasTable('holidays') || ! Schema::hasTable('attendance_settings')) {
                return;
            }

            $settingKey = "national_holidays_synced_{$year}";
            if (AttendanceSetting::where('key', $settingKey)->exists()) {
                return;
            }

            $this->syncYear($year, allowApi: true, overwriteExisting: false, timeoutSeconds: 4);
        } catch (\Throwable $e) {
            // Jangan sampai kegagalan auto-sync memblokir halaman siswa/admin.
        }
    }

    /**
     * Sinkronkan hari libur nasional tahun tertentu dari API (dengan fallback data bawaan nasional).
     *
     * @return array{count: int, source: 'api'|'builtin'|'empty'}
     */
    public function syncYear(
        int $year,
        bool $allowApi = true,
        bool $overwriteExisting = true,
        int $timeoutSeconds = 10
    ): array {
        $items = $allowApi ? $this->fetchFromApi($year, $timeoutSeconds) : null;
        $source = 'api';

        if ($items === null || $items === []) {
            $items = $this->liburBawaanTahun($year);
            $source = $items === [] ? 'empty' : 'builtin';
        }

        $syncedCount = 0;
        foreach ($items as $item) {
            if ($overwriteExisting) {
                Holiday::updateOrCreate(
                    ['date' => $item['date']],
                    [
                        'title' => $item['title'],
                        'description' => $item['description'],
                        'is_national' => true,
                    ]
                );
            } else {
                Holiday::firstOrCreate(
                    ['date' => $item['date']],
                    [
                        'title' => $item['title'],
                        'description' => $item['description'],
                        'is_national' => true,
                    ]
                );
            }
            $syncedCount++;
        }

        if ($syncedCount > 0 && Schema::hasTable('attendance_settings')) {
            AttendanceSetting::updateOrCreate(
                ['key' => "national_holidays_synced_{$year}"],
                ['value' => '1']
            );
        }

        return ['count' => $syncedCount, 'source' => $source];
    }

    /**
     * Ambil daftar libur nasional Indonesia dari API publik dengan fallback.
     *
     * @return array<int, array{date: string, title: string, description: string}>|null
     */
    public function fetchFromApi(int $year, int $timeoutSeconds = 10): ?array
    {
        $templates = (array) config('holidays.api_endpoints', [
            'https://api-harilibur.vercel.app/api?year={year}',
            'https://dayoffapi.vercel.app/api?year={year}',
            'https://libur.deno.dev/api?year={year}',
        ]);
        $endpoints = array_map(fn ($tpl) => str_replace('{year}', (string) $year, (string) $tpl), $templates);

        $anySuccess = false;

        foreach ($endpoints as $url) {
            try {
                $response = Http::timeout($timeoutSeconds)->acceptJson()->get($url);
                if (! $response->successful()) {
                    continue;
                }

                $payload = $response->json();
                if (! is_array($payload)) {
                    continue;
                }

                $anySuccess = true;
                $parsed = $this->normalizeApiPayload($payload, $year);
                if ($parsed !== []) {
                    return $parsed;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return $anySuccess ? [] : null;
    }

    /**
     * @param array<int, mixed> $payload
     * @return array<int, array{date: string, title: string, description: string}>
     */
    private function normalizeApiPayload(array $payload, int $year): array
    {
        $results = [];

        foreach ($payload as $row) {
            if (! is_array($row)) {
                continue;
            }

            // Format api-harilibur.vercel.app: holiday_date, holiday_name, is_national_holiday
            if (isset($row['holiday_date'], $row['holiday_name'])) {
                if (array_key_exists('is_national_holiday', $row) && $row['is_national_holiday'] === false) {
                    continue;
                }
                $rawDate = (string) $row['holiday_date'];
                $title = trim((string) $row['holiday_name']);
                $desc = 'Hari Libur Nasional Indonesia';
            } elseif (isset($row['tanggal'], $row['keterangan'])) {
                // Format dayoffapi.vercel.app
                $rawDate = (string) $row['tanggal'];
                $title = trim((string) $row['keterangan']);
                $desc = ! empty($row['is_cuti']) ? 'Cuti Bersama Nasional' : 'Hari Libur Nasional Indonesia';
            } elseif (isset($row['date'], $row['name'])) {
                // Format libur.deno.dev
                $rawDate = (string) $row['date'];
                $title = trim((string) $row['name']);
                $desc = 'Hari Libur Nasional Indonesia';
            } else {
                continue;
            }

            if ($rawDate === '' || $title === '') {
                continue;
            }

            try {
                $parsedDate = Carbon::parse($rawDate);
            } catch (\Throwable $e) {
                continue;
            }

            if ((int) $parsedDate->year !== $year) {
                continue;
            }

            $dateStr = $parsedDate->toDateString();
            $results[$dateStr] = [
                'date' => $dateStr,
                'title' => $title,
                'description' => $desc,
            ];
        }

        return array_values($results);
    }
}
