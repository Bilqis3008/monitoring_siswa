<?php

namespace App\Http\Controllers;

use App\Contracts\HasRole;
use App\Models\PengajuanSiswa;
use App\Services\AbsensiManualService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        $pengajuans = PengajuanSiswa::with(['siswa:nisn,nama,sekolah', 'admin:id_admin,nama', 'pembimbingPemroses:id_pembimbing,nama'])
            ->when($filter !== 'semua', fn ($q) => $q->where('status', $filter))
            ->orderByRaw("status = 'pending' desc")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $jumlahPending = PengajuanSiswa::where('status', 'pending')->count();

        return view('admin.absensiManual', compact('pengajuans', 'filter', 'jumlahPending'));
    }

    public function setujui(Request $request, int $id, AbsensiManualService $layanan)
    {
        $this->pastikanAdmin();
        $data = $request->validate(['catatan_penyetuju' => 'nullable|string|max:500']);

        [$jenis, $pesan] = $layanan->setujui($id, ['diproses_oleh' => Auth::user()->getKey()], $data['catatan_penyetuju'] ?? null);

        return back()->with($jenis, $pesan);
    }

    public function tolak(Request $request, int $id, AbsensiManualService $layanan)
    {
        $this->pastikanAdmin();
        $data = $request->validate(['catatan_penyetuju' => 'required|string|max:500'], [
            'catatan_penyetuju.required' => 'Alasan penolakan wajib diisi.',
        ]);

        [$jenis, $pesan] = $layanan->tolak($id, ['diproses_oleh' => Auth::user()->getKey()], $data['catatan_penyetuju']);

        return back()->with($jenis, $pesan);
    }

    private function pastikanAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof HasRole && $user->getRole() === 'admin', 403);
    }
}
