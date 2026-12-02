<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('modul_sub_materi_siswa')) {
            Schema::create('modul_sub_materi_siswa', function (Blueprint $table) {
                $table->id('id_sub_materi_siswa');
                $table->unsignedBigInteger('id_modul_siswa');
                $table->unsignedBigInteger('id_sub_materi');
                $table->boolean('pdf_selesai')->default(false);
                $table->boolean('video_selesai')->default(false);
                $table->boolean('kuis_selesai')->default(false);
                $table->decimal('nilai_kuis', 5, 2)->nullable();
                $table->timestamp('kuis_dimulai_pada')->nullable();
                $table->timestamp('kuis_selesai_pada')->nullable();
                $table->timestamps();

                $table->unique(['id_modul_siswa', 'id_sub_materi'], 'modul_sub_materi_siswa_unique');
                $table->foreign('id_modul_siswa')->references('id_modul_siswa')->on('modul_siswa')->onDelete('cascade');
                $table->foreign('id_sub_materi')->references('id_sub_materi')->on('modul_sub_materi')->onDelete('cascade');
            });
        }

        // Backfill progres sub materi dari modul_siswa eksisting yang sudah memiliki progres
        $modulSiswas = DB::table('modul_siswa')->get();
        foreach ($modulSiswas as $ms) {
            if (!$ms->pdf_selesai && !$ms->video_selesai && !$ms->kuis_selesai) {
                continue;
            }
            $subMateris = DB::table('modul_sub_materi')
                ->where('id_modul', $ms->id_modul)
                ->orderBy('urutan')
                ->get();

            foreach ($subMateris as $sm) {
                $exists = DB::table('modul_sub_materi_siswa')
                    ->where('id_modul_siswa', $ms->id_modul_siswa)
                    ->where('id_sub_materi', $sm->id_sub_materi)
                    ->exists();

                if (!$exists) {
                    DB::table('modul_sub_materi_siswa')->insert([
                        'id_modul_siswa' => $ms->id_modul_siswa,
                        'id_sub_materi' => $sm->id_sub_materi,
                        'pdf_selesai' => (bool) $ms->pdf_selesai,
                        'video_selesai' => (bool) $ms->video_selesai,
                        'kuis_selesai' => (bool) $ms->kuis_selesai,
                        'nilai_kuis' => $ms->nilai_kuis,
                        'kuis_dimulai_pada' => $ms->kuis_dimulai_pada,
                        'kuis_selesai_pada' => $ms->kuis_selesai_pada,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('modul_sub_materi_siswa');
    }
};
