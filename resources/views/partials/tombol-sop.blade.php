{{-- Tombol unduh SOP di halaman Home admin dan pembimbing. --}}
@if ($informasi->file_sop)
    <a href="{{ route('sop.unduh') }}" class="btn btn-primary btn-sm rounded-pill px-3 me-2">
        <i class="fas fa-file-download me-1"></i> Unduh SOP
    </a>
@elseif ($user->getRole() === 'admin')
    <a href="{{ route('admin.masterData') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 me-2">
        <i class="fas fa-upload me-1"></i> Unggah SOP di Data Master
    </a>
@endif
