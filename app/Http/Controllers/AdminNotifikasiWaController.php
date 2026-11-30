<?php

namespace App\Http\Controllers;

use App\Contracts\HasRole;
use App\Jobs\KirimNotifikasiWa;
use App\Models\NotifikasiWa;
use App\Support\NomorHp;
use Illuminate\Support\Facades\Auth;

/**
 * Admin: pantau dan kirim ulang notifikasi WA kehadiran.
 * Nomor tujuan (orang tua & guru pembimbing sekolah) diisi di akun peserta, bukan di sini.
 */
class AdminNotifikasiWaController extends Controller
{
    public function index()
    {
        $this->pastikanAdmin();

        $notifikasis = NotifikasiWa::with('siswa:nisn,nama')->latest()->paginate(20);

        $statusWa = [
            'mode' => config('whatsapp.mode'),
            'token_terisi' => filled(config('services.wa.key')),
            'nomor_uji_terisi' => NomorHp::normalisasi(config('whatsapp.test_number')) !== null,
            'antrean' => config('queue.default'),
        ];

        return view('admin.notifikasiWa', compact('notifikasis', 'statusWa'));
    }

    public function kirimUlang(NotifikasiWa $notifikasi)
    {
        $this->pastikanAdmin();

        if (! $notifikasi->bisaKirimUlang()) {
            return back()->with('error', 'Hanya notifikasi yang gagal/dilewati yang bisa dikirim ulang.');
        }

        // Nomor di akun peserta mungkin baru diperbaiki setelah notifikasi dibuat: pakai nomor terbaru.
        $siswa = $notifikasi->siswa;
        if ($siswa) {
            $notifikasi->nomor = match ($notifikasi->penerima) {
                'ortu' => $siswa->no_hp_ortu,
                'pembimbing', 'guru' => $siswa->no_hp_pembimbing,
                default => $notifikasi->nomor,
            };
        }

        $notifikasi->forceFill(['status' => 'antre', 'keterangan' => null])->save();
        KirimNotifikasiWa::dispatch($notifikasi->getKey());

        return back()->with('success', 'Notifikasi dimasukkan ke antrean kirim (mode '.config('whatsapp.mode').').');
    }

    private function pastikanAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof HasRole && $user->getRole() === 'admin', 403);
    }
}
