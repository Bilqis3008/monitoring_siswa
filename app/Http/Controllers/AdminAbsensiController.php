<?php

namespace App\Http\Controllers;

use App\Contracts\HasRole;
use App\Models\Absensi;
use App\Models\PerubahanAbsensi;
use App\Models\Siswa;
use App\Services\AturanAbsensi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Koreksi absensi oleh admin. Setiap perubahan wajib beralasan dan dicatat
 * di tabel perubahan_absensi (siapa, kapan, data lama -> baru).
 */
class AdminAbsensiController extends Controller
{
    private const STATUS = ['hadir', 'terlambat', 'izin', 'sakit', 'alpa'];

    /** Pilih siswa + bulan, lalu tampilkan semua hari kerja beserta data absensinya. */
    public function index(Request $request)
    {
        $this->pastikanAdmin();

        $siswas = Siswa::orderBy('nama')->get(['nisn', 'nama', 'sekolah']);
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan'))
            ? $request->query('bulan')
            : now()->format('Y-m');

        $siswa = $request->filled('nisn') ? Siswa::where('nisn', $request->query('nisn'))->first() : null;
        $hari = collect();

        if ($siswa) {
            $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfDay();
            $akhir = $awal->copy()->endOfMonth()->min(Carbon::today());

            $records = Absensi::where('nisn', $siswa->nisn)
                ->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
                ->get()
                ->keyBy(fn ($a) => Carbon::parse($a->tanggal)->toDateString());

            // Hari kerja s.d. hari ini + hari lain yang kebetulan punya data (mis. absen di hari libur).
            $tanggal = collect(AturanAbsensi::dariConfig()->hariKerjaAntara($awal, $akhir))
                ->merge($records->keys())
                ->unique()
                ->sortDesc();

            $hari = $tanggal->map(fn ($t) => ['tanggal' => $t, 'absensi' => $records->get($t)])->values();
        }

        return view('admin.absensi', compact('siswas', 'siswa', 'bulan', 'hari'));
    }

    public function edit(string $nisn, string $tanggal)
    {
        $this->pastikanAdmin();
        [$siswa, $tgl] = $this->siswaDanTanggal($nisn, $tanggal);

        $absensi = Absensi::where('nisn', $nisn)->whereDate('tanggal', $tgl)->first();
        $riwayat = PerubahanAbsensi::with('admin:id_admin,nama')
            ->where('nisn', $nisn)
            ->whereDate('tanggal', $tgl)
            ->latest()
            ->get();

        return view('admin.absensiEdit', [
            'siswa' => $siswa,
            'tanggal' => $tgl,
            'absensi' => $absensi,
            'riwayat' => $riwayat,
            'daftarStatus' => self::STATUS,
        ]);
    }

    public function update(Request $request, string $nisn, string $tanggal)
    {
        $this->pastikanAdmin();
        [$siswa, $tgl] = $this->siswaDanTanggal($nisn, $tanggal);

        $data = $request->validate([
            'status' => 'required|in:'.implode(',', self::STATUS),
            'jam_masuk' => 'nullable|required_if:status,hadir,terlambat|date_format:H:i',
            'jam_pulang' => 'nullable|date_format:H:i|after:jam_masuk',
            'keterangan' => 'nullable|string|max:500',
            'alasan' => 'required|string|max:500',
        ], [
            'jam_masuk.required_if' => 'Jam masuk wajib diisi untuk status hadir/terlambat.',
            'jam_pulang.after' => 'Jam pulang harus setelah jam masuk.',
            'alasan.required' => 'Alasan perubahan wajib diisi.',
        ]);

        $baru = [
            'status' => $data['status'],
            'jam_masuk' => $data['jam_masuk'] ?? null,
            'jam_pulang' => $data['jam_pulang'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
        ];

        $berubah = DB::transaction(function () use ($nisn, $tgl, $baru, $data) {
            $absensi = Absensi::where('nisn', $nisn)->whereDate('tanggal', $tgl)->lockForUpdate()->first();

            $lama = $absensi ? [
                'status' => $absensi->status,
                'jam_masuk' => $absensi->jam_masuk ? substr($absensi->jam_masuk, 0, 5) : null,
                'jam_pulang' => $absensi->jam_pulang ? substr($absensi->jam_pulang, 0, 5) : null,
                'keterangan' => $absensi->keterangan,
            ] : null;

            if (PerubahanAbsensi::bedakan($lama, $baru) === []) {
                return false;
            }

            $nilai = [
                'status' => $baru['status'],
                'jam_masuk' => $baru['jam_masuk'] ? $baru['jam_masuk'].':00' : null,
                'jam_pulang' => $baru['jam_pulang'] ? $baru['jam_pulang'].':00' : null,
                'keterangan' => $baru['keterangan'],
            ];

            if ($absensi) {
                $absensi->update($nilai);
            } else {
                $absensi = Absensi::create($nilai + ['nisn' => $nisn, 'tanggal' => $tgl->toDateString()]);
            }

            PerubahanAbsensi::create([
                'id_absensi' => $absensi->getKey(),
                'nisn' => $nisn,
                'tanggal' => $tgl->toDateString(),
                // getKey(), bukan Auth::id(): provider multi-role mengembalikan "admin_4"
                'id_admin' => Auth::user()->getKey(),
                'alasan' => $data['alasan'],
                'data_lama' => $lama,
                'data_baru' => $baru,
            ]);

            return true;
        });

        $kembali = redirect()->route('admin.absensi.edit', [$nisn, $tgl->toDateString()]);

        return $berubah
            ? $kembali->with('success', 'Absensi '.$siswa->nama.' tanggal '.$tgl->translatedFormat('d M Y').' diperbarui.')
            : $kembali->with('error', 'Tidak ada data yang berubah.');
    }

    private function pastikanAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof HasRole && $user->getRole() === 'admin', 403);
    }

    /** @return array{0: Siswa, 1: Carbon} */
    private function siswaDanTanggal(string $nisn, string $tanggal): array
    {
        $siswa = Siswa::where('nisn', $nisn)->firstOrFail();

        try {
            $tgl = Carbon::createFromFormat('!Y-m-d', $tanggal);
        } catch (\Throwable) {
            abort(404);
        }
        // Tolak tanggal yang "meluap", mis. 2026-02-31 -> 2026-03-03.
        abort_if(! $tgl || $tgl->format('Y-m-d') !== $tanggal, 404);
        abort_if($tgl->gt(Carbon::today()), 422, 'Tidak bisa mengubah absensi untuk tanggal yang belum terjadi.');

        return [$siswa, $tgl];
    }
}
