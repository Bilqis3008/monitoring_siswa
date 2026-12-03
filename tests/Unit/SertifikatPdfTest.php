<?php

namespace Tests\Unit;

use App\Models\TemplateSertifikat;
use App\Services\Sertifikat\SertifikatPdf;
use PHPUnit\Framework\TestCase;

class SertifikatPdfTest extends TestCase
{
    private function template(array $kolom = [], int $lebar = 3508, int $tinggi = 2480): TemplateSertifikat
    {
        return (new TemplateSertifikat)->forceFill(['lebar_px' => $lebar, 'tinggi_px' => $tinggi, 'kolom' => $kolom]);
    }

    public function test_penanda_diganti_dan_yang_tidak_dikenal_dibiarkan(): void
    {
        $this->assertSame('Halo Ilham {lain}', SertifikatPdf::isiPenanda('Halo {nama} {lain}', ['nama' => 'Ilham']));
    }

    public function test_ukuran_huruf_dikecilkan_untuk_nama_panjang_tapi_ada_batas_bawah(): void
    {
        $this->assertSame(36.0, SertifikatPdf::ukuranMuat('ILHAM', 36, 600, true));
        $panjang = str_repeat('A', 60);
        $kecil = SertifikatPdf::ukuranMuat($panjang, 36, 600, true);
        $this->assertLessThan(36, $kecil);
        $this->assertGreaterThanOrEqual(36 * 0.6, $kecil);
        $this->assertSame(21.6, SertifikatPdf::ukuranMuat(str_repeat('A', 500), 36, 600, true)); // batas bawah 60%
    }

    public function test_hanya_nama_yang_aktif_bawaan_dan_posisinya_di_tengah(): void
    {
        $baris = (new SertifikatPdf)->susunBaris($this->template(), ['nama' => 'Ilham Ilham']);

        $this->assertCount(1, $baris);
        $this->assertSame('ILHAM ILHAM', $baris[0]['teks']);            // kapital bawaan
        $this->assertEqualsWithDelta(841.89 / 2, $baris[0]['left'] + $baris[0]['lebar'] / 2, 0.01); // x = 50%
        $this->assertEqualsWithDelta(595.28 * 0.45, $baris[0]['top'], 0.01);
        $this->assertTrue($baris[0]['tebal']);
    }

    public function test_baris_tambahan_dan_penandanya(): void
    {
        $kolom = ['baris2' => ['aktif' => true, 'teks' => 'Predikat: {predikat}']];
        $baris = (new SertifikatPdf)->susunBaris($this->template($kolom), ['nama' => 'Ilham', 'predikat' => 'A — Sangat Baik']);

        $this->assertCount(2, $baris);
        $this->assertSame('Predikat: A — Sangat Baik', $baris[1]['teks']);
    }

    public function test_baris_dengan_teks_kosong_dilewati(): void
    {
        $kolom = ['baris2' => ['aktif' => true, 'teks' => '{predikat}']];
        $baris = (new SertifikatPdf)->susunBaris($this->template($kolom), ['nama' => 'Ilham', 'predikat' => '']);

        $this->assertCount(1, $baris);
    }

    public function test_template_tegak_memakai_halaman_a4_tegak(): void
    {
        $t = $this->template([], 2480, 3508);

        $this->assertTrue($t->isPotret());
        $this->assertEqualsWithDelta(595.28, $t->ukuranHalamanPt()[0], 0.01);
    }

    public function test_warna_tidak_valid_diganti_hitam(): void
    {
        $kolom = ['nama' => ['warna' => 'red;background:url(x)']];
        $baris = (new SertifikatPdf)->susunBaris($this->template($kolom), ['nama' => 'Ilham']);

        $this->assertSame('#000000', $baris[0]['warna']);
    }
}
