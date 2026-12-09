<?php

namespace Tests\Unit;

use App\Models\Penilaian;
use PHPUnit\Framework\TestCase;

class NilaiKumulatifTest extends TestCase
{
    private function detail(string $tipe, float $skor): object
    {
        return (object) ['kriteria' => (object) ['tipe' => $tipe], 'skor' => $skor];
    }

    public function test_dua_kelompok_dirata_ratakan_per_kelompok_lalu_dibagi_dua(): void
    {
        $detail = collect([
            $this->detail('sikap_kerja', 80),
            $this->detail('sikap_kerja', 100),
            $this->detail('kompetensi_keahlian', 60),
        ]);

        $this->assertSame(75.0, Penilaian::hitungKumulatif($detail));
    }

    public function test_kelompok_yang_kosong_tidak_dihitung_nol(): void
    {
        $this->assertSame(90.0, Penilaian::hitungKumulatif(collect([$this->detail('sikap_kerja', 90)])));
    }

    public function test_tanpa_nilai_hasilnya_nol(): void
    {
        $this->assertSame(0.0, Penilaian::hitungKumulatif(collect()));
    }
}
