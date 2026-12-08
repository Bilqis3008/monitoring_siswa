<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\KonfigurasiLaporan;
use App\Models\Siswa;
use App\Services\AturanAbsensi;
use App\Services\NationalHolidayService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SiswaLaporanController extends SiswaBaseController
{
    /**
     * Menampilkan halaman Laporan Siswa.
     */
    public function laporan()
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();


        // Laporan Akhir
        $laporanAkhir = $user->laporanAkhir;

        // Rekap Absensi (Keseluruhan - Dari awal magang)
        $absensiData = $this->getFullAttendanceData($user);

        $rekapAbsensi = [
            'hadir' => $absensiData->whereIn('status', ['hadir', 'terlambat'])->count(),
            'izin' => $absensiData->where('status', 'izin')->count(),
            'sakit' => $absensiData->where('status', 'sakit')->count(),
            'alpa' => $absensiData->where('status', 'alpa')->count(),
        ];

        // Penilaian (Hanya dari Pembimbing Lapangan)
        $penilaians = $user->penilaians()
            ->where('pemberi_nilai', '!=', 'Guru Pembimbing')
            ->with('penilaianDetails.kriteria')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('siswa.laporan', compact('user', 'laporanAkhir', 'rekapAbsensi', 'penilaians'));
    }

    /**
     * Mengunggah Laporan Akhir PKL.
     */
    public function uploadLaporanAkhir(Request $request)
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();

        $request->validate([
            'file_laporan' => 'required|file|mimes:pdf,doc,docx|max:5120', // Max 5MB
        ]);

        $file = $request->file('file_laporan');
        $filename = 'Laporan_Akhir_' . str_replace(' ', '_', $user->nama) . '_' . $user->nisn . '.' . $file->getClientOriginalExtension();
        
        $path = $file->storeAs('laporan_akhir', $filename, 'public');

        $user->laporanAkhirs()->create([
            'nisn' => $user->nisn,
            'file' => $path,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Laporan akhir berhasil diunggah.');
    }


    /**
     * Preview / Download Laporan Akhir.
     */
    public function previewLaporanAkhir(Request $request)
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();

        $laporanAkhir = $user->laporanAkhir;
        if (!$laporanAkhir) {
            return abort(404, 'Laporan tidak ditemukan.');
        }

        $path = storage_path('app/public/' . $laporanAkhir->file);
        if (!file_exists($path)) {
            return abort(404, 'File laporan tidak ditemukan.');
        }

        if ($request->has('download')) {
            return response()->download($path);
        }

        return response()->file($path);
    }

    /**
     * Download Jurnal Kegiatan Mingguan.
     */
    public function downloadJurnalMingguan(Request $request)
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();

        // Fetch logs including Alphas
        $logbooks = $this->getFullLogbookData($user)
            ->sortBy('tanggal')
            ->values();
        $user->load('pembimbing');

        // Jurnal Mingguan version (Table: No, Tanggal, Pembimbing Lapangan, Kegiatan, Status)
        $fileName = "Jurnal_Mingguan_{$user->nisn}_" . date('d_M_Y') . ".pdf";

        $pdf = Pdf::loadView('siswa.printJurnal', [
            'user' => $user,
            'logbooks' => $logbooks,
            'konfigurasi' => KonfigurasiLaporan::where('tipe_laporan', 'kegiatan_mingguan')->first()
        ]);
        
        if ($request->has('download')) {
            return $pdf->download($fileName);
        }
        return $pdf->stream($fileName);
    }

    /**
     * Download Rekap Absensi (Individu).
     */
    public function downloadRekapAbsensiIndividu(Request $request)
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();
        $tz = config('absensi.timezone', 'Asia/Jakarta');

        // Fetch attendance including dynamic Alphas (sudah mengecualikan tanggal merah/akhir pekan)
        $absensis = $this->getFullAttendanceData($user)
            ->sortBy(fn ($item) => Carbon::parse($item->tanggal, $tz)->toDateString())
            ->values();

        // Hitung juga ringkasannya
        $rekapAbsensi = [
            'hadir' => $absensis->whereIn('status', ['hadir', 'terlambat'])->count(),
            'izin' => $absensis->where('status', 'izin')->count(),
            'sakit' => $absensis->where('status', 'sakit')->count(),
            'alpa' => $absensis->where('status', 'alpa')->count(),
        ];

        $aturan = AturanAbsensi::dariConfig();
        $holidayGaps = [];

        if ($absensis->count() > 1) {
            for ($i = 1; $i < $absensis->count(); $i++) {
                $prevStr = Carbon::parse($absensis[$i - 1]->tanggal, $tz)->toDateString();
                $currStr = Carbon::parse($absensis[$i]->tanggal, $tz)->toDateString();
                $notes = $this->collectHolidayNotesBetween($prevStr, $currStr, $aturan, $tz);
                if ($notes !== []) {
                    $holidayGaps[$i] = $notes;
                }
            }
        }

        $fileName = "Rekap_Absensi_Individu_{$user->nisn}_" . date('d_M_Y') . ".pdf";
        $pdf = Pdf::loadView('siswa.rekapAbsensiIndividu', [
            'user' => $user,
            'absensis' => $absensis,
            'rekapAbsensi' => $rekapAbsensi,
            'holidayGaps' => $holidayGaps,
            'konfigurasi' => KonfigurasiLaporan::where('tipe_laporan', 'absensi_individu')->first(),
        ]);

        if ($request->has('download')) {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }

    /**
     * Kumpulkan catatan ringkas hari libur yang dilewati di antara dua tanggal absensi (format YYYY-MM-DD, eksklusif).
     *
     * @return string[]
     */
    private function collectHolidayNotesBetween(string $prevDateStr, string $currDateStr, AturanAbsensi $aturan, string $tz): array
    {
        $cursor = Carbon::createFromFormat('Y-m-d', $prevDateStr, $tz)->startOfDay()->addDay();
        $endExclusive = Carbon::createFromFormat('Y-m-d', $currDateStr, $tz)->startOfDay();

        $notes = [];
        $weekendRunStart = null;
        $weekendRunEnd = null;

        $flushWeekendRun = function () use (&$notes, &$weekendRunStart, &$weekendRunEnd) {
            if (! $weekendRunStart) {
                return;
            }
            $sLabel = $weekendRunStart->copy()->locale('id')->translatedFormat('d M Y');
            $sYmd = $weekendRunStart->toDateString();
            if ($weekendRunEnd && $weekendRunEnd->toDateString() !== $sYmd) {
                $eLabel = $weekendRunEnd->copy()->locale('id')->translatedFormat('d M Y');
                $eYmd = $weekendRunEnd->toDateString();
                $notes[] = "{$sLabel} s.d. {$eLabel} ({$sYmd} s/d {$eYmd}): Akhir Pekan Libur";
            } else {
                $notes[] = "{$sLabel} ({$sYmd}): Akhir Pekan Libur";
            }
            $weekendRunStart = null;
            $weekendRunEnd = null;
        };

        while ($cursor->lt($endExclusive)) {
            $info = $aturan->infoLibur($cursor);
            if ($info !== null) {
                if ($info['jenis'] === 'nasional') {
                    $flushWeekendRun();
                    $label = $cursor->copy()->locale('id')->translatedFormat('d M Y');
                    $notes[] = "{$label} ({$cursor->toDateString()}): {$info['title']}";
                } else {
                    if (! $weekendRunStart) {
                        $weekendRunStart = $cursor->copy();
                    }
                    $weekendRunEnd = $cursor->copy();
                }
            } else {
                $flushWeekendRun();
            }
            $cursor->addDay();
        }

        $flushWeekendRun();

        return $notes;
    }

    /**
     * Download Rekap Absensi (Berkelompok/Bulanan).
     */
    public function downloadRekapAbsensiKelompok(Request $request)
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();
        $tz = config('absensi.timezone', 'Asia/Jakarta');

        // Find the earliest and latest attendance record date for the group
        $groupNisns = function ($query) use ($user) {
            $query->select('nisn')->from('siswa')
                ->where('nisn_ketua', $user->nisn_ketua ?: $user->nisn)
                ->orWhere('nisn', $user->nisn_ketua ?: $user->nisn);
        };

        $firstAbsen = Absensi::whereIn('nisn', $groupNisns)->min('tanggal');
        $latestAbsen = Absensi::whereIn('nisn', $groupNisns)->max('tanggal');

        $startRange = $firstAbsen
            ? Carbon::parse($firstAbsen, $tz)->startOfMonth()->startOfDay()
            : Carbon::now($tz)->startOfMonth()->startOfDay();
        $endMonthStart = $latestAbsen
            ? Carbon::parse($latestAbsen, $tz)->startOfMonth()->startOfDay()
            : Carbon::now($tz)->startOfMonth()->startOfDay();
        $endRangeFull = $endMonthStart->copy()->endOfMonth()->toDateString();

        app(NationalHolidayService::class)->ensureRangeSynced($startRange->toDateString(), $endRangeFull);
        $aturan = AturanAbsensi::dariConfig();

        // Calculate months between start of first attendance and end of latest attendance
        $months = [];
        $current = $startRange->copy();

        while ($current->toDateString() <= $endMonthStart->toDateString()) {
            $month = $current->month;
            $year = $current->year;
            $monthStartStr = $current->toDateString();
            $monthEndStr = $current->copy()->endOfMonth()->toDateString();

            // Fetch all group members if any
            if ($user->nisn_ketua) {
                $anggota = Siswa::where('nisn_ketua', $user->nisn_ketua)->with(['absensis' => function ($q) use ($monthStartStr, $monthEndStr) {
                    $q->whereBetween('tanggal', [$monthStartStr, $monthEndStr]);
                }])->get();
            } else {
                $userClone = clone $user;
                $userClone->load(['absensis' => function ($q) use ($monthStartStr, $monthEndStr) {
                    $q->whereBetween('tanggal', [$monthStartStr, $monthEndStr]);
                }]);
                $anggota = collect([$userClone]);
            }

            // Catat daftar hari libur nasional di bulan ini (format YYYY-MM-DD) untuk keterangan laporan
            $monthHolidayNotes = [];
            $cursor = $current->copy();
            while (($dStr = $cursor->toDateString()) <= $monthEndStr) {
                $info = $aturan->infoLibur($cursor);
                if ($info && $info['jenis'] === 'nasional') {
                    $monthHolidayNotes[] = [
                        'date' => $dStr,
                        'label' => $cursor->copy()->locale('id')->translatedFormat('d M Y'),
                        'title' => $info['title'],
                    ];
                }
                $cursor->addDay();
            }

            $months[] = [
                'month' => $month,
                'year' => $year,
                'anggota' => $anggota,
                'daysInMonth' => $current->daysInMonth,
                'monthName' => $current->copy()->locale('id')->translatedFormat('F'),
                'holidayNotes' => $monthHolidayNotes,
            ];

            $current->addMonthsNoOverflow();
        }

        $fileName = "Rekap_Absensi_Kelompok_{$user->nisn}.pdf";

        $pdf = Pdf::loadView('siswa.rekapAbsensiKelompok', [
            'user' => $user,
            'months' => $months,
            'aturan' => $aturan,
            'konfigurasi' => KonfigurasiLaporan::where('tipe_laporan', 'absensi_kelompok')->first(),
        ]);

        if ($request->has('download')) {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }

    /**
     * Download Penilian Siswa.
     */
    public function cetakPenilaian(Request $request)
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();
        
        $penilaianId = $request->query('id_penilaian');
        
        if (!$penilaianId) {
            return back()->with('error', 'ID Penilaian tidak ditemukan.');
        }

        $penilaian = \App\Models\Penilaian::where('id_penilaian', $penilaianId)
            ->where('nisn', $user->nisn)
            ->with(['penilaianDetails.kriteria'])
            ->firstOrFail();

        $siswa = $user->load(['pembimbing', 'tahunAjaran']);
        $pembimbing = $siswa->pembimbing;

        $fileName = "Penilaian_{$siswa->nisn}_" . date('d_M_Y') . ".pdf";

        $pdf = Pdf::loadView('pembimbing.cetakPenilaian', [
            'siswa' => $siswa,
            'pembimbing' => $pembimbing,
            'penilaian' => $penilaian,
            'konfigurasi' => KonfigurasiLaporan::where('tipe_laporan', 'penilaian_pembimbing')->first()
        ]);
        
        if ($request->has('download')) {
            return $pdf->download($fileName);
        }
        return $pdf->stream($fileName);
    }

    /**
     * Cetak Sertifikat Magang Siswa.
     */
    public function cetakSertifikat(Request $request)
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();
        
        // Sertifikat tersedia jika sudah dinilai pembimbing atau status selesai
        $hasPembimbingPenilaian = $user->penilaians()->where('pemberi_nilai', 'Dosen Pembimbing')->exists() || !empty($user->predikat_nilai);

        $isEligible = ($user->status === 'selesai' && $hasPembimbingPenilaian)
            || !empty($user->predikat_nilai)
            || ($user->tgl_selesai_magang && \Carbon\Carbon::parse($user->tgl_selesai_magang)->isPast() && $hasPembimbingPenilaian);

        if (!$isEligible) {
            return back()->with('info', 'Sertifikat akan tersedia setelah Anda menyelesaikan magang dan mendapatkan penilaian lengkap dari Pembimbing Lapangan.');
        }

        $user->load(['pembimbing', 'tahunAjaran']);
        
        $fileName = "Sertifikat_Magang_{$user->nisn}.pdf";

        $pdf = app(\App\Services\Sertifikat\SertifikatPdf::class)->buat($user);
        
        if ($request->has('download')) {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }
}
