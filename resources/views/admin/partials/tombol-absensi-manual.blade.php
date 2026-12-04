{{-- Tombol ke halaman Persetujuan Absensi Manual, dengan jumlah yang menunggu. --}}
@php $menungguManual = \App\Models\PengajuanSiswa::where('status', 'pending')->count(); @endphp
<a href="{{ route('admin.absensiManual') }}" class="btn btn-outline-primary btn-sm">
    <i class="fas fa-user-check me-1"></i> Persetujuan Absensi Manual
    @if ($menungguManual > 0)
        <span class="badge bg-warning text-dark ms-1">{{ $menungguManual }}</span>
    @endif
</a>
