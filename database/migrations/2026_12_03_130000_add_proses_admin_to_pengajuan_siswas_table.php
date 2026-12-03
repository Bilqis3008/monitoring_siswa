<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan Absensi Manual kini bisa disetujui/ditolak admin: simpan siapa yang memproses,
 * kapan, dan catatan penolakannya (kolom lama tidak diubah).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_siswas', function (Blueprint $table) {
            $table->text('catatan_admin')->nullable()->after('status');
            $table->unsignedBigInteger('diproses_oleh')->nullable()->after('catatan_admin');
            $table->timestamp('diproses_pada')->nullable()->after('diproses_oleh');

            $table->foreign('diproses_oleh')->references('id_admin')->on('admin')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_siswas', function (Blueprint $table) {
            $table->dropForeign(['diproses_oleh']);
            $table->dropColumn(['catatan_admin', 'diproses_oleh', 'diproses_pada']);
        });
    }
};
