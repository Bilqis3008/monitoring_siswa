@extends('layouts.nav.admin')

@section('title', 'Template Sertifikat - Monitoring Siswa')
@section('body-class', 'dashboard-page admin-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/siswa/izin.css') }}">
@endpush

@section('body')
<div class="izin-wrapper">
    <div class="izin-header">
        <div>
            <h3 class="izin-title">Template Sertifikat</h3>
            <p class="izin-subtitle">Unggah gambar latar sertifikat. Tulisannya diatur di Data Master → Sertifikat.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.masterData') }}" class="btn btn-light border btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Data Master
            </a>
            <a href="{{ route('admin.templateSertifikat.pratinjau') }}" target="_blank" class="btn btn-primary btn-sm">
                <i class="fas fa-file-pdf me-1"></i> Pratinjau PDF
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success d-flex align-items-center gap-2"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger d-flex align-items-center gap-2"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    @include('admin.partials.panduan-template-sertifikat')

    {{-- Unggah / ganti template --}}
    <div class="izin-card mb-3">
        <h5 class="izin-card__title">{{ $template ? 'Ganti Template' : 'Unggah Template' }}</h5>
        <form method="POST" action="{{ route('admin.templateSertifikat.unggah') }}" enctype="multipart/form-data" class="row g-2 align-items-start">
            @csrf
            <div class="col-md-8">
                <input type="file" name="template" class="form-control" accept=".png,.jpg,.jpeg" required aria-label="File template sertifikat">
                <div class="form-text">PNG atau JPG, maksimal 8 MB, A4 mendatar (mis. 3508×2480 px).</div>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-upload me-1"></i> {{ $template ? 'Ganti Template' : 'Unggah' }}</button>
            </div>
        </form>

        @if ($template)
            <hr>
            <div class="small text-muted mb-2">
                Template saat ini: <strong>{{ $template->nama_asli }}</strong> ({{ $template->lebar_px }}×{{ $template->tinggi_px }} px),
                diperbarui {{ $template->updated_at->translatedFormat('d M Y H:i') }}.
            </div>
            <img src="{{ route('admin.templateSertifikat.gambar') }}?v={{ $template->updated_at->timestamp }}" alt="Template yang sedang dipakai" class="img-fluid border rounded" style="max-width: min(420px, 100%); height: auto;">
            <form method="POST" action="{{ route('admin.templateSertifikat.hapus') }}" class="mt-2"
                onsubmit="return confirm('Hapus template? Sertifikat akan kembali memakai latar bawaan.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-trash me-1"></i> Hapus template</button>
            </form>
        @else
            <div class="alert alert-info small mt-3 mb-0">
                Belum ada template. Sertifikat memakai latar bawaan berlogo BPS (sama dengan Contoh 1).
            </div>
        @endif
    </div>
</div>
@endsection
