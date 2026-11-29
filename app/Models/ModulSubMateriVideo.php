<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModulSubMateriVideo extends Model
{
    use HasFactory;

    protected $table = 'modul_sub_materi_video';
    protected $primaryKey = 'id_video';

    protected $fillable = [
        'id_sub_materi',
        'judul_video',
        'tipe_video',
        'video_url',
        'urutan',
    ];

    public function subMateri()
    {
        return $this->belongsTo(ModulSubMateri::class, 'id_sub_materi', 'id_sub_materi');
    }
}
