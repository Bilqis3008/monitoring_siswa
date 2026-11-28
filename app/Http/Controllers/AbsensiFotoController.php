<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Menampilkan foto absensi lewat route yang dicek hak aksesnya,
 * bukan lewat URL publik /storage/...
 */
class AbsensiFotoController extends Controller
{
    public function show(Absensi $absensi, string $jenis)
    {
        // Cek AbsensiPolicy::lihatFoto; jika tidak berhak -> 403.
        Gate::authorize('lihatFoto', $absensi);

        $path = $jenis === 'masuk' ? $absensi->foto_masuk : $absensi->foto_pulang;
        abort_if(! $path, 404);

        // Foto baru ada di disk "local" (privat). Disk "public" hanya untuk
        // foto lama yang tersimpan sebelum perubahan ini.
        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path, null, [
                    'Cache-Control' => 'private, no-store',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        abort(404);
    }
}
