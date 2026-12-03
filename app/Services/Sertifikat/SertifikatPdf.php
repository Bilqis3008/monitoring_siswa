<?php

namespace App\Services\Sertifikat;

use App\Models\KonfigurasiLaporan;
use App\Models\TemplateSertifikat;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Membuat PDF sertifikat. Dipakai semua tempat cetak (peserta, admin, pembimbing, guru, pratinjau).
 *
 * - Ada template yang diunggah admin: gambar template dipasang sebagai latar, lalu tulisan
 *   (nama peserta, dll) ditempel di posisi yang diatur admin.
 * - Belum ada template: dipakai tampilan lama (siswa/sertifikat.blade.php), jadi tidak ada yang rusak.
 */
class SertifikatPdf
{
    /**
     * @param  object  $siswa  model Siswa atau objek dengan nama, nisn, sekolah, predikat_nilai, tgl_mulai_magang, tgl_selesai_magang
     */
    public function buat(object $siswa, ?KonfigurasiLaporan $konfigurasi = null)
    {
        $konfigurasi ??= KonfigurasiLaporan::where('tipe_laporan', 'sertifikat')->first();
        $template = TemplateSertifikat::aktif();

        if ($template === null || ! Storage::disk('local')->exists($template->file_path)) {
            return Pdf::loadView('siswa.sertifikat', ['user' => $siswa, 'konfigurasi' => $konfigurasi])
                ->setPaper('a4', 'landscape');
        }

        return Pdf::loadView('siswa.sertifikat-template', [
            'gambar' => $this->gambarSebagaiDataUri($template),
            'halaman' => $template->ukuranHalamanPt(),
            'baris' => $this->susunBaris($template, $this->dataSiswa($siswa, $konfigurasi)),
        ])->setPaper('a4', $template->isPotret() ? 'portrait' : 'landscape');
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
            'tgl_mulai' => $tanggal($siswa->tgl_mulai_magang ?? null),
            'tgl_selesai' => $tanggal($siswa->tgl_selesai_magang ?? null),
        ];
    }

    /**
     * Ubah pengaturan kolom menjadi baris siap cetak: teks sudah terisi, posisi dalam poin.
     *
     * @return array<int, array{teks:string,left:float,top:float,lebar:float,ukuran:float,warna:string,tebal:bool,miring:bool,font:string}>
     */
    public function susunBaris(TemplateSertifikat $template, array $data): array
    {
        [$lebarHal, $tinggiHal] = $template->ukuranHalamanPt();
        $hasil = [];

        foreach ($template->kolomLengkap() as $k) {
            if (! $k['aktif']) {
                continue;
            }

            $teks = self::isiPenanda((string) $k['teks'], $data);
            if (trim($teks) === '') {
                continue; // mis. {predikat} kosong: baris dilewati, tidak mencetak tulisan setengah jadi
            }
            if ($k['kapital']) {
                $teks = mb_strtoupper($teks);
            }

            $lebar = $lebarHal * max(5, min(100, (float) $k['lebar'])) / 100;
            $hasil[] = [
                'teks' => $teks,
                'left' => $lebarHal * (float) $k['x'] / 100 - $lebar / 2,
                'top' => $tinggiHal * (float) $k['y'] / 100,
                'lebar' => $lebar,
                'ukuran' => self::ukuranMuat($teks, (float) $k['ukuran'], $lebar, (bool) $k['tebal']),
                'warna' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) $k['warna']) ? $k['warna'] : '#000000',
                'tebal' => (bool) $k['tebal'],
                'miring' => (bool) $k['miring'],
                'font' => TemplateSertifikat::FONT[$k['font']] ?? 'Times New Roman',
            ];
        }

        return $hasil;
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
     * tidak turun ke baris kedua. Paling kecil 60% dari ukuran yang diatur admin.
     */
    public static function ukuranMuat(string $teks, float $ukuran, float $lebarPt, bool $tebal): float
    {
        $panjang = max(1, mb_strlen($teks));
        $lebarPerHuruf = $tebal ? 0.62 : 0.55; // perkiraan lebar rata-rata huruf, dalam kali ukuran
        $muat = $lebarPt / ($panjang * $lebarPerHuruf);

        return round(max($ukuran * 0.6, min($ukuran, $muat)), 1);
    }

    private function gambarSebagaiDataUri(TemplateSertifikat $template): string
    {
        $isi = Storage::disk('local')->get($template->file_path);
        $mime = str_ends_with(strtolower($template->file_path), '.png') ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode($isi);
    }
}
