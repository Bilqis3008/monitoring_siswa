<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModulKuisRiwayat extends Model
{
    use HasFactory;

    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_EXPIRED = 'expired';

    protected $table = 'modul_kuis_riwayat';
    protected $primaryKey = 'id_riwayat';

    protected $fillable = [
        'id_modul_siswa',
        'id_sub_materi',
        'id_modul',
        'nisn',
        'percobaan_ke',
        'status',
        'jumlah_benar',
        'total_soal',
        'nilai',
        'jawaban',
        'dimulai_pada',
        'selesai_pada',
    ];

    protected $casts = [
        'percobaan_ke' => 'integer',
        'jumlah_benar' => 'integer',
        'total_soal' => 'integer',
        'nilai' => 'float',
        'jawaban' => 'array',
        'dimulai_pada' => 'datetime',
        'selesai_pada' => 'datetime',
    ];

    public function modulSiswa()
    {
        return $this->belongsTo(ModulSiswa::class, 'id_modul_siswa', 'id_modul_siswa');
    }

    public function subMateri()
    {
        return $this->belongsTo(ModulSubMateri::class, 'id_sub_materi', 'id_sub_materi');
    }
}
