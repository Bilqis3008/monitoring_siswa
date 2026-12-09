<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModulSubMateriSiswa extends Model
{
    use HasFactory;

    protected $table = 'modul_sub_materi_siswa';
    protected $primaryKey = 'id_sub_materi_siswa';

    protected $fillable = [
        'id_modul_siswa',
        'id_sub_materi',
        'pdf_selesai',
        'video_selesai',
        'kuis_selesai',
        'nilai_kuis',
        'jumlah_percobaan',
        'kuis_dimulai_pada',
        'kuis_selesai_pada',
    ];

    protected $casts = [
        'pdf_selesai' => 'boolean',
        'video_selesai' => 'boolean',
        'kuis_selesai' => 'boolean',
        'jumlah_percobaan' => 'integer',
        'kuis_dimulai_pada' => 'datetime',
        'kuis_selesai_pada' => 'datetime',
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
