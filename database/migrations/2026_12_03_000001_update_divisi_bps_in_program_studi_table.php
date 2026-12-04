<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('program_studi')->delete();

        $divisis = [
            [
                'nama' => 'Bagian Umum (Subbagian Umum & Keuangan)',
                'jenjang' => null,
                'warna_dot' => '#2563eb',
                'urutan' => 1,
            ],
            [
                'nama' => 'Statistik Harga, Desa Cantik & Pojok Statistik',
                'jenjang' => null,
                'warna_dot' => '#10b981',
                'urutan' => 2,
            ],
            [
                'nama' => 'Statistik Produksi (Industri, PEK, Pertanian, Peternakan, Perikanan & Kehutanan)',
                'jenjang' => null,
                'warna_dot' => '#06b6d4',
                'urutan' => 3,
            ],
            [
                'nama' => 'Statistik Distribusi, Keuangan, TI & Pariwisata',
                'jenjang' => null,
                'warna_dot' => '#f59e0b',
                'urutan' => 4,
            ],
            [
                'nama' => 'Statistik Kependudukan & Ketenagakerjaan',
                'jenjang' => null,
                'warna_dot' => '#ef4444',
                'urutan' => 5,
            ],
            [
                'nama' => 'Statistik Kesejahteraan Rakyat & Ketahanan Sosial',
                'jenjang' => null,
                'warna_dot' => '#f97316',
                'urutan' => 6,
            ],
            [
                'nama' => 'Neraca Wilayah & Analisis Statistik (Analisis, Neraca Produksi & Pengeluaran)',
                'jenjang' => null,
                'warna_dot' => '#8b5cf6',
                'urutan' => 7,
            ],
            [
                'nama' => 'SPBE & Statistik Sektoral',
                'jenjang' => null,
                'warna_dot' => '#0ea5e9',
                'urutan' => 8,
            ],
            [
                'nama' => 'DLS & Zona Integritas (ZI)',
                'jenjang' => null,
                'warna_dot' => '#14b8a6',
                'urutan' => 9,
            ],
        ];

        foreach ($divisis as $d) {
            DB::table('program_studi')->insert([
                'nama' => $d['nama'],
                'jenjang' => $d['jenjang'],
                'warna_dot' => $d['warna_dot'],
                'urutan' => $d['urutan'],
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('program_studi')->delete();

        $prodis = [
            ['nama' => 'Sistem Komputer',        'jenjang' => 'S1', 'warna_dot' => '#4e73df', 'urutan' => 1],
            ['nama' => 'Sistem Informasi',        'jenjang' => 'S1', 'warna_dot' => '#1cc88a', 'urutan' => 2],
            ['nama' => 'Teknik Informatika',      'jenjang' => 'S1', 'warna_dot' => '#36b9cc', 'urutan' => 3],
            ['nama' => 'Manajemen Informatika',   'jenjang' => 'D3', 'warna_dot' => '#f6c23e', 'urutan' => 4],
            ['nama' => 'Komputerisasi Akuntansi', 'jenjang' => 'D3', 'warna_dot' => '#e74a3b', 'urutan' => 5],
            ['nama' => 'Teknik Komputer',         'jenjang' => 'D3', 'warna_dot' => '#fd7e14', 'urutan' => 6],
            ['nama' => 'Magister Ilmu Komputer',  'jenjang' => 'S2', 'warna_dot' => '#6f42c1', 'urutan' => 7],
        ];

        foreach ($prodis as $p) {
            DB::table('program_studi')->insert([
                'nama'       => $p['nama'],
                'jenjang'    => $p['jenjang'],
                'warna_dot'  => $p['warna_dot'],
                'urutan'     => $p['urutan'],
                'aktif'      => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
