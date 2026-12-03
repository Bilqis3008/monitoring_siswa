<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan jam & hari absensi yang diubah admin. Satu baris saja. Nilai yang tidak
 * ada di sini (atau kalau tabel kosong) memakai nilai bawaan di config/absensi.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_absensi', function (Blueprint $table) {
            $table->id('id_pengaturan');
            $table->json('hari_kerja');                     // ISO: 1 = Senin ... 7 = Minggu
            $table->string('masuk_mulai', 5);               // HH:MM
            $table->string('masuk_tepat_waktu', 5);
            $table->string('masuk_tutup', 5);
            $table->string('pulang_mulai', 5);
            $table->string('pulang_tutup', 5);
            $table->unsignedSmallInteger('izin_mundur_maks_hari');
            $table->unsignedSmallInteger('izin_maju_maks_hari');
            $table->unsignedSmallInteger('izin_durasi_maks_hari');
            $table->unsignedBigInteger('diubah_oleh')->nullable();
            $table->timestamps();

            $table->foreign('diubah_oleh')->references('id_admin')->on('admin')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_absensi');
    }
};
