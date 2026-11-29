<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah warna_folder dan pastikan field di modul_pembelajaran nullable
        Schema::table('modul_pembelajaran', function (Blueprint $table) {
            if (!Schema::hasColumn('modul_pembelajaran', 'warna_folder')) {
                $table->string('warna_folder', 50)->default('#2563eb')->after('deskripsi');
            }
        });

        // 2. Tabel Sub Materi di dalam Folder Modul
        if (!Schema::hasTable('modul_sub_materi')) {
            Schema::create('modul_sub_materi', function (Blueprint $table) {
                $table->id('id_sub_materi');
                $table->unsignedBigInteger('id_modul');
                $table->string('judul');
                $table->text('deskripsi')->nullable();
                $table->integer('urutan')->default(1);
                $table->boolean('ada_kuis')->default(false);
                $table->integer('durasi_kuis')->default(15); // menit
                $table->timestamps();

                $table->foreign('id_modul')->references('id_modul')->on('modul_pembelajaran')->onDelete('cascade');
            });
        }

        // 3. Tabel Banyak PDF untuk Sub Materi
        if (!Schema::hasTable('modul_sub_materi_file')) {
            Schema::create('modul_sub_materi_file', function (Blueprint $table) {
                $table->id('id_file');
                $table->unsignedBigInteger('id_sub_materi');
                $table->string('judul_file');
                $table->string('file_pdf');
                $table->integer('urutan')->default(1);
                $table->timestamps();

                $table->foreign('id_sub_materi')->references('id_sub_materi')->on('modul_sub_materi')->onDelete('cascade');
            });
        }

        // 4. Tabel Banyak Video untuk Sub Materi
        if (!Schema::hasTable('modul_sub_materi_video')) {
            Schema::create('modul_sub_materi_video', function (Blueprint $table) {
                $table->id('id_video');
                $table->unsignedBigInteger('id_sub_materi');
                $table->string('judul_video');
                $table->enum('tipe_video', ['upload', 'youtube'])->default('youtube');
                $table->string('video_url');
                $table->integer('urutan')->default(1);
                $table->timestamps();

                $table->foreign('id_sub_materi')->references('id_sub_materi')->on('modul_sub_materi')->onDelete('cascade');
            });
        }

        // 5. Relasikan modul_soal ke sub materi (opsional untuk kuis sub materi)
        Schema::table('modul_soal', function (Blueprint $table) {
            if (!Schema::hasColumn('modul_soal', 'id_sub_materi')) {
                $table->unsignedBigInteger('id_sub_materi')->nullable()->after('id_modul');
                $table->foreign('id_sub_materi')->references('id_sub_materi')->on('modul_sub_materi')->onDelete('cascade');
            }
        });

        // 6. Migrasikan data lama modul_pembelajaran ke sub materi jika ada
        $existingModuls = DB::table('modul_pembelajaran')->get();
        foreach ($existingModuls as $m) {
            $hasPdf = !empty($m->file_pdf);
            $hasVideo = !empty($m->video_url);
            $hasSoal = DB::table('modul_soal')->where('id_modul', $m->id_modul)->exists();

            if ($hasPdf || $hasVideo || $hasSoal) {
                $subMateriId = DB::table('modul_sub_materi')->insertGetId([
                    'id_modul' => $m->id_modul,
                    'judul' => 'Materi Pembelajaran 1',
                    'deskripsi' => $m->deskripsi,
                    'urutan' => 1,
                    'ada_kuis' => $hasSoal,
                    'durasi_kuis' => $m->durasi_kuis ?? 15,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($hasPdf) {
                    DB::table('modul_sub_materi_file')->insert([
                        'id_sub_materi' => $subMateriId,
                        'judul_file' => 'Dokumen PDF Modul',
                        'file_pdf' => $m->file_pdf,
                        'urutan' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if ($hasVideo) {
                    DB::table('modul_sub_materi_video')->insert([
                        'id_sub_materi' => $subMateriId,
                        'judul_video' => 'Video Penjelasan Modul',
                        'tipe_video' => $m->tipe_video ?? 'youtube',
                        'video_url' => $m->video_url,
                        'urutan' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if ($hasSoal) {
                    DB::table('modul_soal')->where('id_modul', $m->id_modul)->update([
                        'id_sub_materi' => $subMateriId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('modul_soal', function (Blueprint $table) {
            if (Schema::hasColumn('modul_soal', 'id_sub_materi')) {
                $table->dropForeign(['id_sub_materi']);
                $table->dropColumn('id_sub_materi');
            }
        });

        Schema::dropIfExists('modul_sub_materi_video');
        Schema::dropIfExists('modul_sub_materi_file');
        Schema::dropIfExists('modul_sub_materi');

        Schema::table('modul_pembelajaran', function (Blueprint $table) {
            if (Schema::hasColumn('modul_pembelajaran', 'warna_folder')) {
                $table->dropColumn('warna_folder');
            }
        });
    }
};
