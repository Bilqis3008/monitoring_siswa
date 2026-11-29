<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModulSubMateriFile extends Model
{
    use HasFactory;

    protected $table = 'modul_sub_materi_file';
    protected $primaryKey = 'id_file';

    protected $fillable = [
        'id_sub_materi',
        'judul_file',
        'file_pdf',
        'urutan',
    ];

    public function subMateri()
    {
        return $this->belongsTo(ModulSubMateri::class, 'id_sub_materi', 'id_sub_materi');
    }
}
