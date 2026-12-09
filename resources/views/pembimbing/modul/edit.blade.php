@extends('layouts.nav.pembimbing')

@section('title', 'Edit Modul Pembelajaran - Pembimbing Lapangan')
@section('body-class', 'dashboard-page')

@section('body')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <a href="{{ route('pembimbing.modul.show', $modul->id_modul) }}" class="btn btn-light rounded-pill px-3 fw-bold border">
                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Detail Modul
                </a>
                <h5 class="fw-bold mb-0 text-dark">Edit Informasi Modul</h5>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger rounded-4 mb-4">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <form action="{{ route('pembimbing.modul.update', $modul->id_modul) }}" method="POST" enctype="multipart/form-data" id="formEditModul" data-modul-submit-guard="1" data-redirect-on-success="{{ route('pembimbing.modul.show', $modul->id_modul) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="from_edit_page" value="1">

                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label class="form-label fw-bold small text-dark">Nama / Judul Modul <span class="text-danger">*</span></label>
                            <input type="text" name="judul" class="form-control rounded-3 py-2" required value="{{ old('judul', $modul->judul) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small text-dark">Jam Pelajaran (JP) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="jam_pelajaran" class="form-control rounded-start-3 py-2" step="0.5" min="0.5" max="500" required placeholder="Contoh: 2" value="{{ old('jam_pelajaran', $modul->jp_formatted) }}">
                                <span class="input-group-text rounded-end-3 fw-bold small bg-light">JP</span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold small text-dark">Deskripsi Modul</label>
                        <textarea name="deskripsi" class="form-control rounded-3" rows="3">{{ old('deskripsi', $modul->deskripsi) }}</textarea>
                    </div>

                    <div class="mb-4">
                        @include('pembimbing.modul.partials.banner-input', ['modul' => $modul, 'uid' => 'editModulBanner'])
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="{{ route('pembimbing.modul.show', $modul->id_modul) }}" class="btn btn-light rounded-pill px-4">Batal</a>
                        <button type="submit" class="btn btn-primary rounded-pill px-5 fw-bold shadow-sm">
                            <i class="fas fa-save me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@include('pembimbing.modul.partials.submit-guard')
