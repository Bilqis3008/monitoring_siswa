<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Dulu tulisan sertifikat sebagian tertulis mati di tampilan, sehingga isian di Data Master tidak
 * pernah tercetak. Sekarang yang tercetak adalah isian Data Master, jadi isian yang masih kosong
 * atau masih bawaan lama disamakan dengan tulisan yang selama ini muncul di sertifikat.
 * Isian yang sudah diubah admin dibiarkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        $baris = DB::table('konfigurasi_laporans')->where('tipe_laporan', 'sertifikat')->first();
        if (! $baris) {
            return; // instalasi baru: diisi KonfigurasiLaporanSeeder
        }

        $baru = [];
        if (trim((string) $baris->header_1) === '') {
            $baru['header_1'] = 'SERTIFIKAT';
        }
        if (in_array(trim((string) $baris->header_2), ['', 'DIBERIKAN KEPADA :'], true)) {
            $baru['header_2'] = 'Diberikan kepada';
        }
        if (trim((string) $baris->header_3) === '' || str_contains($baris->header_3, 'Dekan')) {
            $baru['header_3'] = 'Kepala';
        }
        if (trim((string) $baris->header_4) === '' || str_contains($baris->header_4, 'Erwin')) {
            $baru['header_4'] = 'Mukti Riadi, SST., M.Si';
        }
        if (trim((string) $baris->template_isi) === ''
            || str_starts_with($baris->template_isi, 'Atas partisipasinya sebagai Peserta Magang')) {
            $baru['template_isi'] = "Yang telah melaksanakan Magang/Job Training di Badan Pusat Statistik Kabupaten Muara Enim\n"
                .'Pada tanggal {tgl_mulai} – {tgl_selesai}';
        }

        if ($baru !== []) {
            DB::table('konfigurasi_laporans')->where('id', $baris->id)->update($baru);
        }
    }

    public function down(): void
    {
        // Hanya penyesuaian isi teks; tidak ada struktur yang diubah.
    }
};
