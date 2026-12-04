<?php

namespace App\Http\Controllers;

use App\Contracts\HasRole;
use App\Models\Absensi;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Services\AturanAbsensi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pengajuan izin/sakit oleh siswa. Persetujuan dilakukan admin (AdminIzinController).
 */
class SiswaIzinController extends SiswaBaseController
{
    public function index()
    {
        $siswa = $this->siswaLogin();
        $aturan = AturanAbsensi::dariConfig()->izin();

        $pengajuans = PengajuanIzin::where('nisn', $siswa->nisn)
            ->latest()
            ->paginate(10);

        $isFinished = $this->isMagangSelesai($siswa);

        return view('siswa.izin', compact('pengajuans', 'aturan', 'isFinished'));
    }

    public function store(Request $request)
    {
        $siswa = $this->siswaLogin();

        if ($this->isMagangSelesai($siswa)) {
            return back()->with('error', 'Masa magang Anda telah berakhir.');
        }

        $maksKb = AturanAbsensi::dariConfig()->izin()['lampiran_maks_kb'];

        $validated = $request->validate([
            'jenis' => 'required|in:izin,sakit',
            'tanggal_mulai' => 'required|date_format:Y-m-d',
            'tanggal_selesai' => 'required|date_format:Y-m-d|after_or_equal:tanggal_mulai',
            'alasan' => 'required|string|max:1000',
            'lampiran' => "required|file|mimes:jpg,jpeg,png,pdf|max:{$maksKb}",
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'lampiran.max' => 'Ukuran lampiran maksimal '.($maksKb / 1024).' MB.',
            'lampiran.mimes' => 'Lampiran harus berupa foto (JPG/PNG) atau PDF.',
        ]);

        $aturan = AturanAbsensi::dariConfig();
        $mulai = Carbon::parse($validated['tanggal_mulai']);
        $selesai = Carbon::parse($validated['tanggal_selesai']);

        $cek = $aturan->cekRentangIzin($mulai, $selesai, Carbon::today());
        if (! $cek['boleh']) {
            return back()->withInput()->with('error', $cek['pesan']);
        }

        if ($pesan = $this->cekMasaMagang($siswa, $mulai, $selesai)) {
            return back()->withInput()->with('error', $pesan);
        }

        // Tidak boleh bertumpuk dengan izin lain yang masih menunggu / sudah disetujui.
        $bentrokIzin = PengajuanIzin::where('nisn', $siswa->nisn)
            ->whereIn('status', ['pending', 'disetujui'])
            ->whereDate('tanggal_mulai', '<=', $selesai)
            ->whereDate('tanggal_selesai', '>=', $mulai)
            ->exists();

        if ($bentrokIzin) {
            return back()->withInput()->with('error', 'Sudah ada pengajuan izin lain pada rentang tanggal tersebut.');
        }

        // Tidak boleh izin di hari yang sudah ada absensinya (mis. sudah absen masuk).
        $sudahAbsen = Absensi::where('nisn', $siswa->nisn)
            ->whereIn('tanggal', $aturan->hariKerjaAntara($mulai, $selesai))
            ->orderBy('tanggal')
            ->pluck('tanggal');

        if ($sudahAbsen->isNotEmpty()) {
            $daftar = $sudahAbsen->map(fn ($t) => Carbon::parse($t)->translatedFormat('d M Y'))->implode(', ');

            return back()->withInput()->with('error', "Anda sudah punya data absensi pada: {$daftar}.");
        }

        // Disk "local" = privat; lampiran hanya dibuka lewat route berotorisasi.
        $path = $request->file('lampiran')->store('izin', 'local');

        PengajuanIzin::create([
            'nisn' => $siswa->nisn,
            'jenis' => $validated['jenis'],
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'alasan' => $validated['alasan'],
            'lampiran' => $path,
        ]);

        return redirect()->route('siswa.izin')
            ->with('success', 'Pengajuan izin terkirim dan menunggu persetujuan admin.');
    }

    /** Pastikan yang login adalah siswa; role lain ditolak. */
    private function siswaLogin(): Siswa
    {
        $user = Auth::user();
        abort_unless($user instanceof HasRole && $user->getRole() === 'siswa', 403);

        return $user;
    }

    private function cekMasaMagang(Siswa $siswa, Carbon $mulai, Carbon $selesai): ?string
    {
        if ($siswa->tgl_mulai_magang && $mulai->lt(Carbon::parse($siswa->tgl_mulai_magang)->startOfDay())) {
            return 'Tanggal izin sebelum masa magang dimulai.';
        }

        if ($siswa->tgl_selesai_magang && $selesai->gt(Carbon::parse($siswa->tgl_selesai_magang)->startOfDay())) {
            return 'Tanggal izin melewati akhir masa magang.';
        }

        return null;
    }
}
