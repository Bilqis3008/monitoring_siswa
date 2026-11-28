<?php

namespace App\Http\Controllers;

use App\Contracts\HasRole;
use App\Models\Absensi;
use App\Models\PengajuanIzin;
use App\Services\AturanAbsensi;
use App\Services\NotifikasiAbsensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Persetujuan pengajuan izin/sakit siswa oleh admin.
 * Saat disetujui, setiap hari kerja dalam rentang dicatat di tabel absensi
 * dengan status izin/sakit (verifikasi = verified).
 */
class AdminIzinController extends Controller
{
    private const FILTER = ['pending', 'disetujui', 'ditolak', 'semua'];

    public function index(Request $request)
    {
        $this->pastikanAdmin();

        $filter = in_array($request->query('status'), self::FILTER, true) ? $request->query('status') : 'pending';

        $pengajuans = PengajuanIzin::with(['siswa:nisn,nama,sekolah', 'admin:id_admin,nama'])
            ->when($filter !== 'semua', fn ($q) => $q->where('status', $filter))
            ->orderByRaw("status = 'pending' desc")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $jumlahPending = PengajuanIzin::where('status', 'pending')->count();

        return view('admin.izin', compact('pengajuans', 'filter', 'jumlahPending'));
    }

    public function setujui(Request $request, PengajuanIzin $izin)
    {
        Gate::authorize('proses', $izin); // admin & masih pending

        $data = $request->validate(['catatan_admin' => 'nullable|string|max:500']);

        $aturan = AturanAbsensi::dariConfig();
        $dilewati = [];

        $hasil = DB::transaction(function () use ($izin, $data, $aturan, &$dilewati) {
            // Kunci baris supaya dua admin tidak memproses pengajuan yang sama bersamaan.
            $izin = PengajuanIzin::whereKey($izin->getKey())->lockForUpdate()->firstOrFail();
            if (! $izin->isPending()) {
                return null; // sudah diproses admin lain di sela-sela
            }

            $keterangan = Str::limit('Izin disetujui admin: '.$izin->alasan, 250);

            foreach ($aturan->hariKerjaAntara($izin->tanggal_mulai, $izin->tanggal_selesai) as $tanggal) {
                $absensi = Absensi::firstOrCreate(
                    ['nisn' => $izin->nisn, 'tanggal' => $tanggal],
                    ['status' => $izin->jenis, 'verifikasi' => 'verified', 'keterangan' => $keterangan]
                );

                // Hari yang sudah ada absensinya (mis. sempat absen masuk) tidak ditimpa.
                if (! $absensi->wasRecentlyCreated) {
                    $dilewati[] = $tanggal;
                }
            }

            $izin->forceFill([
                'status' => 'disetujui',
                'catatan_admin' => $data['catatan_admin'] ?? null,
                'diproses_oleh' => Auth::user()->getKey(), // bukan Auth::id(): provider multi-role mengembalikan "admin_4"
                'diproses_pada' => now(),
            ])->save();

            return $izin;
        });

        if ($hasil === null) {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        if ($hasil->siswa) {
            app(NotifikasiAbsensi::class)->izinDisetujui($hasil->siswa, $hasil);
        }

        $pesan = "Izin {$hasil->siswa?->nama} disetujui.";
        if ($dilewati !== []) {
            $pesan .= ' Tanggal yang sudah ada absensinya tidak diubah: '.implode(', ', $dilewati).'.';
        }

        return back()->with('success', $pesan);
    }

    public function tolak(Request $request, PengajuanIzin $izin)
    {
        Gate::authorize('proses', $izin);

        $data = $request->validate(
            ['catatan_admin' => 'required|string|max:500'],
            ['catatan_admin.required' => 'Tuliskan alasan penolakan agar siswa tahu apa yang perlu diperbaiki.']
        );

        // Update bersyarat: hanya berhasil jika masih pending (aman dari klik ganda).
        $terupdate = PengajuanIzin::whereKey($izin->getKey())
            ->where('status', 'pending')
            ->update([
                'status' => 'ditolak',
                'catatan_admin' => $data['catatan_admin'],
                'diproses_oleh' => Auth::user()->getKey(), // bukan Auth::id(): provider multi-role mengembalikan "admin_4"
                'diproses_pada' => now(),
            ]);

        return $terupdate
            ? back()->with('success', "Izin {$izin->siswa?->nama} ditolak.")
            : back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
    }

    private function pastikanAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof HasRole && $user->getRole() === 'admin', 403);
    }
}
