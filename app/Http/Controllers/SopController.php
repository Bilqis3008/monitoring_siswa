<?php

namespace App\Http\Controllers;

use App\Contracts\HasRole;
use App\Models\InformasiDashboard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * SOP penggunaan aplikasi (satu PDF): diunggah admin, diunduh admin dan pembimbing.
 */
class SopController extends Controller
{
    public const MAKS_KB = 10 * 1024;

    public function unduh()
    {
        $this->pastikanPeran(['admin', 'pembimbing']);

        $path = InformasiDashboard::getInstance()->file_sop;
        abort_unless($path && Storage::disk('local')->exists($path), 404, 'SOP belum diunggah.');

        return Storage::disk('local')->download($path, 'SOP-SiMagang.pdf');
    }

    public function unggah(Request $request)
    {
        $this->pastikanPeran(['admin']);

        $request->validate([
            'file_sop' => ['required', 'file', 'mimes:pdf', 'max:'.self::MAKS_KB],
        ], [
            'file_sop.required' => 'Pilih berkas SOP terlebih dahulu.',
            'file_sop.mimes' => 'SOP harus berupa berkas PDF.',
            'file_sop.max' => 'Ukuran SOP maksimal '.(self::MAKS_KB / 1024).' MB.',
            'file_sop.uploaded' => 'Berkas gagal diunggah. Periksa ukurannya.',
        ]);

        $informasi = InformasiDashboard::getInstance();
        $lama = $informasi->file_sop;

        $informasi->update(['file_sop' => $request->file('file_sop')->store('sop', 'local')]);

        if ($lama) {
            Storage::disk('local')->delete($lama);
        }

        return back()->with('success', 'SOP berhasil diunggah.');
    }

    private function pastikanPeran(array $peran): void
    {
        $user = Auth::user();
        abort_unless($user instanceof HasRole && in_array($user->getRole(), $peran, true), 403);
    }
}
