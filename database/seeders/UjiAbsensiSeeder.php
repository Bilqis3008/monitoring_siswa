<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data DUMMY untuk menguji fitur absensi secara lokal. JANGAN dijalankan di server produksi.
 *
 *   php artisan db:seed --class=UjiAbsensiSeeder
 *
 * Akun uji (password sama untuk semua, hanya untuk lokal):
 *   admin.uji@simagang.test, guru.uji@simagang.test, siswa.uji@simagang.test
 */
class UjiAbsensiSeeder extends Seeder
{
    public const PASSWORD = '5d6ce4e172af';

    /** Titik kantor uji; GPS di browser uji dipalsukan ke titik ini. */
    public const LAT = -2.9909340;
    public const LNG = 104.7565540;

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('UjiAbsensiSeeder tidak boleh dijalankan di produksi.');

            return;
        }

        $password = Hash::make(self::PASSWORD);
        $now = now();

        DB::table('admin')->updateOrInsert(
            ['email' => 'admin.uji@simagang.test'],
            ['nama' => 'Admin Uji', 'password' => $password, 'role' => 'Admin', 'created_at' => $now, 'updated_at' => $now]
        );

        DB::table('guru')->updateOrInsert(
            ['id_guru' => 'UJI-GURU-01'],
            [
                'nama' => 'Guru Uji', 'email' => 'guru.uji@simagang.test', 'password' => $password,
                'jabatan' => 'Guru Pembimbing', 'sekolah' => 'SMK Uji', 'no_hp' => '081200000002',
                'status' => 'aktif', 'created_at' => $now, 'updated_at' => $now,
            ]
        );

        DB::table('siswa')->updateOrInsert(
            ['nisn' => '9900000001'],
            [
                'nama' => 'Siswa Uji', 'email' => 'siswa.uji@simagang.test', 'password' => $password,
                'kelas' => 'XII', 'jurusan' => 'RPL', 'sekolah' => 'SMK Uji', 'jenis_kelamin' => 'L',
                'no_hp' => '081200000003', 'no_hp_ortu' => '6281200000001', 'id_guru' => 'UJI-GURU-01',
                'perusahaan' => 'Kantor Uji', 'status' => 'aktif',
                'tgl_mulai_magang' => $now->copy()->subMonth()->toDateString(),
                'tgl_selesai_magang' => $now->copy()->addMonths(2)->toDateString(),
                'created_at' => $now, 'updated_at' => $now,
            ]
        );

        DB::table('lokasi_absensi')->updateOrInsert(
            ['nama_lokasi' => 'Kantor Uji (dummy)'],
            ['latitude' => self::LAT, 'longitude' => self::LNG, 'radius' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]
        );

        $this->command?->info('Data uji absensi siap (lihat komentar di UjiAbsensiSeeder).');
    }
}
