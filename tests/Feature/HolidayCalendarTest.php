<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AttendanceSetting;
use App\Models\Holiday;
use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HolidayCalendarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('admin', function (Blueprint $table) {
            $table->id('id_admin');
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('admin');
            $table->rememberToken();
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
            $table->string('foto_profil')->nullable();
            $table->date('tgl_mulai_magang')->nullable();
            $table->date('tgl_selesai_magang')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('absensi', function (Blueprint $table) {
            $table->id('id_absensi');
            $table->string('nisn');
            $table->date('tanggal');
            $table->time('jam_masuk')->nullable();
            $table->time('jam_pulang')->nullable();
            $table->string('foto_masuk')->nullable();
            $table->string('foto_pulang')->nullable();
            $table->string('status')->default('hadir');
            $table->string('verifikasi')->default('pending');
            $table->text('keterangan')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->integer('jarak_meter')->nullable();
            $table->decimal('latitude_pulang', 10, 7)->nullable();
            $table->decimal('longitude_pulang', 10, 7)->nullable();
            $table->integer('jarak_meter_pulang')->nullable();
            $table->timestamps();
        });

        Schema::create('kegiatan', function (Blueprint $table) {
            $table->id('id_kegiatan');
            $table->string('nisn');
            $table->date('tanggal');
            $table->text('kegiatan');
            $table->string('foto')->nullable();
            $table->string('status')->default('pending');
            $table->text('catatan_pembimbing')->nullable();
            $table->timestamps();
        });

        Schema::create('penilaian', function (Blueprint $table) {
            $table->id('id_penilaian');
            $table->string('nisn');
            $table->timestamps();
        });

        Schema::create('lokasi_absensi', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lokasi');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->integer('radius')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pengajuan_siswas', function (Blueprint $table) {
            $table->id('id_pengajuan');
            $table->string('nisn');
            $table->string('jenis')->default('absensi');
            $table->date('tanggal');
            $table->time('jam_masuk')->nullable();
            $table->time('jam_pulang')->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('alasan_terlambat')->nullable();
            $table->string('bukti')->nullable();
            $table->string('status')->default('pending');
            $table->text('catatan_penyetuju')->nullable();
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_12_04_000001_create_holidays_and_settings_tables.php');
        $migration->up();
    }

    private function createAdmin(): Admin
    {
        return Admin::create([
            'nama' => 'Admin Test',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
        ]);
    }

    private function createSiswa(string $tglMulai = '2026-12-01', string $tglSelesai = '2026-12-31'): Siswa
    {
        return Siswa::create([
            'nisn' => '1234567890',
            'nama' => 'Siswa Test',
            'email' => 'siswa@example.com',
            'password' => Hash::make('secret123'),
            'jenis_kelamin' => 'L',
            'kelas' => 'XII',
            'jurusan' => 'RPL',
            'sekolah' => 'SMK Test',
            'perusahaan' => 'BPS Muara Enim',
            'tgl_mulai_magang' => $tglMulai,
            'tgl_selesai_magang' => $tglSelesai,
            'status' => 'aktif',
        ]);
    }

    public function test_admin_crud_holiday_dan_toggle_weekend_off(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.holidays.index'))
            ->assertStatus(200)
            ->assertSee('Pengaturan Kalender Libur Nasional');

        // Store manual holiday
        $this->actingAs($admin)
            ->post(route('admin.holidays.store'), [
                'date' => '2026-12-25',
                'title' => 'Hari Raya Natal',
                'description' => 'Libur Nasional',
            ])
            ->assertRedirect();

        $holiday = Holiday::whereDate('date', '2026-12-25')->first();
        $this->assertNotNull($holiday);
        $this->assertSame('Hari Raya Natal', $holiday->title);

        // Update holiday
        $this->actingAs($admin)
            ->put(route('admin.holidays.update', $holiday), [
                'date' => '2026-12-25',
                'title' => 'Natal & Cuti',
                'description' => 'Diubah admin',
            ])
            ->assertRedirect();

        $this->assertSame('Natal & Cuti', $holiday->fresh()->title);

        // Toggle weekend_off off -> on
        $this->actingAs($admin)
            ->post(route('admin.holidays.weekendOff'), ['weekend_off' => '0'])
            ->assertRedirect();
        $this->assertFalse(AttendanceSetting::weekendOff());

        $this->actingAs($admin)
            ->post(route('admin.holidays.weekendOff'), ['weekend_off' => '1'])
            ->assertRedirect();
        $this->assertTrue(AttendanceSetting::weekendOff());

        // Delete holiday
        $this->actingAs($admin)
            ->delete(route('admin.holidays.destroy', $holiday))
            ->assertRedirect();
        $this->assertDatabaseMissing('holidays', ['id' => $holiday->id]);
    }

    public function test_admin_sinkronisasi_api_libur_nasional(): void
    {
        $admin = $this->createAdmin();

        Http::fake([
            'https://api-harilibur.vercel.app/*' => Http::response([
                [
                    'holiday_date' => '2026-08-17',
                    'holiday_name' => 'Hari Kemerdekaan RI',
                    'is_national_holiday' => true,
                ],
                [
                    'holiday_date' => '2026-08-18',
                    'holiday_name' => 'Peringatan Lokal Non-Nasional',
                    'is_national_holiday' => false,
                ],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.holidays.sync'), ['year' => 2026])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull(Holiday::findByDate('2026-08-17'));
        $this->assertNull(Holiday::findByDate('2026-08-18'));
    }

    public function test_siswa_dilarang_mengakses_halaman_admin_holidays(): void
    {
        $siswa = $this->createSiswa();

        $this->actingAs($siswa)
            ->get(route('admin.holidays.index'))
            ->assertStatus(403);
    }

    public function test_absensi_siswa_dinonaktifkan_pada_hari_libur_dan_tidak_dihitung_alpa(): void
    {
        // Set "sekarang" ke hari Jumat 4 Desember 2026 pukul 07:30 WIB
        Carbon::setTestNow(Carbon::parse('2026-12-04 07:30:00', 'Asia/Jakarta'));

        try {
            $siswa = $this->createSiswa('2026-12-01', '2026-12-31');

            // 2 Des = Libur Nasional (lampau -> tidak boleh jadi alpa)
            Holiday::create([
                'date' => '2026-12-02',
                'title' => 'Libur Khusus Uji',
                'description' => 'Libur percobaan',
                'is_national' => false,
            ]);

            // 4 Des (hari ini) = Libur Nasional -> tombol absen dinonaktifkan
            Holiday::create([
                'date' => '2026-12-04',
                'title' => 'Hari Libur Nasional Uji',
                'description' => 'Kantor tutup',
                'is_national' => true,
            ]);

            $response = $this->actingAs($siswa)->get(route('siswa.absensi'));
            $response->assertStatus(200);
            $response->assertSee('ABSENSI DINONAKTIFKAN');
            $response->assertSee('Hari Libur Nasional Uji');
            $response->assertSee('Libur Khusus Uji');
            $response->assertDontSee('id="formAbsensiMasuk"', false);

            // Rekap bulan ini hanya menghitung 1 Des & 3 Des sebagai alpa (2 hari), BUKAN 2 Des!
            $response->assertViewHas('rekapBulanIni', function (array $rekap) {
                return $rekap['alpa'] === 2 && $rekap['libur'] >= 2;
            });

            // POST absen masuk pada hari libur ditolak server
            $post = $this->actingAs($siswa)->postJson(route('siswa.absensi.store'), [
                'type' => 'masuk',
                'latitude' => -3.65,
                'longitude' => 103.77,
                'foto' => UploadedFile::fake()->image('selfie.jpg'),
            ]);
            $post->assertStatus(400);
            $this->assertStringContainsString('Hari Libur Nasional Uji', (string) $post->json('message'));
        } finally {
            Carbon::setTestNow();
        }
    }
}
