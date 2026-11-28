<?php

namespace App\Policies;

use App\Models\Absensi;
use App\Policies\Concerns\AksesDataSiswa;

/**
 * Aturan akses data absensi.
 *
 * Laravel otomatis memakai policy ini untuk model Absensi karena namanya
 * mengikuti pola App\Models\Absensi -> App\Policies\AbsensiPolicy.
 */
class AbsensiPolicy
{
    use AksesDataSiswa;

    /** Foto absensi: siswa pemilik, pembimbing/guru siswa itu, dan admin. */
    public function lihatFoto($user, Absensi $absensi): bool
    {
        return $this->bolehLihatDataSiswa($user, $absensi->nisn, $absensi->siswa);
    }
}
