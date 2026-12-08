<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Template sertifikat (gambar tanpa nama) + pengaturan tulisan yang ditempel di atasnya.
 */
class TemplateSertifikat extends Model
{
    protected $table = 'template_sertifikat';

    protected $primaryKey = 'id_template';

    protected $fillable = ['file_path', 'nama_asli', 'lebar_px', 'tinggi_px', 'kolom', 'diubah_oleh'];

    protected $casts = ['kolom' => 'array'];

    /** Penanda yang bisa dipakai di teks: {nama} diganti nama peserta, dst. */
    public const PENANDA = [
        '{nama}' => 'Nama peserta',
        '{nisn}' => 'NISN',
        '{sekolah}' => 'Asal sekolah',
        '{predikat}' => 'Predikat nilai dari pembimbing, mis. A — Sangat Baik',
        '{nilai_rata}' => 'Nilai rata-rata dari penilaian pembimbing, mis. 85,50',
        '{pembimbing}' => 'Nama pembimbing lapangan',
        '{tgl_mulai}' => 'Tanggal mulai magang',
        '{tgl_selesai}' => 'Tanggal selesai magang',
    ];

    public const FONT = [
        'times' => 'Times New Roman',
        'arial' => 'Arial',
        'courier' => 'Courier New',
    ];

    /** Template yang sedang dipakai, atau null kalau admin belum mengunggah (atau tabel belum ada). */
    public static function aktif(): ?self
    {
        try {
            return Schema::hasTable('template_sertifikat') ? static::query()->latest('id_template')->first() : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Tiga baris tulisan (nama, predikat, periode magang), semuanya aktif bawaan dan bisa dimatikan admin.
     * Posisi bawaannya pas dengan template contoh di public/assets/img/sertifikat. Warna tulisan selalu hitam.
     * Posisi dalam persen halaman: x = titik tengah, y = tepi atas, lebar = lebar kotak teks.
     */
    public static function kolomBawaan(): array
    {
        $dasar = ['aktif' => false, 'x' => 50, 'y' => 50, 'lebar' => 80, 'ukuran' => 24, 
            'tebal' => false, 'miring' => false, 'kapital' => false, 'font' => 'times'];

        return [
            'nama' => array_merge($dasar, ['aktif' => true, 'label' => 'Nama peserta', 'teks' => '{nama}',
                'y' => 45, 'ukuran' => 36, 'tebal' => true, 'kapital' => true]),
            'baris2' => array_merge($dasar, ['aktif' => true, 'label' => 'Teks tambahan 1', 'teks' => 'Dengan Predikat: {predikat}',
                'y' => 58, 'lebar' => 60, 'ukuran' => 20]),
            'baris3' => array_merge($dasar, ['aktif' => true, 'label' => 'Teks tambahan 2', 'teks' => 'Pada tanggal {tgl_mulai} – {tgl_selesai}',
                'y' => 71, 'lebar' => 70, 'ukuran' => 18, 'miring' => true]),
        ];
    }

    /** Kolom tersimpan digabung dengan bawaan, supaya kunci yang hilang tidak membuat error. */
    public function kolomLengkap(): array
    {
        $hasil = [];
        foreach (self::kolomBawaan() as $kunci => $bawaan) {
            $hasil[$kunci] = array_merge($bawaan, (array) ($this->kolom[$kunci] ?? []));
        }

        return $hasil;
    }

    public function isPotret(): bool
    {
        return $this->tinggi_px > $this->lebar_px;
    }

    /** Ukuran halaman A4 dalam poin (1 pt = 1/72 inci): [lebar, tinggi]. */
    public function ukuranHalamanPt(): array
    {
        return $this->isPotret() ? [595.28, 841.89] : [841.89, 595.28];
    }
}
