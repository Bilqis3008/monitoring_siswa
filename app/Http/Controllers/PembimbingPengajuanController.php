<?php

namespace App\Http\Controllers;

use App\Models\Pembimbing;
use App\Models\PengajuanSiswa;
use App\Services\AbsensiManualService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PembimbingPengajuanController extends PembimbingBaseController
{
    /**
     * Menampilkan daftar pengajuan (Absensi Manual: absensi / kegiatan) dari siswa binaan
     */
    public function pengajuanSiswa(Request $request)
    {
        $pembimbing = $this->pastikanPembimbing();
        $status = $request->input('status', 'pending');

        $pengajuans = PengajuanSiswa::whereHas('siswa', function($q) use ($pembimbing) {
                $q->where('id_pembimbing', $pembimbing->id_pembimbing);
            })
            ->with(['siswa', 'admin:id_admin,nama', 'pembimbingPemroses:id_pembimbing,nama'])
            ->when($status, function($query, $status) {
                if ($status !== 'semua') {
                    return $query->where('status', $status);
                }
                return $query;
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('pembimbing.pengajuanSiswa', compact('pembimbing', 'pengajuans', 'status'));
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

    /**
     * Hanya akun pembimbing. Tanpa ini, peserta (yang juga punya kolom id_pembimbing) bisa membuka
     * halaman ini dan lolos pengecekan kepemilikan di bawah.
     */
    private function pastikanPembimbing(): Pembimbing
    {
        $user = Auth::user();
        abort_unless($user instanceof Pembimbing, 403);

        return $user;
    }
}
