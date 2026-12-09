<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('laporan')) {
            return;
        }

        Schema::table('laporan', function (Blueprint $table) {
            if (! Schema::hasColumn('laporan', 'estimasi_selesai')) {
                $table->date('estimasi_selesai')->nullable()->after('catatan');
            }
            if (! Schema::hasColumn('laporan', 'estimasi_catatan')) {
                $table->string('estimasi_catatan', 255)->nullable()->after('estimasi_selesai');
            }
            if (! Schema::hasColumn('laporan', 'diperiksa_oleh')) {
                $table->string('diperiksa_oleh')->nullable()->after('estimasi_catatan');
            }
            if (! Schema::hasColumn('laporan', 'diperiksa_pada')) {
                $table->timestamp('diperiksa_pada')->nullable()->after('diperiksa_oleh');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('laporan')) {
            return;
        }

        Schema::table('laporan', function (Blueprint $table) {
            $cols = array_filter(
                ['estimasi_selesai', 'estimasi_catatan', 'diperiksa_oleh', 'diperiksa_pada'],
                fn (string $col) => Schema::hasColumn('laporan', $col)
            );
            if ($cols !== []) {
                $table->dropColumn(array_values($cols));
            }
        });
    }
};
