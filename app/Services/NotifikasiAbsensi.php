<?php

namespace App\Services;

use App\Jobs\KirimNotifikasiWa;
use App\Models\Absensi;
use App\Models\NotifikasiWa;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Services\WhatsApp\FormatPesanWa;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menyusun pesan WA kehadiran dan mengantrekannya ke orang tua & guru pembimbing sekolah.
 * Kedua nomor tujuan menempel di akun peserta (siswa.no_hp_ortu, siswa.no_hp_pembimbing).
 * Isi pesan memakai format di FormatPesanWa (bisa diubah admin).
 * Setiap pesan dicatat di tabel notifikasi_wa lalu dikirim oleh job KirimNotifikasiWa
 * sesuai WA_MODE. Kegagalan notifikasi TIDAK boleh menggagalkan absen/izin.
 */
class NotifikasiAbsensi
{
    public function __construct(private FormatPesanWa $format) {}

    public function absenMasuk(Siswa $siswa, Absensi $absensi): void
    {
        $this->kirimAbsensi($siswa, 'absen_masuk', 'masuk', $absensi->tanggal, (string) $absensi->jam_masuk,
            $this->keteranganMasuk($absensi));
    }

    public function absenPulang(Siswa $siswa, Absensi $absensi): void
    {
        $this->kirimAbsensi($siswa, 'absen_pulang', 'pulang', $absensi->tanggal, (string) $absensi->jam_pulang,
            'Tepat Waktu');
    }

    public function izinDisetujui(Siswa $siswa, PengajuanIzin $izin): void
    {
        $tanggal = $this->tanggal($izin->tanggal_mulai);
        if (! $izin->tanggal_mulai->equalTo($izin->tanggal_selesai)) {
            $tanggal .= ' s.d. '.$this->tanggal($izin->tanggal_selesai);
        }

        // Alasan izin (bisa berisi info kesehatan) sengaja tidak dikirim lewat WA.
        $data = [
            'nama' => $siswa->nama,
            'jenis_izin' => $izin->jenis,
            'tanggal' => $tanggal,
            'keterangan' => 'Disetujui admin',
        ];

        $this->kirimKeOrtuDanPembimbing($siswa, 'izin_disetujui', 'izin', $data);
    }

    private function kirimAbsensi(Siswa $siswa, string $jenis, string $jenisAbsensi, $tanggal, string $jam, string $keterangan): void
    {
        $data = [
            'nama' => $siswa->nama,
            'jenis_absensi' => $jenisAbsensi,
            'tanggal' => $this->tanggal($tanggal),
            'waktu' => strlen($jam) === 5 ? $jam.':00' : substr($jam, 0, 8),
            'keterangan' => $keterangan,
        ];

        $this->kirimKeOrtuDanPembimbing($siswa, $jenis, 'absensi', $data);
    }

    /** "Tepat Waktu" atau "Terlambat N menit". */
    private function keteranganMasuk(Absensi $absensi): string
    {
        if ($absensi->status !== 'terlambat') {
            return 'Tepat Waktu';
        }

        $menit = AturanAbsensi::dariConfig()->menitTerlambat((string) $absensi->jam_masuk);

        return $menit > 0 ? "Terlambat {$menit} menit" : 'Terlambat';
    }

    /** @param string $grupFormat 'absensi' atau 'izin' → format {grup}_ortu / {grup}_pembimbing */
    private function kirimKeOrtuDanPembimbing(Siswa $siswa, string $jenis, string $grupFormat, array $data): void
    {
        try {
            $tujuan = [
                'ortu' => $siswa->no_hp_ortu,
                'pembimbing' => $siswa->no_hp_pembimbing,
            ];

            foreach ($tujuan as $penerima => $nomor) {
                $notif = NotifikasiWa::create([
                    'nisn' => $siswa->nisn,
                    'jenis' => $jenis,
                    'penerima' => $penerima,
                    'nomor' => $nomor,
                    'pesan' => $this->format->buat("{$grupFormat}_{$penerima}", $data),
                ]);

                // afterCommit: kalau dipanggil di dalam transaksi, job baru jalan setelah data tersimpan.
                KirimNotifikasiWa::dispatch($notif->getKey())->afterCommit();
            }
        } catch (Throwable $e) {
            Log::error("[WA] Gagal mengantrekan notifikasi {$jenis} untuk siswa {$siswa->nisn}: ".$e->getMessage());
        }
    }

    private function tanggal($tanggal): string
    {
        return Carbon::parse($tanggal)->format('d/m/Y');
    }
}
