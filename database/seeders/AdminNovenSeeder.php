<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Akun admin pribadi untuk menguji fitur absensi di laptop, plus 2 akun peserta uji (UjiAbsensiSeeder).
 * JANGAN dijalankan di server produksi.
 *
 *   php artisan db:seed --class=AdminNovenSeeder
 *
 * Login : adminnoven@simagang.test
 * Sandi : isi sendiri di .env -> ADMIN_NOVEN_PASSWORD=...
 *         (sengaja tidak ditulis di kode karena repo ini publik)
 */
class AdminNovenSeeder extends Seeder
{
    public const EMAIL = 'adminnoven@simagang.test';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('AdminNovenSeeder tidak boleh dijalankan di produksi.');

            return;
        }

        $password = (string) env('ADMIN_NOVEN_PASSWORD', '');

        if (strlen($password) < 8) {
            $this->command?->error('Isi dulu ADMIN_NOVEN_PASSWORD di .env (minimal 8 karakter), lalu jalankan ulang.');

            return;
        }

        $now = now();

        // updateOrInsert: aman dijalankan berulang, sandi ikut diperbarui kalau .env diganti.
        DB::table('admin')->updateOrInsert(
            ['email' => self::EMAIL],
            ['nama' => 'Admin Noven', 'password' => Hash::make($password), 'role' => 'Admin', 'created_at' => $now, 'updated_at' => $now]
        );

        $this->command?->info('Akun admin '.self::EMAIL.' siap.');

        // Dua peserta uji (dan lokasi dummy kalau belum ada lokasi) supaya halaman absensi langsung ada datanya.
        $this->call(UjiAbsensiSeeder::class);
    }
}
