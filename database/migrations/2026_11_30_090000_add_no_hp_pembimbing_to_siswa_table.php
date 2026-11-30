<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor WA guru pembimbing sekolah disimpan langsung di akun siswa (sama seperti nomor orang tua),
 * karena aktor aplikasi hanya peserta dan admin — tidak ada akun guru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->string('no_hp_pembimbing', 20)->nullable()->after('no_hp_ortu');
        });
    }

    public function down(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->dropColumn('no_hp_pembimbing');
        });
    }
};
