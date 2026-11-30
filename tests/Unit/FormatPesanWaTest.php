<?php

namespace Tests\Unit;

use App\Services\WhatsApp\FormatPesanWa;
use PHPUnit\Framework\TestCase;

class FormatPesanWaTest extends TestCase
{
    public function test_penanda_diganti_dengan_data(): void
    {
        $hasil = FormatPesanWa::isiPenanda(
            "Halo *{nama}*\r\nAbsensi {jenis_absensi} {waktu}",
            ['nama' => 'Ilham', 'jenis_absensi' => 'masuk', 'waktu' => '08:15:07']
        );

        $this->assertSame("Halo *Ilham*\nAbsensi masuk 08:15:07", $hasil);
    }

    public function test_penanda_tidak_dikenal_dibiarkan(): void
    {
        $this->assertSame('Halo {nama} {lain}', FormatPesanWa::isiPenanda('Halo {nama} {lain}', []));
    }

    public function test_format_bawaan_mengikuti_contoh(): void
    {
        $bawaan = FormatPesanWa::daftar()['absensi_ortu']['bawaan'];

        $pesan = FormatPesanWa::isiPenanda($bawaan, [
            'nama' => 'Ilham Ilham', 'jenis_absensi' => 'masuk', 'tanggal' => '25/11/2026',
            'waktu' => '08:15:07', 'keterangan' => 'Terlambat 30 menit',
        ]);

        $this->assertStringStartsWith("Halo Orang Tua/Wali dari *Ilham Ilham*,\n\nPutra/i Anda telah melakukan *absensi masuk* pada:", $pesan);
        $this->assertStringContainsString('Tanggal: 25/11/2026', $pesan);
        $this->assertStringContainsString('Waktu: 08:15:07', $pesan);
        $this->assertStringContainsString('Keterangan: Terlambat 30 menit', $pesan);
        $this->assertStringEndsWith('_SIMAGANG - BPS Kab. Muara Enim_', $pesan);
    }

    public function test_ada_empat_format_dan_semua_bawaan_terisi(): void
    {
        $daftar = FormatPesanWa::daftar();

        $this->assertSame(['absensi_ortu', 'absensi_pembimbing', 'izin_ortu', 'izin_pembimbing'], array_keys($daftar));
        foreach ($daftar as $f) {
            $this->assertStringContainsString('{nama}', $f['bawaan']);
        }
    }
}
