<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan setiap notifikasi WhatsApp: tujuan, isi, status kirim, dan keterangan
 * dari Fonnte. Dipakai untuk memantau dan mengirim ulang yang gagal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi_wa', function (Blueprint $table) {
            $table->id('id_notifikasi');
            $table->string('nisn', 50)->nullable();
            $table->string('jenis', 30);      // absen_masuk, absen_pulang, izin_disetujui
            $table->string('penerima', 20);   // ortu, guru
            $table->string('nomor', 20)->nullable();
            $table->text('pesan');
            $table->enum('status', ['antre', 'terkirim', 'gagal', 'dilewati'])->default('antre');
            $table->string('mode', 10)->nullable(); // log / test / live saat terakhir diproses
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->string('keterangan', 500)->nullable(); // detail/reason dari Fonnte atau alasan dilewati
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamps();

            $table->foreign('nisn')->references('nisn')->on('siswa')->nullOnDelete();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_wa');
    }
};
