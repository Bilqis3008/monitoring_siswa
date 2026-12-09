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
            'izin' => ['mundur_maks_hari' => 7, 'maju_maks_hari' => 30, 'durasi_maks_hari' => 14, 'lampiran_maks_kb' => 2048],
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

    public function test_menit_terlambat_dihitung_dari_batas_tepat_waktu(): void
    {
        $this->assertSame(0, $this->aturan->menitTerlambat('07:30:00'));
        $this->assertSame(0, $this->aturan->menitTerlambat('07:45:59'));
        $this->assertSame(1, $this->aturan->menitTerlambat('07:46:10'));
        $this->assertSame(30, $this->aturan->menitTerlambat('08:15:07'));
        $this->assertSame(135, $this->aturan->menitTerlambat('10:00'));
    }

    public function test_nama_hari_kerja_untuk_pesan(): void
    {
        $this->assertSame('Senin sampai Jumat', $this->aturan->namaHariKerja());

        $config = [
            'timezone' => 'Asia/Jakarta', 'hari_kerja' => [1, 3, 5],
            'masuk' => ['mulai' => '06:30', 'tepat_waktu' => '07:45', 'tutup' => '12:00'],
            'pulang' => ['mulai' => '16:00', 'tutup' => '17:00'],
            'izin' => ['mundur_maks_hari' => 7, 'maju_maks_hari' => 30, 'durasi_maks_hari' => 14, 'lampiran_maks_kb' => 2048],
        ];
        $this->assertSame('Senin, Rabu, Jumat', (new AturanAbsensi($config))->namaHariKerja());
        $this->assertSame('Senin sampai Sabtu', (new AturanAbsensi(['hari_kerja' => [6, 1, 2, 3, 4, 5]] + $config))->namaHariKerja());
        $this->assertSame(7, (new AturanAbsensi($config))->izin()['mundur_maks_hari']);
    }

    public function test_pesan_tolak_menyebut_hari_kerja_yang_berlaku(): void
    {
        $minggu = \Carbon\Carbon::parse('2026-12-06 08:00:00', 'Asia/Jakarta');

        $this->assertStringContainsString('Senin sampai Jumat', $this->aturan->cekMasuk($minggu)['pesan']);
    }

    public function test_teks_jadwal(): void
    {
        $this->assertSame('06:30 - 12:00', $this->aturan->jadwalMasuk());
        $this->assertSame('16:00 - 17:00', $this->aturan->jadwalPulang());
    }

    // ---------- Izin ----------

    private function tgl(string $tanggal): Carbon
    {
        return Carbon::parse($tanggal, 'Asia/Jakarta');
    }

    public function test_hari_kerja_antara_melewati_sabtu_minggu(): void
    {
        // Jumat 27 Nov s.d. Selasa 1 Des 2026
        $this->assertSame(
            ['2026-11-27', '2026-11-30', '2026-12-01'],
            $this->aturan->hariKerjaAntara($this->tgl('2026-11-27'), $this->tgl('2026-12-01'))
        );
    }

    public function test_rentang_izin_valid(): void
    {
        $hasil = $this->aturan->cekRentangIzin($this->tgl('2026-11-30'), $this->tgl('2026-12-02'), $this->tgl('2026-11-28'));

        $this->assertTrue($hasil['boleh']);
    }

    public function test_rentang_izin_terbalik_ditolak(): void
    {
        $this->assertFalse($this->aturan->cekRentangIzin($this->tgl('2026-12-02'), $this->tgl('2026-11-30'), $this->tgl('2026-11-28'))['boleh']);
    }

    public function test_izin_lampau_lebih_dari_7_hari_ditolak(): void
    {
        $hariIni = $this->tgl('2026-11-30');

        $this->assertTrue($this->aturan->cekRentangIzin($this->tgl('2026-11-23'), $this->tgl('2026-11-23'), $hariIni)['boleh']);
        $this->assertFalse($this->aturan->cekRentangIzin($this->tgl('2026-11-20'), $this->tgl('2026-11-20'), $hariIni)['boleh']);
    }

    public function test_izin_terlalu_jauh_ke_depan_ditolak(): void
    {
        $this->assertFalse($this->aturan->cekRentangIzin($this->tgl('2027-01-04'), $this->tgl('2027-01-04'), $this->tgl('2026-11-30'))['boleh']);
    }

    public function test_durasi_izin_maksimal_14_hari(): void
    {
        $hariIni = $this->tgl('2026-11-30');

        $this->assertTrue($this->aturan->cekRentangIzin($this->tgl('2026-11-30'), $this->tgl('2026-12-13'), $hariIni)['boleh']);
        $this->assertFalse($this->aturan->cekRentangIzin($this->tgl('2026-11-30'), $this->tgl('2026-12-14'), $hariIni)['boleh']);
    }

    public function test_izin_hanya_akhir_pekan_ditolak(): void
    {
        $this->assertFalse($this->aturan->cekRentangIzin($this->tgl('2026-12-05'), $this->tgl('2026-12-06'), $this->tgl('2026-11-30'))['boleh']);
    }

    // ---------- Kalender Libur Nasional & Weekend Off ----------

    public function test_tanggal_merah_menolak_absen_dengan_nama_libur(): void
    {
        $aturanDenganLibur = new AturanAbsensi(
            [
                'timezone' => 'Asia/Jakarta',
                'hari_kerja' => [1, 2, 3, 4, 5],
                'masuk' => ['mulai' => '06:30', 'tepat_waktu' => '07:45', 'tutup' => '12:00'],
                'pulang' => ['mulai' => '16:00', 'tutup' => '17:00'],
                'izin' => ['mundur_maks_hari' => 7, 'maju_maks_hari' => 30, 'durasi_maks_hari' => 14, 'lampiran_maks_kb' => 2048],
            ],
            ['2026-12-25' => ['title' => 'Hari Raya Natal', 'description' => 'Libur Nasional']],
            true
        );

        $natalMasuk = Carbon::parse('2026-12-25 07:30', 'Asia/Jakarta');
        $natalPulang = Carbon::parse('2026-12-25 16:30', 'Asia/Jakarta');

        $resMasuk = $aturanDenganLibur->cekMasuk($natalMasuk);
        $resPulang = $aturanDenganLibur->cekPulang($natalPulang);

        $this->assertFalse($resMasuk['boleh']);
        $this->assertStringContainsString('Hari Raya Natal', $resMasuk['pesan']);
        $this->assertFalse($resPulang['boleh']);
        $this->assertStringContainsString('Hari Raya Natal', $resPulang['pesan']);

        // Pastikan 25 Des (Jumat) dikecualikan dari hariKerjaAntara
        $this->assertSame(
            ['2026-12-24', '2026-12-28'],
            $aturanDenganLibur->hariKerjaAntara($this->tgl('2026-12-24'), $this->tgl('2026-12-28'))
        );
    }

    public function test_weekend_off_nonaktif_membolehkan_absen_sabtu_minggu(): void
    {
        $aturanWeekendMasuk = new AturanAbsensi(
            [
                'timezone' => 'Asia/Jakarta',
                'hari_kerja' => [1, 2, 3, 4, 5],
                'masuk' => ['mulai' => '06:30', 'tepat_waktu' => '07:45', 'tutup' => '12:00'],
                'pulang' => ['mulai' => '16:00', 'tutup' => '17:00'],
                'izin' => ['mundur_maks_hari' => 7, 'maju_maks_hari' => 30, 'durasi_maks_hari' => 14, 'lampiran_maks_kb' => 2048],
            ],
            [],
            false
        );

        $sabtu = Carbon::parse('2026-11-28 07:30', 'Asia/Jakarta');
        $this->assertTrue($aturanWeekendMasuk->isHariKerja($sabtu));
        $this->assertTrue($aturanWeekendMasuk->cekMasuk($sabtu)['boleh']);
    }

    public function test_tanggal_susulan_hanya_hari_kerja_yang_sudah_lewat_di_masa_magang(): void
    {
        $tgl = fn (string $t) => Carbon::parse($t, 'Asia/Jakarta');
        $cek = fn (string $t) => $this->aturan->cekTanggalSusulan($tgl($t), $tgl('2026-11-30'), $tgl('2026-11-02'), $tgl('2026-12-31'));

        $this->assertTrue($cek('2026-11-30')['boleh'], 'hari ini');
        $this->assertTrue($cek('2026-11-02')['boleh'], 'hari pertama magang');
        $this->assertStringContainsString('belum terjadi', $cek('2026-12-01')['pesan']);
        $this->assertStringContainsString('sebelum masa magang', $cek('2026-10-30')['pesan']);
        $this->assertStringContainsString('bukan hari kerja', $cek('2026-11-29')['pesan']);
        $this->assertStringContainsString(
            'sesudah masa magang',
            $this->aturan->cekTanggalSusulan($tgl('2026-11-27'), $tgl('2026-11-30'), null, $tgl('2026-11-20'))['pesan']
        );
    }
}
