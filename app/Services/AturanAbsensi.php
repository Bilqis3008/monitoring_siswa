<?php

namespace App\Services;

use Carbon\CarbonInterface;

/**
 * Logika aturan jam & hari absensi.
 *
 * Kelas ini sengaja tidak menyentuh database atau request, hanya menerima
 * waktu dan mengembalikan keputusan. Dengan begitu aturannya mudah dites
 * dan bisa dipakai ulang (absen siswa, approve pengajuan, edit admin, dll).
 *
 * Setiap cek mengembalikan array:
 *   ['boleh' => bool, 'status' => 'hadir'|'terlambat'|null, 'pesan' => string]
 */
class AturanAbsensi
{
    public function __construct(private array $config)
    {
    }

    /** Buat instance dari config/absensi.php. */
    public static function dariConfig(): self
    {
        return new self(config('absensi'));
    }

    public function isHariKerja(CarbonInterface $waktu): bool
    {
        return in_array($this->lokal($waktu)->dayOfWeekIso, $this->config['hari_kerja'], true);
    }

    public function cekMasuk(CarbonInterface $waktu): array
    {
        if (! $this->isHariKerja($waktu)) {
            return $this->tolak('Hari ini bukan hari kerja. Absensi hanya Senin sampai Jumat.');
        }

        $jam = $this->lokal($waktu)->format('H:i');
        $masuk = $this->config['masuk'];

        if ($jam < $masuk['mulai']) {
            return $this->tolak("Absen masuk baru dibuka pukul {$masuk['mulai']}.");
        }

        if ($jam > $masuk['tutup']) {
            return $this->tolak("Absen masuk sudah ditutup pukul {$masuk['tutup']}.");
        }

        return ['boleh' => true, 'status' => $this->statusMasuk($jam), 'pesan' => ''];
    }

    public function cekPulang(CarbonInterface $waktu): array
    {
        if (! $this->isHariKerja($waktu)) {
            return $this->tolak('Hari ini bukan hari kerja. Absensi hanya Senin sampai Jumat.');
        }

        $jam = $this->lokal($waktu)->format('H:i');
        $pulang = $this->config['pulang'];

        if ($jam < $pulang['mulai']) {
            return $this->tolak("Absen pulang baru dibuka pukul {$pulang['mulai']}.");
        }

        if ($jam > $pulang['tutup']) {
            return $this->tolak("Absen pulang sudah ditutup pukul {$pulang['tutup']}.");
        }

        return ['boleh' => true, 'status' => null, 'pesan' => ''];
    }

    /**
     * Status untuk jam masuk tertentu (format "HH:MM" atau "HH:MM:SS").
     * Dipakai juga saat pembimbing menyetujui pengajuan lupa absen.
     */
    public function statusMasuk(string $jam): string
    {
        return substr($jam, 0, 5) > $this->config['masuk']['tepat_waktu'] ? 'terlambat' : 'hadir';
    }

    /** Teks jadwal untuk ditampilkan di halaman, mis. "06:30 - 12:00". */
    public function jadwalMasuk(): string
    {
        return $this->config['masuk']['mulai'].' - '.$this->config['masuk']['tutup'];
    }

    public function jadwalPulang(): string
    {
        return $this->config['pulang']['mulai'].' - '.$this->config['pulang']['tutup'];
    }

    private function lokal(CarbonInterface $waktu): CarbonInterface
    {
        return $waktu->copy()->setTimezone($this->config['timezone']);
    }

    private function tolak(string $pesan): array
    {
        return ['boleh' => false, 'status' => null, 'pesan' => $pesan];
    }
}
