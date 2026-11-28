<?php

namespace App\Policies;

use App\Contracts\HasRole;
use App\Models\Absensi;

/**
 * Aturan akses data absensi.
 *
 * Laravel otomatis memakai policy ini untuk model Absensi karena namanya
 * mengikuti pola App\Models\Absensi -> App\Policies\AbsensiPolicy.
 */
class AbsensiPolicy
{
    /**
     * Siapa yang boleh melihat foto absensi (data pribadi siswa):
     * - siswa: hanya miliknya sendiri
     * - pembimbing (mentor kantor): hanya siswa bimbingannya
     * - guru (pembimbing sekolah): hanya siswanya
     * - admin: semua
     * Role lain (mis. pimpinan) tidak boleh.
     */
    public function lihatFoto($user, Absensi $absensi): bool
    {
        if (! $user instanceof HasRole) {
            return false;
        }

        $siswa = $absensi->siswa;

        return match ($user->getRole()) {
            'admin' => true,
            'siswa' => (string) $user->getKey() === (string) $absensi->nisn,
            'pembimbing' => $siswa !== null
                && $siswa->id_pembimbing !== null
                && (string) $siswa->id_pembimbing === (string) $user->getKey(),
            'guru' => $siswa !== null
                && $siswa->id_guru !== null
                && (string) $siswa->id_guru === (string) $user->getKey(),
            default => false,
        };
    }
}
