<?php

namespace Tests\Feature;

use App\Models\ModulPembelajaran;
use App\Models\ModulSiswa;
use App\Models\Pembimbing;
use App\Models\Siswa;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ModulUrutanTest extends TestCase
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

    public function test_modul_tampil_dari_yang_dibuat_paling_awal_untuk_pembimbing_dan_siswa(): void
    {
        $pembimbing = $this->createPembimbing();
        $siswa = $this->createSiswa('100001');

        $buat = fn (string $judul, string $waktu) => ModulPembelajaran::create([
            'id_pembimbing' => $pembimbing->id_pembimbing,
            'judul' => $judul,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        $pertama = $buat('Modul Pertama', '2026-12-01 08:00:00');
        $kedua = $buat('Modul Kedua', '2026-12-02 08:00:00');
        $ketiga = $buat('Modul Ketiga', '2026-12-03 08:00:00');

        // Sengaja ditugaskan ke siswa dengan urutan acak (ketiga, pertama, kedua).
        foreach ([$ketiga, $pertama, $kedua] as $modul) {
            ModulSiswa::create(['id_modul' => $modul->id_modul, 'nisn' => $siswa->nisn]);
        }

        $urutanBenar = [$pertama->id_modul, $kedua->id_modul, $ketiga->id_modul];

        $halamanPembimbing = $this->actingAs($pembimbing)->get(route('pembimbing.modul.index'));
        $halamanPembimbing->assertStatus(200);
        $this->assertSame($urutanBenar, $halamanPembimbing->viewData('moduls')->pluck('id_modul')->all());

        $halamanSiswa = $this->actingAs($siswa)->get(route('siswa.modul.index'));
        $halamanSiswa->assertStatus(200);
        $this->assertSame($urutanBenar, $halamanSiswa->viewData('modulSiswas')->pluck('id_modul')->all());
    }
}
