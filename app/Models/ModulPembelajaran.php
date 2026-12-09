<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ModulPembelajaran extends Model
{
    use HasFactory;

    protected $table = 'modul_pembelajaran';
    protected $primaryKey = 'id_modul';

    protected $fillable = [
        'id_pembimbing',
        'judul',
        'deskripsi',
        'warna_folder',
        'gambar_banner',
        'file_pdf',
        'tipe_video',
        'video_url',
        'durasi_kuis',
        'jam_pelajaran',
        'tgl_mulai',
        'tgl_selesai',
    ];

    public function getJpFormattedAttribute(): ?string
    {
        if ($this->jam_pelajaran === null || (float) $this->jam_pelajaran <= 0) {
            return null;
        }
        return rtrim(rtrim(number_format((float) $this->jam_pelajaran, 1, '.', ''), '0'), '.');
    }

    public function getBannerUrlAttribute(): ?string
    {
        if (! $this->gambar_banner || ! Storage::disk('public')->exists($this->gambar_banner)) {
            return null;
        }

        $version = '';
        try {
            $version = '?v=' . Storage::disk('public')->lastModified($this->gambar_banner);
        } catch (\Throwable $e) {
            // Abaikan jika timestamp gagal dibaca; URL tetap valid
        }

        return route('modul.banner', $this->id_modul) . $version;
    }

    public function pembimbing()
    {
        return $this->belongsTo(Pembimbing::class, 'id_pembimbing', 'id_pembimbing');
    }

    public function subMateris()
    {
        return $this->hasMany(ModulSubMateri::class, 'id_modul', 'id_modul')->orderBy('urutan', 'asc');
    }

    // Direct / legacy relation to soals
    public function soals()
    {
        return $this->hasMany(ModulSoal::class, 'id_modul', 'id_modul');
    }

    public function modulSiswas()
    {
        return $this->hasMany(ModulSiswa::class, 'id_modul', 'id_modul');
    }

    // Helper to get total files count across all sub-materis
    public function getTotalFilesAttribute()
    {
        return $this->subMateris->sum(function ($sm) {
            return $sm->files->count();
        });
    }

    // Helper to get total videos count across all sub-materis
    public function getTotalVideosAttribute()
    {
        return $this->subMateris->sum(function ($sm) {
            return $sm->videos->count();
        });
    }

    // Helper to get total quiz questions across all sub-materis
    public function getTotalSoalsAttribute()
    {
        $rootCount = $this->relationLoaded('soals')
            ? $this->soals->whereNull('id_sub_materi')->count()
            : $this->soals()->whereNull('id_sub_materi')->count();

        return $this->subMateris->sum(function ($sm) {
            return $sm->soals->count();
        }) + $rootCount;
    }
}
