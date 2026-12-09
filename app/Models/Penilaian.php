<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Penilaian extends Model
{
    use HasFactory;

    protected $table = 'penilaian';
    protected $primaryKey = 'id_penilaian';

    public const PEMBIMBING = 'Dosen Pembimbing'; // nilai kolom pemberi_nilai untuk Pembimbing Lapangan

    public const KATEGORI_AKHIR = 'Penilaian Akhir Magang';

    public const KATEGORI = [self::KATEGORI_AKHIR, 'Evaluasi Bulan 1', 'Evaluasi Bulan 2', 'Evaluasi Bulan 3'];

    /** Predikat sertifikat => rentang nilai yang ditampilkan sebagai petunjuk. */
    public const PREDIKAT = [
        'A — Sangat Baik' => '90 - 100',
        'B — Baik' => '80 - 89',
        'C — Cukup' => '70 - 79',
        'D — Kurang' => '< 70',
    ];

    protected $fillable = [
        'nisn',
        'pemberi_nilai',
        'nilai_teknis',
        'nilai_non_teknis',
        'kedisiplinan',
        'keterampilan',
        'sikap',
        'kerjasama',
        'nilai_instansi',
        'rata_rata',
        'komentar',
        'saran',
        'kategori',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'nisn', 'nisn');
    }

    public function penilaianDetails()
    {
        return $this->hasMany(PenilaianDetail::class, 'id_penilaian', 'id_penilaian');
    }
}
