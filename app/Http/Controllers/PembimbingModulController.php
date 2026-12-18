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
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

    /** Batas ukuran materi modul, dalam KB (selaras dengan php.ini 256M). */
    private const MAKS_PDF_KB = 250 * 1024;
    private const MAKS_VIDEO_KB = 250 * 1024;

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
            'Cache-Control' => 'private, max-age=86400, immutable',
        ]);
    }

    /**
     * Unggah media (PDF/Video) secara background & bertahap (chunked) saat pembimbing mengisi form,
     * sehingga klik Simpan hanya memproses metadata dan langsung selesai.
     */
    public function preuploadMedia(Request $request)
    {
        $pembimbing = $this->authorizePembimbing();

        $validated = $request->validate([
            'type' => 'required|in:pdf,video',
            'upload_id' => ['required', 'regex:/^[A-Za-z0-9_-]{8,64}$/'],
            'chunk_index' => 'required|integer|min:0|max:500',
            'total_chunks' => 'required|integer|min:1|max:500',
            'original_name' => 'required|string|max:255',
            'file' => 'required|file|max:12288', // maks 12 MB per chunk (client kirim 2 MB)
        ]);

        $type = $validated['type'];
        $chunkIndex = (int) $validated['chunk_index'];
        $totalChunks = (int) $validated['total_chunks'];
        if ($chunkIndex >= $totalChunks) {
            return response()->json(['success' => false, 'message' => 'Indeks potongan file tidak valid.'], 422);
        }

        $ext = strtolower(pathinfo($validated['original_name'], PATHINFO_EXTENSION));
        $allowedExt = $type === 'pdf' ? ['pdf'] : ['mp4', 'webm', 'ogg', 'mov', 'm4v'];
        if (! in_array($ext, $allowedExt, true)) {
            return response()->json(['success' => false, 'message' => 'Format file tidak didukung untuk tipe ' . strtoupper($type) . '.'], 422);
        }

        $safeOwner = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $pembimbing->id_pembimbing);
        $tmpRel = "preupload_tmp/{$safeOwner}_{$validated['upload_id']}.part";
        $tmpDir = dirname(Storage::disk('local')->path($tmpRel));
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0755, true);
        }
        $tmpFull = Storage::disk('local')->path($tmpRel);

        $chunkFile = $request->file('file');
        $in = fopen($chunkFile->getRealPath(), 'rb');
        $out = fopen($tmpFull, $chunkIndex === 0 ? 'wb' : 'ab');
        if (! $in || ! $out) {
            if ($in) fclose($in);
            if ($out) fclose($out);
            return response()->json(['success' => false, 'message' => 'Gagal menulis potongan file sementara.'], 500);
        }

        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);

        clearstatcache(true, $tmpFull);
        $maxTotalBytes = $type === 'pdf' ? self::MAKS_PDF_KB * 1024 : self::MAKS_VIDEO_KB * 1024;
        if (filesize($tmpFull) > $maxTotalBytes) {
            @unlink($tmpFull);
            return response()->json(['success' => false, 'message' => 'Ukuran file melebihi batas maksimal 250 MB.'], 422);
        }

        if ($chunkIndex + 1 < $totalChunks) {
            return response()->json([
                'success' => true,
                'completed' => false,
                'chunk_index' => $chunkIndex,
            ]);
        }

        $folder = $type === 'pdf' ? 'modul_pdf' : 'modul_video';
        $finalFilename = Str::random(40) . '.' . $ext;
        $finalRel = "{$folder}/{$finalFilename}";
        $finalFull = Storage::disk('public')->path($finalRel);
        $finalDir = dirname($finalFull);
        if (! is_dir($finalDir)) {
            @mkdir($finalDir, 0755, true);
        }

        if (! @rename($tmpFull, $finalFull)) {
            if (! @copy($tmpFull, $finalFull)) {
                @unlink($tmpFull);
                return response()->json(['success' => false, 'message' => 'Gagal memindahkan file ke penyimpanan publik.'], 500);
            }
            @unlink($tmpFull);
        }

        $token = Crypt::encryptString(json_encode([
            'pb' => (string) $pembimbing->id_pembimbing,
            'type' => $type,
            'path' => $finalRel,
        ]));

        return response()->json([
            'success' => true,
            'completed' => true,
            'token' => $token,
            'path' => $finalRel,
            'original_name' => $validated['original_name'],
        ]);
    }

    public function deletePreuploadMedia(Request $request)
    {
        $pembimbing = $this->authorizePembimbing();
        $token = (string) $request->input('token', '');
        $path = $this->decryptPreuploadToken($token, $pembimbing);
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        return response()->json(['success' => true]);
    }

    private function decryptPreuploadToken(?string $token, Pembimbing $pembimbing, ?string $expectedType = null): ?string
    {
        if (! $token) {
            return null;
        }

        try {
            $payload = json_decode(Crypt::decryptString($token), true);
            if (! is_array($payload)) {
                return null;
            }
            if (($payload['pb'] ?? null) !== (string) $pembimbing->id_pembimbing) {
                return null;
            }
            if ($expectedType !== null && ($payload['type'] ?? null) !== $expectedType) {
                return null;
            }
            $path = (string) ($payload['path'] ?? '');
            if (! preg_match('#^modul_(pdf|video)/[A-Za-z0-9._-]+$#', $path)) {
                return null;
            }
            if (! Storage::disk('public')->exists($path)) {
                return null;
            }

            return $path;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Kumpulkan row PDF, video, dan soal ke array batch agar hemat query INSERT saat simpan/update modul.
     *
     * @param array<int, array<string, mixed>> $fileBatch
     * @param array<int, array<string, mixed>> $videoBatch
     * @param array<int, array<string, mixed>> $soalBatch
     */
    private function kumpulkanKontenSubMateri(
        Pembimbing $pembimbing,
        ModulPembelajaran $modul,
        ModulSubMateri $subMateri,
        array $smData,
        array $smFiles,
        bool $adaKuis,
        int $fileOrderOffset,
        int $videoOrderOffset,
        $timestamp,
        array &$fileBatch,
        array &$videoBatch,
        array &$soalBatch
    ): void {
        $directFiles = is_array($smFiles['files'] ?? null) ? $smFiles['files'] : [];
        $preuploadFiles = is_array($smData['files_preupload'] ?? null) ? $smData['files_preupload'] : [];
        $fileIndices = array_unique(array_merge(array_keys($preuploadFiles), array_keys($directFiles)));
        sort($fileIndices);

        $orderStep = 0;
        foreach ($fileIndices as $fIdx) {
            $path = null;
            $fallbackName = null;

            if (! empty($preuploadFiles[$fIdx])) {
                $path = $this->decryptPreuploadToken((string) $preuploadFiles[$fIdx], $pembimbing, 'pdf');
            } elseif (isset($directFiles[$fIdx]) && $directFiles[$fIdx] && $directFiles[$fIdx]->isValid()) {
                $pdfFile = $directFiles[$fIdx];
                $path = $pdfFile->store('modul_pdf', 'public');
                $fallbackName = $pdfFile->getClientOriginalName();
            }

            if ($path) {
                $orderStep++;
                $urutan = $fileOrderOffset + $orderStep;
                $judulInput = $smData['files_judul'][$fIdx] ?? null;
                $judulFile = ! empty($judulInput) ? $judulInput : ($fallbackName ?: "Dokumen Materi {$urutan}");
                $fileBatch[] = [
                    'id_sub_materi' => $subMateri->id_sub_materi,
                    'judul_file' => $judulFile,
                    'file_pdf' => $path,
                    'urutan' => $urutan,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }
        }

        if (! empty($smData['videos']) && is_array($smData['videos'])) {
            $videoStep = 0;
            foreach ($smData['videos'] as $vIdx => $vData) {
                $tipeVideo = $vData['tipe_video'] ?? 'youtube';
                $videoUrl = null;

                if ($tipeVideo === 'upload') {
                    if (! empty($vData['preupload'])) {
                        $videoUrl = $this->decryptPreuploadToken((string) $vData['preupload'], $pembimbing, 'video');
                    } elseif (isset($smFiles['videos'][$vIdx]['file']) && $smFiles['videos'][$vIdx]['file']->isValid()) {
                        $videoUrl = $smFiles['videos'][$vIdx]['file']->store('modul_video', 'public');
                    }
                } else {
                    $videoUrl = $vData['url'] ?? null;
                }

                if ($videoUrl) {
                    $videoStep++;
                    $urutan = $videoOrderOffset + $videoStep;
                    $judulVideo = ! empty($vData['judul']) ? $vData['judul'] : "Video Materi {$urutan}";
                    $videoBatch[] = [
                        'id_sub_materi' => $subMateri->id_sub_materi,
                        'judul_video' => $judulVideo,
                        'tipe_video' => $tipeVideo,
                        'video_url' => $videoUrl,
                        'urutan' => $urutan,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                }
            }
        }

        if ($adaKuis && ! empty($smData['soals']) && is_array($smData['soals'])) {
            foreach ($smData['soals'] as $sData) {
                if (! empty($sData['pertanyaan'])) {
                    $soalBatch[] = [
                        'id_modul' => $modul->id_modul,
                        'id_sub_materi' => $subMateri->id_sub_materi,
                        'pertanyaan' => $sData['pertanyaan'],
                        'opsi_a' => $sData['opsi_a'] ?? '-',
                        'opsi_b' => $sData['opsi_b'] ?? '-',
                        'opsi_c' => $sData['opsi_c'] ?? '-',
                        'opsi_d' => $sData['opsi_d'] ?? '-',
                        'kunci_jawaban' => $sData['kunci'] ?? 'a',
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                }
            }
        }
    }

    private function flushBatchKonten(array $fileBatch, array $videoBatch, array $soalBatch): void
    {
        if ($fileBatch !== []) {
            ModulSubMateriFile::insert($fileBatch);
        }
        if ($videoBatch !== []) {
            ModulSubMateriVideo::insert($videoBatch);
        }
        if ($soalBatch !== []) {
            ModulSoal::insert($soalBatch);
        }
    }

    public function index()
    {
        $pembimbing = $this->authorizePembimbing();
        $moduls = ModulPembelajaran::with([
            'subMateris.files',
            'subMateris.videos',
            'subMateris.soals',
            'modulSiswas.siswa',
            'soals',
        ])
        ->where('id_pembimbing', $pembimbing->id_pembimbing)
        // Modul yang dibuat paling awal tampil paling atas (Materi 1).
        ->orderBy('created_at', 'asc')
        ->orderBy('id_modul', 'asc')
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

            // 2. Simpan Sub Materi + batch insert file, video, dan soal
            $subMateriInputs = $request->input('sub_materi', []);
            $subMateriFiles = $request->file('sub_materi', []);
            $now = now();
            $fileBatch = [];
            $videoBatch = [];
            $soalBatch = [];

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

                $this->kumpulkanKontenSubMateri(
                    $pembimbing,
                    $modul,
                    $subMateri,
                    $smData,
                    $subMateriFiles[$index] ?? [],
                    $adaKuis,
                    0,
                    0,
                    $now,
                    $fileBatch,
                    $videoBatch,
                    $soalBatch
                );
            }

            $this->flushBatchKonten($fileBatch, $videoBatch, $soalBatch);

            DB::commit();
            $successMsg = 'Folder modul pembelajaran berhasil dibuat!';
            $redirectUrl = route('pembimbing.modul.show', $modul->id_modul);

            if ($request->expectsJson()) {
                session()->flash('success', $successMsg);
                return response()->json([
                    'success' => true,
                    'message' => $successMsg,
                    'id_modul' => $modul->id_modul,
                    'redirect_url' => $redirectUrl,
                ]);
            }

            return redirect()->to($redirectUrl)->with('success', $successMsg);
        } catch (\Exception $e) {
            DB::rollBack();
            $this->hapusGambarBanner($uploadedBannerPath ?? null);
            $errMsg = 'Gagal menyimpan modul: ' . $e->getMessage();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errMsg,
                ], 500);
            }

            return back()->withInput()->with('error', $errMsg);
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
            'existing_soal.*.pertanyaan' => 'required|string',
            'existing_soal.*.opsi_a' => 'required|string|max:255',
            'existing_soal.*.opsi_b' => 'required|string|max:255',
            'existing_soal.*.opsi_c' => 'required|string|max:255',
            'existing_soal.*.opsi_d' => 'required|string|max:255',
            'existing_soal.*.kunci' => 'required|in:a,b,c,d,A,B,C,D',
        ]
            + $this->aturanBerkas('existing_sub_materi.*.files.*', 'existing_sub_materi.*.videos.*.file')
            + $this->aturanBerkas('new_sub_materi.*.files.*', 'new_sub_materi.*.videos.*.file'), [
            'existing_soal.*.pertanyaan.required' => 'Pertanyaan soal yang diedit tidak boleh kosong.',
            'existing_soal.*.opsi_a.required' => 'Pilihan jawaban A pada soal yang diedit tidak boleh kosong.',
            'existing_soal.*.opsi_b.required' => 'Pilihan jawaban B pada soal yang diedit tidak boleh kosong.',
            'existing_soal.*.opsi_c.required' => 'Pilihan jawaban C pada soal yang diedit tidak boleh kosong.',
            'existing_soal.*.opsi_d.required' => 'Pilihan jawaban D pada soal yang diedit tidak boleh kosong.',
            'existing_soal.*.opsi_a.max' => 'Pilihan jawaban A maksimal 255 karakter.',
            'existing_soal.*.opsi_b.max' => 'Pilihan jawaban B maksimal 255 karakter.',
            'existing_soal.*.opsi_c.max' => 'Pilihan jawaban C maksimal 255 karakter.',
            'existing_soal.*.opsi_d.max' => 'Pilihan jawaban D maksimal 255 karakter.',
            'existing_soal.*.kunci.required' => 'Kunci jawaban soal yang diedit harus dipilih.',
            'existing_soal.*.kunci.in' => 'Kunci jawaban harus salah satu dari A, B, C, atau D.',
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

            $now = now();
            $fileBatch = [];
            $videoBatch = [];
            $soalBatch = [];

            // 2. Update existing sub materi & kumpulkan file/video/soal baru dalam batch
            if ($request->has('existing_sub_materi')) {
                $existingSubMap = $modul->subMateris()->get()->keyBy('id_sub_materi');
                $existingFiles = $request->file('existing_sub_materi', []);

                foreach ($request->input('existing_sub_materi', []) as $smId => $smData) {
                    $subMateri = $existingSubMap->get($smId);
                    if ($subMateri) {
                        $adaKuis = !empty($smData['ada_kuis']) && $smData['ada_kuis'] == '1';
                        $subMateri->update([
                            'judul' => !empty($smData['judul']) ? $smData['judul'] : $subMateri->judul,
                            'deskripsi' => $smData['deskripsi'] ?? $subMateri->deskripsi,
                            'ada_kuis' => $adaKuis,
                            'durasi_kuis' => !empty($smData['durasi_kuis']) ? (int)$smData['durasi_kuis'] : $subMateri->durasi_kuis,
                        ]);

                        $smFiles = $existingFiles[$smId] ?? [];
                        $hasPdfFiles = ! empty($smFiles['files']) || ! empty($smData['files_preupload']);
                        $maxFUrutan = $hasPdfFiles ? ($subMateri->files()->max('urutan') ?? 0) : 0;
                        $hasUploadVideo = ! empty($smData['videos']);
                        $maxVUrutan = $hasUploadVideo ? ($subMateri->videos()->max('urutan') ?? 0) : 0;

                        $this->kumpulkanKontenSubMateri(
                            $pembimbing,
                            $modul,
                            $subMateri,
                            $smData,
                            $smFiles,
                            $adaKuis,
                            $maxFUrutan,
                            $maxVUrutan,
                            $now,
                            $fileBatch,
                            $videoBatch,
                            $soalBatch
                        );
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

                    $this->kumpulkanKontenSubMateri(
                        $pembimbing,
                        $modul,
                        $subMateri,
                        $nData,
                        $newSubFiles[$nIdx] ?? [],
                        $adaKuis,
                        0,
                        0,
                        $now,
                        $fileBatch,
                        $videoBatch,
                        $soalBatch
                    );
                }
            }

            // 3. Perbarui soal kuis yang diedit (berdasarkan ID soal, hanya soal milik modul ini).
            $jumlahSoalDiedit = $this->perbaruiSoalEksisting($modul, (array) $request->input('existing_soal', []));

            $hasStructuralChanges = $fileBatch !== [] || $videoBatch !== [] || $soalBatch !== [] || $jumlahSoalDiedit > 0 || ! empty($request->input('new_sub_materi', []));
            $this->flushBatchKonten($fileBatch, $videoBatch, $soalBatch);

            DB::commit();
            $this->hapusGambarBanner($oldBannerToDelete);

            $successMsg = 'Seluruh perubahan modul pembelajaran berhasil disimpan!';
            $redirectUrl = route('pembimbing.modul.show', $modul->id_modul);

            if ($request->expectsJson()) {
                $modul->refresh();
                if ($hasStructuralChanges || $request->boolean('from_edit_page')) {
                    session()->flash('success', $successMsg);
                }

                return response()->json([
                    'success' => true,
                    'reload' => $hasStructuralChanges,
                    'message' => $successMsg,
                    'redirect_url' => $redirectUrl,
                    'modul' => [
                        'judul' => $modul->judul,
                        'deskripsi' => $modul->deskripsi,
                        'jp_formatted' => $modul->jp_formatted,
                        'banner_url' => $modul->banner_url,
                    ],
                ]);
            }

            return redirect()->to($redirectUrl)->with('success', $successMsg);
        } catch (\Exception $e) {
            DB::rollBack();
            $this->hapusGambarBanner($uploadedBannerPath);
            $errMsg = 'Gagal menyimpan perubahan modul: ' . $e->getMessage();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errMsg,
                ], 500);
            }

            return back()->withInput()->with('error', $errMsg);
        }
    }

    /**
     * Simpan hasil edit soal kuis yang sudah tersimpan. ID soal tetap sama agar jawaban siswa
     * yang sudah tercatat tidak kehilangan pasangannya. ID yang bukan milik modul ini diabaikan.
     *
     * @param array<int|string, array<string, mixed>> $dataSoal
     * @return int jumlah soal yang benar-benar berubah
     */
    private function perbaruiSoalEksisting(ModulPembelajaran $modul, array $dataSoal): int
    {
        if ($dataSoal === []) {
            return 0;
        }

        $soalModul = ModulSoal::where('id_modul', $modul->id_modul)
            ->whereIn('id_soal', array_keys($dataSoal))
            ->get()
            ->keyBy('id_soal');

        $berubah = 0;
        foreach ($dataSoal as $idSoal => $data) {
            $soal = $soalModul->get($idSoal);
            if (! $soal) {
                continue;
            }

            $soal->fill([
                'pertanyaan' => $data['pertanyaan'],
                'opsi_a' => $data['opsi_a'],
                'opsi_b' => $data['opsi_b'],
                'opsi_c' => $data['opsi_c'],
                'opsi_d' => $data['opsi_d'],
                'kunci_jawaban' => strtolower($data['kunci']),
            ]);

            if ($soal->isDirty()) {
                $soal->save();
                $berubah++;
            }
        }

        return $berubah;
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

        $path = Storage::disk('public')->path($file->file_pdf);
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

        $path = Storage::disk('public')->path($video->video_url);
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
            $path = Storage::disk('public')->path($modul->file_pdf);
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
            $path = Storage::disk('public')->path($firstFile->file_pdf);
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
