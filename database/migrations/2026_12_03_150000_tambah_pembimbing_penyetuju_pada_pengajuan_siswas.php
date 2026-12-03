<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan Absensi Manual bisa diproses admin ATAU pembimbing lapangan. Catatan penolakan
 * disimpan di satu kolom untuk keduanya (catatan_penyetuju), dan pembimbing yang memproses
 * dicatat di kolom baru (admin yang memproses tetap di diproses_oleh).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_siswas', function (Blueprint $table) {
            $table->renameColumn('catatan_admin', 'catatan_penyetuju');
        });

        Schema::table('pengajuan_siswas', function (Blueprint $table) {
            $table->string('diproses_pembimbing', 50)->nullable()->after('diproses_oleh');
            $table->foreign('diproses_pembimbing')->references('id_pembimbing')->on('pembimbing')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_siswas', function (Blueprint $table) {
            $table->dropForeign(['diproses_pembimbing']);
            $table->dropColumn('diproses_pembimbing');
        });

        Schema::table('pengajuan_siswas', function (Blueprint $table) {
            $table->renameColumn('catatan_penyetuju', 'catatan_admin');
        });
    }
};
