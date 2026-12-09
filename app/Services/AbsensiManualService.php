<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Logbook;
use App\Models\PengajuanSiswa;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Memproses pengajuan Absensi Manual (menyetujui / menolak). Dipakai admin dan pembimbing lapangan
 * supaya aturannya sama: pengajuan dikunci saat diproses, tidak bisa diproses dua kali, penolakan
 * wajib beralasan, dan izin/sakit yang sudah tercatat tidak ditimpa diam-diam.
 *
 * $pemroses: ['diproses_oleh' => id_admin] atau ['diproses_pembimbing' => id_pembimbing].
 * Hasil: ['success'|'error', pesan].
 */
class AbsensiManualService
{
    public function setujui(int $idPengajuan, array $pemroses, ?string $catatan = null): array
    {
        return DB::transaction(function () use ($idPengajuan, $pemroses, $catatan) {
            // Kunci baris supaya dua orang tidak memproses pengajuan yang sama bersamaan.
            $p = PengajuanSiswa::whereKey($idPengajuan)->lockForUpdate()->firstOrFail();
            if (! $p->isPending()) {
                return ['error', 'Pengajuan ini sudah diproses.'];
            }

            // Menahan pengajuan lama bertanggal masa depan yang terlanjur masuk sebelum ada pengecekan.
            if (Carbon::parse($p->tanggal)->toDateString() > Carbon::now(config('absensi.timezone'))->toDateString()) {
                return ['error', 'Tanggal pengajuan ini belum terjadi. Silakan tolak pengajuan ini.'];
            }

            $galat = $p->jenis === 'absensi' ? $this->catatAbsensi($p, $pemroses) : $this->catatLogbook($p, $pemroses);
            if ($galat !== null) {
                return ['error', $galat];
            }

            $this->tandai($p, 'valid', $pemroses, $catatan);

            return ['success', 'Pengajuan disetujui dan data sudah tercatat.'];
        });
    }

    public function tolak(int $idPengajuan, array $pemroses, string $catatan): array
    {
        if (trim($catatan) === '') {
            return ['error', 'Alasan penolakan wajib diisi.'];
        }

        return DB::transaction(function () use ($idPengajuan, $pemroses, $catatan) {
            $p = PengajuanSiswa::whereKey($idPengajuan)->lockForUpdate()->firstOrFail();
            if (! $p->isPending()) {
                return ['error', 'Pengajuan ini sudah diproses.'];
            }

            $this->tandai($p, 'ditolak', $pemroses, $catatan);

            return ['success', 'Pengajuan ditolak.'];
        });
    }

    private function tandai(PengajuanSiswa $p, string $status, array $pemroses, ?string $catatan): void
    {
        $p->forceFill([
            'status' => $status,
            'catatan_penyetuju' => $catatan,
            'diproses_oleh' => $pemroses['diproses_oleh'] ?? null,
            'diproses_pembimbing' => $pemroses['diproses_pembimbing'] ?? null,
            'diproses_pada' => now(),
        ])->save();
    }

    /** Catat/perbarui absensi dari pengajuan. Mengembalikan pesan galat, atau null kalau berhasil. */
    private function catatAbsensi(PengajuanSiswa $p, array $pemroses): ?string
    {
        $ada = Absensi::where('nisn', $p->nisn)->where('tanggal', $p->tanggal)->first();

        // Izin/sakit yang sudah disetujui tidak boleh tertimpa diam-diam; koreksi lewat halaman Koreksi Absensi.
        if ($ada && in_array($ada->status, ['izin', 'sakit'], true)) {
            return 'Tanggal ini sudah tercatat '.ucfirst($ada->status).'. Tolak pengajuan ini, atau minta admin mengubahnya lewat Koreksi Absensi.';
        }

        $jamMasuk = $p->jam_masuk ?: $ada?->jam_masuk;
        $status = $jamMasuk ? AturanAbsensi::dariConfig()->statusMasuk((string) $jamMasuk) : 'hadir';
        $siapa = isset($pemroses['diproses_pembimbing']) ? 'pembimbing' : 'admin';

        $nilai = [
            'jam_masuk' => $p->jam_masuk ?: $ada?->jam_masuk,
            'jam_pulang' => $p->jam_pulang ?: $ada?->jam_pulang,
            'status' => $status,
            'verifikasi' => 'verified',
            'keterangan' => Str::limit("Absensi manual disetujui {$siapa}: ".$p->alasan_terlambat, 250),
        ];

        if ($ada) {
            $ada->update($nilai);
        } else {
            Absensi::create(['nisn' => $p->nisn, 'tanggal' => $p->tanggal] + $nilai);
        }

        return null;
    }

    private function catatLogbook(PengajuanSiswa $p, array $pemroses): ?string
    {
        $siapa = isset($pemroses['diproses_pembimbing']) ? 'pembimbing' : 'admin';
        $nilai = ['kegiatan' => $p->deskripsi, 'status' => 'verified', 'catatan_pembimbing' => "Disetujui {$siapa} (absensi manual)"];

        $ada = Logbook::where('nisn', $p->nisn)->where('tanggal', $p->tanggal)->first();
        if ($ada) {
            $ada->update($nilai);
        } else {
            Logbook::create(['nisn' => $p->nisn, 'tanggal' => $p->tanggal] + $nilai);
        }

        return null;
    }
}
