<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak perubahan absensi oleh admin: siapa, kapan, data lama -> baru, dan alasannya.
 * Disimpan per (nisn, tanggal) supaya tetap terbaca walau baris absensinya dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perubahan_absensi', function (Blueprint $table) {
            $table->id('id_perubahan');
            $table->unsignedBigInteger('id_absensi')->nullable();
            $table->string('nisn', 50);
            $table->date('tanggal');
            $table->unsignedBigInteger('id_admin')->nullable();
            $table->text('alasan');
            $table->json('data_lama')->nullable(); // null = sebelumnya belum ada data absensi
            $table->json('data_baru');
            $table->timestamps();

            $table->foreign('id_absensi')->references('id_absensi')->on('absensi')->nullOnDelete();
            $table->foreign('nisn')->references('nisn')->on('siswa')->cascadeOnDelete();
            $table->foreign('id_admin')->references('id_admin')->on('admin')->nullOnDelete();
            $table->index(['nisn', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perubahan_absensi');
    }
};
