<?php

namespace App\Http\Controllers;

use App\Contracts\HasRole;
use App\Jobs\KirimNotifikasiWa;
use App\Models\NotifikasiWa;
use App\Models\Siswa;
use App\Support\NomorHp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Admin: kelola nomor WA orang tua siswa dan pantau/kirim ulang notifikasi WA.
 */
class AdminKontakWaController extends Controller
{
    public function index(Request $request)
    {
        $this->pastikanAdmin();

        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'kontak';
        $cari = trim((string) $request->query('q'));

        $siswas = $tab === 'kontak'
            ? Siswa::with('guru:id_guru,nama,no_hp')
                ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('nama', 'like', "%{$cari}%")
                    ->orWhere('nisn', 'like', "%{$cari}%")
                    ->orWhere('sekolah', 'like', "%{$cari}%")))
                ->orderBy('nama')
                ->paginate(20, ['nisn', 'nama', 'sekolah', 'id_guru', 'no_hp_ortu'])
                ->withQueryString()
            : null;

        $notifikasis = $tab === 'riwayat'
            ? NotifikasiWa::with('siswa:nisn,nama')->latest()->paginate(20)->withQueryString()
            : null;

        $statusWa = [
            'mode' => config('whatsapp.mode'),
            'token_terisi' => filled(config('services.wa.key')),
            'nomor_uji_terisi' => NomorHp::normalisasi(config('whatsapp.test_number')) !== null,
            'antrean' => config('queue.default'),
        ];

        return view('admin.kontakWa', compact('tab', 'cari', 'siswas', 'notifikasis', 'statusWa'));
    }

    public function update(Request $request, string $nisn)
    {
        $this->pastikanAdmin();
        $siswa = Siswa::where('nisn', $nisn)->firstOrFail();

        $data = $request->validate(['no_hp_ortu' => 'nullable|string|max:25']);
        $nomor = null;

        if (filled($data['no_hp_ortu'] ?? null)) {
            $nomor = NomorHp::normalisasi($data['no_hp_ortu']);
            if ($nomor === null) {
                return back()->with('error', "Nomor orang tua {$siswa->nama} tidak valid. Gunakan nomor seluler, mis. 0812xxxxxxxx.");
            }
        }

        // forceFill: kolom ini sengaja tidak ditambahkan ke $fillable model Siswa (milik bersama).
        $siswa->forceFill(['no_hp_ortu' => $nomor])->save();

        return back()->with('success', "Nomor orang tua {$siswa->nama} ".($nomor ? 'disimpan.' : 'dikosongkan.'));
    }

    public function kirimUlang(NotifikasiWa $notifikasi)
    {
        $this->pastikanAdmin();

        if (! $notifikasi->bisaKirimUlang()) {
            return back()->with('error', 'Hanya notifikasi yang gagal/dilewati yang bisa dikirim ulang.');
        }

        // Nomor ortu mungkin baru diisi admin setelah notifikasi dibuat: pakai nomor terbaru.
        if ($notifikasi->penerima === 'ortu' && $notifikasi->siswa) {
            $notifikasi->nomor = $notifikasi->siswa->no_hp_ortu;
        } elseif ($notifikasi->penerima === 'guru' && $notifikasi->siswa?->guru) {
            $notifikasi->nomor = $notifikasi->siswa->guru->no_hp;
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
