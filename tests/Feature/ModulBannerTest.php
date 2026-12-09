<?php

namespace Tests\Feature;

use App\Models\ModulPembelajaran;
use App\Models\ModulSiswa;
use App\Models\Pembimbing;
use App\Models\Siswa;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModulBannerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pembimbing', function (Blueprint $table) {
            $table->string('id_pembimbing')->primary();
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('jabatan')->nullable();
            $table->string('instansi')->nullable();
            $table->string('no_telp')->nullable();
            $table->timestamps();
        });

        Schema::create('siswa', function (Blueprint $table) {
            $table->string('nisn')->primary();
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('no_hp')->nullable();
            $table->string('password');
            $table->string('kelas')->nullable();
            $table->string('jurusan')->nullable();
            $table->string('sekolah')->nullable();
            $table->string('perusahaan')->nullable();
            $table->string('jenis_kelamin')->nullable();
            $table->string('status')->default('aktif');
            $table->string('id_pembimbing')->nullable();
            $table->date('tgl_mulai_magang')->nullable();
            $table->date('tgl_selesai_magang')->nullable();
            $table->timestamps();
        });

        Schema::create('penilaian', function (Blueprint $table) {
            $table->id('id_penilaian');
            $table->string('nisn');
            $table->timestamps();
        });

        Schema::create('modul_pembelajaran', function (Blueprint $table) {
            $table->id('id_modul');
            $table->string('id_pembimbing');
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->string('warna_folder')->nullable();
            $table->string('file_pdf')->nullable();
            $table->string('tipe_video')->nullable();
            $table->string('video_url')->nullable();
            $table->integer('durasi_kuis')->default(15);
            $table->decimal('jam_pelajaran', 5, 1)->nullable();
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_selesai')->nullable();
            $table->timestamps();
        });

        $bannerMigration = require database_path('migrations/2026_12_08_000001_add_gambar_banner_to_modul_pembelajaran_table.php');
        $bannerMigration->up();

        Schema::create('modul_sub_materi', function (Blueprint $table) {
            $table->id('id_sub_materi');
            $table->unsignedBigInteger('id_modul');
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->integer('urutan')->default(1);
            $table->boolean('ada_kuis')->default(false);
            $table->integer('durasi_kuis')->default(15);
            $table->timestamps();
        });

        Schema::create('modul_sub_materi_file', function (Blueprint $table) {
            $table->id('id_file');
            $table->unsignedBigInteger('id_sub_materi');
            $table->string('judul_file');
            $table->string('file_pdf');
            $table->integer('urutan')->default(1);
            $table->timestamps();
        });

        Schema::create('modul_sub_materi_video', function (Blueprint $table) {
            $table->id('id_video');
            $table->unsignedBigInteger('id_sub_materi');
            $table->string('judul_video');
            $table->string('tipe_video')->default('youtube');
            $table->string('video_url');
            $table->integer('urutan')->default(1);
            $table->timestamps();
        });

        Schema::create('modul_soal', function (Blueprint $table) {
            $table->id('id_soal');
            $table->unsignedBigInteger('id_modul');
            $table->unsignedBigInteger('id_sub_materi')->nullable();
            $table->text('pertanyaan');
            $table->string('opsi_a')->default('-');
            $table->string('opsi_b')->default('-');
            $table->string('opsi_c')->default('-');
            $table->string('opsi_d')->default('-');
            $table->string('kunci_jawaban')->default('a');
            $table->timestamps();
        });

        Schema::create('modul_siswa', function (Blueprint $table) {
            $table->id('id_modul_siswa');
            $table->unsignedBigInteger('id_modul');
            $table->string('nisn');
            $table->boolean('pdf_selesai')->default(false);
            $table->boolean('video_selesai')->default(false);
            $table->boolean('kuis_selesai')->default(false);
            $table->decimal('nilai_kuis', 5, 2)->nullable();
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_selesai')->nullable();
            $table->timestamps();
        });

        Schema::create('modul_sub_materi_siswa', function (Blueprint $table) {
            $table->id('id_progress');
            $table->unsignedBigInteger('id_modul_siswa');
            $table->unsignedBigInteger('id_sub_materi');
            $table->boolean('pdf_selesai')->default(false);
            $table->boolean('video_selesai')->default(false);
            $table->boolean('kuis_selesai')->default(false);
            $table->decimal('nilai_kuis', 5, 2)->nullable();
            $table->timestamps();
        });
    }

    private function createPembimbing(): Pembimbing
    {
        return Pembimbing::create([
            'id_pembimbing' => 'PB01',
            'nama' => 'Pembimbing Uji',
            'email' => 'pb@example.com',
            'password' => Hash::make('secret123'),
        ]);
    }

    private function createSiswa(string $nisn = '100001'): Siswa
    {
        return Siswa::create([
            'nisn' => $nisn,
            'nama' => 'Siswa ' . $nisn,
            'email' => "siswa{$nisn}@example.com",
            'password' => Hash::make('secret123'),
            'status' => 'aktif',
        ]);
    }

    public function test_pembimbing_bisa_upload_ganti_reset_dan_hapus_gambar_kartu_modul(): void
    {
        Storage::fake('public');

        $pembimbing = $this->createPembimbing();
        $siswaAssigned = $this->createSiswa('100001');
        $siswaOther = $this->createSiswa('100002');

        // 1. Tambah modul dengan gambar banner PNG
        $firstBanner = UploadedFile::fake()->image('banner1.png', 800, 400);
        $this->actingAs($pembimbing)
            ->post(route('pembimbing.modul.store'), [
                'judul' => 'Modul Statistik Dasar',
                'deskripsi' => 'Deskripsi modul',
                'jam_pelajaran' => 4,
                'gambar_banner' => $firstBanner,
                'sub_materi' => [
                    [
                        'judul' => 'Sub Materi 1',
                        'ada_kuis' => '0',
                    ],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success')
            ->assertRedirect();

        $modul = ModulPembelajaran::first();
        $this->assertNotNull($modul);
        $this->assertNotNull($modul->gambar_banner);
        Storage::disk('public')->assertExists($modul->gambar_banner);
        $firstPath = $modul->gambar_banner;

        // Assign ke siswa 100001
        ModulSiswa::create([
            'id_modul' => $modul->id_modul,
            'nisn' => $siswaAssigned->nisn,
        ]);

        // Siswa yang ditugaskan melihat gambar kustom di /siswa/modul dan bisa akses /modul/{id}/banner
        $siswaPage = $this->actingAs($siswaAssigned)->get(route('siswa.modul.index'));
        $siswaPage->assertStatus(200);
        $siswaPage->assertSee('class="course-banner-img"', false);
        $siswaPage->assertDontSee('class="course-banner-svg"', false);
        $siswaPage->assertSee(route('modul.banner', $modul->id_modul), false);

        $this->actingAs($siswaAssigned)
            ->get(route('modul.banner', $modul->id_modul))
            ->assertStatus(200);

        // Siswa lain yang tidak ditugaskan dilarang mengakses banner
        $this->actingAs($siswaOther)
            ->get(route('modul.banner', $modul->id_modul))
            ->assertStatus(403);

        // Pembimbing juga melihat thumbnail kustom di daftar modul & halaman edit
        $this->actingAs($pembimbing)
            ->get(route('pembimbing.modul.index'))
            ->assertStatus(200)
            ->assertSee(route('modul.banner', $modul->id_modul), false);

        // 2. Ganti gambar banner ke WEBP -> gambar lama dihapus dari storage
        $secondBanner = UploadedFile::fake()->image('banner2.webp', 800, 400);
        $this->actingAs($pembimbing)
            ->put(route('pembimbing.modul.update', $modul->id_modul), [
                'judul' => 'Modul Statistik Dasar',
                'jam_pelajaran' => 4,
                'gambar_banner' => $secondBanner,
            ])
            ->assertRedirect(route('pembimbing.modul.show', $modul->id_modul));

        $modul->refresh();
        $secondPath = $modul->gambar_banner;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // 3. Reset ke header default (hapus gambar kustom) -> file storage terhapus & /siswa/modul kembali ke SVG default
        $this->actingAs($pembimbing)
            ->put(route('pembimbing.modul.update', $modul->id_modul), [
                'judul' => 'Modul Statistik Dasar',
                'jam_pelajaran' => 4,
                'hapus_gambar_banner' => '1',
            ])
            ->assertRedirect(route('pembimbing.modul.show', $modul->id_modul));

        $modul->refresh();
        $this->assertNull($modul->gambar_banner);
        Storage::disk('public')->assertMissing($secondPath);

        $siswaDefaultPage = $this->actingAs($siswaAssigned)->get(route('siswa.modul.index'));
        $siswaDefaultPage->assertStatus(200);
        $siswaDefaultPage->assertSee('class="course-banner-svg"', false);
        $siswaDefaultPage->assertDontSee('class="course-banner-img"', false);

        // 4. Upload lagi lalu hapus modul -> file gambar ikut terhapus
        $thirdBanner = UploadedFile::fake()->image('banner3.jpg', 800, 400);
        $this->actingAs($pembimbing)
            ->put(route('pembimbing.modul.update', $modul->id_modul), [
                'judul' => 'Modul Statistik Dasar',
                'jam_pelajaran' => 4,
                'gambar_banner' => $thirdBanner,
            ])
            ->assertRedirect();

        $thirdPath = $modul->fresh()->gambar_banner;
        Storage::disk('public')->assertExists($thirdPath);

        $this->actingAs($pembimbing)
            ->delete(route('pembimbing.modul.destroy', $modul->id_modul))
            ->assertRedirect(route('pembimbing.modul.index'));

        Storage::disk('public')->assertMissing($thirdPath);
    }

    public function test_validasi_format_dan_ukuran_gambar_banner_ditolak(): void
    {
        Storage::fake('public');
        $pembimbing = $this->createPembimbing();

        $badFile = UploadedFile::fake()->create('bukan_gambar.pdf', 100, 'application/pdf');

        $this->actingAs($pembimbing)
            ->post(route('pembimbing.modul.store'), [
                'judul' => 'Modul Uji Validasi',
                'jam_pelajaran' => 2,
                'gambar_banner' => $badFile,
                'sub_materi' => [
                    ['judul' => 'Sub 1', 'ada_kuis' => '0'],
                ],
            ])
            ->assertSessionHasErrors('gambar_banner');

        $tooBigImage = UploadedFile::fake()->image('besar.png')->size(2500);
        $this->actingAs($pembimbing)
            ->post(route('pembimbing.modul.store'), [
                'judul' => 'Modul Uji Ukuran',
                'jam_pelajaran' => 2,
                'gambar_banner' => $tooBigImage,
                'sub_materi' => [
                    ['judul' => 'Sub 1', 'ada_kuis' => '0'],
                ],
            ])
            ->assertSessionHasErrors('gambar_banner');
    }

    public function test_simpan_dan_update_modul_via_ajax_json_responsif(): void
    {
        Storage::fake('public');
        $pembimbing = $this->createPembimbing();

        $resStore = $this->actingAs($pembimbing)
            ->postJson(route('pembimbing.modul.store'), [
                'judul' => 'Modul Cepat AJAX',
                'deskripsi' => 'Simpan instan',
                'jam_pelajaran' => 3,
                'sub_materi' => [
                    [
                        'judul' => 'Sub 1',
                        'ada_kuis' => '1',
                        'durasi_kuis' => 10,
                        'soals' => [
                            ['pertanyaan' => 'Soal A?', 'opsi_a' => 'Ya', 'opsi_b' => 'Tidak', 'opsi_c' => 'Mungkin', 'opsi_d' => 'Bukan', 'kunci' => 'a'],
                            ['pertanyaan' => 'Soal B?', 'opsi_a' => '1', 'opsi_b' => '2', 'opsi_c' => '3', 'opsi_d' => '4', 'kunci' => 'b'],
                        ],
                    ],
                ],
            ]);

        $resStore->assertStatus(200)
            ->assertJson(['success' => true]);

        $modul = ModulPembelajaran::where('judul', 'Modul Cepat AJAX')->first();
        $this->assertNotNull($modul);
        $this->assertSame(2, $modul->soals()->count());

        $resUpdate = $this->actingAs($pembimbing)
            ->putJson(route('pembimbing.modul.update', $modul->id_modul), [
                'judul' => 'Modul Cepat AJAX Diperbarui',
                'deskripsi' => 'Update tanpa reload',
                'jam_pelajaran' => 5,
            ]);

        $resUpdate->assertStatus(200)
            ->assertJson([
                'success' => true,
                'reload' => false,
                'modul' => [
                    'judul' => 'Modul Cepat AJAX Diperbarui',
                    'jp_formatted' => '5',
                ],
            ]);
    }

    public function test_preupload_chunked_video_dan_pdf_langsung_tersimpan(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $pembimbing = $this->createPembimbing();
        $otherPembimbing = Pembimbing::create([
            'id_pembimbing' => 'PB02',
            'nama' => 'Pembimbing Lain',
            'email' => 'pb2@example.com',
            'password' => Hash::make('secret123'),
        ]);

        // 1. Preupload Video dalam 2 potongan chunk
        $chunk1 = UploadedFile::fake()->createWithContent('profil.mp4', 'CHUNK1_DATA_');
        $chunk2 = UploadedFile::fake()->createWithContent('profil.mp4', 'CHUNK2_DATA');

        $r1 = $this->actingAs($pembimbing)->postJson(route('pembimbing.modul.preupload'), [
            'type' => 'video',
            'upload_id' => 'vid_test_001',
            'chunk_index' => 0,
            'total_chunks' => 2,
            'original_name' => '1. Profil dan Sejarah BPS.mp4',
            'file' => $chunk1,
        ]);
        $r1->assertStatus(200)->assertJson(['success' => true, 'completed' => false]);

        $r2 = $this->actingAs($pembimbing)->postJson(route('pembimbing.modul.preupload'), [
            'type' => 'video',
            'upload_id' => 'vid_test_001',
            'chunk_index' => 1,
            'total_chunks' => 2,
            'original_name' => '1. Profil dan Sejarah BPS.mp4',
            'file' => $chunk2,
        ]);
        $r2->assertStatus(200)->assertJson(['success' => true, 'completed' => true]);
        $videoToken = $r2->json('token');
        $videoPath = $r2->json('path');
        Storage::disk('public')->assertExists($videoPath);
        $this->assertSame('CHUNK1_DATA_CHUNK2_DATA', Storage::disk('public')->get($videoPath));

        // 2. Preupload PDF dalam 1 potongan
        $pdfChunk = UploadedFile::fake()->create('panduan.pdf', 50, 'application/pdf');
        $rPdf = $this->actingAs($pembimbing)->postJson(route('pembimbing.modul.preupload'), [
            'type' => 'pdf',
            'upload_id' => 'pdf_test_001',
            'chunk_index' => 0,
            'total_chunks' => 1,
            'original_name' => 'panduan.pdf',
            'file' => $pdfChunk,
        ]);
        $rPdf->assertStatus(200)->assertJson(['success' => true, 'completed' => true]);
        $pdfToken = $rPdf->json('token');
        $pdfPath = $rPdf->json('path');
        Storage::disk('public')->assertExists($pdfPath);

        // 3. Pembimbing lain tidak bisa memakai atau menghapus token milik PB01
        $this->actingAs($otherPembimbing)
            ->deleteJson(route('pembimbing.modul.preupload.delete'), ['token' => $videoToken])
            ->assertStatus(200);
        Storage::disk('public')->assertExists($videoPath);

        // 4. Simpan modul memakai token preupload (tanpa kirim file ulang!)
        $resSave = $this->actingAs($pembimbing)->postJson(route('pembimbing.modul.store'), [
            'judul' => 'Modul Video Preupload',
            'jam_pelajaran' => 2,
            'sub_materi' => [
                [
                    'judul' => 'Sub Materi 1',
                    'ada_kuis' => '0',
                    'files_judul' => ['Panduan BPS'],
                    'files_preupload' => [$pdfToken],
                    'videos' => [
                        [
                            'judul' => 'Profil BPS',
                            'tipe_video' => 'upload',
                            'preupload' => $videoToken,
                        ],
                    ],
                ],
            ],
        ]);
        $resSave->assertStatus(200)->assertJson(['success' => true]);

        $modul = ModulPembelajaran::where('judul', 'Modul Video Preupload')->with(['subMateris.files', 'subMateris.videos'])->first();
        $this->assertNotNull($modul);
        $this->assertSame($pdfPath, $modul->subMateris->first()->files->first()->file_pdf);
        $this->assertSame($videoPath, $modul->subMateris->first()->videos->first()->video_url);

        // 5. Hapus preupload oleh pemiliknya menghapus file dari storage
        $pdfCancel = $this->actingAs($pembimbing)->postJson(route('pembimbing.modul.preupload'), [
            'type' => 'pdf',
            'upload_id' => 'pdf_cancel_001',
            'chunk_index' => 0,
            'total_chunks' => 1,
            'original_name' => 'batal.pdf',
            'file' => UploadedFile::fake()->create('batal.pdf', 20, 'application/pdf'),
        ]);
        $cancelPath = $pdfCancel->json('path');
        Storage::disk('public')->assertExists($cancelPath);

        $this->actingAs($pembimbing)
            ->deleteJson(route('pembimbing.modul.preupload.delete'), ['token' => $pdfCancel->json('token')])
            ->assertStatus(200);
        Storage::disk('public')->assertMissing($cancelPath);
    }
}
