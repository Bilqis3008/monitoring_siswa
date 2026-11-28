<?php

namespace Tests\Unit;

use App\Services\AturanAbsensi;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * Test aturan jam absensi. Tidak memakai database, cukup PHPUnit biasa.
 * Tanggal acuan: Senin 30 Nov 2026, Sabtu 28 Nov 2026, Minggu 29 Nov 2026.
 */
class AturanAbsensiTest extends TestCase
{
    private AturanAbsensi $aturan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->aturan = new AturanAbsensi([
            'timezone' => 'Asia/Jakarta',
            'hari_kerja' => [1, 2, 3, 4, 5],
            'masuk' => ['mulai' => '06:30', 'tepat_waktu' => '07:45', 'tutup' => '12:00'],
            'pulang' => ['mulai' => '16:00', 'tutup' => '17:00'],
        ]);
    }

    private function senin(string $jam): Carbon
    {
        return Carbon::parse("2026-11-30 {$jam}", 'Asia/Jakarta');
    }

    public function test_masuk_sebelum_jam_buka_ditolak(): void
    {
        $hasil = $this->aturan->cekMasuk($this->senin('06:29'));

        $this->assertFalse($hasil['boleh']);
        $this->assertStringContainsString('06:30', $hasil['pesan']);
    }

    public function test_masuk_tepat_jam_buka_hadir(): void
    {
        $hasil = $this->aturan->cekMasuk($this->senin('06:30'));

        $this->assertTrue($hasil['boleh']);
        $this->assertSame('hadir', $hasil['status']);
    }

    public function test_masuk_pukul_0745_masih_hadir(): void
    {
        $this->assertSame('hadir', $this->aturan->cekMasuk($this->senin('07:45:59'))['status']);
    }

    public function test_masuk_pukul_0746_terlambat(): void
    {
        $this->assertSame('terlambat', $this->aturan->cekMasuk($this->senin('07:46'))['status']);
    }

    public function test_masuk_pukul_1200_masih_diterima_sebagai_terlambat(): void
    {
        $hasil = $this->aturan->cekMasuk($this->senin('12:00'));

        $this->assertTrue($hasil['boleh']);
        $this->assertSame('terlambat', $hasil['status']);
    }

    public function test_masuk_setelah_1200_ditolak(): void
    {
        $this->assertFalse($this->aturan->cekMasuk($this->senin('12:01'))['boleh']);
    }

    public function test_sabtu_dan_minggu_ditolak(): void
    {
        $sabtu = Carbon::parse('2026-11-28 07:00', 'Asia/Jakarta');
        $minggu = Carbon::parse('2026-11-29 16:30', 'Asia/Jakarta');

        $this->assertFalse($this->aturan->cekMasuk($sabtu)['boleh']);
        $this->assertFalse($this->aturan->cekPulang($minggu)['boleh']);
    }

    public function test_pulang_hanya_antara_1600_dan_1700(): void
    {
        $this->assertFalse($this->aturan->cekPulang($this->senin('15:59'))['boleh']);
        $this->assertTrue($this->aturan->cekPulang($this->senin('16:00'))['boleh']);
        $this->assertTrue($this->aturan->cekPulang($this->senin('17:00'))['boleh']);
        $this->assertFalse($this->aturan->cekPulang($this->senin('17:01'))['boleh']);
    }

    public function test_waktu_server_utc_dikonversi_ke_wib(): void
    {
        // 00:30 UTC = 07:30 WIB, jadi harus hadir.
        $utc = Carbon::parse('2026-11-30 00:30', 'UTC');

        $this->assertSame('hadir', $this->aturan->cekMasuk($utc)['status']);
    }

    public function test_status_masuk_dari_teks_jam(): void
    {
        $this->assertSame('hadir', $this->aturan->statusMasuk('07:45:00'));
        $this->assertSame('terlambat', $this->aturan->statusMasuk('08:00:00'));
    }

    public function test_teks_jadwal(): void
    {
        $this->assertSame('06:30 - 12:00', $this->aturan->jadwalMasuk());
        $this->assertSame('16:00 - 17:00', $this->aturan->jadwalPulang());
    }
}
