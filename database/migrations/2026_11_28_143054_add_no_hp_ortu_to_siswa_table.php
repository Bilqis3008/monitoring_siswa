<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor WhatsApp orang tua/wali siswa, untuk notifikasi kehadiran.
 * Diisi admin lewat halaman "Kontak WA". Disimpan dalam format 62xxxxxxxxxx.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->string('no_hp_ortu', 20)->nullable()->after('no_hp');
        });
    }

    public function down(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->dropColumn('no_hp_ortu');
        });
    }
};
