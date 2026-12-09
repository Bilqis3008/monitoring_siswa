<?php

namespace Tests\Feature;

use App\Models\ModulKuisRiwayat;
use App\Models\ModulPembelajaran;
use App\Models\ModulSiswa;
use App\Models\ModulSoal;
use App\Models\ModulSubMateri;
use App\Models\ModulSubMateriSiswa;
use App\Models\Pembimbing;
use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KuisPercobaanDanDeadlineTest extends TestCase
{
    protected Pembimbing $pembimbing;
    protected Siswa $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pembimbing', function (Blueprint $table) {
            $table->string('id_pembimbing')->primary();
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
        });

        Schema::create('siswa', function (Blueprint $table) {
            $table->string('nisn')->primary();
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('status')->default('aktif');
            $table->string('id_pembimbing')->nullable();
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
            $table->string('gambar_banner')->nullable();
            $table->string('file_pdf')->nullable();
            $table->string('tipe_video')->nullable();
            $table->string('video_url')->nullable();
            $table->integer('durasi_kuis')->default(15);
            $table->decimal('jam_pelajaran', 6, 1)->nullable();
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_selesai')->nullable();
            $table->timestamps();
        });

        Schema::create('modul_sub_materi', function (Blueprint $table) {
            $table->id('id_sub_materi');
            $table->unsignedBigInteger('id_modul');
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->integer('urutan')->default(1);
            $table->boolean('ada_kuis')->default(true);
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
            $table->text('opsi_a');
            $table->text('opsi_b');
            $table->text('opsi_c');
            $table->text('opsi_d');
            $table->string('kunci_jawaban');
            $table->timestamps();
        });

        Schema::create('modul_siswa', function (Blueprint $table) {
            $table->id('id_modul_siswa');
            $table->unsignedBigInteger('id_modul');
            $table->string('nisn');
            $table->string('id_pembimbing');
            $table->boolean('pdf_selesai')->default(false);
            $table->boolean('video_selesai')->default(false);
            $table->boolean('kuis_selesai')->default(false);
            $table->decimal('nilai_kuis', 5, 2)->nullable();
            $table->timestamp('kuis_dimulai_pada')->nullable();
            $table->timestamp('kuis_selesai_pada')->nullable();
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_selesai')->nullable();
            $table->timestamps();
        });

        Schema::create('modul_sub_materi_siswa', function (Blueprint $table) {
            $table->id('id_sub_materi_siswa');
            $table->unsignedBigInteger('id_modul_siswa');
            $table->unsignedBigInteger('id_sub_materi');
            $table->boolean('pdf_selesai')->default(false);
            $table->boolean('video_selesai')->default(false);
            $table->boolean('kuis_selesai')->default(false);
            $table->decimal('nilai_kuis', 5, 2)->nullable();
            $table->timestamp('kuis_dimulai_pada')->nullable();
            $table->timestamp('kuis_selesai_pada')->nullable();
            $table->timestamps();
        });

        $riwayatMigration = require database_path('migrations/2026_12_09_210000_create_modul_kuis_riwayat_table.php');
        $riwayatMigration->up();

        $this->pembimbing = Pembimbing::create([
            'id_pembimbing' => 'PB01',
            'nama' => 'Pembimbing Uji',
            'email' => 'pb@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->siswa = Siswa::create([
            'nisn' => '1234567890',
            'nama' => 'Siswa Uji',
            'email' => 'siswa@test.local',
            'password' => Hash::make('password'),
            'status' => 'aktif',
            'id_pembimbing' => 'PB01',
        ]);
    }

    public function test_maksimal_3x_percobaan_nilai_terakhir_menimpa_dan_riwayat_tersimpan(): void
    {
        $modul = ModulPembelajaran::create([
            'id_pembimbing' => $this->pembimbing->id_pembimbing,
            'judul' => 'Modul Uji Percobaan',
            'durasi_kuis' => 15,
        ]);

        $subMateri = ModulSubMateri::create([
            'id_modul' => $modul->id_modul,
            'judul' => 'Sub Materi 1',
            'urutan' => 1,
            'ada_kuis' => true,
            'durasi_kuis' => 15,
        ]);

        $soal1 = ModulSoal::create([
            'id_modul' => $modul->id_modul,
            'id_sub_materi' => $subMateri->id_sub_materi,
            'pertanyaan' => 'Soal 1?',
            'opsi_a' => 'A1',
            'opsi_b' => 'B1',
            'opsi_c' => 'C1',
            'opsi_d' => 'D1',
            'kunci_jawaban' => 'a',
        ]);

        $soal2 = ModulSoal::create([
            'id_modul' => $modul->id_modul,
            'id_sub_materi' => $subMateri->id_sub_materi,
            'pertanyaan' => 'Soal 2?',
            'opsi_a' => 'A2',
            'opsi_b' => 'B2',
            'opsi_c' => 'C2',
            'opsi_d' => 'D2',
            'kunci_jawaban' => 'b',
        ]);

        $modulSiswa = ModulSiswa::create([
            'id_modul' => $modul->id_modul,
            'nisn' => $this->siswa->nisn,
            'id_pembimbing' => $this->pembimbing->id_pembimbing,
            'tgl_mulai' => Carbon::yesterday()->toDateString(),
            'tgl_selesai' => Carbon::tomorrow()->toDateString(),
        ]);

        $subProg = ModulSubMateriSiswa::create([
            'id_modul_siswa' => $modulSiswa->id_modul_siswa,
            'id_sub_materi' => $subMateri->id_sub_materi,
            'pdf_selesai' => true,
            'video_selesai' => true,
            'kuis_selesai' => false,
        ]);

        // PERCOBAAN KE-1: Buka kuis & jawab 2/2 benar => nilai 100
        $open1 = $this->actingAs($this->siswa)
            ->get(route('siswa.modul.subMateri.kuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]));
        $open1->assertOk()
            ->assertSee('Percobaan ke-1 dari 3')
            ->assertSee('Sisa Kesempatan Mengulang: 2x')
            ->assertSee('nilai dari percobaan paling terakhir', false);

        $submit1 = $this->actingAs($this->siswa)
            ->post(route('siswa.modul.subMateri.submitKuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]), [
                'jawaban' => [
                    $soal1->id_soal => 'a',
                    $soal2->id_soal => 'b',
                ],
            ]);
        $submit1->assertRedirect(route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]));

        $subProg->refresh();
        $modulSiswa->refresh();
        $this->assertTrue($subProg->kuis_selesai);
        $this->assertEquals(100.0, (float) $subProg->nilai_kuis);
        $this->assertEquals(1, (int) $subProg->jumlah_percobaan);
        $this->assertTrue($modulSiswa->kuis_selesai);
        $this->assertEquals(100.0, (float) $modulSiswa->nilai_kuis);

        $hasil1 = $this->actingAs($this->siswa)
            ->get(route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]));
        $hasil1->assertOk()
            ->assertSee('1 / 3')
            ->assertSee('2x')
            ->assertSee('Ulangi Post Test (Sisa 2x)')
            ->assertSee('nilai dari percobaan paling terakhir', false);

        // PERCOBAAN KE-2: Ulang & jawab 1/2 benar => nilai 50 (HARUS menimpa nilai 100!)
        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.subMateri.ulangKuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]))
            ->assertRedirect(route('siswa.modul.subMateri.kuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]));

        $open2 = $this->actingAs($this->siswa)
            ->get(route('siswa.modul.subMateri.kuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]));
        $open2->assertOk()
            ->assertSee('Percobaan ke-2 dari 3')
            ->assertSee('Skor Percobaan Terakhir: 100');

        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.subMateri.submitKuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]), [
                'jawaban' => [
                    $soal1->id_soal => 'a',
                    $soal2->id_soal => 'c',
                ],
            ])
            ->assertRedirect(route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]));

        $subProg->refresh();
        $modulSiswa->refresh();
        $this->assertEquals(50.0, (float) $subProg->nilai_kuis);
        $this->assertEquals(2, (int) $subProg->jumlah_percobaan);
        $this->assertEquals(50.0, (float) $modulSiswa->nilai_kuis);

        // PERCOBAAN KE-3: Ulang & jawab 0/2 benar => nilai 0 (HARUS menimpa nilai 50!)
        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.subMateri.ulangKuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]))
            ->assertRedirect(route('siswa.modul.subMateri.kuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]));

        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.subMateri.submitKuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]), [
                'jawaban' => [
                    $soal1->id_soal => 'd',
                    $soal2->id_soal => 'd',
                ],
            ])
            ->assertRedirect(route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]));

        $subProg->refresh();
        $modulSiswa->refresh();
        $this->assertEquals(0.0, (float) $subProg->nilai_kuis);
        $this->assertEquals(3, (int) $subProg->jumlah_percobaan);
        $this->assertEquals(0.0, (float) $modulSiswa->nilai_kuis);

        // Pastikan seluruh 3 riwayat tersimpan di database
        $riwayats = ModulKuisRiwayat::where('id_modul_siswa', $modulSiswa->id_modul_siswa)
            ->orderBy('percobaan_ke')
            ->get();
        $this->assertCount(3, $riwayats);
        $this->assertEquals([100.0, 50.0, 0.0], $riwayats->pluck('nilai')->map(fn ($v) => (float) $v)->all());

        // Halaman hasil harus mengunci tombol mengulang setelah 3x percobaan
        $hasil3 = $this->actingAs($this->siswa)
            ->get(route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]));
        $hasil3->assertOk()
            ->assertSee('3 / 3')
            ->assertSee('Kesempatan Habis (3/3)')
            ->assertDontSee('Ulangi Post Test (Sisa');

        // Percobaan KE-4 ditolak di controller (buka kuis, ulang kuis, maupun submit langsung)
        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.subMateri.ulangKuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]))
            ->assertRedirect(route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]))
            ->assertSessionHas('warning');

        $this->actingAs($this->siswa)
            ->get(route('siswa.modul.subMateri.kuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]))
            ->assertRedirect(route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]))
            ->assertSessionHas('warning');

        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.subMateri.submitKuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]), [
                'jawaban' => [$soal1->id_soal => 'a', $soal2->id_soal => 'b'],
            ])
            ->assertRedirect(route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]))
            ->assertSessionHas('warning');

        $this->assertCount(3, ModulKuisRiwayat::where('id_modul_siswa', $modulSiswa->id_modul_siswa)->get());
        $this->assertEquals(0.0, (float) $modulSiswa->fresh()->nilai_kuis);
    }

    public function test_batas_waktu_akses_modul_mengunci_kuis_dan_nilai_terakhir(): void
    {
        $modul = ModulPembelajaran::create([
            'id_pembimbing' => $this->pembimbing->id_pembimbing,
            'judul' => 'Modul Uji Deadline',
            'durasi_kuis' => 15,
        ]);

        $subMateri = ModulSubMateri::create([
            'id_modul' => $modul->id_modul,
            'judul' => 'Sub Materi Deadline',
            'urutan' => 1,
            'ada_kuis' => true,
            'durasi_kuis' => 15,
        ]);

        $soal = ModulSoal::create([
            'id_modul' => $modul->id_modul,
            'id_sub_materi' => $subMateri->id_sub_materi,
            'pertanyaan' => 'Soal Deadline?',
            'opsi_a' => 'Benar',
            'opsi_b' => 'Salah',
            'opsi_c' => 'Salah',
            'opsi_d' => 'Salah',
            'kunci_jawaban' => 'a',
        ]);

        $modulSiswa = ModulSiswa::create([
            'id_modul' => $modul->id_modul,
            'nisn' => $this->siswa->nisn,
            'id_pembimbing' => $this->pembimbing->id_pembimbing,
            'tgl_mulai' => Carbon::yesterday()->subDays(2)->toDateString(),
            'tgl_selesai' => Carbon::today()->toDateString(),
        ]);

        $subProg = ModulSubMateriSiswa::create([
            'id_modul_siswa' => $modulSiswa->id_modul_siswa,
            'id_sub_materi' => $subMateri->id_sub_materi,
            'pdf_selesai' => true,
            'video_selesai' => true,
            'kuis_selesai' => false,
        ]);

        // Siswa kerjakan percobaan ke-1 sebelum deadline -> skor 100
        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.subMateri.submitKuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]), [
                'jawaban' => [$soal->id_soal => 'a'],
            ])
            ->assertRedirect(route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]));

        // Siswa mulai percobaan ke-2 sebelum deadline (masih in_progress)
        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.subMateri.ulangKuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]))
            ->assertRedirect(route('siswa.modul.subMateri.kuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]));

        // Deadline modul terlewati
        $modulSiswa->update(['tgl_selesai' => Carbon::yesterday()->toDateString()]);

        // Saat submit melewati deadline: ditolak, percobaan in_progress ditandai expired, nilai 100 tetap terkunci!
        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.subMateri.submitKuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]), [
                'jawaban' => [$soal->id_soal => 'b'],
            ])
            ->assertRedirect(route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]))
            ->assertSessionHas('warning');

        $subProg->refresh();
        $modulSiswa->refresh();
        $this->assertTrue($subProg->kuis_selesai);
        $this->assertEquals(100.0, (float) $subProg->nilai_kuis);
        $this->assertEquals(100.0, (float) $modulSiswa->nilai_kuis);
        $this->assertEquals(1, (int) $subProg->jumlah_percobaan);

        $this->assertDatabaseHas('modul_kuis_riwayat', [
            'id_modul_siswa' => $modulSiswa->id_modul_siswa,
            'percobaan_ke' => 2,
            'status' => ModulKuisRiwayat::STATUS_EXPIRED,
        ]);

        // Buka halaman hasil setelah deadline: tombol mengulang nonaktif & keterangan deadline muncul
        $hasilPage = $this->actingAs($this->siswa)
            ->get(route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]));
        $hasilPage->assertOk()
            ->assertSee('Deadline Lewat (Terkunci)')
            ->assertSee('Batas Waktu Akses Modul Berakhir')
            ->assertDontSee('Ulangi Post Test (Sisa');

        // Akses buka kuis & ulang kuis setelah deadline juga ditolak
        $this->actingAs($this->siswa)
            ->get(route('siswa.modul.subMateri.kuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]))
            ->assertRedirect(route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]))
            ->assertSessionHas('warning');

        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.subMateri.ulangKuis', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]))
            ->assertRedirect(route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $subMateri->id_sub_materi]))
            ->assertSessionHas('warning');
    }

    public function test_modul_tanpa_sub_materi_mendukung_3x_percobaan_nilai_terakhir_dan_deadline(): void
    {
        $modul = ModulPembelajaran::create([
            'id_pembimbing' => $this->pembimbing->id_pembimbing,
            'judul' => 'Modul Legacy',
            'durasi_kuis' => 15,
        ]);

        $soal1 = ModulSoal::create([
            'id_modul' => $modul->id_modul,
            'pertanyaan' => 'Legacy 1?',
            'opsi_a' => 'A',
            'opsi_b' => 'B',
            'opsi_c' => 'C',
            'opsi_d' => 'D',
            'kunci_jawaban' => 'a',
        ]);

        $soal2 = ModulSoal::create([
            'id_modul' => $modul->id_modul,
            'pertanyaan' => 'Legacy 2?',
            'opsi_a' => 'A',
            'opsi_b' => 'B',
            'opsi_c' => 'C',
            'opsi_d' => 'D',
            'kunci_jawaban' => 'b',
        ]);

        $modulSiswa = ModulSiswa::create([
            'id_modul' => $modul->id_modul,
            'nisn' => $this->siswa->nisn,
            'id_pembimbing' => $this->pembimbing->id_pembimbing,
            'pdf_selesai' => true,
            'video_selesai' => true,
            'tgl_mulai' => Carbon::yesterday()->toDateString(),
            'tgl_selesai' => Carbon::tomorrow()->toDateString(),
        ]);

        // Percobaan 1 -> 100
        $this->actingAs($this->siswa)
            ->get(route('siswa.modul.kuis', $modulSiswa->id_modul_siswa))
            ->assertOk()
            ->assertSee('Percobaan ke-1 dari 3');

        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.submitKuis', $modulSiswa->id_modul_siswa), [
                'jawaban' => [$soal1->id_soal => 'a', $soal2->id_soal => 'b'],
            ])
            ->assertRedirect(route('siswa.modul.hasil', $modulSiswa->id_modul_siswa));

        // Percobaan 2 -> 50 (menimpa 100)
        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.ulangKuis', $modulSiswa->id_modul_siswa))
            ->assertRedirect(route('siswa.modul.kuis', $modulSiswa->id_modul_siswa));

        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.submitKuis', $modulSiswa->id_modul_siswa), [
                'jawaban' => [$soal1->id_soal => 'a', $soal2->id_soal => 'd'],
            ])
            ->assertRedirect(route('siswa.modul.hasil', $modulSiswa->id_modul_siswa));

        $modulSiswa->refresh();
        $this->assertEquals(50.0, (float) $modulSiswa->nilai_kuis);
        $this->assertEquals(2, (int) $modulSiswa->jumlah_percobaan);

        // Lewat deadline -> kunci nilai 50
        $modulSiswa->update(['tgl_selesai' => Carbon::yesterday()->toDateString()]);

        $this->actingAs($this->siswa)
            ->post(route('siswa.modul.ulangKuis', $modulSiswa->id_modul_siswa))
            ->assertRedirect(route('siswa.modul.hasil', $modulSiswa->id_modul_siswa))
            ->assertSessionHas('warning');

        $this->assertEquals(50.0, (float) $modulSiswa->fresh()->nilai_kuis);
    }
}
