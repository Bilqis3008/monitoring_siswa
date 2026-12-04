<?php

namespace App\Services;

use App\Models\PengaturanAbsensi;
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

    private const NAMA_HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    /** Buat instance dari config/absensi.php, ditimpa pengaturan yang disimpan admin (kalau ada). */
    public static function dariConfig(): self
    {
        return new self(PengaturanAbsensi::gabungDenganConfig(config('absensi')));
    }

    /** Batas pengajuan izin yang berlaku (mundur/maju/durasi hari, ukuran lampiran). */
    public function izin(): array
    {
        return $this->config['izin'];
    }

    /** Hari kerja dalam kata, mis. "Senin sampai Jumat" atau "Senin, Rabu, Jumat". */
    public function namaHariKerja(): string
    {
        $hari = $this->config['hari_kerja'];
        sort($hari);
        if ($hari === []) {
            return 'tidak ada';
        }

        $berurutan = $hari === range($hari[0], $hari[count($hari) - 1]);
        if ($berurutan && count($hari) >= 3) {
            return self::NAMA_HARI[$hari[0]].' sampai '.self::NAMA_HARI[$hari[count($hari) - 1]];
        }

        return implode(', ', array_map(fn ($h) => self::NAMA_HARI[$h], $hari));
    }

    public function isHariKerja(CarbonInterface $waktu): bool
    {
        return in_array($this->lokal($waktu)->dayOfWeekIso, $this->config['hari_kerja'], true);
    }

    public function cekMasuk(CarbonInterface $waktu): array
    {
        if (! $this->isHariKerja($waktu)) {
            return $this->tolak('Hari ini bukan hari kerja. Absensi hanya '.$this->namaHariKerja().'.');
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
            return $this->tolak('Hari ini bukan hari kerja. Absensi hanya '.$this->namaHariKerja().'.');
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

    /**
     * Berapa menit terlambat dari batas tepat waktu (0 kalau tidak terlambat).
     * Dihitung per menit, sejalan dengan statusMasuk(): 07:46:10 = terlambat 1 menit.
     */
    public function menitTerlambat(string $jam): int
    {
        $keMenit = fn (string $hhmm) => ((int) substr($hhmm, 0, 2)) * 60 + (int) substr($hhmm, 3, 2);

        return max(0, $keMenit($jam) - $keMenit($this->config['masuk']['tepat_waktu']));
    }

    /**
     * Daftar tanggal hari kerja (Y-m-d) dari $mulai sampai $selesai (inklusif).
     *
     * @return string[]
     */
    public function hariKerjaAntara(CarbonInterface $mulai, CarbonInterface $selesai): array
    {
        $hasil = [];
        $tanggal = $mulai->copy()->startOfDay();
        $akhir = $selesai->copy()->startOfDay();

        while ($tanggal->lte($akhir)) {
            if (in_array($tanggal->dayOfWeekIso, $this->config['hari_kerja'], true)) {
                $hasil[] = $tanggal->toDateString();
            }
            $tanggal = $tanggal->addDay();
        }

        return $hasil;
    }

    /**
     * Cek rentang tanggal pengajuan izin terhadap aturan di config absensi.izin.
     * Hanya aturan tanggal; bentrok dengan data absensi/izin lain dicek di controller.
     */
    public function cekRentangIzin(CarbonInterface $mulai, CarbonInterface $selesai, CarbonInterface $hariIni): array
    {
        $izin = $this->config['izin'];
        $mulai = $mulai->copy()->startOfDay();
        $selesai = $selesai->copy()->startOfDay();
        $hariIni = $hariIni->copy()->startOfDay();

        if ($selesai->lt($mulai)) {
            return $this->tolak('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        }

        if ($mulai->lt($hariIni->copy()->subDays($izin['mundur_maks_hari']))) {
            return $this->tolak("Izin untuk tanggal lampau paling lama {$izin['mundur_maks_hari']} hari ke belakang.");
        }

        if ($selesai->gt($hariIni->copy()->addDays($izin['maju_maks_hari']))) {
            return $this->tolak("Izin paling jauh diajukan {$izin['maju_maks_hari']} hari ke depan.");
        }

        if ((int) $mulai->diffInDays($selesai) + 1 > $izin['durasi_maks_hari']) {
            return $this->tolak("Satu pengajuan izin paling lama {$izin['durasi_maks_hari']} hari.");
        }

        if ($this->hariKerjaAntara($mulai, $selesai) === []) {
            return $this->tolak('Rentang tanggal tidak berisi hari kerja.');
        }

        return ['boleh' => true, 'status' => null, 'pesan' => ''];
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
