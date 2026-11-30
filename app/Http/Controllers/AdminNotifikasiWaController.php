<?php

namespace App\Http\Controllers;

use App\Contracts\HasRole;
use App\Jobs\KirimNotifikasiWa;
use App\Models\NotifikasiWa;
use App\Models\TemplateNotifikasiWa;
use App\Services\WhatsApp\FormatPesanWa;
use App\Support\NomorHp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Admin: riwayat & kirim ulang notifikasi WA kehadiran, serta ubah format pesannya.
 * Nomor tujuan (orang tua & guru pembimbing sekolah) diisi di akun peserta, bukan di sini.
 */
class AdminNotifikasiWaController extends Controller
{
    public function index(Request $request, FormatPesanWa $format)
    {
        $this->pastikanAdmin();

        $tab = $request->query('tab') === 'format' ? 'format' : 'riwayat';

        $notifikasis = $tab === 'riwayat'
            ? NotifikasiWa::with('siswa:nisn,nama')->latest()->paginate(20)->withQueryString()
            : null;

        $formats = [];
        if ($tab === 'format') {
            $tersimpan = TemplateNotifikasiWa::pluck('isi', 'kode');
            foreach (FormatPesanWa::daftar() as $kode => $f) {
                $formats[$kode] = $f + ['isi' => $format->isi($kode), 'diubah' => $tersimpan->has($kode)];
            }
        }

        $statusWa = [
            'mode' => config('whatsapp.mode'),
            'token_terisi' => filled(config('services.wa.key')),
            'nomor_uji_terisi' => NomorHp::normalisasi(config('whatsapp.test_number')) !== null,
            'antrean' => config('queue.default'),
        ];

        return view('admin.notifikasiWa', compact('tab', 'notifikasis', 'formats', 'statusWa'));
    }

    public function simpanFormat(Request $request)
    {
        $this->pastikanAdmin();
        $daftar = FormatPesanWa::daftar();

        $data = $request->validate([
            'format' => ['required', 'array'],
            'format.*' => ['required', 'string', 'max:1500'],
        ], [
            'format.*.required' => 'Format pesan tidak boleh kosong.',
            'format.*.max' => 'Format pesan maksimal 1500 karakter.',
        ]);

        // Tolak penanda yang salah ketik (mis. {Nama}), supaya tidak terkirim apa adanya ke orang tua.
        foreach ($data['format'] as $kode => $isi) {
            abort_unless(isset($daftar[$kode]), 422);
            preg_match_all('/\{[^{}\s]+\}/', $isi, $cocok);
            $asing = array_diff(array_unique($cocok[0]), array_keys($daftar[$kode]['penanda']));
            if ($asing) {
                return back()->withInput()->with('error',
                    "Penanda tidak dikenal di \"{$daftar[$kode]['judul']}\": ".implode(', ', $asing).'.');
            }
        }

        foreach ($data['format'] as $kode => $isi) {
            $isi = trim(str_replace("\r\n", "\n", $isi));

            if ($isi === $daftar[$kode]['bawaan']) {
                TemplateNotifikasiWa::where('kode', $kode)->delete(); // sama dengan bawaan: tidak perlu disimpan
            } else {
                TemplateNotifikasiWa::updateOrCreate(['kode' => $kode], ['isi' => $isi, 'diubah_oleh' => Auth::user()->getKey()]);
            }
        }

        return redirect()->route('admin.notifikasiWa', ['tab' => 'format'])
            ->with('success', 'Format pesan WA disimpan. Pesan berikutnya memakai format ini.');
    }

    public function kembalikanFormat(string $kode)
    {
        $this->pastikanAdmin();
        abort_unless(isset(FormatPesanWa::daftar()[$kode]), 404);

        TemplateNotifikasiWa::where('kode', $kode)->delete();

        return redirect()->route('admin.notifikasiWa', ['tab' => 'format'])
            ->with('success', 'Format "'.FormatPesanWa::daftar()[$kode]['judul'].'" dikembalikan ke bawaan.');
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
