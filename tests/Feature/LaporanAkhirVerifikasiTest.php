<?php

namespace Tests\Feature;

use App\Models\KriteriaPenilaian;
use App\Models\LaporanAkhir;
use App\Models\Pembimbing;
use App\Models\Penilaian;
use App\Models\Siswa;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanAkhirVerifikasiTest extends TestCase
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
            $table->string('predikat_nilai')->nullable();
            $table->string('id_pembimbing')->nullable();
            $table->string('nisn_ketua')->nullable();
            $table->date('tgl_mulai_magang')->nullable();
            $table->date('tgl_selesai_magang')->nullable();
            $table->timestamps();
        });

        Schema::create('absensi', function (Blueprint $table) {
            $table->id('id_absensi');
            $table->string('nisn');
            $table->date('tanggal');
            $table->string('status')->default('hadir');
            $table->timestamps();
        });

        Schema::create('pengajuan_siswas', function (Blueprint $table) {
            $table->id('id_pengajuan');
            $table->string('nisn');
            $table->string('jenis')->default('absensi');
            $table->date('tanggal');
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('laporan', function (Blueprint $table) {
            $table->id('id_laporan');
            $table->string('nisn');
            $table->string('file');
            $table->string('status')->default('pending');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        $estimasiMigration = require database_path('migrations/2026_12_09_200000_add_estimasi_dan_pemeriksa_to_laporan_table.php');
        $estimasiMigration->up();

        Schema::create('kriteria_penilaian', function (Blueprint $table) {
            $table->id('id_kriteria');
            $table->string('id_pembimbing');
            $table->string('nama_kriteria');
            $table->string('tipe');
            $table->integer('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('penilaian', function (Blueprint $table) {
            $table->id('id_penilaian');
            $table->string('nisn');
            $table->string('pemberi_nilai')->nullable();
            $table->string('kategori')->nullable();
            $table->decimal('rata_rata', 5, 2)->nullable();
            $table->text('komentar')->nullable();
            $table->text('saran')->nullable();
            $table->timestamps();
        });

        Schema::create('penilaian_detail', function (Blueprint $table) {
            $table->id('id_detail');
            $table->unsignedBigInteger('id_penilaian');
            $table->unsignedBigInteger('id_kriteria');
            $table->decimal('skor', 5, 2);
            $table->timestamps();
        });

        Schema::create('konfigurasi_laporans', function (Blueprint $table) {
            $table->id();
            $table->string('tipe_laporan');
            $table->string('header_1')->nullable();
            $table->string('header_2')->nullable();
            $table->string('header_3')->nullable();
            $table->string('header_4')->nullable();
            $table->string('header_5')->nullable();
            $table->text('template_isi')->nullable();
            $table->string('predikat_nilai')->nullable();
            $table->timestamps();
        });
    }

    public function test_alur_estimasi_revisi_approval_laporan_akhir_dan_syarat_penilaian_sertifikat(): void
    {
        Storage::fake('public');

        $pb = Pembimbing::create([
            'id_pembimbing' => 'PB01',
            'nama' => 'Budi Santoso',
            'email' => 'pb1@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $otherPb = Pembimbing::create([
            'id_pembimbing' => 'PB02',
            'nama' => 'Pembimbing Lain',
            'email' => 'pb2@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $siswa = Siswa::create([
            'nisn' => '20260001',
            'nama' => 'Andi Pratama',
            'email' => 'andi@example.com',
            'password' => Hash::make('secret123'),
            'id_pembimbing' => 'PB01',
            'status' => 'aktif',
            'tgl_mulai_magang' => '2026-12-01',
            'tgl_selesai_magang' => '2026-12-31',
        ]);

        $kriteria1 = KriteriaPenilaian::create([
            'id_pembimbing' => 'PB01',
            'nama_kriteria' => 'Disiplin',
            'tipe' => 'sikap_kerja',
            'urutan' => 1,
        ]);

        $kriteria2 = KriteriaPenilaian::create([
            'id_pembimbing' => 'PB01',
            'nama_kriteria' => 'Keahlian Teknis',
            'tipe' => 'kompetensi_keahlian',
            'urutan' => 2,
        ]);

        // 1. Siswa upload Laporan Akhir -> status pending
        $this->actingAs($siswa)
            ->post(route('siswa.laporan.upload'), [
                'file_laporan' => UploadedFile::fake()->create('laporan_awal.pdf', 200, 'application/pdf'),
            ])
            ->assertRedirect();

        $laporan = LaporanAkhir::first();
        $this->assertNotNull($laporan);
        $this->assertSame('pending', $laporan->status);
        $this->assertFalse($siswa->fresh()->bolehSertifikat());

        // 2. Pembimbing lain dilarang memproses atau melihat laporan siswa binaan PB01
        $this->actingAs($otherPb)
            ->get(route('pembimbing.laporanAkhir.preview', $laporan->id_laporan))
            ->assertForbidden();

        // 3. Siswa melihat status menunggu pemeriksaan pada halaman laporan
        $this->actingAs($siswa)
            ->get(route('siswa.laporan'))
            ->assertStatus(200)
            ->assertSee('menunggu pemeriksaan dan persetujuan oleh Pembimbing Lapangan');

        // 3b. Pemeriksaan Laporan Akhir berada di menu Penilaian (di samping Menunggu Penilaian), bukan di menu Persetujuan
        $this->actingAs($pb)
            ->get(route('pembimbing.pengajuan'))
            ->assertStatus(200)
            ->assertDontSee('Laporan Akhir Magang')
            ->assertDontSee('Pemeriksaan Laporan Akhir Siswa');

        $evaluasiPage = $this->actingAs($pb)
            ->get(route('pembimbing.evaluasi'));
        $evaluasiPage->assertStatus(200)
            ->assertSee('Menunggu Penilaian')
            ->assertSee('Laporan Akhir (1)')
            ->assertSee('Pemeriksaan Laporan Akhir Siswa');

        // 4. Pembimbing TIDAK bisa menyimpan Penilaian Akhir Magang sebelum Laporan Akhir disetujui
        $this->actingAs($pb)
            ->post(route('pembimbing.evaluasi.store'), [
                'nisn' => $siswa->nisn,
                'kategori' => Penilaian::KATEGORI_AKHIR,
                'predikat_nilai' => 'A — Sangat Baik',
                'scores' => [
                    $kriteria1->id_kriteria => 90,
                    $kriteria2->id_kriteria => 92,
                ],
            ])
            ->assertSessionHas('error');

        $this->assertNull($siswa->fresh()->penilaianAkhir());
        $this->assertFalse($siswa->fresh()->bolehSertifikat());

        // 5. Pembimbing meminta revisi dengan alasan -> redirect ke menu Penilaian tab laporan -> siswa upload revisi
        $this->actingAs($pb)
            ->post(route('pembimbing.laporanAkhir.verifikasi', $laporan->id_laporan), [
                'action' => 'reject',
                'catatan' => 'Tambahkan lampiran dokumentasi bab 4.',
            ])
            ->assertRedirect(route('pembimbing.evaluasi', ['tab' => 'laporan', 'status_laporan' => 'semua']));

        $this->assertSame('rejected', $laporan->fresh()->status);

        $this->actingAs($siswa)
            ->post(route('siswa.laporan.upload'), [
                'file_laporan' => UploadedFile::fake()->create('laporan_revisi.pdf', 250, 'application/pdf'),
            ])
            ->assertRedirect();

        $laporanRevisi = $siswa->fresh()->laporanAkhir;
        $this->assertSame('pending', $laporanRevisi->status);

        // 6. Pembimbing menyetujui Laporan Akhir -> redirect ke menu Penilaian tab laporan -> Penilaian Akhir Magang & sertifikat kini terbuka
        $this->actingAs($pb)
            ->post(route('pembimbing.laporanAkhir.verifikasi', $laporanRevisi->id_laporan), [
                'action' => 'approve',
                'catatan' => 'Sudah lengkap dan sesuai.',
            ])
            ->assertRedirect(route('pembimbing.evaluasi', ['tab' => 'laporan', 'status_laporan' => 'semua']));

        $this->assertTrue($siswa->fresh()->laporanDisetujui());

        $this->actingAs($pb)
            ->post(route('pembimbing.evaluasi.store'), [
                'nisn' => $siswa->nisn,
                'kategori' => Penilaian::KATEGORI_AKHIR,
                'predikat_nilai' => 'A — Sangat Baik',
                'scores' => [
                    $kriteria1->id_kriteria => 90,
                    $kriteria2->id_kriteria => 94,
                ],
            ])
            ->assertSessionHas('success');

        $siswaFresh = $siswa->fresh();
        $this->assertTrue($siswaFresh->bolehSertifikat());
        $this->assertSame('A — Sangat Baik', $siswaFresh->predikat_nilai);
        $this->assertEquals(92.0, (float) $siswaFresh->penilaianAkhir()->rata_rata);
    }
}
