<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Bagian yang hanya berpengaruh saat dipasang di hosting. */
class HostingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Hanya tabel yang diuji; sebagian migrasi memakai SQL khusus MySQL/MariaDB
        Schema::create('admin', function (Blueprint $table) {
            $table->increments('id_admin');
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->nullable();
            $table->timestamps();
        });
    }

    public function test_perintah_buat_admin_menyimpan_sandi_ter_hash(): void
    {
        $this->artisan('app:buat-admin')
            ->expectsQuestion('Nama admin', 'Admin Server')
            ->expectsQuestion('Email (untuk login)', 'admin@contoh.test')
            ->expectsQuestion('Kata sandi, minimal 8 karakter (tidak terlihat saat diketik)', 'rahasia-sekali')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia-sekali')
            ->assertExitCode(0);

        $admin = Admin::where('email', 'admin@contoh.test')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia-sekali', $admin->password));
    }

    public function test_perintah_buat_admin_menolak_sandi_yang_tidak_sama(): void
    {
        $this->artisan('app:buat-admin')
            ->expectsQuestion('Nama admin', 'Admin Server')
            ->expectsQuestion('Email (untuk login)', 'admin@contoh.test')
            ->expectsQuestion('Kata sandi, minimal 8 karakter (tidak terlihat saat diketik)', 'rahasia-sekali')
            ->expectsQuestion('Ulangi kata sandi', 'beda-sekali')
            ->assertExitCode(1);

        $this->assertSame(0, Admin::count());
    }

    public function test_app_url_https_membuat_semua_alamat_https(): void
    {
        config(['app.url' => 'https://contoh.test/simagangv2']);
        (new AppServiceProvider($this->app))->boot();

        $this->assertTrue($this->app['request']->isSecure());
        $this->assertStringStartsWith('https://', url('/login'));
        $this->assertStringStartsWith('https://', asset('assets/css/auth/login.css'));
    }

    public function test_app_url_http_tidak_diubah(): void
    {
        $this->assertStringStartsWith('http://', url('/login'));
    }
}
