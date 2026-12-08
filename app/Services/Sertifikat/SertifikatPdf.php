<?php

namespace App\Services\Sertifikat;

use App\Models\KonfigurasiLaporan;
use App\Models\Siswa;
use App\Models\TemplateSertifikat;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Membuat PDF sertifikat. Dipakai semua tempat cetak (peserta, admin, pembimbing, guru, pratinjau).
 *
 * - Latar: gambar yang diunggah admin, atau latar bawaan berlogo kalau belum ada.
 * - Semua tulisan diisi sistem. Teks tetapnya diatur admin di Data Master (konfigurasi sertifikat).
 */
class SertifikatPdf
{
    /**
     * @param  object  $siswa  model Siswa atau objek dengan nama, nisn, sekolah, predikat_nilai, tgl_mulai_magang, tgl_selesai_magang
     */
    public function buat(object $siswa, ?KonfigurasiLaporan $konfigurasi = null)
    {
        $konfigurasi ??= KonfigurasiLaporan::where('tipe_laporan', 'sertifikat')->first();

        return Pdf::loadView('siswa.sertifikat', $this->susunIsi($siswa, $konfigurasi) + [
            'user' => $siswa,
            'latar' => $this->latar(),
        ])->setPaper('a4', 'landscape');
    }

    /** Tulisan yang dicetak: apa yang diisi admin di Data Master, ditambah data peserta. */
    public function susunIsi(object $siswa, ?KonfigurasiLaporan $konfigurasi = null): array
    {
        $data = $this->dataSiswa($siswa, $konfigurasi);
        $teks = fn (string $kolom) => trim(self::isiPenanda((string) ($konfigurasi->{$kolom} ?? ''), $data));

        $kalimat = [];
        foreach (preg_split('/\R/u', (string) ($konfigurasi->template_isi ?? '')) as $baris) {
            // Baris yang semua penandanya kosong dilewati (mis. "Pembimbing: {pembimbing}" untuk
            // peserta tanpa pembimbing), supaya tidak tercetak label tanpa isi.
            if (trim($baris) !== '' && ! self::semuaPenandaKosong($baris, $data)) {
                $kalimat[] = trim(self::isiPenanda($baris, $data));
            }
        }

        $nama = mb_strtoupper($data['nama']);
        $panjang = mb_strlen(implode(' ', $kalimat));
        $selesai = ($siswa->tgl_selesai_magang ?? null) ?: Carbon::today();

        return [
            'judul' => $teks('header_1'),
            'subjudul' => $teks('header_2'),
            'nama' => $nama,
            'ukuranNama' => self::ukuranMuat($nama, 48, 820, true),
            'predikat' => $data['predikat'],
            'kalimat' => $kalimat,
            'ukuranKalimat' => $panjang > 350 ? 15 : ($panjang > 220 ? 17 : 20),
            'jabatan' => $teks('header_3'),
            'namaTtd' => $teks('header_4'),
            'nip' => $teks('header_5'),
            'tglTtd' => Carbon::parse($selesai)->locale('id')->translatedFormat('d F Y'),
        ];
    }

    /** Data untuk mengisi penanda {nama}, {predikat}, dst. */
    public function dataSiswa(object $siswa, ?KonfigurasiLaporan $konfigurasi = null): array
    {
        $tanggal = fn ($t) => $t ? Carbon::parse($t)->locale('id')->translatedFormat('d F Y') : '-';

        return [
            'nama' => (string) ($siswa->nama ?? ''),
            'nisn' => (string) ($siswa->nisn ?? ''),
            'sekolah' => (string) ($siswa->sekolah ?? ''),
            'predikat' => (string) (($siswa->predikat_nilai ?? null) ?: ($konfigurasi->predikat_nilai ?? '')),
            'nilai_rata' => $this->nilaiRata($siswa),
            'pembimbing' => $this->namaPembimbing($siswa),
            'tgl_mulai' => $tanggal($siswa->tgl_mulai_magang ?? null),
            'tgl_selesai' => $tanggal($siswa->tgl_selesai_magang ?? null),
        ];
    }

    /** Nilai rata-rata dari penilaian pembimbing ("85,50"); kosong kalau belum ada penilaian. */
    private function nilaiRata(object $siswa): string
    {
        if ($siswa instanceof Siswa) {
            $rata = $siswa->penilaians()->where('pemberi_nilai', 'Dosen Pembimbing')->avg('rata_rata');
        } else {
            $rata = $siswa->nilai_rata ?? null; // objek contoh (pratinjau)
        }

        return $rata === null || $rata === '' ? '' : number_format((float) $rata, 2, ',', '.');
    }

    private function namaPembimbing(object $siswa): string
    {
        if ($siswa instanceof Siswa) {
            return (string) ($siswa->pembimbing?->nama ?? '');
        }

        return (string) ($siswa->nama_pembimbing ?? '');
    }

    /** Benar kalau teks punya penanda dikenal dan nilai semuanya kosong. */
    public static function semuaPenandaKosong(string $teks, array $data): bool
    {
        preg_match_all('/\{([a-z_]+)\}/', $teks, $cocok);
        $dikenal = array_values(array_filter($cocok[1], fn ($k) => array_key_exists($k, $data)));

        return $dikenal !== [] && array_reduce($dikenal, fn ($semua, $k) => $semua && trim((string) $data[$k]) === '', true);
    }

    /** Ganti {nama}, {nisn}, dst. dengan datanya. Penanda yang tidak dikenal dibiarkan. */
    public static function isiPenanda(string $teks, array $data): string
    {
        $ganti = [];
        foreach ($data as $kunci => $nilai) {
            $ganti['{'.$kunci.'}'] = (string) $nilai;
        }

        return strtr($teks, $ganti);
    }

    /**
     * Kecilkan ukuran huruf kalau teks terlalu panjang untuk satu baris, supaya nama panjang
     * tidak turun ke baris kedua. Paling kecil 60% dari ukuran normal.
     */
    public static function ukuranMuat(string $teks, float $ukuran, float $lebarPt, bool $tebal): float
    {
        $panjang = max(1, mb_strlen($teks));
        $lebarPerHuruf = $tebal ? 0.62 : 0.55; // perkiraan lebar rata-rata huruf, dalam kali ukuran
        $muat = $lebarPt / ($panjang * $lebarPerHuruf);

        return round(max($ukuran * 0.6, min($ukuran, $muat)), 1);
    }

    /** Gambar latar: unggahan admin (sebagai data URI karena disimpan privat), atau latar bawaan. */
    private function latar(): string
    {
        $template = TemplateSertifikat::aktif();

        if ($template === null || ! Storage::disk('local')->exists($template->file_path)) {
            return public_path('images/template-sertifikat-bg.jpg');
        }

        $mime = str_ends_with(strtolower($template->file_path), '.png') ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('local')->get($template->file_path));
    }
}
