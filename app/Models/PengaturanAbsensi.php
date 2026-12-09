<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Pengaturan jam & hari absensi yang diubah admin. Menimpa nilai bawaan di config/absensi.php.
 */
class PengaturanAbsensi extends Model
{
    protected $table = 'pengaturan_absensi';

    protected $primaryKey = 'id_pengaturan';

    protected $fillable = [
        'hari_kerja', 'masuk_mulai', 'masuk_tepat_waktu', 'masuk_tutup', 'pulang_mulai', 'pulang_tutup',
        'izin_mundur_maks_hari', 'izin_maju_maks_hari', 'izin_durasi_maks_hari', 'diubah_oleh',
    ];

    protected $casts = ['hari_kerja' => 'array'];

    /** Pengaturan yang disimpan admin, atau null (belum pernah diubah / tabel belum ada). */
    public static function aktif(): ?self
    {
        try {
            if (function_exists('app') && ! app()->bound('db')) {
                return null;
            }

            return static::query()->latest('id_pengaturan')->first();
        } catch (Throwable) {
            return null; // database bermasalah / unit test tanpa DB: pakai nilai bawaan
        }
    }

    /** Timpa array config/absensi.php dengan pengaturan admin (kalau ada). */
    public static function gabungDenganConfig(array $config): array
    {
        $p = static::aktif();
        if ($p === null) {
            return $config;
        }

        $config['hari_kerja'] = array_map('intval', (array) $p->hari_kerja);
        $config['masuk'] = ['mulai' => $p->masuk_mulai, 'tepat_waktu' => $p->masuk_tepat_waktu, 'tutup' => $p->masuk_tutup];
        $config['pulang'] = ['mulai' => $p->pulang_mulai, 'tutup' => $p->pulang_tutup];
        $config['izin'] = array_merge($config['izin'] ?? [], [
            'mundur_maks_hari' => (int) $p->izin_mundur_maks_hari,
            'maju_maks_hari' => (int) $p->izin_maju_maks_hari,
            'durasi_maks_hari' => (int) $p->izin_durasi_maks_hari,
        ]);

        return $config;
    }
}
