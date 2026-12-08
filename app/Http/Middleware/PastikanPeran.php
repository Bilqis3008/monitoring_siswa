<?php

namespace App\Http\Middleware;

use App\Contracts\HasRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman di bawah awalan /siswa, /pembimbing, /admin, dan /pimpinan hanya boleh
 * dibuka oleh peran yang sama dengan awalannya. Dipasang di grup "web", jadi route
 * baru di bawah awalan itu otomatis ikut terlindungi.
 *
 * Tamu diteruskan saja: middleware "auth" yang mengarahkan mereka ke halaman login.
 * Kepemilikan data (mis. siswa bimbingan siapa) tetap dicek di controller.
 */
class PastikanPeran
{
    private const AWALAN = ['siswa', 'pembimbing', 'admin', 'pimpinan'];

    /** Unduhan laporan di bawah /admin yang juga dipakai pimpinan. */
    private const LAPORAN_UNTUK_PIMPINAN = [
        'admin.rekap.jurnal',
        'admin.rekap.absensi',
        'admin.rekap.kelompok',
        'admin.rekap.nilaiPembimbing',
        'admin.rekap.laporanAkhir',
        'admin.rekap.sertifikat',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $awalan = $request->segment(1);

        if ($user === null || ! in_array($awalan, self::AWALAN, true)) {
            return $next($request);
        }

        $peran = $user instanceof HasRole ? $user->getRole() : null;
        $boleh = $peran === $awalan
            || ($peran === 'pimpinan' && $request->routeIs(...self::LAPORAN_UNTUK_PIMPINAN));

        abort_unless($boleh, 403);

        return $next($request);
    }
}
