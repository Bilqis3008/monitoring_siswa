<?php

namespace App\Models;

use App\Support\NomorHp;
use Illuminate\Database\Eloquent\Model;

/**
 * Catatan notifikasi WhatsApp (status kirim, keterangan Fonnte).
 */
class NotifikasiWa extends Model
{
    protected $table = 'notifikasi_wa';

    protected $primaryKey = 'id_notifikasi';

    protected $fillable = [
        'nisn',
        'jenis',
        'penerima',
        'nomor',
        'pesan',
        'status',
        'mode',
        'percobaan',
        'keterangan',
        'diproses_pada',
    ];

    protected $attributes = [
        'status' => 'antre',
        'percobaan' => 0,
    ];

    protected function casts(): array
    {
        return ['diproses_pada' => 'datetime'];
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'nisn', 'nisn');
    }

    public function nomorSamaran(): string
    {
        return $this->nomor ? NomorHp::samarkan($this->nomor) : '-';
    }

    /** Hanya yang gagal / dilewati yang boleh dikirim ulang. */
    public function bisaKirimUlang(): bool
    {
        return in_array($this->status, ['gagal', 'dilewati'], true);
    }
}
