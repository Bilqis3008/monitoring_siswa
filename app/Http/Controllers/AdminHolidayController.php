<?php

namespace App\Http\Controllers;

use App\Contracts\HasRole;
use App\Models\AttendanceSetting;
use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class AdminHolidayController extends Controller
{
    public function index(Request $request)
    {
        $this->pastikanAdmin();

        $tz = config('absensi.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz);

        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan'))
            ? (string) $request->query('bulan')
            : $now->format('Y-m');

        $tahun = $request->filled('year')
            ? max(2020, min(2035, (int) $request->query('year')))
            : (int) substr($bulan, 0, 4);

        // Pastikan bulan selaras jika user memilih filter tahun berbeda dari bulan saat ini
        if ($request->filled('year') && ! $request->filled('bulan')) {
            $bulan = sprintf('%04d-%02d', $tahun, $now->month);
        }

        $holidays = Holiday::whereYear('date', $tahun)
            ->orderBy('date')
            ->get();

        $weekendOff = AttendanceSetting::weekendOff();

        $monthStart = Carbon::createFromFormat('Y-m-d', $bulan . '-01', $tz)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $holidaysInMonth = Holiday::mapBetween($monthStart, $monthEnd);

        $calendarDays = [];
        $leadingEmpty = $monthStart->dayOfWeekIso - 1; // Sen=0 .. Min=6
        for ($i = 0; $i < $leadingEmpty; $i++) {
            $calendarDays[] = null;
        }

        $cursor = $monthStart->copy();
        while ($cursor->lte($monthEnd)) {
            $dateStr = $cursor->toDateString();
            $holiday = $holidaysInMonth->get($dateStr);
            $calendarDays[] = [
                'date' => $dateStr,
                'day' => $cursor->day,
                'is_today' => $dateStr === $now->toDateString(),
                'is_weekend' => $cursor->isWeekend(),
                'holiday' => $holiday,
            ];
            $cursor->addDay();
        }

        return view('admin.holidays', compact(
            'tahun',
            'bulan',
            'monthStart',
            'holidays',
            'weekendOff',
            'calendarDays'
        ));
    }

    public function store(Request $request)
    {
        $this->pastikanAdmin();

        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d|unique:holidays,date',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
        ], [
            'date.unique' => 'Tanggal tersebut sudah terdaftar di kalender libur.',
            'date.required' => 'Tanggal libur wajib diisi.',
            'title.required' => 'Nama hari libur wajib diisi.',
        ]);

        Holiday::create([
            'date' => $data['date'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'is_national' => false,
        ]);

        return back()->with('success', 'Tanggal merah berhasil ditambahkan ke kalender libur.');
    }

    public function update(Request $request, Holiday $holiday)
    {
        $this->pastikanAdmin();

        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d|unique:holidays,date,' . $holiday->id,
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
        ], [
            'date.unique' => 'Tanggal tersebut sudah digunakan oleh hari libur lain.',
        ]);

        $holiday->update([
            'date' => $data['date'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'Data hari libur berhasil diperbarui.');
    }

    public function destroy(Holiday $holiday)
    {
        $this->pastikanAdmin();

        $title = $holiday->title;
        $holiday->delete();

        return back()->with('success', "Hari libur \"{$title}\" berhasil dihapus.");
    }

    public function updateWeekendSetting(Request $request)
    {
        $this->pastikanAdmin();

        $enabled = $request->boolean('weekend_off');
        AttendanceSetting::setWeekendOff($enabled);

        $statusText = $enabled
            ? 'Pengaturan akhir pekan (Sabtu - Minggu libur) diaktifkan.'
            : 'Pengaturan akhir pekan (Sabtu - Minggu libur) dinonaktifkan.';

        return back()->with('success', $statusText);
    }

    public function syncNationalHolidays(Request $request)
    {
        $this->pastikanAdmin();

        $year = (int) $request->input('year', now(config('absensi.timezone', 'Asia/Jakarta'))->year);
        if ($year < 2020 || $year > 2035) {
            return back()->with('error', 'Tahun sinkronisasi harus antara 2020 dan 2035.');
        }

        $items = $this->fetchIndonesianHolidays($year);

        if ($items === null) {
            return back()->with('error', 'Gagal terhubung ke API hari libur nasional Indonesia. Periksa koneksi internet server atau tambahkan tanggal libur secara manual.');
        }

        if ($items === []) {
            return back()->with('warning', "Tidak ada data hari libur nasional yang ditemukan untuk tahun {$year}.");
        }

        $syncedCount = 0;
        foreach ($items as $item) {
            Holiday::updateOrCreate(
                ['date' => $item['date']],
                [
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'is_national' => true,
                ]
            );
            $syncedCount++;
        }

        return back()->with('success', "Berhasil menyinkronkan {$syncedCount} hari libur nasional tahun {$year}.");
    }

    /**
     * Ambil daftar libur nasional Indonesia dari API publik dengan fallback.
     *
     * @return array<int, array{date: string, title: string, description: string}>|null
     */
    private function fetchIndonesianHolidays(int $year): ?array
    {
        $endpoints = [
            "https://api-harilibur.vercel.app/api?year={$year}",
            "https://dayoffapi.vercel.app/api?year={$year}",
            "https://libur.deno.dev/api?year={$year}",
        ];

        $anySuccess = false;

        foreach ($endpoints as $url) {
            try {
                $response = Http::timeout(10)->acceptJson()->get($url);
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

    private function pastikanAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof HasRole && $user->getRole() === 'admin', 403);
    }
}
