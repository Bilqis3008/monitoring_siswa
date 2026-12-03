<?php

namespace App\Http\Controllers;

use App\Contracts\HasRole;
use App\Models\PengaturanAbsensi;
use App\Services\AturanAbsensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Admin: atur jam masuk/pulang, hari kerja, dan batas pengajuan izin.
 * Selama belum diubah, dipakai nilai bawaan di config/absensi.php.
 */
class AdminPengaturanAbsensiController extends Controller
{
    private const NAMA_HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public function index()
    {
        $this->pastikanAdmin();

        $berlaku = PengaturanAbsensi::gabungDenganConfig(config('absensi'));

        return view('admin.pengaturanAbsensi', [
            'nilai' => [
                'hari_kerja' => $berlaku['hari_kerja'],
                'masuk_mulai' => $berlaku['masuk']['mulai'],
                'masuk_tepat_waktu' => $berlaku['masuk']['tepat_waktu'],
                'masuk_tutup' => $berlaku['masuk']['tutup'],
                'pulang_mulai' => $berlaku['pulang']['mulai'],
                'pulang_tutup' => $berlaku['pulang']['tutup'],
                'izin_mundur_maks_hari' => $berlaku['izin']['mundur_maks_hari'],
                'izin_maju_maks_hari' => $berlaku['izin']['maju_maks_hari'],
                'izin_durasi_maks_hari' => $berlaku['izin']['durasi_maks_hari'],
            ],
            'diubah' => PengaturanAbsensi::aktif(),
            'namaHari' => self::NAMA_HARI,
            'ringkasan' => AturanAbsensi::dariConfig(),
        ]);
    }

    public function simpan(Request $request)
    {
        $this->pastikanAdmin();

        $jam = ['required', 'date_format:H:i'];
        $data = $request->validate([
            'hari_kerja' => ['required', 'array', 'min:1'],
            'hari_kerja.*' => ['integer', 'between:1,7'],
            'masuk_mulai' => $jam,
            'masuk_tepat_waktu' => $jam,
            'masuk_tutup' => $jam,
            'pulang_mulai' => $jam,
            'pulang_tutup' => $jam,
            'izin_mundur_maks_hari' => ['required', 'integer', 'between:0,60'],
            'izin_maju_maks_hari' => ['required', 'integer', 'between:0,365'],
            'izin_durasi_maks_hari' => ['required', 'integer', 'between:1,90'],
        ], [
            'hari_kerja.required' => 'Pilih minimal satu hari kerja.',
            'hari_kerja.min' => 'Pilih minimal satu hari kerja.',
            'date_format' => 'Format jam :attribute harus HH:MM, mis. 07:45.',
        ], [
            'masuk_mulai' => 'absen masuk dibuka', 'masuk_tepat_waktu' => 'batas tepat waktu', 'masuk_tutup' => 'absen masuk ditutup',
            'pulang_mulai' => 'absen pulang dibuka', 'pulang_tutup' => 'absen pulang ditutup',
            'izin_mundur_maks_hari' => 'izin ke belakang', 'izin_maju_maks_hari' => 'izin ke depan', 'izin_durasi_maks_hari' => 'durasi izin',
        ]);

        // Urutan jam harus masuk akal (format HH:MM bisa dibandingkan sebagai teks).
        $salah = [];
        if ($data['masuk_tepat_waktu'] < $data['masuk_mulai']) {
            $salah[] = 'Batas tepat waktu tidak boleh lebih awal dari jam absen masuk dibuka.';
        }
        if ($data['masuk_tutup'] < $data['masuk_tepat_waktu']) {
            $salah[] = 'Absen masuk ditutup tidak boleh lebih awal dari batas tepat waktu.';
        }
        if ($data['pulang_tutup'] <= $data['pulang_mulai']) {
            $salah[] = 'Absen pulang ditutup harus setelah absen pulang dibuka.';
        }
        if ($salah !== []) {
            return back()->withInput()->withErrors($salah);
        }

        $data['hari_kerja'] = collect($data['hari_kerja'])->map(fn ($h) => (int) $h)->unique()->sort()->values()->all();
        $data['diubah_oleh'] = Auth::user()->getKey();

        PengaturanAbsensi::query()->delete();
        PengaturanAbsensi::create($data);

        return redirect()->route('admin.pengaturanAbsensi')
            ->with('success', 'Pengaturan absensi disimpan. Berlaku mulai absen berikutnya.');
    }

    public function kembalikan()
    {
        $this->pastikanAdmin();

        PengaturanAbsensi::query()->delete();

        return redirect()->route('admin.pengaturanAbsensi')
            ->with('success', 'Pengaturan dikembalikan ke nilai bawaan.');
    }

    private function pastikanAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof HasRole && $user->getRole() === 'admin', 403);
    }
}
