<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan izin/sakit oleh siswa yang harus disetujui admin.
 * Terpisah dari `pengajuan_siswas` (lupa absen, disetujui pembimbing).
 * Saat disetujui, baris absensi berstatus izin/sakit dibuat untuk tiap hari kerja dalam rentang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_izin', function (Blueprint $table) {
            $table->id('id_pengajuan_izin');
            $table->string('nisn', 50);
            $table->enum('jenis', ['izin', 'sakit']);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->text('alasan');
            $table->string('lampiran'); // path di disk privat "local"
            $table->enum('status', ['pending', 'disetujui', 'ditolak'])->default('pending');
            $table->text('catatan_admin')->nullable();
            $table->unsignedBigInteger('diproses_oleh')->nullable(); // id_admin
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamps();

            $table->foreign('nisn')->references('nisn')->on('siswa')->cascadeOnDelete();
            $table->foreign('diproses_oleh')->references('id_admin')->on('admin')->nullOnDelete();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_izin');
    }
};
