<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Format pesan WA yang diubah admin. Kalau sebuah kode belum ada di tabel ini,
 * aplikasi memakai format bawaan di App\Services\WhatsApp\FormatPesanWa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_notifikasi_wa', function (Blueprint $table) {
            $table->id('id_template');
            $table->string('kode', 50)->unique();   // mis. absensi_ortu, izin_pembimbing
            $table->text('isi');
            $table->unsignedBigInteger('diubah_oleh')->nullable();
            $table->timestamps();

            $table->foreign('diubah_oleh')->references('id_admin')->on('admin')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_notifikasi_wa');
    }
};
