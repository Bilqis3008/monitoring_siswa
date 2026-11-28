<?php

namespace App\Policies\Concerns;

use App\Contracts\HasRole;
use App\Models\Siswa;

/**
 * Aturan bersama: siapa yang boleh melihat data pribadi seorang siswa
 * (foto absensi, lampiran izin, dll).
 * - siswa: hanya miliknya sendiri
 * - pembimbing (mentor kantor): hanya siswa bimbingannya
 * - guru (pembimbing sekolah): hanya siswanya
 * - admin: semua
 * Role lain (mis. pimpinan) tidak boleh.
 */
trait AksesDataSiswa
{
    protected function bolehLihatDataSiswa($user, ?string $nisn, ?Siswa $siswa): bool
    {
        if (! $user instanceof HasRole) {
            return false;
        }

        return match ($user->getRole()) {
            'admin' => true,
            'siswa' => $nisn !== null && (string) $user->getKey() === (string) $nisn,
            'pembimbing' => $siswa !== null
                && $siswa->id_pembimbing !== null
                && (string) $siswa->id_pembimbing === (string) $user->getKey(),
            'guru' => $siswa !== null
                && $siswa->id_guru !== null
                && (string) $siswa->id_guru === (string) $user->getKey(),
            default => false,
        };
    }

    protected function isAdmin($user): bool
    {
        return $user instanceof HasRole && $user->getRole() === 'admin';
    }
}
