<?php

namespace App\Http\Controllers;

use App\Models\ModulPembelajaran;
use App\Models\ModulSubMateri;
use App\Models\ModulSubMateriFile;
use App\Models\ModulSubMateriVideo;
use App\Models\ModulSoal;
use App\Models\ModulSiswa;
use App\Models\Pembimbing;
use App\Models\Siswa;
use App\Contracts\HasRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class PembimbingModulController extends Controller
{
    protected function authorizePembimbing(): Pembimbing
    {
        $user = Auth::user();
        $role = $user instanceof HasRole ? $user->getRole() : null;
        abort_unless($user && $role === 'pembimbing', 403);
        return $user;
    }

    protected function hapusGambarBanner(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Batas ukuran materi modul, dalam KB. */
    private const MAKS_PDF_KB = 20 * 1024;
    private const MAKS_VIDEO_KB = 200 * 1024;

    /**
     * Jenis berkas dibaca dari isinya, bukan dari nama atau label yang dikirim browser.
     * Tanpa ini berkas apa pun (mis. .html) bisa tersimpan di folder publik.
     */
    private function aturanBerkas(string $kunciPdf, string $kunciVideo): array
    {
        return [
            $kunciPdf => ['nullable', 'file', 'mimes:pdf', 'max:'.self::MAKS_PDF_KB],
            $kunciVideo => ['nullable', 'file', 'mimetypes:video/mp4,video/x-m4v,video/webm,video/ogg,video/quicktime', 'max:'.self::MAKS_VIDEO_KB],
        ];
    }

    private function pesanBerkas(string $kunciPdf, string $kunciVideo): array
    {
        return [
            "$kunciPdf.mimes" => 'Bahan ajar harus berupa berkas PDF.',
            "$kunciPdf.max" => 'Ukuran satu PDF maksimal '.(self::MAKS_PDF_KB / 1024).' MB.',
            "$kunciVideo.mimetypes" => 'Video harus berformat MP4, WebM, OGG, atau MOV.',
            "$kunciVideo.max" => 'Ukuran satu video maksimal '.(self::MAKS_VIDEO_KB / 1024).' MB. Kompres dulu, atau pakai link YouTube.',
        ];
    }

    public function serveBanner($id)
    {
        $user = Auth::user();
        $role = $user instanceof HasRole ? $user->getRole() : null;
        abort_unless($user && in_array($role, ['pembimbing', 'siswa', 'admin', 'pimpinan'], true), 403);

        $modul = ModulPembelajaran::findOrFail($id);

        if ($role === 'pembimbing') {
            abort_unless($modul->id_pembimbing === $user->id_pembimbing, 403);
        } elseif ($role === 'siswa' && $user instanceof Siswa) {
            abort_unless($modul->modulSiswas()->where('nisn', $user->nisn)->exists(), 403);
        }

        if (! $modul->gambar_banner || ! Storage::disk('public')->exists($modul->gambar_banner)) {
            abort(404, 'Gambar banner modul tidak ditemukan.');
        }

        $diskPath = Storage::disk('public')->path($modul->gambar_banner);
        $mime = @mime_content_type($diskPath) ?: 'image/jpeg';

        return response()->file($diskPath, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function index()
    {
        $pembimbing = $this->authorizePembimbing();
        $moduls = ModulPembelajaran::with([
            'subMateris.files',
            'subMateris.videos',
            'subMateris.soals',
            'modulSiswas.siswa',
        ])
        ->where('id_pembimbing', $pembimbing->id_pembimbing)
        ->orderBy('created_at', 'desc')
        ->get();

        return view('pembimbing.modul.index', compact('pembimbing', 'moduls'));
    }

    public function create()
    {
        $pembimbing = $this->authorizePembimbing();
        return view('pembimbing.modul.create', compact('pembimbing'));
    }

    public function store(Request $request)
    {
        $pembimbing = $this->authorizePembimbing();

        $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'warna_folder' => 'nullable|string|max:50',
            'jam_pelajaran' => 'required|numeric|min:0.5|max:500',
            'gambar_banner' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'sub_materi' => 'required|array|min:1',
            'sub_materi.*.judul' => 'required|string|max:255',
            'sub_materi.*.ada_kuis' => 'required|in:0,1',
            'sub_materi.*.deskripsi' => 'nullable|string',
        ] + $this->aturanBerkas('sub_materi.*.files.*', 'sub_materi.*.videos.*.file'), [
            'gambar_banner.image' => 'File gambar kartu modul harus berupa gambar yang valid.',
            'gambar_banner.mimes' => 'Format gambar kartu modul harus JPG, JPEG, PNG, atau WEBP.',
            'gambar_banner.max' => 'Ukuran gambar kartu modul maksimal 2 MB.',
        ] + $this->pesanBerkas('sub_materi.*.files.*', 'sub_materi.*.videos.*.file'));

        $uploadedBannerPath = null;
        DB::beginTransaction();
        try {
            if ($request->hasFile('gambar_banner') && $request->file('gambar_banner')->isValid()) {
                $uploadedBannerPath = $request->file('gambar_banner')->store('modul_banner', 'public');
            }

            // 1. Simpan Folder Modul Pembelajaran
            $modul = ModulPembelajaran::create([
                'id_pembimbing' => $pembimbing->id_pembimbing,
                'judul' => $request->input('judul'),
                'deskripsi' => $request->input('deskripsi'),
                'warna_folder' => $request->input('warna_folder', '#2563eb'),
                'gambar_banner' => $uploadedBannerPath,
                'durasi_kuis' => 15,
                'jam_pelajaran' => $request->filled('jam_pelajaran') ? $request->input('jam_pelajaran') : null,
            ]);

            // 2. Simpan Sub Materi
            $subMateriInputs = $request->input('sub_materi', []);
            $subMateriFiles = $request->file('sub_materi', []);

            foreach ($subMateriInputs as $index => $smData) {
                $adaKuis = !empty($smData['ada_kuis']) && $smData['ada_kuis'] == '1';
                $durasiKuis = !empty($smData['durasi_kuis']) ? (int)$smData['durasi_kuis'] : 15;

                $subMateri = ModulSubMateri::create([
                    'id_modul' => $modul->id_modul,
                    'judul' => $smData['judul'],
                    'deskripsi' => $smData['deskripsi'] ?? null,
                    'urutan' => $index + 1,
                    'ada_kuis' => $adaKuis,
                    'durasi_kuis' => $durasiKuis,
                ]);

                // 2a. Upload Files PDF (Multiple)
                if (isset($subMateriFiles[$index]['files'])) {
                    foreach ($subMateriFiles[$index]['files'] as $fIdx => $pdfFile) {
                        if ($pdfFile && $pdfFile->isValid()) {
                            $path = $pdfFile->store('modul_pdf', 'public');
                            $judulFile = $smData['files_judul'][$fIdx] ?? ($pdfFile->getClientOriginalName() ?: 'Dokumen Materi ' . ($fIdx + 1));
                            ModulSubMateriFile::create([
                                'id_sub_materi' => $subMateri->id_sub_materi,
                                'judul_file' => $judulFile,
                                'file_pdf' => $path,
                                'urutan' => $fIdx + 1,
                            ]);
                        }
                    }
                }

                // 2b. Simpan Videos (Multiple)
                if (!empty($smData['videos']) && is_array($smData['videos'])) {
                    foreach ($smData['videos'] as $vIdx => $vData) {
                        $tipeVideo = $vData['tipe_video'] ?? 'youtube';
                        $videoUrl = null;

                        if ($tipeVideo === 'upload') {
                            if (isset($subMateriFiles[$index]['videos'][$vIdx]['file'])) {
                                $vFile = $subMateriFiles[$index]['videos'][$vIdx]['file'];
                                if ($vFile && $vFile->isValid()) {
                                    $videoUrl = $vFile->store('modul_video', 'public');
                                }
                            }
                        } else {
                            $videoUrl = $vData['url'] ?? null;
                        }

                        if ($videoUrl) {
                            $judulVideo = !empty($vData['judul']) ? $vData['judul'] : 'Video Materi ' . ($vIdx + 1);
                            ModulSubMateriVideo::create([
                                'id_sub_materi' => $subMateri->id_sub_materi,
                                'judul_video' => $judulVideo,
                                'tipe_video' => $tipeVideo,
                                'video_url' => $videoUrl,
                                'urutan' => $vIdx + 1,
                            ]);
                        }
                    }
                }

                // 2c. Simpan Butir Soal Kuis (jika ada kuis)
                if ($adaKuis && !empty($smData['soals']) && is_array($smData['soals'])) {
                    foreach ($smData['soals'] as $sData) {
                        if (!empty($sData['pertanyaan'])) {
                            ModulSoal::create([
                                'id_modul' => $modul->id_modul,
                                'id_sub_materi' => $subMateri->id_sub_materi,
                                'pertanyaan' => $sData['pertanyaan'],
                                'opsi_a' => $sData['opsi_a'] ?? '-',
                                'opsi_b' => $sData['opsi_b'] ?? '-',
                                'opsi_c' => $sData['opsi_c'] ?? '-',
                                'opsi_d' => $sData['opsi_d'] ?? '-',
                                'kunci_jawaban' => $sData['kunci'] ?? 'a',
                            ]);
                        }
                    }
                }
            }

            DB::commit();
            return redirect()->route('pembimbing.modul.show', $modul->id_modul)->with('success', 'Folder modul pembelajaran berhasil dibuat!');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->hapusGambarBanner($uploadedBannerPath ?? null);
            return back()->withInput()->with('error', 'Gagal menyimpan modul: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $pembimbing = $this->authorizePembimbing();
        $modul = ModulPembelajaran::with([
            'subMateris.files',
            'subMateris.videos',
            'subMateris.soals',
            'modulSiswas.siswa',
            'soals',
        ])
        ->where('id_pembimbing', $pembimbing->id_pembimbing)
        ->where('id_modul', $id)
        ->firstOrFail();

        return view('pembimbing.modul.show', compact('pembimbing', 'modul'));
    }

    public function edit($id)
    {
        $pembimbing = $this->authorizePembimbing();
        $modul = ModulPembelajaran::with([
            'subMateris.files',
            'subMateris.videos',
            'subMateris.soals',
        ])
        ->where('id_pembimbing', $pembimbing->id_pembimbing)
        ->where('id_modul', $id)
        ->firstOrFail();

        return view('pembimbing.modul.edit', compact('pembimbing', 'modul'));
    }

    public function update(Request $request, $id)
    {
        $pembimbing = $this->authorizePembimbing();
        $modul = ModulPembelajaran::where('id_pembimbing', $pembimbing->id_pembimbing)
            ->where('id_modul', $id)
            ->firstOrFail();

        $request->validate([
            'judul' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string',
            'warna_folder' => 'nullable|string|max:50',
            'jam_pelajaran' => 'required|numeric|min:0.5|max:500',
            'gambar_banner' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar_banner' => 'nullable|boolean',
            'existing_sub_materi.*.ada_kuis' => 'required|in:0,1',
            'new_sub_materi.*.ada_kuis' => 'required|in:0,1',
        ]
            + $this->aturanBerkas('existing_sub_materi.*.files.*', 'existing_sub_materi.*.videos.*.file')
            + $this->aturanBerkas('new_sub_materi.*.files.*', 'new_sub_materi.*.videos.*.file'), [
            'gambar_banner.image' => 'File gambar kartu modul harus berupa gambar yang valid.',
            'gambar_banner.mimes' => 'Format gambar kartu modul harus JPG, JPEG, PNG, atau WEBP.',
            'gambar_banner.max' => 'Ukuran gambar kartu modul maksimal 2 MB.',
        ]
            + $this->pesanBerkas('existing_sub_materi.*.files.*', 'existing_sub_materi.*.videos.*.file')
            + $this->pesanBerkas('new_sub_materi.*.files.*', 'new_sub_materi.*.videos.*.file'));

        $uploadedBannerPath = null;
        $oldBannerToDelete = null;

        DB::beginTransaction();
        try {
            // 1. Update info modul (judul, deskripsi, JP, gambar banner)
            $modulUpdate = [];
            if ($request->filled('judul')) {
                $modulUpdate['judul'] = $request->input('judul');
                $modulUpdate['deskripsi'] = $request->input('deskripsi', $modul->deskripsi);
                $modulUpdate['warna_folder'] = $request->input('warna_folder', $modul->warna_folder ?? '#2563eb');
            }
            if ($request->has('jam_pelajaran')) {
                $modulUpdate['jam_pelajaran'] = $request->filled('jam_pelajaran') ? $request->input('jam_pelajaran') : null;
            }
            if ($request->hasFile('gambar_banner') && $request->file('gambar_banner')->isValid()) {
                $uploadedBannerPath = $request->file('gambar_banner')->store('modul_banner', 'public');
                $oldBannerToDelete = $modul->gambar_banner;
                $modulUpdate['gambar_banner'] = $uploadedBannerPath;
            } elseif ($request->boolean('hapus_gambar_banner') && $modul->gambar_banner) {
                $oldBannerToDelete = $modul->gambar_banner;
                $modulUpdate['gambar_banner'] = null;
            }
            if (!empty($modulUpdate)) {
                $modul->update($modulUpdate);
            }

            // 2. Update existing sub materi & upload new files/videos/soals to them
            if ($request->has('existing_sub_materi')) {
                foreach ($request->input('existing_sub_materi', []) as $smId => $smData) {
                    $subMateri = ModulSubMateri::where('id_modul', $modul->id_modul)->find($smId);
                    if ($subMateri) {
                        $adaKuis = !empty($smData['ada_kuis']) && $smData['ada_kuis'] == '1';
                        $subMateri->update([
                            'judul' => !empty($smData['judul']) ? $smData['judul'] : $subMateri->judul,
                            'deskripsi' => $smData['deskripsi'] ?? $subMateri->deskripsi,
                            'ada_kuis' => $adaKuis,
                            'durasi_kuis' => !empty($smData['durasi_kuis']) ? (int)$smData['durasi_kuis'] : $subMateri->durasi_kuis,
                        ]);

                        // Upload new PDF files for this existing sub-materi
                        if ($request->hasFile("existing_sub_materi.{$smId}.files")) {
                            $titles = $smData['files_judul'] ?? [];
                            $maxFUrutan = $subMateri->files()->max('urutan') ?? 0;
                            foreach ($request->file("existing_sub_materi.{$smId}.files") as $fIdx => $pdfFile) {
                                if ($pdfFile && $pdfFile->isValid()) {
                                    $path = $pdfFile->store('modul_pdf', 'public');
                                    $judul = $titles[$fIdx] ?? ($pdfFile->getClientOriginalName() ?: 'Dokumen ' . ($maxFUrutan + $fIdx + 1));
                                    ModulSubMateriFile::create([
                                        'id_sub_materi' => $subMateri->id_sub_materi,
                                        'judul_file' => $judul,
                                        'file_pdf' => $path,
                                        'urutan' => $maxFUrutan + $fIdx + 1,
                                    ]);
                                }
                            }
                        }

                        // New videos for this existing sub-materi
                        if (!empty($smData['videos']) && is_array($smData['videos'])) {
                            $maxVUrutan = $subMateri->videos()->max('urutan') ?? 0;
                            $videoFiles = $request->file("existing_sub_materi.{$smId}.videos", []);
                            foreach ($smData['videos'] as $vIdx => $vData) {
                                $tipeVideo = $vData['tipe_video'] ?? 'youtube';
                                $videoUrl = null;
                                if ($tipeVideo === 'upload') {
                                    if (isset($videoFiles[$vIdx]['file']) && $videoFiles[$vIdx]['file']->isValid()) {
                                        $videoUrl = $videoFiles[$vIdx]['file']->store('modul_video', 'public');
                                    }
                                } else {
                                    $videoUrl = $vData['url'] ?? null;
                                }

                                if ($videoUrl) {
                                    $judulVideo = !empty($vData['judul']) ? $vData['judul'] : 'Video Materi ' . ($maxVUrutan + $vIdx + 1);
                                    ModulSubMateriVideo::create([
                                        'id_sub_materi' => $subMateri->id_sub_materi,
                                        'judul_video' => $judulVideo,
                                        'tipe_video' => $tipeVideo,
                                        'video_url' => $videoUrl,
                                        'urutan' => $maxVUrutan + $vIdx + 1,
                                    ]);
                                }
                            }
                        }

                        // New quiz questions for this existing sub-materi
                        if ($adaKuis && !empty($smData['soals']) && is_array($smData['soals'])) {
                            foreach ($smData['soals'] as $sData) {
                                if (!empty($sData['pertanyaan'])) {
                                    ModulSoal::create([
                                        'id_modul' => $modul->id_modul,
                                        'id_sub_materi' => $subMateri->id_sub_materi,
                                        'pertanyaan' => $sData['pertanyaan'],
                                        'opsi_a' => $sData['opsi_a'] ?? '-',
                                        'opsi_b' => $sData['opsi_b'] ?? '-',
                                        'opsi_c' => $sData['opsi_c'] ?? '-',
                                        'opsi_d' => $sData['opsi_d'] ?? '-',
                                        'kunci_jawaban' => $sData['kunci'] ?? 'a',
                                    ]);
                                }
                            }
                        }
                    }
                }
            }

            // 3. Simpan Sub Materi Baru (ditambahkan via tombol + Tambah Sub Materi)
            if ($request->has('new_sub_materi')) {
                $maxUrutan = $modul->subMateris()->max('urutan') ?? 0;
                $newSubFiles = $request->file('new_sub_materi', []);

                foreach ($request->input('new_sub_materi', []) as $nIdx => $nData) {
                    if (empty($nData['judul'])) continue;

                    $adaKuis = !empty($nData['ada_kuis']) && $nData['ada_kuis'] == '1';
                    $durasiKuis = !empty($nData['durasi_kuis']) ? (int)$nData['durasi_kuis'] : 15;

                    $subMateri = ModulSubMateri::create([
                        'id_modul' => $modul->id_modul,
                        'judul' => $nData['judul'],
                        'deskripsi' => $nData['deskripsi'] ?? null,
                        'urutan' => ++$maxUrutan,
                        'ada_kuis' => $adaKuis,
                        'durasi_kuis' => $durasiKuis,
                    ]);

                    // Files PDF baru
                    if (isset($newSubFiles[$nIdx]['files'])) {
                        foreach ($newSubFiles[$nIdx]['files'] as $fIdx => $pdfFile) {
                            if ($pdfFile && $pdfFile->isValid()) {
                                $path = $pdfFile->store('modul_pdf', 'public');
                                $judul = $nData['files_judul'][$fIdx] ?? ($pdfFile->getClientOriginalName() ?: 'Dokumen Materi ' . ($fIdx + 1));
                                ModulSubMateriFile::create([
                                    'id_sub_materi' => $subMateri->id_sub_materi,
                                    'judul_file' => $judul,
                                    'file_pdf' => $path,
                                    'urutan' => $fIdx + 1,
                                ]);
                            }
                        }
                    }

                    // Videos baru
                    if (!empty($nData['videos']) && is_array($nData['videos'])) {
                        foreach ($nData['videos'] as $vIdx => $vData) {
                            $tipeVideo = $vData['tipe_video'] ?? 'youtube';
                            $videoUrl = null;
                            if ($tipeVideo === 'upload') {
                                if (isset($newSubFiles[$nIdx]['videos'][$vIdx]['file']) && $newSubFiles[$nIdx]['videos'][$vIdx]['file']->isValid()) {
                                    $videoUrl = $newSubFiles[$nIdx]['videos'][$vIdx]['file']->store('modul_video', 'public');
                                }
                            } else {
                                $videoUrl = $vData['url'] ?? null;
                            }

                            if ($videoUrl) {
                                $judulVideo = !empty($vData['judul']) ? $vData['judul'] : 'Video Materi ' . ($vIdx + 1);
                                ModulSubMateriVideo::create([
                                    'id_sub_materi' => $subMateri->id_sub_materi,
                                    'judul_video' => $judulVideo,
                                    'tipe_video' => $tipeVideo,
                                    'video_url' => $videoUrl,
                                    'urutan' => $vIdx + 1,
                                ]);
                            }
                        }
                    }

                    // Soal kuis baru
                    if ($adaKuis && !empty($nData['soals']) && is_array($nData['soals'])) {
                        foreach ($nData['soals'] as $sData) {
                            if (!empty($sData['pertanyaan'])) {
                                ModulSoal::create([
                                    'id_modul' => $modul->id_modul,
                                    'id_sub_materi' => $subMateri->id_sub_materi,
                                    'pertanyaan' => $sData['pertanyaan'],
                                    'opsi_a' => $sData['opsi_a'] ?? '-',
                                    'opsi_b' => $sData['opsi_b'] ?? '-',
                                    'opsi_c' => $sData['opsi_c'] ?? '-',
                                    'opsi_d' => $sData['opsi_d'] ?? '-',
                                    'kunci_jawaban' => $sData['kunci'] ?? 'a',
                                ]);
                            }
                        }
                    }
                }
            }

            DB::commit();
            $this->hapusGambarBanner($oldBannerToDelete);
            return redirect()->route('pembimbing.modul.show', $modul->id_modul)->with('success', 'Seluruh perubahan modul pembelajaran berhasil disimpan!');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->hapusGambarBanner($uploadedBannerPath);
            return back()->withInput()->with('error', 'Gagal menyimpan perubahan modul: ' . $e->getMessage());
        }
    }

    public function storeSubMateri(Request $request, $id)
    {
        $pembimbing = $this->authorizePembimbing();
        $modul = ModulPembelajaran::where('id_pembimbing', $pembimbing->id_pembimbing)
            ->where('id_modul', $id)
            ->firstOrFail();

        $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'ada_kuis' => 'required|in:0,1',
            'durasi_kuis' => 'nullable|integer|min:1|max:180',
        ] + $this->aturanBerkas('files.*', 'video_files.*'), $this->pesanBerkas('files.*', 'video_files.*'));

        DB::beginTransaction();
        try {
            $maxUrutan = $modul->subMateris()->max('urutan') ?? 0;
            $adaKuis = $request->input('ada_kuis') == '1';

            $subMateri = ModulSubMateri::create([
                'id_modul' => $modul->id_modul,
                'judul' => $request->input('judul'),
                'deskripsi' => $request->input('deskripsi'),
                'urutan' => $maxUrutan + 1,
                'ada_kuis' => $adaKuis,
                'durasi_kuis' => $request->input('durasi_kuis', 15) ?: 15,
            ]);

            // PDF Files
            if ($request->hasFile('files')) {
                $titles = $request->input('files_judul', []);
                foreach ($request->file('files') as $idx => $file) {
                    if ($file && $file->isValid()) {
                        $path = $file->store('modul_pdf', 'public');
                        $judul = $titles[$idx] ?? ($file->getClientOriginalName() ?: 'Dokumen ' . ($idx + 1));
                        ModulSubMateriFile::create([
                            'id_sub_materi' => $subMateri->id_sub_materi,
                            'judul_file' => $judul,
                            'file_pdf' => $path,
                            'urutan' => $idx + 1,
                        ]);
                    }
                }
            }

            // Videos
            $videoData = $request->input('videos', []);
            $videoFiles = $request->file('video_files', []);
            if (!empty($videoData) && is_array($videoData)) {
                foreach ($videoData as $vIdx => $vd) {
                    $tipe = $vd['tipe'] ?? 'youtube';
                    $url = null;
                    if ($tipe === 'upload') {
                        if (isset($videoFiles[$vIdx]) && $videoFiles[$vIdx]->isValid()) {
                            $url = $videoFiles[$vIdx]->store('modul_video', 'public');
                        }
                    } else {
                        $url = $vd['url'] ?? null;
                    }

                    if ($url) {
                        ModulSubMateriVideo::create([
                            'id_sub_materi' => $subMateri->id_sub_materi,
                            'judul_video' => !empty($vd['judul']) ? $vd['judul'] : 'Video Pembelajaran ' . ($vIdx + 1),
                            'tipe_video' => $tipe,
                            'video_url' => $url,
                            'urutan' => $vIdx + 1,
                        ]);
                    }
                }
            }

            // Kuis Soals
            if ($adaKuis && $request->has('soal') && is_array($request->input('soal'))) {
                foreach ($request->input('soal') as $item) {
                    if (!empty($item['pertanyaan'])) {
                        ModulSoal::create([
                            'id_modul' => $modul->id_modul,
                            'id_sub_materi' => $subMateri->id_sub_materi,
                            'pertanyaan' => $item['pertanyaan'],
                            'opsi_a' => $item['opsi_a'] ?? '-',
                            'opsi_b' => $item['opsi_b'] ?? '-',
                            'opsi_c' => $item['opsi_c'] ?? '-',
                            'opsi_d' => $item['opsi_d'] ?? '-',
                            'kunci_jawaban' => $item['kunci'] ?? 'a',
                        ]);
                    }
                }
            }

            DB::commit();
            return back()->with('success', "Sub materi \"{$subMateri->judul}\" berhasil ditambahkan ke folder modul!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menambahkan sub materi: ' . $e->getMessage());
        }
    }

    public function updateSubMateri(Request $request, $id_sub_materi)
    {
        $pembimbing = $this->authorizePembimbing();
        $subMateri = ModulSubMateri::whereHas('modul', fn($q) => $q->where('id_pembimbing', $pembimbing->id_pembimbing))
            ->where('id_sub_materi', $id_sub_materi)
            ->firstOrFail();

        $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'ada_kuis' => 'required|in:0,1',
            'durasi_kuis' => 'nullable|integer|min:1|max:180',
        ] + $this->aturanBerkas('files.*', 'video_files.*'), $this->pesanBerkas('files.*', 'video_files.*'));

        DB::beginTransaction();
        try {
            $adaKuis = $request->input('ada_kuis') == '1';

            $subMateri->update([
                'judul' => $request->input('judul'),
                'deskripsi' => $request->input('deskripsi'),
                'ada_kuis' => $adaKuis,
                'durasi_kuis' => $request->input('durasi_kuis', 15) ?: 15,
            ]);

            // Add extra PDF files if provided
            if ($request->hasFile('files')) {
                $titles = $request->input('files_judul', []);
                $maxUrutan = $subMateri->files()->max('urutan') ?? 0;
                foreach ($request->file('files') as $idx => $file) {
                    if ($file && $file->isValid()) {
                        $path = $file->store('modul_pdf', 'public');
                        $judul = $titles[$idx] ?? ($file->getClientOriginalName() ?: 'Dokumen ' . ($maxUrutan + $idx + 1));
                        ModulSubMateriFile::create([
                            'id_sub_materi' => $subMateri->id_sub_materi,
                            'judul_file' => $judul,
                            'file_pdf' => $path,
                            'urutan' => $maxUrutan + $idx + 1,
                        ]);
                    }
                }
            }

            // Add extra videos if provided
            $videoData = $request->input('videos', []);
            $videoFiles = $request->file('video_files', []);
            if (!empty($videoData) && is_array($videoData)) {
                $maxVUrutan = $subMateri->videos()->max('urutan') ?? 0;
                foreach ($videoData as $vIdx => $vd) {
                    $tipe = $vd['tipe'] ?? 'youtube';
                    $url = null;
                    if ($tipe === 'upload') {
                        if (isset($videoFiles[$vIdx]) && $videoFiles[$vIdx]->isValid()) {
                            $url = $videoFiles[$vIdx]->store('modul_video', 'public');
                        }
                    } else {
                        $url = $vd['url'] ?? null;
                    }

                    if ($url) {
                        ModulSubMateriVideo::create([
                            'id_sub_materi' => $subMateri->id_sub_materi,
                            'judul_video' => !empty($vd['judul']) ? $vd['judul'] : 'Video Materi ' . ($maxVUrutan + $vIdx + 1),
                            'tipe_video' => $tipe,
                            'video_url' => $url,
                            'urutan' => $maxVUrutan + $vIdx + 1,
                        ]);
                    }
                }
            }

            // Sync soals
            if ($adaKuis && $request->has('soal') && is_array($request->input('soal'))) {
                $subMateri->soals()->delete();
                foreach ($request->input('soal') as $item) {
                    if (!empty($item['pertanyaan'])) {
                        ModulSoal::create([
                            'id_modul' => $subMateri->id_modul,
                            'id_sub_materi' => $subMateri->id_sub_materi,
                            'pertanyaan' => $item['pertanyaan'],
                            'opsi_a' => $item['opsi_a'] ?? '-',
                            'opsi_b' => $item['opsi_b'] ?? '-',
                            'opsi_c' => $item['opsi_c'] ?? '-',
                            'opsi_d' => $item['opsi_d'] ?? '-',
                            'kunci_jawaban' => $item['kunci'] ?? 'a',
                        ]);
                    }
                }
            } elseif (!$adaKuis) {
                // If quiz toggled off, remove soals
                $subMateri->soals()->delete();
            }

            DB::commit();
            return back()->with('success', "Sub materi \"{$subMateri->judul}\" berhasil diperbarui!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui sub materi: ' . $e->getMessage());
        }
    }

    public function destroySubMateri($id_sub_materi)
    {
        $pembimbing = $this->authorizePembimbing();
        $subMateri = ModulSubMateri::whereHas('modul', fn($q) => $q->where('id_pembimbing', $pembimbing->id_pembimbing))
            ->where('id_sub_materi', $id_sub_materi)
            ->firstOrFail();

        // Delete associated files from storage
        foreach ($subMateri->files as $f) {
            if ($f->file_pdf && Storage::disk('public')->exists($f->file_pdf)) {
                Storage::disk('public')->delete($f->file_pdf);
            }
        }
        foreach ($subMateri->videos as $v) {
            if ($v->tipe_video === 'upload' && $v->video_url && Storage::disk('public')->exists($v->video_url)) {
                Storage::disk('public')->delete($v->video_url);
            }
        }

        $judul = $subMateri->judul;
        $subMateri->delete();

        return back()->with('success', "Sub materi \"{$judul}\" berhasil dihapus.");
    }

    public function viewPdfFile($id_file)
    {
        $pembimbing = $this->authorizePembimbing();
        $file = ModulSubMateriFile::whereHas('subMateri.modul', fn($q) => $q->where('id_pembimbing', $pembimbing->id_pembimbing))
            ->where('id_file', $id_file)
            ->firstOrFail();

        $path = storage_path('app/public/' . $file->file_pdf);
        if (!file_exists($path)) {
            abort(404, 'File PDF tidak ditemukan.');
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"'
        ]);
    }

    public function streamVideo($id_video)
    {
        $pembimbing = $this->authorizePembimbing();
        $video = ModulSubMateriVideo::whereHas('subMateri.modul', fn($q) => $q->where('id_pembimbing', $pembimbing->id_pembimbing))
            ->where('id_video', $id_video)
            ->firstOrFail();

        $path = storage_path('app/public/' . $video->video_url);
        if (!file_exists($path)) {
            abort(404, 'File video tidak ditemukan.');
        }

        $mime = @mime_content_type($path) ?: 'video/mp4';

        return response()->file($path, [
            'Content-Type' => $mime,
            'Accept-Ranges' => 'bytes',
        ]);
    }

    public function viewPdf($id)
    {
        $pembimbing = $this->authorizePembimbing();
        $modul = ModulPembelajaran::where('id_pembimbing', $pembimbing->id_pembimbing)
            ->where('id_modul', $id)
            ->firstOrFail();

        // If modul has file_pdf
        if ($modul->file_pdf) {
            $path = storage_path('app/public/' . $modul->file_pdf);
            if (file_exists($path)) {
                return response()->file($path, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . basename($path) . '"'
                ]);
            }
        }

        // Or fallback to first sub materi file
        $firstFile = ModulSubMateriFile::whereHas('subMateri', fn($q) => $q->where('id_modul', $modul->id_modul))->first();
        if ($firstFile) {
            $path = storage_path('app/public/' . $firstFile->file_pdf);
            if (file_exists($path)) {
                return response()->file($path, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . basename($path) . '"'
                ]);
            }
        }

        abort(404, 'File PDF tidak ditemukan.');
    }

    public function destroyFile($id_file)
    {
        $pembimbing = $this->authorizePembimbing();
        $file = ModulSubMateriFile::whereHas('subMateri.modul', fn($q) => $q->where('id_pembimbing', $pembimbing->id_pembimbing))
            ->where('id_file', $id_file)
            ->firstOrFail();

        if ($file->file_pdf && Storage::disk('public')->exists($file->file_pdf)) {
            Storage::disk('public')->delete($file->file_pdf);
        }
        $file->delete();

        return back()->with('success', 'File materi PDF berhasil dihapus.');
    }

    public function destroyVideo($id_video)
    {
        $pembimbing = $this->authorizePembimbing();
        $video = ModulSubMateriVideo::whereHas('subMateri.modul', fn($q) => $q->where('id_pembimbing', $pembimbing->id_pembimbing))
            ->where('id_video', $id_video)
            ->firstOrFail();

        if ($video->tipe_video === 'upload' && $video->video_url && Storage::disk('public')->exists($video->video_url)) {
            Storage::disk('public')->delete($video->video_url);
        }
        $video->delete();

        return back()->with('success', 'Video pembelajaran berhasil dihapus.');
    }

    public function destroySoal($id_soal)
    {
        $pembimbing = $this->authorizePembimbing();
        $soal = ModulSoal::whereHas('modul', fn($q) => $q->where('id_pembimbing', $pembimbing->id_pembimbing))
            ->where('id_soal', $id_soal)
            ->firstOrFail();

        $soal->delete();

        return back()->with('success', 'Butir soal kuis berhasil dihapus.');
    }

    public function destroy($id)
    {
        $pembimbing = $this->authorizePembimbing();
        $modul = ModulPembelajaran::with(['subMateris.files', 'subMateris.videos'])
            ->where('id_pembimbing', $pembimbing->id_pembimbing)
            ->where('id_modul', $id)
            ->firstOrFail();

        // Clean up root files & custom banner
        $this->hapusGambarBanner($modul->gambar_banner);
        if ($modul->file_pdf && Storage::disk('public')->exists($modul->file_pdf)) {
            Storage::disk('public')->delete($modul->file_pdf);
        }
        if ($modul->tipe_video === 'upload' && $modul->video_url && Storage::disk('public')->exists($modul->video_url)) {
            Storage::disk('public')->delete($modul->video_url);
        }

        // Clean up sub materi files
        foreach ($modul->subMateris as $sm) {
            foreach ($sm->files as $f) {
                if ($f->file_pdf && Storage::disk('public')->exists($f->file_pdf)) {
                    Storage::disk('public')->delete($f->file_pdf);
                }
            }
            foreach ($sm->videos as $v) {
                if ($v->tipe_video === 'upload' && $v->video_url && Storage::disk('public')->exists($v->video_url)) {
                    Storage::disk('public')->delete($v->video_url);
                }
            }
        }

        $judul = $modul->judul;
        $modul->delete();

        return redirect()->route('pembimbing.modul.index')->with('success', "Folder modul \"{$judul}\" beserta seluruh materinya berhasil dihapus.");
    }
}
