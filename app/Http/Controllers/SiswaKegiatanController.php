<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Holiday;
use App\Models\LokasiAbsensi;
use App\Services\AturanAbsensi;
use App\Services\NationalHolidayService;
use App\Services\NotifikasiAbsensi;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SiswaKegiatanController extends SiswaBaseController
{
    /**
     * Menampilkan halaman Absensi dan Kegiatan (Logbook).
     */
    public function absensiKegiatan(Request $request)
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();

        // Fetch merged attendance data (including dynamic Alphas)
        // We limit to 5 records for the preview
        $absensis = $this->getFullAttendanceData($user)
            ->sortByDesc('tanggal')
            ->take(5);

        // LIMIT: 5 entries for logbooks on main page
        $logbooks = $this->getFullLogbookData($user)
            ->sortByDesc('tanggal')
            ->take(5);

        $aturan = AturanAbsensi::dariConfig();
        $now = Carbon::now(config('absensi.timezone'));
        $today = $now->toDateString();
        $absensiHariIni = $user->absensis()->whereDate('tanggal', $today)->first();
        $logbookHariIni = $user->logbooks()->whereDate('tanggal', $today)->first();
        $isFinished = $this->isMagangSelesai($user);

        $liburHariIni = $aturan->infoLibur($now);
        $weekendOff = $aturan->isWeekendOff();

        // Kalender bulanan siswa (gunakan rentang tanggal penuh YYYY-MM-DD agar aman saat ganti bulan/tahun)
        $tz = config('absensi.timezone', 'Asia/Jakarta');
        $calBulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan'))
            ? (string) $request->query('bulan')
            : $now->format('Y-m');
        $calMonthStart = Carbon::createFromFormat('Y-m-d', $calBulan . '-01', $tz)->startOfDay();
        $calMonthEnd = $calMonthStart->copy()->endOfMonth()->startOfDay();
        $calMonthStartStr = $calMonthStart->toDateString();
        $calMonthEndStr = $calMonthEnd->toDateString();

        app(NationalHolidayService::class)->ensureRangeSynced($calMonthStartStr, $calMonthEndStr);

        $holidaysInMonth = Holiday::mapBetween($calMonthStartStr, $calMonthEndStr);
        $absensiInMonth = $user->absensis()
            ->whereBetween('tanggal', [$calMonthStartStr, $calMonthEndStr])
            ->get()
            ->keyBy(fn ($a) => Carbon::parse($a->tanggal)->toDateString());

        $internStartStr = $user->tgl_mulai_magang ? Carbon::parse($user->tgl_mulai_magang, $tz)->toDateString() : null;
        $internEndStr = $user->tgl_selesai_magang ? Carbon::parse($user->tgl_selesai_magang, $tz)->toDateString() : null;

        $calendarDays = [];
        $leadingEmpty = $calMonthStart->dayOfWeekIso - 1;
        for ($i = 0; $i < $leadingEmpty; $i++) {
            $calendarDays[] = null;
        }

        $rekapBulanIni = ['hadir' => 0, 'izin_sakit' => 0, 'alpa' => 0, 'libur' => 0];
        $cursor = $calMonthStart->copy();

        while (($dateStr = $cursor->toDateString()) <= $calMonthEndStr) {
            $holiday = $holidaysInMonth->get($dateStr);
            $absen = $absensiInMonth->get($dateStr);
            $isHariKerja = $aturan->isHariKerja($cursor);
            $isOffDay = ! $isHariKerja;
            $withinInternship = $internStartStr && $dateStr >= $internStartStr && (! $internEndStr || $dateStr <= $internEndStr);
            $isAlpa = ! $absen && $isHariKerja && $dateStr < $today && $withinInternship;

            if ($absen) {
                if (in_array($absen->status, ['hadir', 'terlambat'], true)) {
                    $rekapBulanIni['hadir']++;
                } elseif (in_array($absen->status, ['izin', 'sakit'], true)) {
                    $rekapBulanIni['izin_sakit']++;
                } elseif ($absen->status === 'alpa') {
                    $rekapBulanIni['alpa']++;
                }
            } elseif ($isAlpa) {
                $rekapBulanIni['alpa']++;
            }

            if ($isOffDay) {
                $rekapBulanIni['libur']++;
            }

            $calendarDays[] = [
                'date' => $dateStr,
                'day' => $cursor->day,
                'is_today' => $dateStr === $today,
                'is_weekend' => $cursor->isWeekend(),
                'is_off' => $isOffDay,
                'holiday' => $holiday,
                'absensi' => $absen,
                'is_alpa' => $isAlpa,
            ];

            $cursor->addDay();
        }

        // Teks jadwal di tombol absen diambil dari config/absensi.php
        $jadwalMasuk = $aturan->jadwalMasuk();
        $jadwalPulang = $aturan->jadwalPulang();

        // Riwayat Absensi Manual (dulu halaman "Lupa Isi")
        $pengajuans = \App\Models\PengajuanSiswa::where('nisn', $user->nisn)
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return view('siswa.absensiKegiatan', compact(
            'user',
            'absensis',
            'logbooks',
            'absensiHariIni',
            'logbookHariIni',
            'isFinished',
            'jadwalMasuk',
            'jadwalPulang',
            'liburHariIni',
            'weekendOff',
            'calMonthStart',
            'calendarDays',
            'holidaysInMonth',
            'rekapBulanIni',
            'pengajuans'
        ));
    }

    /**
     * Ambil detail riwayat absensi via AJAX (Paginated).
     */
    public function getAbsensiDetail(Request $request)
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();

        $perPage = 5;
        $page = $request->query('page', 1);

        $allData = $this->getFullAttendanceData($user)
            ->sortByDesc('tanggal')
            ->values();

        $data = $allData->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->map(function($item) {
                return [
                    'day' => Carbon::parse($item->tanggal)->translatedFormat('l'),
                    'date' => Carbon::parse($item->tanggal)->translatedFormat('d M Y'),
                    'jam_masuk' => $item->jam_masuk ? Carbon::parse($item->jam_masuk)->format('H:i') : '-',
                    'jam_pulang' => $item->jam_pulang ? Carbon::parse($item->jam_pulang)->format('H:i') : '-',
                    'status' => ucfirst($item->status ?? 'hadir'),
                    // URL lewat route berotorisasi, bukan path file mentah
                    'foto_masuk' => ! empty($item->foto_masuk) ? route('absensi.foto', [$item->id_absensi, 'masuk']) : null,
                    'foto_pulang' => ! empty($item->foto_pulang) ? route('absensi.foto', [$item->id_absensi, 'pulang']) : null,
                    'verifikasi' => $item->verifikasi ?? 'verified',
                ];
            })->values();

        return response()->json([
            'data' => $data,
            'current_page' => (int)$page,
            'has_more' => $allData->count() > ($page * $perPage)
        ]);
    }

    /**
     * Ambil detail riwayat logbook via AJAX (Paginated).
     */
    public function getLogbookDetail(Request $request)
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();

        $perPage = 5; // Logbook typically takes more space
        $page = $request->query('page', 1);

        $allData = $this->getFullLogbookData($user)
            ->sortByDesc('tanggal')
            ->values();

        $data = $allData->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->map(function($item) {
                return [
                    'day' => Carbon::parse($item->tanggal)->translatedFormat('l'),
                    'date' => Carbon::parse($item->tanggal)->translatedFormat('d M Y'),
                    'jam' => $item->created_at ? Carbon::parse($item->created_at)->format('H:i') : '-',
                    'kegiatan' => $item->kegiatan,
                    'status' => $item->status ?? 'pending',
                    'catatan' => $item->catatan_pembimbing ?? '-'
                ];
            })->values();

        return response()->json([
            'data' => $data,
            'current_page' => (int)$page,
            'has_more' => $allData->count() > ($page * $perPage)
        ]);
    }

    /**
     * Simpan Absensi Siswa (masuk / pulang) dengan validasi jam dan lokasi.
     *
     * Urutan cek: masa magang -> input -> data hari ini -> jam & hari kerja -> radius lokasi.
     * Semua cek dilakukan di server; pengecekan di browser hanya untuk kenyamanan.
     */
    public function storeAbsensi(Request $request)
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();

        if ($this->isMagangSelesai($user)) {
            return $this->gagal('Masa magang Anda telah berakhir. Anda tidak dapat melakukan absensi lagi.', 403);
        }

        $request->validate([
            'type' => 'required|in:masuk,pulang',
            // GPS wajib: tanpa koordinat, radius tidak bisa dicek, jadi absen ditolak.
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            // Foto kamera sudah dikompres di browser (JPEG, ratusan KB); 2 MB batas aman.
            'foto' => 'required|image|mimes:jpeg,jpg|max:2048',
        ], [
            'latitude.required' => 'Lokasi GPS wajib aktif untuk absen.',
            'longitude.required' => 'Lokasi GPS wajib aktif untuk absen.',
            'latitude.numeric' => 'Data lokasi GPS tidak valid.',
            'latitude.between' => 'Data lokasi GPS tidak valid.',
            'longitude.numeric' => 'Data lokasi GPS tidak valid.',
            'longitude.between' => 'Data lokasi GPS tidak valid.',
        ]);

        $aturan = AturanAbsensi::dariConfig();
        $now = Carbon::now(config('absensi.timezone'));
        $today = $now->toDateString();
        $lat = (float) $request->latitude;
        $lng = (float) $request->longitude;

        $existing = $user->absensis()->whereDate('tanggal', $today)->first();

        // Hari yang sudah tercatat izin/sakit (disetujui admin) tidak perlu absen.
        if ($existing && in_array($existing->status, ['izin', 'sakit'], true)) {
            return $this->gagal('Hari ini Anda tercatat '.$existing->status.', tidak perlu absen.');
        }

        // ---------- ABSEN MASUK ----------
        if ($request->type === 'masuk') {
            if ($existing) {
                return $this->gagal('Anda sudah melakukan absen masuk hari ini.');
            }

            $cekJam = $aturan->cekMasuk($now);
            if (! $cekJam['boleh']) {
                return $this->gagal($cekJam['pesan']);
            }

            $lokasi = $this->cekLokasi($lat, $lng);
            if ($error = $this->errorLokasi($lokasi)) {
                return $error;
            }

            // Disk "local" = storage/app/private, tidak bisa dibuka lewat URL publik.
            $path = $request->file('foto')->store('absensi/masuk', 'local');

            try {
                $absensi = $user->absensis()->create([
                    'tanggal' => $today,
                    'jam_masuk' => $now->toTimeString(),
                    'foto_masuk' => $path,
                    'status' => $cekJam['status'],
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'jarak_meter' => $lokasi['jarak'],
                ]);
            } catch (UniqueConstraintViolationException $e) {
                // Klik ganda: request kedua ditahan oleh unique (nisn, tanggal) di database.
                Storage::disk('local')->delete($path);

                return $this->gagal('Anda sudah melakukan absen masuk hari ini.');
            }

            // WA ke orang tua & guru (sesuai WA_MODE); gagal kirim tidak membatalkan absen.
            app(NotifikasiAbsensi::class)->absenMasuk($user, $absensi);

            return response()->json([
                'success' => true,
                'message' => 'Absen berhasil dicatat sebagai '.ucfirst($cekJam['status']).'!',
                'distance' => round($lokasi['jarak']),
            ]);
        }

        // ---------- ABSEN PULANG ----------
        if (! $existing) {
            return $this->gagal('Anda belum melakukan absen masuk hari ini.');
        }
        if ($existing->jam_pulang) {
            return $this->gagal('Anda sudah melakukan absen pulang hari ini.');
        }

        $cekJam = $aturan->cekPulang($now);
        if (! $cekJam['boleh']) {
            return $this->gagal($cekJam['pesan']);
        }

        $lokasi = $this->cekLokasi($lat, $lng);
        if ($error = $this->errorLokasi($lokasi)) {
            return $error;
        }

        $path = $request->file('foto')->store('absensi/pulang', 'local');

        // whereNull('jam_pulang') memastikan klik ganda tidak menimpa absen pulang pertama.
        // Lokasi pulang disimpan di kolom *_pulang supaya lokasi masuk tidak tertimpa.
        $terupdate = Absensi::whereKey($existing->getKey())
            ->whereNull('jam_pulang')
            ->update([
                'jam_pulang' => $now->toTimeString(),
                'foto_pulang' => $path,
                'latitude_pulang' => $lat,
                'longitude_pulang' => $lng,
                'jarak_meter_pulang' => $lokasi['jarak'],
            ]);

        if ($terupdate === 0) {
            Storage::disk('local')->delete($path);

            return $this->gagal('Anda sudah melakukan absen pulang hari ini.');
        }

        app(NotifikasiAbsensi::class)->absenPulang($user, $existing->refresh());

        return response()->json([
            'success' => true,
            'message' => 'Absen pulang berhasil!',
            'distance' => round($lokasi['jarak']),
        ]);
    }

    /**
     * Cari lokasi aktif terdekat dari koordinat siswa.
     *
     * @return array{valid: bool, jarak: float, nama: string}|null  null jika admin belum mengatur lokasi.
     */
    private function cekLokasi(float $lat, float $lng): ?array
    {
        $terdekat = null;

        foreach (LokasiAbsensi::where('is_active', true)->get() as $lok) {
            $jarak = $this->calculateDistance($lat, $lng, (float) $lok->latitude, (float) $lok->longitude);

            if ($jarak <= $lok->radius) {
                return ['valid' => true, 'jarak' => $jarak, 'nama' => $lok->nama_lokasi];
            }

            if ($terdekat === null || $jarak < $terdekat['jarak']) {
                $terdekat = ['valid' => false, 'jarak' => $jarak, 'nama' => $lok->nama_lokasi];
            }
        }

        return $terdekat;
    }

    /** Ubah hasil cekLokasi menjadi response error, atau null jika lokasi valid. */
    private function errorLokasi(?array $lokasi)
    {
        if ($lokasi === null) {
            return $this->gagal('Lokasi kantor belum diatur oleh admin. Silakan hubungi admin.', 422);
        }

        if (! $lokasi['valid']) {
            return response()->json([
                'success' => false,
                'message' => "Anda berada di luar radius {$lokasi['nama']} (".round($lokasi['jarak']).'m). Silakan mendekat ke lokasi.',
                'distance' => round($lokasi['jarak']),
            ], 403);
        }

        return null;
    }

    private function gagal(string $pesan, int $status = 400)
    {
        return response()->json(['success' => false, 'message' => $pesan], $status);
    }

    /**
     * Simpan Logbook Siswa.
     */
    public function storeLogbook(Request $request)
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();

        if ($this->isMagangSelesai($user)) {
            return back()->with('error', 'Masa magang Anda telah berakhir. Anda tidak dapat mengisi logbook lagi.');
        }

        $todayString = Carbon::now()->toDateString();

        // Check if already filled today
        $existing = $user->logbooks()->whereDate('tanggal', $todayString)->first();
        if ($existing) {
            return back()->with('error', 'Anda sudah mengisi kegiatan untuk hari ini.')->with('active_tab', 'logbook');
        }

        $validated = $request->validate([
            'tanggal' => ['nullable', 'date'],
            'kegiatan' => ['required', 'string'],
            'foto' => ['nullable', 'image', 'max:2048'], // Max 2MB
        ]);

        $tanggal = $validated['tanggal'] ?? $todayString;

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('logbooks', 'public');
        }

        $user->logbooks()->create([
            'tanggal' => $tanggal,
            'kegiatan' => $validated['kegiatan'],
            'foto' => $fotoPath,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Logbook berhasil disimpan.')->with('active_tab', 'logbook');
    }
}
