<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LaporanAkhir extends Model
{
    use HasFactory;

    protected $table = 'laporan';
    protected $primaryKey = 'id_laporan';

    protected $fillable = [
        'nisn',
        'file',
        'status',
        'catatan',
        'estimasi_selesai',
        'estimasi_catatan',
        'diperiksa_oleh',
        'diperiksa_pada',
    ];

    protected $casts = [
        'estimasi_selesai' => 'date',
        'diperiksa_pada' => 'datetime',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'nisn', 'nisn');
    }

    public function pemeriksa()
    {
        return $this->belongsTo(Pembimbing::class, 'diperiksa_oleh', 'id_pembimbing');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
}
