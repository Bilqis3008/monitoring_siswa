<?php

namespace App\Services;

use App\Jobs\KirimNotifikasiWa;
use App\Models\Absensi;
use App\Models\NotifikasiWa;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menyusun pesan WA kehadiran dan mengantrekannya ke orang tua & guru pembimbing sekolah.
 * Kedua nomor tujuan menempel di akun peserta (siswa.no_hp_ortu, siswa.no_hp_pembimbing).
 * Setiap pesan dicatat di tabel notifikasi_wa lalu dikirim oleh job KirimNotifikasiWa
 * sesuai WA_MODE. Kegagalan notifikasi TIDAK boleh menggagalkan absen/izin.
 */
class NotifikasiAbsensi
{
    public function absenMasuk(Siswa $siswa, Absensi $absensi): void
    {
        $jam = substr((string) $absensi->jam_masuk, 0, 5);
        $status = ucfirst($absensi->status);

        $this->kirimKeOrtuDanPembimbing($siswa, 'absen_masuk', $this->pesan(
            "{$siswa->nama} telah *absen MASUK* pada ".$this->tanggal($absensi->tanggal)." pukul {$jam} WIB.\nStatus: {$status}."
        ));
    }

    public function absenPulang(Siswa $siswa, Absensi $absensi): void
    {
        $jam = substr((string) $absensi->jam_pulang, 0, 5);

        $this->kirimKeOrtuDanPembimbing($siswa, 'absen_pulang', $this->pesan(
            "{$siswa->nama} telah *absen PULANG* pada ".$this->tanggal($absensi->tanggal)." pukul {$jam} WIB."
        ));
    }

    public function izinDisetujui(Siswa $siswa, PengajuanIzin $izin): void
    {
        $rentang = $this->tanggal($izin->tanggal_mulai);
        if (! $izin->tanggal_mulai->equalTo($izin->tanggal_selesai)) {
            $rentang .= ' s.d. '.$this->tanggal($izin->tanggal_selesai);
        }

        // Alasan izin (bisa berisi info kesehatan) sengaja tidak dikirim lewat WA.
        $this->kirimKeOrtuDanPembimbing($siswa, 'izin_disetujui', $this->pesan(
            "{$siswa->nama} tercatat *".strtoupper($izin->jenis)."* pada {$rentang}.\nPengajuan telah disetujui admin."
        ));
    }

    private function kirimKeOrtuDanPembimbing(Siswa $siswa, string $jenis, string $pesan): void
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
                    'pesan' => $pesan,
                ]);

                // afterCommit: kalau dipanggil di dalam transaksi, job baru jalan setelah data tersimpan.
                KirimNotifikasiWa::dispatch($notif->getKey())->afterCommit();
            }
        } catch (Throwable $e) {
            Log::error("[WA] Gagal mengantrekan notifikasi {$jenis} untuk siswa {$siswa->nisn}: ".$e->getMessage());
        }
    }

    private function pesan(string $isi): string
    {
        return "*SiMagang – Info Kehadiran*\n\n{$isi}\n\n_Pesan otomatis, mohon tidak dibalas._";
    }

    private function tanggal($tanggal): string
    {
        // Paksa bahasa Indonesia untuk pesan WA, apa pun APP_LOCALE-nya.
        return Carbon::parse($tanggal)->locale('id')->translatedFormat('l, d F Y');
    }
}
