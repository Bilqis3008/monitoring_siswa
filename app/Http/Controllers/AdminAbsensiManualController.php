<?php

namespace App\Http\Controllers;

use App\Contracts\HasRole;
use App\Models\Absensi;
use App\Models\Logbook;
use App\Models\PengajuanSiswa;
use App\Services\AturanAbsensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Admin: menyetujui atau menolak pengajuan Absensi Manual (absensi / logbook yang terlewat) dari peserta.
 * Pembimbing lapangan tetap bisa memprosesnya lewat halaman pembimbing (kalau ada), jadi alurnya tidak dicabut.
 */
class AdminAbsensiManualController extends Controller
{
    private const FILTER = ['pending', 'valid', 'ditolak', 'semua'];

    public function index(Request $request)
    {
        $this->pastikanAdmin();

        $filter = in_array($request->query('status'), self::FILTER, true) ? $request->query('status') : 'pending';

        $pengajuans = PengajuanSiswa::with(['siswa:nisn,nama,sekolah', 'admin:id_admin,nama'])
            ->when($filter !== 'semua', fn ($q) => $q->where('status', $filter))
            ->orderByRaw("status = 'pending' desc")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $jumlahPending = PengajuanSiswa::where('status', 'pending')->count();

        return view('admin.absensiManual', compact('pengajuans', 'filter', 'jumlahPending'));
    }

    public function setujui(Request $request, int $id)
    {
        $this->pastikanAdmin();
        $data = $request->validate(['catatan_admin' => 'nullable|string|max:500']);

        $pesan = DB::transaction(function () use ($id, $data) {
            // Kunci baris supaya dua admin tidak memproses pengajuan yang sama bersamaan.
            $p = PengajuanSiswa::whereKey($id)->lockForUpdate()->firstOrFail();
            if (! $p->isPending()) {
                return ['error', 'Pengajuan ini sudah diproses.'];
            }

            $galat = $p->jenis === 'absensi' ? $this->catatAbsensi($p) : $this->catatLogbook($p);
            if ($galat !== null) {
                return ['error', $galat];
            }

            $p->forceFill([
                'status' => 'valid',
                'catatan_admin' => $data['catatan_admin'] ?? null,
                'diproses_oleh' => Auth::user()->getKey(),
                'diproses_pada' => now(),
            ])->save();

            return ['success', 'Pengajuan disetujui dan data sudah tercatat.'];
        });

        return back()->with($pesan[0], $pesan[1]);
    }

    public function tolak(Request $request, int $id)
    {
        $this->pastikanAdmin();
        $data = $request->validate(['catatan_admin' => 'required|string|max:500'], [
            'catatan_admin.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $ok = DB::transaction(function () use ($id, $data) {
            $p = PengajuanSiswa::whereKey($id)->lockForUpdate()->firstOrFail();
            if (! $p->isPending()) {
                return false;
            }

            $p->forceFill([
                'status' => 'ditolak',
                'catatan_admin' => $data['catatan_admin'],
                'diproses_oleh' => Auth::user()->getKey(),
                'diproses_pada' => now(),
            ])->save();

            return true;
        });

        return $ok
            ? back()->with('success', 'Pengajuan ditolak.')
            : back()->with('error', 'Pengajuan ini sudah diproses.');
    }

    /** Catat/perbarui absensi dari pengajuan. Mengembalikan pesan galat, atau null kalau berhasil. */
    private function catatAbsensi(PengajuanSiswa $p): ?string
    {
        $ada = Absensi::where('nisn', $p->nisn)->where('tanggal', $p->tanggal)->first();

        // Izin/sakit yang sudah disetujui tidak boleh tertimpa diam-diam; koreksi lewat halaman Koreksi Absensi.
        if ($ada && in_array($ada->status, ['izin', 'sakit'], true)) {
            return 'Tanggal ini sudah tercatat '.ucfirst($ada->status).'. Ubah lewat halaman Koreksi Absensi, atau tolak pengajuan ini.';
        }

        $jamMasuk = $p->jam_masuk ?: $ada?->jam_masuk;
        $status = $jamMasuk ? AturanAbsensi::dariConfig()->statusMasuk((string) $jamMasuk) : 'hadir';
        $keterangan = Str::limit('Absensi manual disetujui admin: '.$p->alasan_terlambat, 250);

        $nilai = [
            'jam_masuk' => $p->jam_masuk ?: $ada?->jam_masuk,
            'jam_pulang' => $p->jam_pulang ?: $ada?->jam_pulang,
            'status' => $status,
            'verifikasi' => 'verified',
            'keterangan' => $keterangan,
        ];

        if ($ada) {
            $ada->update($nilai);
        } else {
            Absensi::create(['nisn' => $p->nisn, 'tanggal' => $p->tanggal] + $nilai);
        }

        return null;
    }

    private function catatLogbook(PengajuanSiswa $p): ?string
    {
        $nilai = ['kegiatan' => $p->deskripsi, 'status' => 'verified', 'catatan_pembimbing' => 'Disetujui admin (absensi manual)'];

        $ada = Logbook::where('nisn', $p->nisn)->where('tanggal', $p->tanggal)->first();
        if ($ada) {
            $ada->update($nilai);
        } else {
            Logbook::create(['nisn' => $p->nisn, 'tanggal' => $p->tanggal] + $nilai);
        }

        return null;
    }

    private function pastikanAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof HasRole && $user->getRole() === 'admin', 403);
    }
}
