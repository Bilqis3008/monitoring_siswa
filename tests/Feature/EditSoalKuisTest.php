<?php

namespace Tests\Feature;

use App\Models\ModulPembelajaran;
use App\Models\ModulSoal;
use App\Models\ModulSubMateri;
use App\Models\Pembimbing;
use App\Models\Siswa;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EditSoalKuisTest extends TestCase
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

    /** @return array{0: Pembimbing, 1: ModulPembelajaran, 2: ModulSubMateri, 3: ModulSoal, 4: ModulSoal} */
    private function siapkanModulDenganDuaSoal(string $idPembimbing = 'PB01'): array
    {
        $pembimbing = Pembimbing::firstOrCreate(
            ['id_pembimbing' => $idPembimbing],
            ['nama' => 'Pembimbing ' . $idPembimbing, 'email' => strtolower($idPembimbing) . '@example.com', 'password' => Hash::make('secret123')]
        );

        $modul = ModulPembelajaran::create([
            'id_pembimbing' => $idPembimbing,
            'judul' => 'Modul ' . $idPembimbing,
            'jam_pelajaran' => 2,
        ]);

        $sub = ModulSubMateri::create([
            'id_modul' => $modul->id_modul,
            'judul' => 'Sub Materi 1',
            'urutan' => 1,
            'ada_kuis' => true,
        ]);

        $buat = fn (string $tanya, string $kunci) => ModulSoal::create([
            'id_modul' => $modul->id_modul,
            'id_sub_materi' => $sub->id_sub_materi,
            'pertanyaan' => $tanya,
            'opsi_a' => 'Jawaban A',
            'opsi_b' => 'Jawaban B',
            'opsi_c' => 'Jawaban C',
            'opsi_d' => 'Jawaban D',
            'kunci_jawaban' => $kunci,
        ]);

        return [$pembimbing, $modul, $sub, $buat('Soal pertama?', 'a'), $buat('Soal kedua?', 'b')];
    }

    private function dataUpdate(ModulSubMateri $sub, array $existingSoal): array
    {
        return [
            'judul' => 'Modul',
            'jam_pelajaran' => 2,
            'existing_sub_materi' => [$sub->id_sub_materi => ['ada_kuis' => '1', 'durasi_kuis' => 15]],
            'existing_soal' => $existingSoal,
        ];
    }

    public function test_halaman_detail_menampilkan_isian_edit_untuk_soal_tersimpan(): void
    {
        [$pembimbing, $modul, , $soal1] = $this->siapkanModulDenganDuaSoal();

        $this->actingAs($pembimbing)
            ->get(route('pembimbing.modul.show', $modul->id_modul))
            ->assertStatus(200)
            ->assertSee("existing_soal[{$soal1->id_soal}][pertanyaan]", false)
            ->assertSee("existing_soal[{$soal1->id_soal}][kunci]", false);
    }

    public function test_pemilik_bisa_mengedit_soal_dan_id_soal_tetap_sama(): void
    {
        [$pembimbing, $modul, $sub, $soal1, $soal2] = $this->siapkanModulDenganDuaSoal();

        $this->actingAs($pembimbing)
            ->put(route('pembimbing.modul.update', $modul->id_modul), $this->dataUpdate($sub, [
                $soal1->id_soal => [
                    'pertanyaan' => 'Soal pertama sudah dibetulkan?',
                    'opsi_a' => 'Baru A',
                    'opsi_b' => 'Baru B',
                    'opsi_c' => 'Baru C',
                    'opsi_d' => 'Baru D',
                    'kunci' => 'C',
                ],
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pembimbing.modul.show', $modul->id_modul));

        $soal1->refresh();
        $this->assertSame('Soal pertama sudah dibetulkan?', $soal1->pertanyaan);
        $this->assertSame('Baru A', $soal1->opsi_a);
        $this->assertSame('Baru D', $soal1->opsi_d);
        $this->assertSame('c', $soal1->kunci_jawaban);

        // Soal lain tidak tersentuh dan jumlah soal tidak bertambah (tidak hapus lalu buat ulang).
        $soal2->refresh();
        $this->assertSame('Soal kedua?', $soal2->pertanyaan);
        $this->assertSame('b', $soal2->kunci_jawaban);
        $this->assertSame(2, ModulSoal::count());
    }

    public function test_soal_yang_tidak_berubah_tidak_disimpan_ulang(): void
    {
        [$pembimbing, $modul, $sub, $soal1] = $this->siapkanModulDenganDuaSoal();
        ModulSoal::where('id_soal', $soal1->id_soal)->update(['updated_at' => '2026-01-01 00:00:00']);

        $this->actingAs($pembimbing)
            ->put(route('pembimbing.modul.update', $modul->id_modul), $this->dataUpdate($sub, [
                $soal1->id_soal => [
                    'pertanyaan' => 'Soal pertama?',
                    'opsi_a' => 'Jawaban A',
                    'opsi_b' => 'Jawaban B',
                    'opsi_c' => 'Jawaban C',
                    'opsi_d' => 'Jawaban D',
                    'kunci' => 'a',
                ],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-01-01 00:00:00', $soal1->fresh()->updated_at->format('Y-m-d H:i:s'));
    }

    public function test_pembimbing_lain_tidak_bisa_mengubah_soal_milik_orang_lain(): void
    {
        [, $modulA, , $soalA] = $this->siapkanModulDenganDuaSoal('PB01');
        [$pembimbingB, $modulB, $subB] = $this->siapkanModulDenganDuaSoal('PB02');

        $dataCurang = [
            $soalA->id_soal => [
                'pertanyaan' => 'DIUBAH PEMBIMBING LAIN',
                'opsi_a' => 'x', 'opsi_b' => 'x', 'opsi_c' => 'x', 'opsi_d' => 'x',
                'kunci' => 'd',
            ],
        ];

        // Lewat modulnya sendiri dengan ID soal milik orang lain: soal itu diabaikan.
        $this->actingAs($pembimbingB)
            ->put(route('pembimbing.modul.update', $modulB->id_modul), $this->dataUpdate($subB, $dataCurang));
        $this->assertSame('Soal pertama?', $soalA->fresh()->pertanyaan);

        // Lewat modul milik orang lain: ditolak.
        $this->actingAs($pembimbingB)
            ->put(route('pembimbing.modul.update', $modulA->id_modul), $this->dataUpdate($subB, $dataCurang))
            ->assertStatus(404);
        $this->assertSame('Soal pertama?', $soalA->fresh()->pertanyaan);
    }

    public function test_kunci_tidak_valid_dan_isian_kosong_ditolak(): void
    {
        [$pembimbing, $modul, $sub, $soal1] = $this->siapkanModulDenganDuaSoal();

        $lengkap = [
            'pertanyaan' => 'Diubah?',
            'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D',
            'kunci' => 'a',
        ];

        $this->actingAs($pembimbing)
            ->put(route('pembimbing.modul.update', $modul->id_modul), $this->dataUpdate($sub, [
                $soal1->id_soal => array_merge($lengkap, ['kunci' => 'e']),
            ]))
            ->assertSessionHasErrors('existing_soal.' . $soal1->id_soal . '.kunci');

        $this->actingAs($pembimbing)
            ->put(route('pembimbing.modul.update', $modul->id_modul), $this->dataUpdate($sub, [
                $soal1->id_soal => array_merge($lengkap, ['pertanyaan' => '']),
            ]))
            ->assertSessionHasErrors('existing_soal.' . $soal1->id_soal . '.pertanyaan');

        $soal1->refresh();
        $this->assertSame('Soal pertama?', $soal1->pertanyaan);
        $this->assertSame('a', $soal1->kunci_jawaban);
    }
}
