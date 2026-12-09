@php
    $bannerUrl = isset($modul) ? $modul->banner_url : null;
    $uid = $uid ?? ('modulBanner_' . uniqid());
@endphp

<div class="p-3 rounded-4 border bg-light" data-banner-widget="{{ $uid }}">
    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <label for="{{ $uid }}_input" class="form-label fw-bold text-dark small mb-0">
            <i class="fas fa-image text-primary me-1"></i> Gambar Header / Banner Kartu Modul (Opsional)
        </label>
        <span class="badge rounded-pill {{ $bannerUrl ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}" style="font-size: 0.72rem;" id="{{ $uid }}_badge">
            {{ $bannerUrl ? 'Menggunakan Gambar Kustom' : 'Menggunakan Header Default' }}
        </span>
    </div>

    <div class="row g-3 align-items-center">
        <div class="col-md-5 col-lg-4">
            <div class="position-relative overflow-hidden border bg-white shadow-sm"
                 style="height: 132px; border-radius: 12px;"
                 id="{{ $uid }}_previewBox">
                {{-- Default visual placeholder --}}
                <div id="{{ $uid }}_defaultPreview"
                     class="{{ $bannerUrl ? 'd-none' : 'd-flex' }} w-100 h-100 flex-column align-items-center justify-content-center text-white"
                     style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);">
                    <i class="fas fa-book-open fa-2x mb-1 opacity-75"></i>
                    <span class="fw-bold" style="font-size: 0.75rem;">Header Default Modul</span>
                </div>

                {{-- Custom / selected image preview --}}
                <img id="{{ $uid }}_imgPreview"
                     src="{{ $bannerUrl ?: '' }}"
                     alt="Pratinjau Header Kartu Modul"
                     class="{{ $bannerUrl ? '' : 'd-none' }} w-100 h-100"
                     style="object-fit: cover; display: block;">
            </div>
        </div>

        <div class="col-md-7 col-lg-8">
            <input type="file"
                   name="gambar_banner"
                   id="{{ $uid }}_input"
                   class="form-control form-control-sm rounded-3 mb-2"
                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            <small class="text-muted d-block" style="font-size: 0.76rem;">
                Format: <strong>JPG, JPEG, PNG, WEBP</strong> &bull; Maks. <strong>2 MB</strong>.
                Disarankan rasio lanskap (± 2:1, mis. <code>800×400 px</code>) agar proporsional di area header kartu modul (<code>152px</code>).
            </small>

            @if($bannerUrl)
                <div class="form-check mt-2 pt-2 border-top">
                    <input class="form-check-input" type="checkbox" value="1" name="hapus_gambar_banner" id="{{ $uid }}_reset">
                    <label class="form-check-label small fw-semibold text-danger" for="{{ $uid }}_reset">
                        <i class="fas fa-undo me-1"></i> Hapus gambar kustom &amp; kembalikan ke header default
                    </label>
                </div>
            @endif
        </div>
    </div>
</div>

@once
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-banner-widget]').forEach(function (widget) {
                var uid = widget.getAttribute('data-banner-widget');
                var input = document.getElementById(uid + '_input');
                var imgPreview = document.getElementById(uid + '_imgPreview');
                var defaultPreview = document.getElementById(uid + '_defaultPreview');
                var resetCheckbox = document.getElementById(uid + '_reset');
                var badge = document.getElementById(uid + '_badge');
                var initialSrc = imgPreview ? imgPreview.getAttribute('src') : '';
                var currentObjectUrl = null;
                var maxBytes = 2 * 1024 * 1024;
                var allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

                function revokeObjectUrl() {
                    if (currentObjectUrl) {
                        URL.revokeObjectURL(currentObjectUrl);
                        currentObjectUrl = null;
                    }
                }

                function showDefault() {
                    if (imgPreview) imgPreview.classList.add('d-none');
                    if (defaultPreview) {
                        defaultPreview.classList.remove('d-none');
                        defaultPreview.classList.add('d-flex');
                    }
                    if (badge) {
                        badge.textContent = 'Menggunakan Header Default';
                        badge.className = 'badge rounded-pill bg-secondary-subtle text-secondary';
                    }
                }

                function showImage(src, labelText) {
                    if (imgPreview) {
                        imgPreview.src = src;
                        imgPreview.classList.remove('d-none');
                    }
                    if (defaultPreview) {
                        defaultPreview.classList.add('d-none');
                        defaultPreview.classList.remove('d-flex');
                    }
                    if (badge) {
                        badge.textContent = labelText;
                        badge.className = 'badge rounded-pill bg-success-subtle text-success';
                    }
                }

                if (input) {
                    input.addEventListener('change', function () {
                        var file = this.files && this.files[0];
                        if (file) {
                            if (allowedTypes.indexOf(file.type) === -1 && !/\.(jpe?g|png|webp)$/i.test(file.name)) {
                                alert('Format gambar harus JPG, JPEG, PNG, atau WEBP.');
                                this.value = '';
                                return;
                            }
                            if (file.size > maxBytes) {
                                alert('Ukuran gambar maksimal 2 MB. File Anda ' + (file.size / 1048576).toFixed(2) + ' MB.');
                                this.value = '';
                                return;
                            }
                            if (resetCheckbox) resetCheckbox.checked = false;
                            revokeObjectUrl();
                            currentObjectUrl = URL.createObjectURL(file);
                            showImage(currentObjectUrl, 'Pratinjau Gambar Baru');
                        } else if (initialSrc && (!resetCheckbox || !resetCheckbox.checked)) {
                            revokeObjectUrl();
                            showImage(initialSrc, 'Menggunakan Gambar Kustom');
                        } else {
                            revokeObjectUrl();
                            showDefault();
                        }
                    });
                }

                if (resetCheckbox) {
                    resetCheckbox.addEventListener('change', function () {
                        if (this.checked) {
                            if (input) input.value = '';
                            showDefault();
                        } else if (initialSrc) {
                            showImage(initialSrc, 'Menggunakan Gambar Kustom');
                        }
                    });
                }
            });
        });
    </script>
    @endpush
@endonce
