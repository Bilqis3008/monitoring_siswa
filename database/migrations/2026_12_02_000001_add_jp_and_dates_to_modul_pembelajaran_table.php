<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modul_pembelajaran', function (Blueprint $table) {
            if (!Schema::hasColumn('modul_pembelajaran', 'jam_pelajaran')) {
                $table->decimal('jam_pelajaran', 6, 1)->nullable()->after('durasi_kuis');
            }
            if (!Schema::hasColumn('modul_pembelajaran', 'tgl_mulai')) {
                $table->date('tgl_mulai')->nullable()->after('jam_pelajaran');
            }
            if (!Schema::hasColumn('modul_pembelajaran', 'tgl_selesai')) {
                $table->date('tgl_selesai')->nullable()->after('tgl_mulai');
            }
        });
    }

    public function down(): void
    {
        Schema::table('modul_pembelajaran', function (Blueprint $table) {
            foreach (['tgl_selesai', 'tgl_mulai', 'jam_pelajaran'] as $col) {
                if (Schema::hasColumn('modul_pembelajaran', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
