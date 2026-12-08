<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Services\AturanAbsensi;
use App\Services\NationalHolidayService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class SiswaBaseController extends Controller
{
    /**
     * Helper to calculate student internship progress percentage
     */
    protected function calculateProgress($user)
    {
        if (!$user->tgl_mulai_magang || !$user->tgl_selesai_magang) {
            return 0;
        }

        $start = Carbon::parse($user->tgl_mulai_magang);
        $end = Carbon::parse($user->tgl_selesai_magang);
        $now = Carbon::now();

        if ($now->lt($start)) return 0;
        if ($now->gt($end)) return 100;

        $totalDays = max(1, $start->diffInDays($end));
        $daysPassed = (int) $start->diffInDays($now);

        return min(100, round(($daysPassed / $totalDays) * 100));
    }

    /**
     * Helper to check if student's internship has ended.
     */
    protected function isMagangSelesai($user)
    {
        if ($user->status === 'selesai') {
            return true;
        }

        if ($user->tgl_selesai_magang) {
            // Selesai jika hari ini sudah melewati tanggal selesai (akhir hari)
            return Carbon::parse($user->tgl_selesai_magang)->endOfDay()->isPast();
        }

        return false;
    }

    /**
     * Helper to get full attendance history including "Alpha" for missing workdays.
     */
    protected function getFullAttendanceData($user, $startDate = null, $endDate = null)
    {
        $tz = config('absensi.timezone', 'Asia/Jakarta');
        $today = Carbon::now($tz)->startOfDay();
        $todayStr = $today->toDateString();

        // Internship bound dates (format YYYY-MM-DD)
        $internStart = $user->tgl_mulai_magang ? Carbon::parse($user->tgl_mulai_magang, $tz)->startOfDay() : null;
        $internEnd   = $user->tgl_selesai_magang ? Carbon::parse($user->tgl_selesai_magang, $tz)->startOfDay() : null;
        $internStartStr = $internStart?->toDateString();
        $internEndStr   = $internEnd?->toDateString();

        // Jika siswa belum memiliki tanggal mulai magang atau tanggal mulai magang belum tiba, jangan buat riwayat alpa lampau
        if (! $internStartStr || $todayStr < $internStartStr) {
            return $user->absensis()->get();
        }

        $startStr = $startDate ? Carbon::parse($startDate, $tz)->toDateString() : $internStartStr;
        $endStr   = $endDate ? Carbon::parse($endDate, $tz)->toDateString() : $todayStr;

        // Batasi agar tidak melewati tanggal selesai magang
        if ($internEndStr && $endStr > $internEndStr) {
            $endStr = $internEndStr;
        }

        if ($startStr > $endStr) {
            return collect();
        }

        app(NationalHolidayService::class)->ensureRangeSynced($startStr, $endStr);

        $absensis = $user->absensis()
            ->whereBetween('tanggal', [$startStr, $endStr])
            ->get()
            ->keyBy(fn ($item) => Carbon::parse($item->tanggal)->toDateString());

        $aturan = AturanAbsensi::dariConfig();
        $fullHistory = [];
        $current = Carbon::createFromFormat('Y-m-d', $startStr, $tz)->startOfDay();

        while (($dateStr = $current->toDateString()) <= $endStr) {
            if (isset($absensis[$dateStr])) {
                $fullHistory[] = $absensis[$dateStr];
            } else {
                // Kecualikan hari libur/akhir pekan (weekend_off) dan hari berjalan/masa depan
                $inPeriod = $dateStr >= $internStartStr && (! $internEndStr || $dateStr <= $internEndStr);
                if ($aturan->isHariKerja($current) && $dateStr < $todayStr && $inPeriod) {
                    $fullHistory[] = (object) [
                        'tanggal'     => $dateStr,
                        'jam_masuk'   => null,
                        'jam_pulang'  => null,
                        'status'      => 'alpa',
                        'verifikasi'  => 'pending',
                        'foto_masuk'  => null,
                        'foto_pulang' => null,
                    ];
                }
            }
            $current->addDay();
        }

        return collect($fullHistory);
    }

    /**
     * Helper to get full logbook history including "Alpha" for missing entries.
     */
    protected function getFullLogbookData($user, $startDate = null, $endDate = null)
    {
        $tz = config('absensi.timezone', 'Asia/Jakarta');
        $today = Carbon::now($tz)->startOfDay();
        $todayStr = $today->toDateString();

        $internStart = $user->tgl_mulai_magang ? Carbon::parse($user->tgl_mulai_magang, $tz)->startOfDay() : null;
        $internEnd   = $user->tgl_selesai_magang ? Carbon::parse($user->tgl_selesai_magang, $tz)->startOfDay() : null;
        $internStartStr = $internStart?->toDateString();
        $internEndStr   = $internEnd?->toDateString();

        if (! $internStartStr || $todayStr < $internStartStr) {
            return $user->logbooks()->get();
        }

        $startStr = $startDate ? Carbon::parse($startDate, $tz)->toDateString() : $internStartStr;
        $endStr   = $endDate ? Carbon::parse($endDate, $tz)->toDateString() : $todayStr;

        if ($internEndStr && $endStr > $internEndStr) {
            $endStr = $internEndStr;
        }

        if ($startStr > $endStr) {
            return collect();
        }

        app(NationalHolidayService::class)->ensureRangeSynced($startStr, $endStr);

        $logbooks = $user->logbooks()
            ->whereBetween('tanggal', [$startStr, $endStr])
            ->get()
            ->keyBy(fn ($item) => Carbon::parse($item->tanggal)->toDateString());

        $aturan = AturanAbsensi::dariConfig();
        $fullHistory = [];
        $current = Carbon::createFromFormat('Y-m-d', $startStr, $tz)->startOfDay();

        while (($dateStr = $current->toDateString()) <= $endStr) {
            if (isset($logbooks[$dateStr])) {
                $fullHistory[] = $logbooks[$dateStr];
            } else {
                $inPeriod = $dateStr >= $internStartStr && (! $internEndStr || $dateStr <= $internEndStr);
                if ($aturan->isHariKerja($current) && $dateStr < $todayStr && $inPeriod) {
                    $fullHistory[] = (object) [
                        'tanggal'            => $dateStr,
                        'kegiatan'           => 'Alpha',
                        'status'             => 'pending',
                        'catatan_pembimbing' => '-',
                        'created_at'         => null,
                    ];
                }
            }
            $current->addDay();
        }

        return collect($fullHistory);
    }

    /**
     * Hitung jarak antara dua koordinat (Haversine Formula).
     * Hasil dalam satuan Meter.
     */
    protected function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // meter

        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return $angle * $earthRadius;
    }
}
