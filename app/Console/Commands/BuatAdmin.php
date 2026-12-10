<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Membuat akun admin di server baru. Kata sandi diketik saat dijalankan,
 * jadi tidak pernah tersimpan di kode (repo ini publik).
 */
class BuatAdmin extends Command
{
    protected $signature = 'app:buat-admin';

    protected $description = 'Buat akun admin (kata sandi diketik, tidak disimpan di kode)';

    public function handle(): int
    {
        $data = [
            'nama' => (string) $this->ask('Nama admin'),
            'email' => (string) $this->ask('Email (untuk login)'),
            'password' => (string) $this->secret('Kata sandi, minimal 8 karakter (tidak terlihat saat diketik)'),
            'password_confirmation' => (string) $this->secret('Ulangi kata sandi'),
        ];

        $cek = Validator::make($data, [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:admin,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($cek->fails()) {
            foreach ($cek->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        // Model Admin meng-hash kata sandi sendiri (cast 'hashed')
        Admin::create([
            'nama' => $data['nama'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'Admin',
        ]);

        $this->info('Akun admin '.$data['email'].' sudah dibuat.');

        return self::SUCCESS;
    }
}
