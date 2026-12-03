<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanSiswa extends Model
{
    protected $table = 'pengajuan_siswas';
    protected $primaryKey = 'id_pengajuan';

    protected $fillable = [
        'nisn',
        'tanggal',
        'jam_masuk',
        'jam_pulang',
        'jenis',
        'deskripsi',
        'alasan_terlambat',
        'bukti',
        'status',
    ];

    protected $casts = ['diproses_pada' => 'datetime'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'nisn', 'nisn');
    }

    /** Admin yang menyetujui/menolak (kosong kalau diproses pembimbing atau belum diproses). */
    public function admin()
    {
        return $this->belongsTo(Admin::class, 'diproses_oleh', 'id_admin');
    }

    /** Pembimbing lapangan yang menyetujui/menolak (kosong kalau diproses admin atau belum diproses). */
    public function pembimbingPemroses()
    {
        return $this->belongsTo(Pembimbing::class, 'diproses_pembimbing', 'id_pembimbing');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
