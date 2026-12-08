<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modul_pembelajaran', function (Blueprint $table) {
            if (! Schema::hasColumn('modul_pembelajaran', 'gambar_banner')) {
                $table->string('gambar_banner')->nullable()->after('warna_folder');
            }
        });
    }

    public function down(): void
    {
        Schema::table('modul_pembelajaran', function (Blueprint $table) {
            if (Schema::hasColumn('modul_pembelajaran', 'gambar_banner')) {
                $table->dropColumn('gambar_banner');
            }
        });
    }
};
