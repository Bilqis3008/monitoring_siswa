<?php

namespace App\Http\Controllers;

use App\Models\PengajuanSiswa;
use App\Services\AturanAbsensi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SiswaPengajuanController extends SiswaBaseController
{
    /**
     * Halaman "Lupa Isi" sudah digabung ke halaman Absensi & Kegiatan (tab Absensi Manual).
     * Alamat lama dipertahankan supaya bookmark/link lama tetap bekerja.
     */
    public function pengajuan()
    {
        return redirect()->route('siswa.absensi')->with('active_tab', 'manual');
    }

    /**
     * Menyimpan pengajuan Absensi Manual (absensi atau kegiatan yang terlewat).
     */
    public function storePengajuan(Request $request)
    {
        /** @var \App\Models\Siswa $user */
        $user = Auth::user();

        if ($this->isMagangSelesai($user)) {
            return back()->with('error', 'Masa magang Anda telah berakhir. Anda tidak dapat melakukan pengajuan lagi.')->with('active_tab', 'manual');
        }

        // Error disimpan di bag 'manual' supaya tidak tercampur dengan form logbook di halaman yang sama.
        $validated = $request->validateWithBag('manual', [
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jenis' => ['required', 'in:absensi,kegiatan'],
            'jam_masuk' => ['nullable', 'date_format:H:i'],
            'jam_pulang' => ['nullable', 'date_format:H:i'],
            'deskripsi' => ['nullable', 'string'],
            'alasan_terlambat' => ['required', 'string', 'max:1000'],  // alasan absensi manual
            'bukti' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:2048'],
        ], [
            'alasan_terlambat.required' => 'Alasan wajib diisi.',
            'jenis.required' => 'Jenis wajib dipilih.',
            'tanggal.required' => 'Tanggal wajib diisi.',
        ], [
            'alasan_terlambat' => 'alasan',
            'jam_masuk' => 'jam masuk',
            'jam_pulang' => 'jam pulang',
            'bukti' => 'bukti lampiran',
        ]);

        // Validasi khusus jenis
        if ($validated['jenis'] === 'absensi' && empty($validated['jam_masuk']) && empty($validated['jam_pulang'])) {
            return back()->with('error', 'Untuk jenis absensi, minimal Jam Masuk atau Jam Pulang harus diisi.')->with('active_tab', 'manual')->withInput();
        }

        if ($validated['jenis'] === 'kegiatan' && empty($validated['deskripsi'])) {
            return back()->with('error', 'Untuk jenis kegiatan, Deskripsi Kegiatan wajib diisi.')->with('active_tab', 'manual')->withInput();
        }

        $tz = config('absensi.timezone');
        $cek = AturanAbsensi::dariConfig()->cekTanggalSusulan(
            Carbon::createFromFormat('Y-m-d', $validated['tanggal'], $tz)->startOfDay(),
            Carbon::now($tz),
            $user->tgl_mulai_magang ? Carbon::parse($user->tgl_mulai_magang, $tz) : null,
            $user->tgl_selesai_magang ? Carbon::parse($user->tgl_selesai_magang, $tz) : null,
        );
        if (! $cek['boleh']) {
            return back()->with('error', $cek['pesan'])->with('active_tab', 'manual')->withInput();
        }

        $masihMenunggu = PengajuanSiswa::where('nisn', $user->nisn)
            ->where('jenis', $validated['jenis'])
            ->whereDate('tanggal', $validated['tanggal'])
            ->where('status', 'pending')
            ->exists();
        if ($masihMenunggu) {
            return back()->with('error', 'Pengajuan untuk tanggal itu masih menunggu persetujuan.')->with('active_tab', 'manual')->withInput();
        }

        $buktiPath = null;
        if ($request->hasFile('bukti')) {
            $buktiPath = $request->file('bukti')->store('bukti_pengajuan', 'public');
        }

        PengajuanSiswa::create([
            'nisn' => $user->nisn,
            'tanggal' => $validated['tanggal'],
            'jenis' => $validated['jenis'],
            'jam_masuk' => $validated['jam_masuk'] ?? null,
            'jam_pulang' => $validated['jam_pulang'] ?? null,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'alasan_terlambat' => $validated['alasan_terlambat'],
            'bukti' => $buktiPath,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Absensi manual berhasil diajukan dan menunggu persetujuan pembimbing.')->with('active_tab', 'manual');
    }
}
