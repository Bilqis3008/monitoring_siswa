<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Template sertifikat yang diunggah admin (gambar tanpa nama peserta) beserta posisi
 * tulisan di atasnya. Hanya satu baris yang dipakai. Kalau tabel kosong, sertifikat
 * dibuat dengan tampilan lama (siswa/sertifikat.blade.php).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_sertifikat', function (Blueprint $table) {
            $table->id('id_template');
            $table->string('file_path');                    // disk privat "local"
            $table->string('nama_asli', 255);
            $table->unsignedInteger('lebar_px');
            $table->unsignedInteger('tinggi_px');
            $table->json('kolom');                          // posisi & gaya tulisan (lihat TemplateSertifikat::kolomBawaan)
            $table->unsignedBigInteger('diubah_oleh')->nullable();
            $table->timestamps();

            $table->foreign('diubah_oleh')->references('id_admin')->on('admin')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_sertifikat');
    }
};
