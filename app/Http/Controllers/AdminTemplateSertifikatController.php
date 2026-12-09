<?php

namespace App\Http\Controllers;

use App\Contracts\HasRole;
use App\Models\TemplateSertifikat;
use App\Services\Sertifikat\SertifikatPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Admin: unggah gambar latar sertifikat. Tulisannya diatur di Data Master.
 */
class AdminTemplateSertifikatController extends Controller
{
    private const RASIO_A4 = 1.4142;   // sisi panjang : sisi pendek
    private const TOLERANSI = 0.06;    // 6%

    public function index()
    {
        $this->pastikanAdmin();

        return view('admin.templateSertifikat', [
            'template' => TemplateSertifikat::aktif(),
        ]);
    }

    public function unggah(Request $request)
    {
        $this->pastikanAdmin();

        $request->validate([
            'template' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:8192'],
        ], [
            'template.required' => 'Pilih file template sertifikat terlebih dulu.',
            'template.mimes' => 'Template harus berupa gambar PNG atau JPG.',
            'template.max' => 'Ukuran template maksimal 8 MB.',
        ]);

        $file = $request->file('template');
        $ukuran = @getimagesize($file->getRealPath());
        if (! $ukuran) {
            return back()->with('error', 'File bukan gambar yang valid.');
        }

        [$lebar, $tinggi] = $ukuran;
        $rasio = max($lebar, $tinggi) / max(1, min($lebar, $tinggi));
        if ($lebar < $tinggi || abs($rasio - self::RASIO_A4) / self::RASIO_A4 > self::TOLERANSI) {
            return back()->with('error', "Ukuran gambar {$lebar}×{$tinggi} px tidak berbentuk A4 mendatar. Gunakan mis. 3508×2480 px, supaya hasil cetak tidak melar.");
        }

        $lama = TemplateSertifikat::aktif();
        $path = $file->store('sertifikat', 'local');

        TemplateSertifikat::query()->delete();
        TemplateSertifikat::create([
            'file_path' => $path,
            'nama_asli' => mb_substr($file->getClientOriginalName(), 0, 255),
            'lebar_px' => $lebar,
            'tinggi_px' => $tinggi,
            'kolom' => [],
            'diubah_oleh' => Auth::user()->getKey(),
        ]);

        if ($lama) {
            Storage::disk('local')->delete($lama->file_path);
        }

        return redirect()->route('admin.templateSertifikat')
            ->with('success', 'Template sertifikat diunggah. Cek hasilnya lewat tombol Pratinjau PDF.');
    }

    public function hapus()
    {
        $this->pastikanAdmin();

        foreach (TemplateSertifikat::all() as $t) {
            Storage::disk('local')->delete($t->file_path);
        }
        TemplateSertifikat::query()->delete();

        return redirect()->route('admin.templateSertifikat')
            ->with('success', 'Template dihapus. Sertifikat kembali memakai latar bawaan berlogo BPS.');
    }

    /** Gambar template yang sedang dipakai (file disimpan privat, tidak bisa dibuka lewat /storage). */
    public function gambar()
    {
        $this->pastikanAdmin();
        $template = TemplateSertifikat::aktif();
        abort_if($template === null || ! Storage::disk('local')->exists($template->file_path), 404);

        return response()->file(Storage::disk('local')->path($template->file_path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** PDF contoh dengan data karangan, memakai pengaturan yang sedang tersimpan. */
    public function pratinjau(SertifikatPdf $pdf)
    {
        $this->pastikanAdmin();

        $contoh = (object) [
            'nama' => 'Nama Peserta Magang',
            'nisn' => '1234567890',
            'sekolah' => 'SMK Contoh',
            'predikat_nilai' => null, // supaya predikat bawaan dari Data Master terlihat
            'nilai_rata' => 87.5,
            'nama_pembimbing' => 'Nama Pembimbing Lapangan',
            'tgl_mulai_magang' => now()->subMonths(3)->toDateString(),
            'tgl_selesai_magang' => now()->toDateString(),
        ];

        return $pdf->buat($contoh)->stream('pratinjau-sertifikat.pdf');
    }

    private function pastikanAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof HasRole && $user->getRole() === 'admin', 403);
    }
}
