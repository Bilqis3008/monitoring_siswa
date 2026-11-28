<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catatan perubahan absensi oleh admin (audit trail).
 */
class PerubahanAbsensi extends Model
{
    protected $table = 'perubahan_absensi';

    protected $primaryKey = 'id_perubahan';

    protected $fillable = [
        'id_absensi',
        'nisn',
        'tanggal',
        'id_admin',
        'alasan',
        'data_lama',
        'data_baru',
    ];

    /** Kolom absensi yang boleh diubah admin dan dicatat perubahannya. */
    public const KOLOM = ['status', 'jam_masuk', 'jam_pulang', 'keterangan'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'data_lama' => 'array',
            'data_baru' => 'array',
        ];
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    /**
     * Ambil hanya kolom yang berubah antara data lama dan baru.
     * Data lama null (belum ada absensi) berarti semua kolom baru dianggap berubah.
     *
     * @return array<string, array{lama: mixed, baru: mixed}>
     */
    public static function bedakan(?array $lama, array $baru): array
    {
        $hasil = [];

        foreach (self::KOLOM as $kolom) {
            $nilaiLama = $lama[$kolom] ?? null;
            $nilaiBaru = $baru[$kolom] ?? null;

            if ((string) $nilaiLama !== (string) $nilaiBaru) {
                $hasil[$kolom] = ['lama' => $nilaiLama, 'baru' => $nilaiBaru];
            }
        }

        return $hasil;
    }
}
