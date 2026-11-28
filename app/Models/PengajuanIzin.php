<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengajuan izin/sakit siswa (disetujui admin).
 */
class PengajuanIzin extends Model
{
    protected $table = 'pengajuan_izin';

    protected $primaryKey = 'id_pengajuan_izin';

    // Status & data proses sengaja tidak fillable: hanya diubah lewat alur persetujuan admin.
    protected $fillable = [
        'nisn',
        'jenis',
        'tanggal_mulai',
        'tanggal_selesai',
        'alasan',
        'lampiran',
    ];

    // Sama dengan default kolom di database, supaya model baru langsung berstatus pending.
    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'diproses_pada' => 'datetime',
        ];
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'nisn', 'nisn');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'diproses_oleh', 'id_admin');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /** URL lampiran lewat route berotorisasi. */
    public function lampiranUrl(): ?string
    {
        return $this->lampiran && $this->getKey()
            ? route('izin.lampiran', $this->getKey())
            : null;
    }
}
