@once
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var PREUPLOAD_URL = @json(route('pembimbing.modul.preupload'));
            var PREUPLOAD_DELETE_URL = @json(route('pembimbing.modul.preupload.delete'));
            var CHUNK_SIZE = 2 * 1024 * 1024; // 2 MB per chunk agar ringan di server lokal maupun produksi

            function getCsrfToken(form) {
                var tokenInput = form ? form.querySelector('input[name="_token"]') : document.querySelector('input[name="_token"]');
                return tokenInput ? tokenInput.value : '';
            }

            function formatBytesMb(bytes) {
                return (bytes / 1048576).toFixed(1) + ' MB';
            }

            function cleanupPreuploadToken(token, form) {
                if (!token) return;
                try {
                    fetch(PREUPLOAD_DELETE_URL, {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(form),
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ token: token }),
                        keepalive: true
                    }).catch(function () {});
                } catch (e) {}
            }

            function abortExistingPreupload(input, form) {
                var st = input._preuploadState;
                if (!st) return;
                if (st.activeXhr) {
                    try { st.activeXhr.abort(); } catch (e) {}
                }
                if (st.token) {
                    cleanupPreuploadToken(st.token, form);
                }
                input._preuploadState = null;
            }

            function getStatusEl(input) {
                var next = input.parentNode.querySelector('.preupload-status');
                if (!next) {
                    next = document.createElement('div');
                    next.className = 'preupload-status mt-1';
                    input.parentNode.appendChild(next);
                }
                return next;
            }

            function startBackgroundPreupload(input, type) {
                var form = input.closest('form[data-modul-submit-guard]');
                if (!form || typeof window.XMLHttpRequest === 'undefined' || typeof window.FormData === 'undefined') {
                    return;
                }

                abortExistingPreupload(input, form);

                var file = input.files && input.files[0];
                var statusEl = getStatusEl(input);
                if (!file) {
                    statusEl.innerHTML = '';
                    return;
                }

                var maxBytes = type === 'pdf' ? 50 * 1024 * 1024 : 256 * 1024 * 1024;
                if (file.size > maxBytes) {
                    statusEl.innerHTML = '<span class="badge bg-danger-subtle text-danger">Ukuran melebihi batas (' + formatBytesMb(file.size) + ')</span>';
                    return;
                }

                var uploadId = 'up_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
                var totalChunks = Math.max(1, Math.ceil(file.size / CHUNK_SIZE));
                var csrf = getCsrfToken(form);

                var state = {
                    token: null,
                    done: false,
                    failed: false,
                    progressPct: 0,
                    activeXhr: null,
                    promise: null
                };
                input._preuploadState = state;

                function sendChunk(chunkIndex) {
                    return new Promise(function (resolve, reject) {
                        var start = chunkIndex * CHUNK_SIZE;
                        var end = Math.min(file.size, start + CHUNK_SIZE);
                        var blob = file.slice(start, end);

                        var fd = new FormData();
                        fd.append('type', type);
                        fd.append('upload_id', uploadId);
                        fd.append('chunk_index', String(chunkIndex));
                        fd.append('total_chunks', String(totalChunks));
                        fd.append('original_name', file.name);
                        fd.append('file', blob, file.name);

                        var xhr = new XMLHttpRequest();
                        state.activeXhr = xhr;
                        xhr.open('POST', PREUPLOAD_URL, true);
                        xhr.setRequestHeader('Accept', 'application/json');
                        xhr.setRequestHeader('X-CSRF-TOKEN', csrf);
                        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                        if (xhr.upload) {
                            xhr.upload.addEventListener('progress', function (ev) {
                                if (!ev.lengthComputable || input._preuploadState !== state) return;
                                var uploadedOverall = start + (ev.loaded / ev.total) * (end - start);
                                var pct = Math.min(99, Math.round((uploadedOverall / Math.max(1, file.size)) * 100));
                                state.progressPct = pct;
                                statusEl.innerHTML = '<span class="badge bg-info-subtle text-info-emphasis"><span class="spinner-border spinner-border-sm me-1" style="width:0.65rem;height:0.65rem;"></span>Menyiapkan file ' + pct + '% (' + formatBytesMb(file.size) + ')</span>';
                                if (typeof form._onPreuploadProgress === 'function') {
                                    form._onPreuploadProgress();
                                }
                            });
                        }

                        xhr.onreadystatechange = function () {
                            if (xhr.readyState !== 4) return;
                            if (xhr.status === 0) {
                                reject(new Error('aborted'));
                                return;
                            }
                            var res = null;
                            try { res = JSON.parse(xhr.responseText); } catch (e) {}
                            if (xhr.status >= 200 && xhr.status < 300 && res && res.success) {
                                resolve(res);
                            } else {
                                reject(new Error((res && res.message) ? res.message : 'Gagal preupload'));
                            }
                        };

                        xhr.onerror = function () { reject(new Error('network')); };
                        xhr.send(fd);
                    });
                }

                statusEl.innerHTML = '<span class="badge bg-info-subtle text-info-emphasis"><span class="spinner-border spinner-border-sm me-1" style="width:0.65rem;height:0.65rem;"></span>Mengunggah di latar belakang (' + formatBytesMb(file.size) + ')...</span>';

                state.promise = (async function () {
                    try {
                        var lastRes = null;
                        for (var idx = 0; idx < totalChunks; idx++) {
                            if (input._preuploadState !== state) return null;
                            lastRes = await sendChunk(idx);
                        }
                        if (input._preuploadState === state && lastRes && lastRes.token) {
                            state.token = lastRes.token;
                            state.done = true;
                            state.progressPct = 100;
                            state.activeXhr = null;
                            statusEl.innerHTML = '<span class="badge bg-success-subtle text-success"><i class="fas fa-check-circle me-1"></i>Siap disimpan (' + formatBytesMb(file.size) + ')</span>';
                            if (typeof form._onPreuploadProgress === 'function') {
                                form._onPreuploadProgress();
                            }
                        }
                        return state.token;
                    } catch (err) {
                        if (input._preuploadState === state && err && err.message !== 'aborted') {
                            state.failed = true;
                            state.done = true;
                            state.activeXhr = null;
                            statusEl.innerHTML = '<span class="badge bg-warning-subtle text-warning-emphasis">Akan diunggah saat Simpan</span>';
                        }
                        return null;
                    }
                })();
            }

            // Event delegation untuk semua file PDF & Video (termasuk blok dinamis baru)
            document.addEventListener('change', function (e) {
                var target = e.target;
                if (!target || target.tagName !== 'INPUT' || target.type !== 'file') return;
                var form = target.closest('form[data-modul-submit-guard]');
                if (!form) return;

                var name = target.name || '';
                if (/\[videos\]\[\d+\]\[file\]$/.test(name)) {
                    startBackgroundPreupload(target, 'video');
                } else if (/\[files\]\[\]$/.test(name)) {
                    startBackgroundPreupload(target, 'pdf');
                }
            });

            // Bersihkan file preupload jika baris dihapus atau tipe video diubah ke YouTube
            document.addEventListener('click', function (e) {
                var rm = e.target.closest('.btn-remove-item, .btn-hapus-sub-materi');
                if (!rm) return;
                var scope = rm.closest('.pdf-item, .video-item, .sub-materi-block, .sub-materi-card');
                if (!scope) return;
                var form = scope.closest('form[data-modul-submit-guard]');
                setTimeout(function () {
                    if (!document.body.contains(scope)) {
                        scope.querySelectorAll('input[type="file"]').forEach(function (inp) {
                            abortExistingPreupload(inp, form);
                        });
                    }
                }, 20);
            });

            document.querySelectorAll('form[data-modul-submit-guard]').forEach(function (form) {
                var submitBtn = form.querySelector('button[type="submit"]');
                var originalHtml = submitBtn ? submitBtn.innerHTML : '';

                var feedbackBox = document.createElement('div');
                feedbackBox.className = 'mb-3 d-none';
                form.parentNode.insertBefore(feedbackBox, form);

                function resetSubmitState() {
                    delete form.dataset.submitting;
                    form._onPreuploadProgress = null;
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalHtml;
                    }
                }

                function showFeedback(type, htmlContent) {
                    feedbackBox.className = 'alert alert-' + type + ' border-0 rounded-4 shadow-sm mb-3';
                    feedbackBox.innerHTML = htmlContent;
                }

                function escapeHtml(str) {
                    var div = document.createElement('div');
                    div.textContent = str;
                    return div.innerHTML;
                }

                function updateInPlaceHeader(modul) {
                    if (!modul) return;
                    var titleEl = document.getElementById('modulHeaderTitle');
                    var descEl = document.getElementById('modulHeaderDesc');
                    var jpEl = document.getElementById('modulHeaderJp');
                    var thumbEl = document.getElementById('modulHeaderThumb');

                    if (titleEl && modul.judul) titleEl.textContent = modul.judul;
                    if (descEl) descEl.textContent = modul.deskripsi || 'Tidak ada deskripsi modul pembelajaran.';
                    if (jpEl) jpEl.textContent = modul.jp_formatted ? (modul.jp_formatted + ' JP') : 'JP Belum Diatur';
                    if (thumbEl) {
                        if (modul.banner_url) {
                            thumbEl.innerHTML = '<img src="' + escapeHtml(modul.banner_url) + '" alt="' + escapeHtml(modul.judul || 'Banner Modul') + '" style="width: 96px; height: 52px; border-radius: 12px; object-fit: cover; flex-shrink: 0; border: 1px solid #e2e8f0;">';
                        } else {
                            thumbEl.innerHTML = '<div style="width: 50px; height: 50px; border-radius: 14px; background: #eff6ff; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #2563eb; flex-shrink: 0;"><i class="fas fa-folder-open"></i></div>';
                        }
                    }
                }

                function buildOptimizedFormData() {
                    var tempDisabled = [];
                    var extraEntries = [];

                    // 1. Tangani semua container PDF dengan indeks sinkron agar files_judul[] & files_preupload[] sejajar
                    form.querySelectorAll('.pdf-container, .existing-pdf-container, .new-pdf-container').forEach(function (container) {
                        container.querySelectorAll('.pdf-item').forEach(function (item, idx) {
                            var inp = item.querySelector('input[type="file"]');
                            if (!inp || inp.disabled) return;
                            var prefix = (inp.name || '').replace(/\[files\]\[\]$/, '');
                            var st = inp._preuploadState;
                            if (st && st.token) {
                                extraEntries.push([prefix + '[files_preupload][' + idx + ']', st.token]);
                                tempDisabled.push(inp);
                                inp.disabled = true;
                            } else if (inp.files && inp.files.length > 0) {
                                extraEntries.push([prefix + '[files][' + idx + ']', inp.files[0]]);
                                tempDisabled.push(inp);
                                inp.disabled = true;
                            }
                        });
                    });

                    // 2. Tangani semua input video file yang sudah selesai preupload
                    form.querySelectorAll('input.input-video-file[type="file"]').forEach(function (inp) {
                        if (inp.disabled) return;
                        var st = inp._preuploadState;
                        if (st && st.token) {
                            var preName = (inp.name || '').replace(/\[file\]$/, '[preupload]');
                            extraEntries.push([preName, st.token]);
                            tempDisabled.push(inp);
                            inp.disabled = true;
                        }
                    });

                    var fd;
                    try {
                        fd = new FormData(form);
                        extraEntries.forEach(function (pair) {
                            fd.append(pair[0], pair[1]);
                        });
                    } finally {
                        tempDisabled.forEach(function (inp) {
                            inp.disabled = false;
                        });
                    }
                    return fd;
                }

                window.addEventListener('pageshow', function (event) {
                    if (event.persisted) {
                        resetSubmitState();
                    }
                });

                form.addEventListener('submit', async function (e) {
                    if (typeof window.XMLHttpRequest === 'undefined' || typeof window.FormData === 'undefined') {
                        return true;
                    }

                    if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
                        return false;
                    }

                    e.preventDefault();

                    if (form.dataset.submitting === '1') {
                        return false;
                    }
                    form.dataset.submitting = '1';

                    // Tunggu preupload yang masih aktif agar tidak mengulang dari 0%
                    var activeInputs = Array.from(form.querySelectorAll('input[type="file"]')).filter(function (inp) {
                        return inp._preuploadState && !inp._preuploadState.done && inp._preuploadState.promise;
                    });

                    if (activeInputs.length > 0) {
                        var updateWaitUi = function () {
                            var totalPct = 0;
                            activeInputs.forEach(function (inp) {
                                totalPct += (inp._preuploadState ? inp._preuploadState.progressPct : 100);
                            });
                            var avg = Math.round(totalPct / activeInputs.length);
                            if (submitBtn) {
                                submitBtn.disabled = true;
                                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Menyelesaikan unggahan ' + avg + '%...';
                            }
                            var bar = document.getElementById('modulUploadBar');
                            var lbl = document.getElementById('modulUploadPct');
                            if (bar) bar.style.width = avg + '%';
                            if (lbl) lbl.textContent = avg + '%';
                        };

                        showFeedback(
                            'info',
                            '<div class="d-flex justify-content-between align-items-center mb-1 small fw-bold">' +
                                '<span><i class="fas fa-cloud-upload-alt me-1"></i> Menyelesaikan unggahan file latar belakang...</span>' +
                                '<span id="modulUploadPct">0%</span>' +
                            '</div>' +
                            '<div class="progress" style="height: 8px; border-radius: 999px;">' +
                                '<div id="modulUploadBar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" style="width: 0%;"></div>' +
                            '</div>'
                        );

                        form._onPreuploadProgress = updateWaitUi;
                        updateWaitUi();
                        await Promise.allSettled(activeInputs.map(function (inp) { return inp._preuploadState.promise; }));
                        form._onPreuploadProgress = null;
                    }

                    var fd = buildOptimizedFormData();

                    // Hitung sisa byte yang benar-benar belum ter-preupload
                    var remainingBytes = 0;
                    form.querySelectorAll('input[type="file"]').forEach(function (input) {
                        if (input.disabled) return;
                        if (input._preuploadState && input._preuploadState.token) return;
                        if (input.files && input.files.length > 0) {
                            for (var i = 0; i < input.files.length; i++) {
                                remainingBytes += input.files[i].size || 0;
                            }
                        }
                    });

                    var hasRemainingFiles = remainingBytes > 131072; // > 128 KB baru tampilkan progress bar
                    var sizeLabel = remainingBytes >= 1048576 ? ' (' + formatBytesMb(remainingBytes) + ')' : '';

                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Menyimpan' + sizeLabel + '...';
                    }

                    if (hasRemainingFiles) {
                        showFeedback(
                            'info',
                            '<div class="d-flex justify-content-between align-items-center mb-1 small fw-bold">' +
                                '<span><i class="fas fa-cloud-upload-alt me-1"></i> Mengunggah &amp; menyimpan modul' + escapeHtml(sizeLabel) + '...</span>' +
                                '<span id="modulUploadPct">0%</span>' +
                            '</div>' +
                            '<div class="progress" style="height: 8px; border-radius: 999px;">' +
                                '<div id="modulUploadBar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" style="width: 0%;"></div>' +
                            '</div>'
                        );
                    } else {
                        feedbackBox.classList.add('d-none');
                    }

                    var xhr = new XMLHttpRequest();
                    xhr.open('POST', form.getAttribute('action'), true);
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                    if (xhr.upload && hasRemainingFiles) {
                        xhr.upload.addEventListener('progress', function (ev) {
                            if (!ev.lengthComputable) return;
                            var pct = Math.min(99, Math.round((ev.loaded / ev.total) * 100));
                            var bar = document.getElementById('modulUploadBar');
                            var lbl = document.getElementById('modulUploadPct');
                            if (bar) bar.style.width = pct + '%';
                            if (lbl) lbl.textContent = pct + '%';
                            if (submitBtn) {
                                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Mengunggah ' + pct + '%...';
                            }
                        });
                    }

                    xhr.onreadystatechange = function () {
                        if (xhr.readyState !== 4) return;

                        var json = null;
                        try {
                            json = JSON.parse(xhr.responseText);
                        } catch (parseErr) {
                            json = null;
                        }

                        if (xhr.status >= 200 && xhr.status < 300 && json && json.success) {
                            var bar = document.getElementById('modulUploadBar');
                            var lbl = document.getElementById('modulUploadPct');
                            if (bar) bar.style.width = '100%';
                            if (lbl) lbl.textContent = '100%';

                            var forcedRedirect = form.getAttribute('data-redirect-on-success');
                            if (forcedRedirect || json.reload !== false) {
                                if (submitBtn) {
                                    submitBtn.innerHTML = '<i class="fas fa-check me-2"></i>Tersimpan!';
                                }
                                window.location.assign(forcedRedirect || json.redirect_url);
                                return;
                            }

                            resetSubmitState();
                            updateInPlaceHeader(json.modul);
                            showFeedback(
                                'success',
                                '<div class="d-flex align-items-center justify-content-between gap-2">' +
                                    '<div><i class="fas fa-check-circle me-2"></i>' + escapeHtml(json.message || 'Perubahan modul tersimpan.') + '</div>' +
                                    '<button type="button" class="btn-close btn-sm" aria-label="Close" onclick="this.closest(\'.alert\').classList.add(\'d-none\')"></button>' +
                                '</div>'
                            );
                            feedbackBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                            return;
                        }

                        resetSubmitState();

                        var errorItems = [];
                        if (json && json.errors) {
                            Object.keys(json.errors).forEach(function (field) {
                                (json.errors[field] || []).forEach(function (msg) {
                                    errorItems.push('<li>' + escapeHtml(msg) + '</li>');
                                });
                            });
                        }

                        if (errorItems.length > 0) {
                            showFeedback(
                                'danger',
                                '<strong class="d-block mb-1"><i class="fas fa-exclamation-triangle me-1"></i> Gagal menyimpan, periksa isian berikut:</strong>' +
                                '<ul class="mb-0 ps-3 small">' + errorItems.join('') + '</ul>'
                            );
                        } else {
                            var fallbackMsg = (json && json.message)
                                ? json.message
                                : (xhr.status === 413
                                    ? 'Ukuran total file yang diunggah melebihi batas server.'
                                    : 'Terjadi kesalahan saat menyimpan (HTTP ' + xhr.status + '). Silakan coba lagi.');
                            showFeedback(
                                'danger',
                                '<i class="fas fa-exclamation-triangle me-2"></i>' + escapeHtml(fallbackMsg)
                            );
                        }
                        feedbackBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    };

                    xhr.onerror = function () {
                        resetSubmitState();
                        showFeedback('danger', '<i class="fas fa-wifi me-2"></i>Koneksi terputus saat mengunggah. Silakan coba lagi.');
                    };

                    xhr.send(fd);
                });
            });
        });
    </script>
    @endpush
@endonce
