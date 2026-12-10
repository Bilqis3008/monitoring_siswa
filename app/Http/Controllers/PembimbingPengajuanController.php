<?php

namespace App\Http\Controllers;

use App\Models\Logbook;
use App\Models\PengajuanSiswa;
use App\Services\AbsensiManualService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PembimbingPengajuanController extends PembimbingBaseController
{
    /**
     * Satu halaman persetujuan untuk siswa binaan: absensi manual dan logbook.
     */
    public function pengajuanSiswa(Request $request)
    {
        $pembimbing = $this->pastikanPembimbing();
        $status = $request->input('status', 'pending');
        $jenis = $request->input('jenis') === 'logbook' ? 'logbook' : 'absensi';
        $milikSaya = fn ($q) => $q->where('id_pembimbing', $pembimbing->id_pembimbing);

        $jumlahPending = [
            'absensi' => PengajuanSiswa::where('status', 'pending')->whereHas('siswa', $milikSaya)->count(),
            'logbook' => rescue(fn () => Logbook::where('status', 'pending')->whereHas('siswa', $milikSaya)->count(), 0, false),
        ];

        // Pilihan filter dipakai bersama; logbook memakai nama status yang berbeda.
        $statusLogbook = ['pending' => 'pending', 'valid' => 'verified', 'ditolak' => 'rejected'][$status] ?? null;
        $logbooks = $jenis === 'logbook'
            ? Logbook::whereHas('siswa', $milikSaya)
                ->with('siswa')
                ->when($statusLogbook, fn ($q) => $q->where('status', $statusLogbook))
                ->orderByDesc('tanggal')
                ->orderByDesc('id_kegiatan')
                ->paginate(15)
                ->withQueryString()
            : null;

        $pengajuans = PengajuanSiswa::whereHas('siswa', function ($q) use ($pembimbing) {
                $q->where('id_pembimbing', $pembimbing->id_pembimbing);
            })
            ->with(['siswa', 'admin:id_admin,nama', 'pembimbingPemroses:id_pembimbing,nama'])
            ->when($status, function ($query, $status) {
                if ($status !== 'semua') {
                    return $query->where('status', $status);
                }
                return $query;
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('pembimbing.pengajuanSiswa', compact('pembimbing', 'pengajuans', 'logbooks', 'status', 'jenis', 'jumlahPending'));
    }

    /**
     * Memproses approval/penolakan pengajuan. Aturannya sama dengan sisi admin
     * (lihat AbsensiManualService): penolakan wajib beralasan, tidak bisa diproses dua kali,
     * dan izin/sakit yang sudah tercatat tidak ditimpa.
     */
    public function updatePengajuan(Request $request, $id, AbsensiManualService $layanan)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'catatan' => 'nullable|string|max:500',
        ]);

        $pembimbing = $this->pastikanPembimbing();
        $pengajuan = PengajuanSiswa::with('siswa')->findOrFail($id);

        if ($pengajuan->siswa->id_pembimbing !== $pembimbing->id_pembimbing) {
            return redirect()->back()->with('error', 'Akses ditolak.');
        }

        $pemroses = ['diproses_pembimbing' => $pembimbing->id_pembimbing];

        [$jenis, $pesan] = $request->action === 'approve'
            ? $layanan->setujui((int) $id, $pemroses, $request->input('catatan'))
            : $layanan->tolak((int) $id, $pemroses, (string) $request->input('catatan', ''));

        return redirect()->back()->with($jenis, $pesan);
    }
}
