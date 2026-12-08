<?php

namespace Tests\Unit;

use App\Models\KonfigurasiLaporan;
use App\Services\Sertifikat\SertifikatPdf;
use PHPUnit\Framework\TestCase;

class SertifikatPdfTest extends TestCase
{
    private function konfigurasi(array $isi = []): KonfigurasiLaporan
    {
        return (new KonfigurasiLaporan)->forceFill($isi + [
            'header_1' => 'SERTIFIKAT',
            'header_2' => 'Diberikan kepada',
            'header_3' => 'Kepala',
            'header_4' => 'Nama Pejabat',
            'header_5' => null,
            'predikat_nilai' => 'B — Baik',
            'template_isi' => "Yang telah melaksanakan magang\r\nPada tanggal {tgl_mulai} – {tgl_selesai}",
        ]);
    }

    private function peserta(array $isi = []): object
    {
        return (object) ($isi + [
            'nama' => 'Ilham Ilham',
            'predikat_nilai' => 'A — Sangat Baik',
            'tgl_mulai_magang' => '2026-07-01',
            'tgl_selesai_magang' => '2026-09-30',
        ]);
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

    public function test_tulisan_dari_data_master_dipakai_apa_adanya(): void
    {
        $konfigurasi = $this->konfigurasi(['header_1' => 'PIAGAM', 'header_4' => 'Budi', 'header_5' => 'NIP. 123']);
        $isi = (new SertifikatPdf)->susunIsi($this->peserta(), $konfigurasi);

        $this->assertSame('PIAGAM', $isi['judul']);
        $this->assertSame('Diberikan kepada', $isi['subjudul']);
        $this->assertSame('ILHAM ILHAM', $isi['nama']);
        $this->assertSame('Kepala', $isi['jabatan']);
        $this->assertSame('Budi', $isi['namaTtd']);
        $this->assertSame('NIP. 123', $isi['nip']);
        $this->assertSame(
            ['Yang telah melaksanakan magang', 'Pada tanggal 01 Juli 2026 – 30 September 2026'],
            $isi['kalimat'],
        );
        $this->assertSame('30 September 2026', $isi['tglTtd']);
    }

    public function test_predikat_pembimbing_didahulukan_dari_predikat_bawaan(): void
    {
        $pdf = new SertifikatPdf;

        $this->assertSame('A — Sangat Baik', $pdf->susunIsi($this->peserta(), $this->konfigurasi())['predikat']);
        $this->assertSame('B — Baik', $pdf->susunIsi($this->peserta(['predikat_nilai' => null]), $this->konfigurasi())['predikat']);
    }

    public function test_data_dari_objek_contoh_memuat_nilai_dan_pembimbing(): void
    {
        $data = (new SertifikatPdf)->dataSiswa($this->peserta(['nilai_rata' => 87.5, 'nama_pembimbing' => 'Budi']));

        $this->assertSame('87,50', $data['nilai_rata']);
        $this->assertSame('Budi', $data['pembimbing']);
    }

    public function test_baris_kalimat_tanpa_isi_dilewati(): void
    {
        $konfigurasi = $this->konfigurasi(['template_isi' => "Magang di BPS\nPembimbing: {pembimbing}\n\nNilai {nilai_rata} / predikat {predikat}"]);
        $isi = (new SertifikatPdf)->susunIsi($this->peserta(), $konfigurasi);

        // baris pembimbing kosong dan baris kosong dilewati; baris yang sebagian terisi tetap dicetak
        $this->assertSame(['Magang di BPS', 'Nilai  / predikat A — Sangat Baik'], $isi['kalimat']);
    }

    public function test_tanpa_konfigurasi_tidak_error(): void
    {
        $isi = (new SertifikatPdf)->susunIsi($this->peserta(), null);

        $this->assertSame('', $isi['judul']);
        $this->assertSame([], $isi['kalimat']);
    }
}
