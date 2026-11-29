<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModulSubMateri extends Model
{
    use HasFactory;

    protected $table = 'modul_sub_materi';
    protected $primaryKey = 'id_sub_materi';

    protected $fillable = [
        'id_modul',
        'judul',
        'deskripsi',
        'urutan',
        'ada_kuis',
        'durasi_kuis',
    ];

    protected $casts = [
        'ada_kuis' => 'boolean',
        'urutan' => 'integer',
        'durasi_kuis' => 'integer',
    ];

    public function modul()
    {
        return $this->belongsTo(ModulPembelajaran::class, 'id_modul', 'id_modul');
    }

    public function files()
    {
        return $this->hasMany(ModulSubMateriFile::class, 'id_sub_materi', 'id_sub_materi')->orderBy('urutan', 'asc');
    }

    public function videos()
    {
        return $this->hasMany(ModulSubMateriVideo::class, 'id_sub_materi', 'id_sub_materi')->orderBy('urutan', 'asc');
    }

    public function soals()
    {
        return $this->hasMany(ModulSoal::class, 'id_sub_materi', 'id_sub_materi');
    }
}
