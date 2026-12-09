<?php

namespace App\Services;

use App\Models\AttendanceSetting;
use App\Models\Holiday;
use App\Models\PengaturanAbsensi;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Schema;

/**
 * Logika aturan jam & hari absensi.
 *
 * Kelas ini mendukung pengecekan hari kerja (termasuk pengaturan weekend_off
 * dan tanggal merah/libur nasional) serta tetap dapat di-unit-test tanpa DB
 * dengan mengoper $holidays dan $weekendOff langsung ke konstruktor.
 *
 * Setiap cek mengembalikan array:
 *   ['boleh' => bool, 'status' => 'hadir'|'terlambat'|null, 'pesan' => string]
 */
class AturanAbsensi
{
    /**
     * @param array<string, mixed> $config
     * @param array<string, array{title: string, description: ?string}>|array<string, string> $holidays
     */
    public function __construct(
        private array $config,
        private array $holidays = [],
        private ?bool $weekendOff = null
    ) {
    }

    private const NAMA_HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    /** Buat instance dari config/absensi.php, ditimpa pengaturan admin, beserta daftar libur & pengaturan weekend_off. */
    public static function dariConfig(): self
    {
        $config = PengaturanAbsensi::gabungDenganConfig(config('absensi'));
        $holidays = [];
        $weekendOff = null;

        try {
            if (function_exists('app') && app()->bound('db') && Schema::hasTable('holidays')) {
                $tz = $config['timezone'] ?? 'Asia/Jakarta';
                (new NationalHolidayService())->ensureYearSynced((int) now($tz)->year);

                foreach (Holiday::all(['date', 'title', 'description']) as $h) {
                    $holidays[$h->date->toDateString()] = [
                        'title' => $h->title,
                        'description' => $h->description,
                    ];
                }
            }
            if (function_exists('app') && app()->bound('db') && Schema::hasTable('attendance_settings')) {
                $setting = AttendanceSetting::where('key', 'weekend_off')->first();
                if ($setting) {
                    $weekendOff = ($setting->value === '1' || $setting->value === 'true');
                }
            }
        } catch (\Throwable $e) {
            // Fallback aman untuk environment tanpa koneksi DB (mis. unit test).
        }

        return new self($config, $holidays, $weekendOff);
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

    public function isWeekendOff(): bool
    {
        if ($this->weekendOff !== null) {
            return $this->weekendOff;
        }

        return ! in_array(6, $this->config['hari_kerja'], true)
            && ! in_array(7, $this->config['hari_kerja'], true);
    }

    public function isAkhirPekan(CarbonInterface $waktu): bool
    {
        $iso = $this->lokal($waktu)->dayOfWeekIso;

        return $iso === 6 || $iso === 7;
    }

    /**
     * Ambil info hari libur pada tanggal tertentu (libur nasional atau akhir pekan jika weekend_off aktif).
     *
     * @return array{jenis: 'nasional'|'akhir_pekan', title: string, description: ?string}|null
     */
    public function infoLibur(CarbonInterface $waktu): ?array
    {
        $tgl = $this->lokal($waktu)->toDateString();

        if (isset($this->holidays[$tgl])) {
            $item = $this->holidays[$tgl];

            return [
                'jenis' => 'nasional',
                'title' => is_array($item) ? $item['title'] : (string) $item,
                'description' => is_array($item) ? ($item['description'] ?? null) : null,
            ];
        }

        if ($this->isWeekendOff() && $this->isAkhirPekan($waktu)) {
            return [
                'jenis' => 'akhir_pekan',
                'title' => 'Akhir Pekan (Sabtu - Minggu)',
                'description' => 'Hari libur akhir pekan.',
            ];
        }

        return null;
    }

    public function isHariKerja(CarbonInterface $waktu): bool
    {
        if ($this->infoLibur($waktu) !== null) {
            return false;
        }

        $iso = $this->lokal($waktu)->dayOfWeekIso;
        if ($this->weekendOff === false && ($iso === 6 || $iso === 7)) {
            return true;
        }

        return in_array($iso, $this->config['hari_kerja'], true);
    }

    public function cekMasuk(CarbonInterface $waktu): array
    {
        if ($libur = $this->infoLibur($waktu)) {
            $pesan = $libur['jenis'] === 'nasional'
                ? "Hari ini libur ({$libur['title']}). Absensi dinonaktifkan."
                : 'Hari ini bukan hari kerja (akhir pekan libur). Absensi hanya '.$this->namaHariKerja().'.';

            return $this->tolak($pesan);
        }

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
        if ($libur = $this->infoLibur($waktu)) {
            $pesan = $libur['jenis'] === 'nasional'
                ? "Hari ini libur ({$libur['title']}). Absensi dinonaktifkan."
                : 'Hari ini bukan hari kerja (akhir pekan libur). Absensi hanya '.$this->namaHariKerja().'.';

            return $this->tolak($pesan);
        }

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
            if ($this->isHariKerja($tanggal)) {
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

    /**
     * Cek tanggal pengajuan Absensi Manual: sudah terjadi, di dalam masa magang, dan hari kerja.
     * Bentrok dengan pengajuan lain dicek di controller.
     */
    public function cekTanggalSusulan(
        CarbonInterface $tanggal,
        CarbonInterface $hariIni,
        ?CarbonInterface $mulaiMagang = null,
        ?CarbonInterface $selesaiMagang = null
    ): array {
        $tgl = $tanggal->toDateString();

        if ($tgl > $hariIni->toDateString()) {
            return $this->tolak('Tanggal yang belum terjadi tidak bisa diajukan.');
        }

        if ($mulaiMagang && $tgl < $mulaiMagang->toDateString()) {
            return $this->tolak('Tanggal itu sebelum masa magang Anda dimulai.');
        }

        if ($selesaiMagang && $tgl > $selesaiMagang->toDateString()) {
            return $this->tolak('Tanggal itu sesudah masa magang Anda berakhir.');
        }

        if (! $this->isHariKerja($tanggal)) {
            $libur = $this->infoLibur($tanggal);

            return $this->tolak('Tanggal itu bukan hari kerja'.($libur ? " ({$libur['title']})" : '').'.');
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
