<?php

namespace App\Http\Controllers;

use App\Models\InformasiDashboard;
use App\Models\KonfigurasiLaporan;
use App\Models\ProgramStudi;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class AdminMasterDataController extends Controller
{
    public function index()
    {
        $sekolahs         = Sekolah::all();
        $tahunAjarans     = TahunAjaran::all();
        $informasi        = InformasiDashboard::getInstance();
        $programStudis    = ProgramStudi::orderBy('urutan')->get();
        $laporans         = KonfigurasiLaporan::all();
        $user             = auth()->user();

        return view('admin.master_data', compact(
            'sekolahs', 'tahunAjarans', 'informasi', 'programStudis', 'user', 'laporans'
        ));
    }

    // --- SEKOLAH ---
    public function storeSekolah(Request $request)
    {
        $validated = $request->validate([
            'npsn'         => 'required|string|unique:sekolah,npsn',
            'nama_sekolah' => 'required|string|max:150',
            'alamat'       => 'nullable|string',
            'jenjang'      => 'required|string|max:50',
            'status'       => 'required|in:Negeri,Swasta',
        ]);

        Sekolah::create($validated);
        return back()->with('success', 'Sekolah berhasil ditambahkan.')->with('active_tab', 'sekolah');
    }

    public function updateSekolah(Request $request, $id)
    {
        $sekolah   = Sekolah::findOrFail($id);
        $validated = $request->validate([
            'npsn'         => 'required|string|unique:sekolah,npsn,' . $id . ',id_sekolah',
            'nama_sekolah' => 'required|string|max:150',
            'alamat'       => 'nullable|string',
            'jenjang'      => 'required|string|max:50',
            'status'       => 'required|in:Negeri,Swasta',
        ]);

        $sekolah->update($validated);
        return back()->with('success', 'Sekolah berhasil diperbarui.')->with('active_tab', 'sekolah');
    }

    public function destroySekolah($id)
    {
        Sekolah::destroy($id);
        return back()->with('success', 'Sekolah berhasil dihapus.')->with('active_tab', 'sekolah');
    }

    // --- TAHUN AJARAN ---
    public function storePeriode(Request $request)
    {
        $validated = $request->validate([
            'tahun_ajaran' => 'required|string|max:20',
            'tgl_mulai'    => 'required|date',
            'tgl_selesai'  => 'required|date|after_or_equal:tgl_mulai',
            'status'       => 'required|in:aktif,tidak aktif',
        ]);

        TahunAjaran::create($validated);
        return back()->with('success', 'Periode berhasil ditambahkan.')->with('active_tab', 'periode');
    }

    public function updatePeriode(Request $request, $id)
    {
        $periode   = TahunAjaran::findOrFail($id);
        $validated = $request->validate([
            'tahun_ajaran' => 'required|string|max:20',
            'tgl_mulai'    => 'required|date',
            'tgl_selesai'  => 'required|date|after_or_equal:tgl_mulai',
            'status'       => 'required|in:aktif,tidak aktif',
        ]);

        $periode->update($validated);
        return back()->with('success', 'Periode berhasil diperbarui.')->with('active_tab', 'periode');
    }

    public function destroyPeriode($id)
    {
        TahunAjaran::destroy($id);
        return back()->with('success', 'Periode berhasil dihapus.')->with('active_tab', 'periode');
    }

    // --- INFORMASI DASHBOARD ---
    public function updateInformasi(Request $request)
    {
        $validated = $request->validate([
            'nama_fakultas'             => 'nullable|string|max:200',
            'deskripsi_banner'          => 'nullable|string',
            'visi'                      => 'nullable|string',
            'misi'                      => 'nullable|array',
            'misi.*'                    => 'nullable|string',
            'sejarah'                   => 'nullable|string',
            'jam_operasional'           => 'nullable|string|max:100',
            'jam_singkat'               => 'nullable|string|max:60',
            'deskripsi_jam_operasional' => 'nullable|string',
            'alamat_lokasi'             => 'nullable|string',
            'link_maps'                 => 'nullable|string|max:500',
            'email_kontak'              => 'nullable|string|max:150',
            'telp_kontak'               => 'nullable|string|max:50',
            'website_kontak'            => 'nullable|string|max:200',
        ]);

        // Filter misi: hapus item kosong
        $misiArray = array_values(array_filter($validated['misi'] ?? [], fn($m) => !empty(trim($m))));

        $informasi = InformasiDashboard::getInstance();
        $informasi->update([
            'nama_fakultas'             => $validated['nama_fakultas'] ?? $informasi->nama_fakultas,
            'deskripsi_banner'          => $validated['deskripsi_banner'] ?? $informasi->deskripsi_banner,
            'visi'                      => $validated['visi'] ?? $informasi->visi,
            'misi'                      => json_encode($misiArray),
            'sejarah'                   => $validated['sejarah'] ?? $informasi->sejarah,
            'jam_operasional'           => $validated['jam_operasional'] ?? $informasi->jam_operasional,
            'jam_singkat'               => $validated['jam_singkat'] ?? $informasi->jam_singkat,
            'deskripsi_jam_operasional' => $validated['deskripsi_jam_operasional'] ?? $informasi->deskripsi_jam_operasional,
            'alamat_lokasi'             => $validated['alamat_lokasi'] ?? $informasi->alamat_lokasi,
            'link_maps'                 => $validated['link_maps'] ?? $informasi->link_maps,
            'email_kontak'              => $validated['email_kontak'] ?? $informasi->email_kontak,
            'telp_kontak'               => $validated['telp_kontak'] ?? $informasi->telp_kontak,
            'website_kontak'            => $validated['website_kontak'] ?? $informasi->website_kontak,
        ]);

        return back()->with('success', 'Informasi dashboard berhasil diperbarui.')->with('active_tab', 'informasi');
    }

    // --- DIVISI / BIDANG ---
    public function storeProdi(Request $request)
    {
        $validated = $request->validate([
            'nama'      => 'required|string|max:150',
            'jenjang'   => 'nullable|string|max:50',
            'warna_dot' => 'nullable|string|max:20',
            'urutan'    => 'nullable|integer',
        ]);

        ProgramStudi::create([
            'nama'      => $validated['nama'],
            'jenjang'   => $validated['jenjang'] ?? '-',
            'warna_dot' => $validated['warna_dot'] ?? '#4e73df',
            'urutan'    => $validated['urutan'] ?? (ProgramStudi::max('urutan') + 1),
            'aktif'     => true,
        ]);

        return back()->with('success', 'Divisi berhasil ditambahkan.')->with('active_tab', 'informasi');
    }

    public function updateProdi(Request $request, $id)
    {
        $prodi     = ProgramStudi::findOrFail($id);
        $validated = $request->validate([
            'nama'      => 'required|string|max:150',
            'jenjang'   => 'nullable|string|max:50',
            'warna_dot' => 'nullable|string|max:20',
            'urutan'    => 'nullable|integer',
            'aktif'     => 'nullable|boolean',
        ]);

        $prodi->update([
            'nama'      => $validated['nama'],
            'jenjang'   => $validated['jenjang'] ?? $prodi->jenjang,
            'warna_dot' => $validated['warna_dot'] ?? $prodi->warna_dot,
            'urutan'    => $validated['urutan'] ?? $prodi->urutan,
            'aktif'     => isset($validated['aktif']) ? (bool)$validated['aktif'] : $prodi->aktif,
        ]);

        return back()->with('success', 'Divisi berhasil diperbarui.')->with('active_tab', 'informasi');
    }

    public function destroyProdi($id)
    {
        ProgramStudi::destroy($id);
        return back()->with('success', 'Divisi berhasil dihapus.')->with('active_tab', 'informasi');
    }

    public function updateKonfigurasiLaporan(Request $request)
    {
        $validated = $request->validate([
            'konfigurasi' => 'required|array',
            'konfigurasi.*.id' => 'required|exists:konfigurasi_laporans,id',
            'konfigurasi.*.header_1' => 'nullable|string|max:255',
            'konfigurasi.*.header_2' => 'nullable|string|max:255',
            'konfigurasi.*.header_3' => 'nullable|string|max:255',
            'konfigurasi.*.header_4' => 'nullable|string|max:255',
            'konfigurasi.*.header_5' => 'nullable|string|max:255',
            'konfigurasi.*.template_isi' => 'nullable|string|max:500',
            'konfigurasi.*.predikat_nilai' => 'nullable|string|max:100',
        ]);

        foreach ($validated['konfigurasi'] as $config) {
            $model = KonfigurasiLaporan::find($config['id']);
            if ($model) {
                $model->update($config);
            }
        }

        return back()->with('success', 'Konfigurasi laporan berhasil diperbarui.')->with('active_tab', 'laporan');
    }

    public function previewSertifikat()
    {
        // Mocking a student object for the certificate
        $dummy = (object)[
            'nama' => 'Nama Peserta Magang (Contoh)',
            'nisn' => '1234567890',
            'sekolah' => 'SMK Contoh',
            'predikat_nilai' => null, // supaya predikat bawaan yang dipilih terlihat di pratinjau
            'nilai_rata' => 87.5,
            'nama_pembimbing' => 'Nama Pembimbing Lapangan',
            'tgl_mulai_magang' => now()->subMonths(3)->toDateString(),
            'tgl_selesai_magang' => now()->toDateString(),
        ];
        
        $konfigurasi = KonfigurasiLaporan::where('tipe_laporan', 'sertifikat')->first();
        
        // Latar unggahan admin (kalau ada) atau latar bawaan; tulisan dari konfigurasi di atas.
        return app(\App\Services\Sertifikat\SertifikatPdf::class)->buat($dummy, $konfigurasi)->stream('preview-sertifikat.pdf');
    }
}
