<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. Kolom lokasi absen pulang dipisah dari lokasi absen masuk
 *    (sebelumnya absen pulang menimpa latitude/longitude masuk).
 * 2. Unique (nisn, tanggal): satu siswa hanya boleh punya satu baris absensi
 *    per hari, sehingga klik ganda tidak bisa membuat data dobel.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Cek data dobel dulu supaya kegagalannya jelas, bukan error SQL mentah.
        $dobel = DB::table('absensi')
            ->select('nisn', 'tanggal', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('nisn', 'tanggal')
            ->having('jumlah', '>', 1)
            ->limit(5)
            ->get();

        if ($dobel->isNotEmpty()) {
            $contoh = $dobel->map(fn ($r) => "{$r->nisn} @ {$r->tanggal} ({$r->jumlah}x)")->implode(', ');

            throw new RuntimeException(
                "Ada data absensi dobel untuk siswa+tanggal yang sama: {$contoh}. "
                .'Rapikan data tersebut dulu, lalu jalankan migrate lagi.'
            );
        }

        Schema::table('absensi', function (Blueprint $table) {
            $table->double('latitude_pulang')->nullable()->after('jarak_meter');
            $table->double('longitude_pulang')->nullable()->after('latitude_pulang');
            $table->double('jarak_meter_pulang')->nullable()->after('longitude_pulang');

            $table->unique(['nisn', 'tanggal'], 'absensi_nisn_tanggal_unique');
        });
    }

    public function down(): void
    {
        // MySQL otomatis membuang index lama milik foreign key `nisn` karena
        // unique (nisn, tanggal) sudah bisa dipakai FK. Maka sebelum unique
        // dihapus, FK butuh index `nisn` lagi; tanpa ini rollback gagal (error 1553).
        if (! Schema::hasIndex('absensi', 'absensi_nisn_index')) {
            Schema::table('absensi', function (Blueprint $table) {
                $table->index('nisn', 'absensi_nisn_index');
            });
        }

        Schema::table('absensi', function (Blueprint $table) {
            $table->dropUnique('absensi_nisn_tanggal_unique');
            $table->dropColumn(['latitude_pulang', 'longitude_pulang', 'jarak_meter_pulang']);
        });
    }
};
