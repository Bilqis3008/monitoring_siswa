{{-- Jam dan email pada baris kecil di atas navbar; diatur admin lewat Data Master. --}}
{{-- Kalau data belum bisa dibaca, baris ini memakai teks bawaan; halaman tidak boleh gagal karenanya. --}}
@php($informasiAtas = rescue(fn () => \App\Models\InformasiDashboard::first(), null, false))
<div><i class="fas fa-clock"></i> {{ $informasiAtas?->jam_singkat ?: "8:00AM - 4:00PM | Senin - Jum'at" }}</div>
<div><i class="fas fa-envelope"></i> {{ $informasiAtas?->email_kontak ?: 'bps1603@bps.go.id' }}</div>
