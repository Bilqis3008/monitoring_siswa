<?php

namespace App\Policies;

use App\Models\PengajuanIzin;
use App\Policies\Concerns\AksesDataSiswa;

class PengajuanIzinPolicy
{
    use AksesDataSiswa;

    /** Lampiran surat/foto: siswa pemilik, pembimbing/guru siswa itu, dan admin. */
    public function lihatLampiran($user, PengajuanIzin $izin): bool
    {
        return $this->bolehLihatDataSiswa($user, $izin->nisn, $izin->siswa);
    }

    /** Menyetujui/menolak: hanya admin, dan hanya selama masih pending. */
    public function proses($user, PengajuanIzin $izin): bool
    {
        return $this->isAdmin($user) && $izin->isPending();
    }
}
