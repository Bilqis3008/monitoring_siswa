<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('informasi_dashboard', function (Blueprint $table) {
            // Lokasi PDF SOP di disk privat; diunggah admin lewat Data Master.
            $table->string('file_sop')->nullable();
            // Teks jam pendek untuk baris di atas navbar.
            $table->string('jam_singkat', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('informasi_dashboard', function (Blueprint $table) {
            $table->dropColumn(['file_sop', 'jam_singkat']);
        });
    }
};
