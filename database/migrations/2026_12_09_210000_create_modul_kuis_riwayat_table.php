<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('modul_kuis_riwayat')) {
            Schema::create('modul_kuis_riwayat', function (Blueprint $table) {
                $table->id('id_riwayat');
                $table->unsignedBigInteger('id_modul_siswa');
                $table->unsignedBigInteger('id_sub_materi')->nullable();
                $table->unsignedBigInteger('id_modul');
                $table->string('nisn');
                $table->unsignedTinyInteger('percobaan_ke');
                $table->string('status', 20)->default('in_progress');
                $table->unsignedInteger('jumlah_benar')->nullable();
                $table->unsignedInteger('total_soal')->nullable();
                $table->decimal('nilai', 5, 2)->nullable();
                $table->json('jawaban')->nullable();
                $table->timestamp('dimulai_pada')->nullable();
                $table->timestamp('selesai_pada')->nullable();
                $table->timestamps();

                $table->index(['id_modul_siswa', 'id_sub_materi', 'status'], 'idx_kuis_riwayat_unit_status');
                $table->foreign('id_modul_siswa')->references('id_modul_siswa')->on('modul_siswa')->onDelete('cascade');
                $table->foreign('id_sub_materi')->references('id_sub_materi')->on('modul_sub_materi')->onDelete('cascade');
            });
        }

        Schema::table('modul_siswa', function (Blueprint $table) {
            if (!Schema::hasColumn('modul_siswa', 'jumlah_percobaan')) {
                $table->unsignedTinyInteger('jumlah_percobaan')->default(0)->after('nilai_kuis');
            }
        });

        Schema::table('modul_sub_materi_siswa', function (Blueprint $table) {
            if (!Schema::hasColumn('modul_sub_materi_siswa', 'jumlah_percobaan')) {
                $table->unsignedTinyInteger('jumlah_percobaan')->default(0)->after('nilai_kuis');
            }
        });

        // Backfill riwayat percobaan ke-1 untuk kuis sub materi yang sudah selesai sebelum migrasi ini
        $completedSubs = DB::table('modul_sub_materi_siswa as sms')
            ->join('modul_siswa as ms', 'sms.id_modul_siswa', '=', 'ms.id_modul_siswa')
            ->where('sms.kuis_selesai', true)
            ->whereNotNull('sms.nilai_kuis')
            ->select(
                'sms.id_sub_materi_siswa',
                'sms.id_modul_siswa',
                'sms.id_sub_materi',
                'sms.nilai_kuis',
                'sms.kuis_dimulai_pada',
                'sms.kuis_selesai_pada',
                'ms.id_modul',
                'ms.nisn'
            )
            ->get();

        $now = now();
        foreach ($completedSubs as $sub) {
            $hasSoal = DB::table('modul_soal')->where('id_sub_materi', $sub->id_sub_materi)->exists();
            if (!$hasSoal) {
                continue;
            }

            $exists = DB::table('modul_kuis_riwayat')
                ->where('id_modul_siswa', $sub->id_modul_siswa)
                ->where('id_sub_materi', $sub->id_sub_materi)
                ->exists();

            if (!$exists) {
                $totalSoal = DB::table('modul_soal')->where('id_sub_materi', $sub->id_sub_materi)->count();
                DB::table('modul_kuis_riwayat')->insert([
                    'id_modul_siswa' => $sub->id_modul_siswa,
                    'id_sub_materi' => $sub->id_sub_materi,
                    'id_modul' => $sub->id_modul,
                    'nisn' => $sub->nisn,
                    'percobaan_ke' => 1,
                    'status' => 'submitted',
                    'total_soal' => $totalSoal,
                    'nilai' => $sub->nilai_kuis,
                    'dimulai_pada' => $sub->kuis_dimulai_pada ?? $sub->kuis_selesai_pada ?? $now,
                    'selesai_pada' => $sub->kuis_selesai_pada ?? $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('modul_sub_materi_siswa')
                ->where('id_sub_materi_siswa', $sub->id_sub_materi_siswa)
                ->where('jumlah_percobaan', 0)
                ->update(['jumlah_percobaan' => 1]);
        }

        // Backfill riwayat percobaan ke-1 untuk modul legacy (tanpa sub materi) yang sudah selesai
        $completedLegacy = DB::table('modul_siswa')
            ->where('kuis_selesai', true)
            ->whereNotNull('nilai_kuis')
            ->get();

        foreach ($completedLegacy as $ms) {
            $hasSubMateri = DB::table('modul_sub_materi')->where('id_modul', $ms->id_modul)->exists();
            if ($hasSubMateri) {
                continue;
            }

            $exists = DB::table('modul_kuis_riwayat')
                ->where('id_modul_siswa', $ms->id_modul_siswa)
                ->whereNull('id_sub_materi')
                ->exists();

            if (!$exists) {
                $totalSoal = DB::table('modul_soal')->where('id_modul', $ms->id_modul)->count();
                DB::table('modul_kuis_riwayat')->insert([
                    'id_modul_siswa' => $ms->id_modul_siswa,
                    'id_sub_materi' => null,
                    'id_modul' => $ms->id_modul,
                    'nisn' => $ms->nisn,
                    'percobaan_ke' => 1,
                    'status' => 'submitted',
                    'total_soal' => $totalSoal,
                    'nilai' => $ms->nilai_kuis,
                    'dimulai_pada' => $ms->kuis_dimulai_pada ?? $ms->kuis_selesai_pada ?? $now,
                    'selesai_pada' => $ms->kuis_selesai_pada ?? $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('modul_siswa')
                ->where('id_modul_siswa', $ms->id_modul_siswa)
                ->where('jumlah_percobaan', 0)
                ->update(['jumlah_percobaan' => 1]);
        }
    }

    public function down(): void
    {
        Schema::table('modul_sub_materi_siswa', function (Blueprint $table) {
            if (Schema::hasColumn('modul_sub_materi_siswa', 'jumlah_percobaan')) {
                $table->dropColumn('jumlah_percobaan');
            }
        });

        Schema::table('modul_siswa', function (Blueprint $table) {
            if (Schema::hasColumn('modul_siswa', 'jumlah_percobaan')) {
                $table->dropColumn('jumlah_percobaan');
            }
        });

        Schema::dropIfExists('modul_kuis_riwayat');
    }
};
