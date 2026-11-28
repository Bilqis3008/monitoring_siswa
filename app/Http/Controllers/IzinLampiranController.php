<?php

namespace App\Http\Controllers;

use App\Models\PengajuanIzin;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Menampilkan lampiran izin (surat/foto) lewat route yang dicek hak aksesnya.
 */
class IzinLampiranController extends Controller
{
    public function show(PengajuanIzin $izin)
    {
        // PengajuanIzinPolicy::lihatLampiran; tidak berhak -> 403.
        Gate::authorize('lihatLampiran', $izin);

        abort_unless($izin->lampiran && Storage::disk('local')->exists($izin->lampiran), 404);

        return Storage::disk('local')->response($izin->lampiran, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
