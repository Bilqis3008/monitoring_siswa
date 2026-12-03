<?php

namespace App\Http\Controllers;

use App\Contracts\HasRole;
use App\Models\TemplateSertifikat;
use App\Services\Sertifikat\SertifikatPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Admin: unggah template sertifikat (gambar tanpa nama) dan atur posisi tulisan di atasnya.
 */
class AdminTemplateSertifikatController extends Controller
{
    private const RASIO_A4 = 1.4142;   // sisi panjang : sisi pendek
    private const TOLERANSI = 0.06;    // 6%

    public function index()
    {
        $this->pastikanAdmin();

        $template = TemplateSertifikat::aktif();

        return view('admin.templateSertifikat', [
            'template' => $template,
            'kolom' => $template?->kolomLengkap() ?? TemplateSertifikat::kolomBawaan(),
            'penanda' => TemplateSertifikat::PENANDA,
            'fonts' => TemplateSertifikat::FONT,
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
        if (abs($rasio - self::RASIO_A4) / self::RASIO_A4 > self::TOLERANSI) {
            return back()->with('error', "Ukuran gambar {$lebar}×{$tinggi} px tidak berbentuk A4. Gunakan rasio A4, mis. 3508×2480 px (mendatar) atau 2480×3508 px (tegak), supaya hasil cetak tidak melar.");
        }

        $lama = TemplateSertifikat::aktif();
        $path = $file->store('sertifikat', 'local');

        // Posisi tulisan lama dipertahankan kalau template hanya diganti gambarnya.
        $kolom = $lama?->kolom ?? TemplateSertifikat::kolomBawaan();
        TemplateSertifikat::query()->delete();
        TemplateSertifikat::create([
            'file_path' => $path,
            'nama_asli' => mb_substr($file->getClientOriginalName(), 0, 255),
            'lebar_px' => $lebar,
            'tinggi_px' => $tinggi,
            'kolom' => $kolom,
            'diubah_oleh' => Auth::user()->getKey(),
        ]);

        if ($lama) {
            Storage::disk('local')->delete($lama->file_path);
        }

        return redirect()->route('admin.templateSertifikat')
            ->with('success', 'Template sertifikat diunggah. Atur posisi tulisan di bawah, lalu simpan.');
    }

    public function simpan(Request $request)
    {
        $this->pastikanAdmin();
        $template = TemplateSertifikat::aktif();
        abort_if($template === null, 404);

        $request->validate([
            'kolom' => ['required', 'array'],
            'kolom.*.teks' => ['nullable', 'string', 'max:300'],
            'kolom.*.x' => ['required', 'numeric', 'between:0,100'],
            'kolom.*.y' => ['required', 'numeric', 'between:0,100'],
            'kolom.*.lebar' => ['required', 'numeric', 'between:5,100'],
            'kolom.*.ukuran' => ['required', 'numeric', 'between:6,120'],
            'kolom.*.warna' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'kolom.*.font' => ['required', 'in:'.implode(',', array_keys(TemplateSertifikat::FONT))],
        ], [], [
            'kolom.*.x' => 'posisi kiri-kanan', 'kolom.*.y' => 'posisi atas-bawah', 'kolom.*.lebar' => 'lebar kotak',
            'kolom.*.ukuran' => 'ukuran huruf', 'kolom.*.warna' => 'warna', 'kolom.*.teks' => 'teks',
        ]);

        // Tolak teks dengan karakter rusak (bukan UTF-8): kalau disimpan, kolom JSON gagal dibuat.
        foreach ((array) $request->input('kolom') as $isi) {
            if (is_array($isi) && isset($isi['teks']) && ! mb_check_encoding((string) $isi['teks'], 'UTF-8')) {
                return back()->withInput()->with('error', 'Teks mengandung karakter yang tidak dikenali. Ketik ulang teksnya.');
            }
        }

        $baru = [];
        foreach (TemplateSertifikat::kolomBawaan() as $kunci => $bawaan) {
            $in = $request->input("kolom.$kunci", []);
            $baru[$kunci] = [
                'aktif' => ! empty($in['aktif']),
                'teks' => (string) ($in['teks'] ?? $bawaan['teks']),
                'x' => (float) ($in['x'] ?? $bawaan['x']),
                'y' => (float) ($in['y'] ?? $bawaan['y']),
                'lebar' => (float) ($in['lebar'] ?? $bawaan['lebar']),
                'ukuran' => (float) ($in['ukuran'] ?? $bawaan['ukuran']),
                'warna' => $in['warna'] ?? $bawaan['warna'],
                'tebal' => ! empty($in['tebal']),
                'miring' => ! empty($in['miring']),
                'kapital' => ! empty($in['kapital']),
                'font' => $in['font'] ?? $bawaan['font'],
            ];
        }

        $template->update(['kolom' => $baru, 'diubah_oleh' => Auth::user()->getKey()]);

        return redirect()->route('admin.templateSertifikat')->with('success', 'Pengaturan tulisan sertifikat disimpan.');
    }

    public function hapus()
    {
        $this->pastikanAdmin();

        foreach (TemplateSertifikat::all() as $t) {
            Storage::disk('local')->delete($t->file_path);
        }
        TemplateSertifikat::query()->delete();

        return redirect()->route('admin.templateSertifikat')
            ->with('success', 'Template dihapus. Sertifikat kembali memakai tampilan bawaan.');
    }

    /** Gambar template untuk pratinjau di halaman admin (file disimpan privat, tidak bisa dibuka lewat /storage). */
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
            'predikat_nilai' => 'A — Sangat Baik',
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
