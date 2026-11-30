<?php

namespace App\Services\WhatsApp;

use App\Models\TemplateNotifikasiWa;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Format (template) pesan WA notifikasi kehadiran.
 *
 * Ada 4 format: absensi & izin, masing-masing untuk orang tua dan guru pembimbing sekolah.
 * Admin bisa mengubahnya di halaman Riwayat Notifikasi WA → tab Format Pesan; kalau belum
 * diubah, dipakai format bawaan di bawah. Penanda seperti {nama} diganti saat pesan dibuat.
 * Format WhatsApp: *tebal*, _miring_.
 */
class FormatPesanWa
{
    public const PENANDA_ABSENSI = [
        '{nama}' => 'Nama peserta',
        '{jenis_absensi}' => 'masuk / pulang',
        '{tanggal}' => 'Tanggal absen, mis. 24/11/2026',
        '{waktu}' => 'Jam absen, mis. 08:15:07',
        '{keterangan}' => 'Tepat Waktu / Terlambat 30 menit',
    ];

    public const PENANDA_IZIN = [
        '{nama}' => 'Nama peserta',
        '{jenis_izin}' => 'izin / sakit',
        '{tanggal}' => 'Tanggal izin, mis. 30/11/2026 s.d. 01/12/2026',
        '{keterangan}' => 'Disetujui admin',
    ];

    private const PENUTUP = "Terima kasih.\n\n_SIMAGANG - BPS Kab. Muara Enim_";

    /** kode => [judul, penanda yang boleh dipakai, isi bawaan] */
    public static function daftar(): array
    {
        return [
            'absensi_ortu' => [
                'judul' => 'Absen masuk/pulang — untuk orang tua',
                'penanda' => self::PENANDA_ABSENSI,
                'bawaan' => "Halo Orang Tua/Wali dari *{nama}*,\n\n"
                    ."Putra/i Anda telah melakukan *absensi {jenis_absensi}* pada:\n"
                    ."📅 Tanggal: {tanggal}\n🕛 Waktu: {waktu}\n📝 Keterangan: {keterangan}\n\n"
                    .self::PENUTUP,
            ],
            'absensi_pembimbing' => [
                'judul' => 'Absen masuk/pulang — untuk guru pembimbing sekolah',
                'penanda' => self::PENANDA_ABSENSI,
                'bawaan' => "Halo Bapak/Ibu Guru Pembimbing dari *{nama}*,\n\n"
                    ."Siswa bimbingan Anda telah melakukan *absensi {jenis_absensi}* pada:\n"
                    ."📅 Tanggal: {tanggal}\n🕛 Waktu: {waktu}\n📝 Keterangan: {keterangan}\n\n"
                    .self::PENUTUP,
            ],
            'izin_ortu' => [
                'judul' => 'Izin/sakit disetujui — untuk orang tua',
                'penanda' => self::PENANDA_IZIN,
                'bawaan' => "Halo Orang Tua/Wali dari *{nama}*,\n\n"
                    ."Pengajuan *{jenis_izin}* Putra/i Anda telah disetujui untuk:\n"
                    ."📅 Tanggal: {tanggal}\n📝 Keterangan: {keterangan}\n\n"
                    .self::PENUTUP,
            ],
            'izin_pembimbing' => [
                'judul' => 'Izin/sakit disetujui — untuk guru pembimbing sekolah',
                'penanda' => self::PENANDA_IZIN,
                'bawaan' => "Halo Bapak/Ibu Guru Pembimbing dari *{nama}*,\n\n"
                    ."Pengajuan *{jenis_izin}* siswa bimbingan Anda telah disetujui untuk:\n"
                    ."📅 Tanggal: {tanggal}\n📝 Keterangan: {keterangan}\n\n"
                    .self::PENUTUP,
            ],
        ];
    }

    /** Isi format yang berlaku: versi admin kalau ada, kalau tidak format bawaan. */
    public function isi(string $kode): string
    {
        $bawaan = self::daftar()[$kode]['bawaan'] ?? throw new \InvalidArgumentException("Format WA tidak dikenal: {$kode}");

        try {
            $tersimpan = Schema::hasTable('template_notifikasi_wa')
                ? TemplateNotifikasiWa::where('kode', $kode)->value('isi')
                : null;
        } catch (Throwable) {
            $tersimpan = null; // Kalau database bermasalah, notifikasi tetap terkirim dengan format bawaan.
        }

        return filled($tersimpan) ? $tersimpan : $bawaan;
    }

    /** Buat pesan dari format + data. Penanda yang tidak dikenal dibiarkan apa adanya. */
    public function buat(string $kode, array $data): string
    {
        return self::isiPenanda($this->isi($kode), $data);
    }

    /** @param array<string, string> $data kunci tanpa kurung kurawal, mis. ['nama' => 'Ilham'] */
    public static function isiPenanda(string $format, array $data): string
    {
        $ganti = [];
        foreach ($data as $kunci => $nilai) {
            $ganti['{'.$kunci.'}'] = (string) $nilai;
        }

        return strtr(str_replace("\r\n", "\n", $format), $ganti);
    }
}
