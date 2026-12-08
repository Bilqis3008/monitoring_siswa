<?php

namespace Tests\Unit;

use App\Models\TemplateSertifikat;
use App\Services\Sertifikat\SertifikatPdf;
use PHPUnit\Framework\TestCase;

class SertifikatPdfTest extends TestCase
{
    /** Template uji: baris tambahan dimatikan kecuali diatur oleh tesnya. */
    private function template(array $kolom = [], int $lebar = 3508, int $tinggi = 2480): TemplateSertifikat
    {
        $kolom += ['baris2' => ['aktif' => false], 'baris3' => ['aktif' => false]];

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

    public function test_baris_nama_kapital_dan_posisinya_di_tengah(): void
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

    public function test_data_dari_objek_contoh_memuat_nilai_dan_pembimbing(): void
    {
        $contoh = (object) ['nama' => 'Ilham', 'nilai_rata' => 87.5, 'nama_pembimbing' => 'Budi', 'predikat_nilai' => 'A — Sangat Baik'];
        $data = (new SertifikatPdf)->dataSiswa($contoh);

        $this->assertSame('87,50', $data['nilai_rata']);
        $this->assertSame('Budi', $data['pembimbing']);
        $this->assertSame('A — Sangat Baik', $data['predikat']);
    }

    public function test_baris_nilai_dilewati_kalau_belum_ada_penilaian(): void
    {
        $kolom = ['baris2' => ['aktif' => true, 'teks' => '{nilai_rata}']];
        $data = (new SertifikatPdf)->dataSiswa((object) ['nama' => 'Ilham']);
        $baris = (new SertifikatPdf)->susunBaris($this->template($kolom), $data);

        $this->assertSame('', $data['nilai_rata']);
        $this->assertCount(1, $baris); // hanya baris nama; baris nilai kosong tidak dicetak
    }

    public function test_baris_label_tanpa_isi_dilewati(): void
    {
        $kolom = ['baris2' => ['aktif' => true, 'teks' => 'Pembimbing: {pembimbing}'], 'baris3' => ['aktif' => true, 'teks' => 'Nilai {nilai_rata} / predikat {predikat}']];
        $data = ['nama' => 'Ilham', 'pembimbing' => '', 'nilai_rata' => '', 'predikat' => 'A'];
        $baris = (new SertifikatPdf)->susunBaris($this->template($kolom), $data);

        $this->assertCount(2, $baris);                        // nama + baris3 (sebagian terisi)
        $this->assertSame('Nilai  / predikat A', $baris[1]['teks']);
        $this->assertTrue(SertifikatPdf::semuaPenandaKosong('Pembimbing: {pembimbing}', $data));
        $this->assertFalse(SertifikatPdf::semuaPenandaKosong('Teks tanpa penanda', $data));
    }

    public function test_tiga_baris_aktif_bawaan(): void
    {
        $template = (new TemplateSertifikat)->forceFill(['lebar_px' => 2339, 'tinggi_px' => 1654, 'kolom' => []]);
        $data = ['nama' => 'Ilham', 'predikat' => 'B — Baik', 'tgl_mulai' => '01 Juli 2026', 'tgl_selesai' => '30 September 2026'];
        $baris = (new SertifikatPdf)->susunBaris($template, $data);

        $this->assertSame(
            ['ILHAM', 'Dengan Predikat: B — Baik', 'Pada tanggal 01 Juli 2026 – 30 September 2026'],
            array_column($baris, 'teks'),
        );
    }
}
