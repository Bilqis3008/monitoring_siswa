<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Gambar latar sertifikat yang diunggah admin (logo, bingkai, hiasan; tanpa tulisan isi).
 * Kolom "kolom" sisa pengaturan posisi lama, sekarang selalu diisi array kosong.
 */
class TemplateSertifikat extends Model
{
    protected $table = 'template_sertifikat';

    protected $primaryKey = 'id_template';

    protected $fillable = ['file_path', 'nama_asli', 'lebar_px', 'tinggi_px', 'kolom', 'diubah_oleh'];

    protected $casts = ['kolom' => 'array'];

    /** Penanda yang bisa dipakai di teks Data Master: {nama} diganti nama peserta, dst. */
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

    /** Template yang sedang dipakai, atau null kalau admin belum mengunggah (atau tabel belum ada). */
    public static function aktif(): ?self
    {
        try {
            return Schema::hasTable('template_sertifikat') ? static::query()->latest('id_template')->first() : null;
        } catch (Throwable) {
            return null;
        }
    }
}
