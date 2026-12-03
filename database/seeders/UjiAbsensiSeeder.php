<?php

namespace Database\Seeders;

use App\Support\NomorHp;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data DUMMY untuk menguji fitur absensi secara lokal. JANGAN dijalankan di server produksi.
 *
 *   php artisan db:seed --class=UjiAbsensiSeeder
 *
 * Akun uji (password sama, hanya lokal):
 *   siswa.uji@simagang.test, siswa2.uji@simagang.test, pembimbing.uji@simagang.test
 *
 * Nomor WA orang tua & pembimbing kedua peserta diisi dari WA_TEST_NUMBER di .env (nomor developer).
 * Kalau kosong, nomor dibiarkan kosong — seeder TIDAK PERNAH mengisi nomor karangan, karena
 * nomor karangan bisa saja milik orang lain dan ikut menerima WA saat WA_MODE=live.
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
        $nomorUji = NomorHp::normalisasi(config('whatsapp.test_number'));

        // Pembimbing lapangan uji (dummy) supaya alur persetujuan oleh pembimbing bisa dicoba.
        DB::table('pembimbing')->updateOrInsert(
            ['id_pembimbing' => 'UJI-PEMB-01'],
            [
                'nama' => 'Pembimbing Uji', 'email' => 'pembimbing.uji@simagang.test', 'password' => $password,
                'jabatan' => 'Pembimbing Lapangan', 'instansi' => 'BPS Kabupaten Muara Enim', 'no_telp' => '-',
                'created_at' => $now, 'updated_at' => $now,
            ]
        );

        // Dua peserta uji: peserta kedua dipakai kalau data peserta pertama sudah "terpakai" (sudah absen/izin).
        $siswaUji = [
            ['nisn' => '9900000001', 'nama' => 'Siswa Uji', 'email' => 'siswa.uji@simagang.test'],
            ['nisn' => '9900000002', 'nama' => 'Siswa Uji Dua', 'email' => 'siswa2.uji@simagang.test'],
        ];

        foreach ($siswaUji as $s) {
            DB::table('siswa')->updateOrInsert(
                ['nisn' => $s['nisn']],
                [
                    'nama' => $s['nama'], 'email' => $s['email'], 'password' => $password,
                    'kelas' => 'XII', 'jurusan' => 'RPL', 'sekolah' => 'SMK Uji', 'jenis_kelamin' => 'L',
                    'no_hp' => null, 'no_hp_ortu' => $nomorUji, 'no_hp_pembimbing' => $nomorUji,
                    'perusahaan' => 'Kantor Uji', 'status' => 'aktif', 'id_pembimbing' => 'UJI-PEMB-01',
                    'tgl_mulai_magang' => $now->copy()->subMonth()->toDateString(),
                    'tgl_selesai_magang' => $now->copy()->addMonths(2)->toDateString(),
                    'created_at' => $now, 'updated_at' => $now,
                ]
            );
        }

        // Lokasi dummy hanya dibuat kalau belum ada lokasi sama sekali (lokasi kantor asli tidak ditimpa).
        if (! DB::table('lokasi_absensi')->exists()) {
            DB::table('lokasi_absensi')->insert([
                'nama_lokasi' => 'Kantor Uji (dummy)', 'latitude' => self::LAT, 'longitude' => self::LNG,
                'radius' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $this->command?->info('Data uji absensi siap'.($nomorUji ? ' (nomor WA uji dari WA_TEST_NUMBER).' : ' (nomor WA kosong: WA_TEST_NUMBER belum diisi).'));
    }
}
