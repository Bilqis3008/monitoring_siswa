<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    use HasFactory;

    protected $table = 'absensi';
    protected $primaryKey = 'id_absensi';

    protected $fillable = [
        'nisn',
        'tanggal',
        'jam_masuk',
        'jam_pulang',
        'foto_masuk',
        'foto_pulang',
        'latitude',
        'longitude',
        'jarak_meter',
        'latitude_pulang',
        'longitude_pulang',
        'jarak_meter_pulang',
        'status',
        'verifikasi',
        'keterangan',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'nisn', 'nisn');
    }

    /**
     * URL foto absensi lewat route berotorisasi (bukan /storage publik).
     *
     * @param  string  $jenis  'masuk' atau 'pulang'
     */
    public function fotoUrl(string $jenis): ?string
    {
        $path = $jenis === 'masuk' ? $this->foto_masuk : $this->foto_pulang;

        if (! $path || ! $this->getKey()) {
            return null;
        }

        return route('absensi.foto', ['absensi' => $this->getKey(), 'jenis' => $jenis]);
    }
}
