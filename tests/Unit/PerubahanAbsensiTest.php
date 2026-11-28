<?php

namespace Tests\Unit;

use App\Models\PerubahanAbsensi;
use PHPUnit\Framework\TestCase;

/**
 * Test pencatatan kolom yang berubah saat admin mengoreksi absensi.
 */
class PerubahanAbsensiTest extends TestCase
{
    public function test_hanya_kolom_yang_berubah_yang_dicatat(): void
    {
        $lama = ['status' => 'alpa', 'jam_masuk' => null, 'jam_pulang' => null, 'keterangan' => null];
        $baru = ['status' => 'hadir', 'jam_masuk' => '07:10', 'jam_pulang' => null, 'keterangan' => null];

        $this->assertSame([
            'status' => ['lama' => 'alpa', 'baru' => 'hadir'],
            'jam_masuk' => ['lama' => null, 'baru' => '07:10'],
        ], PerubahanAbsensi::bedakan($lama, $baru));
    }

    public function test_tidak_ada_perubahan_menghasilkan_array_kosong(): void
    {
        $data = ['status' => 'hadir', 'jam_masuk' => '07:00', 'jam_pulang' => '16:05', 'keterangan' => 'ok'];

        $this->assertSame([], PerubahanAbsensi::bedakan($data, $data));
    }

    public function test_data_baru_tanpa_data_lama_dicatat_semua_kolom_terisi(): void
    {
        $baru = ['status' => 'izin', 'jam_masuk' => null, 'jam_pulang' => null, 'keterangan' => 'Surat menyusul'];

        $this->assertSame([
            'status' => ['lama' => null, 'baru' => 'izin'],
            'keterangan' => ['lama' => null, 'baru' => 'Surat menyusul'],
        ], PerubahanAbsensi::bedakan(null, $baru));
    }
}
