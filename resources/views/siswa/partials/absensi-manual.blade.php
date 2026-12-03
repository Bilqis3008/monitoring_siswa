{{-- Tab "Absensi Manual" (dulu halaman terpisah "Lupa Isi"): ajukan absensi/kegiatan yang terlewat. --}}
@php
    $bagManual = $errors->hasBag('manual') ? $errors->getBag('manual') : null;
    $jenisLama = old('jenis');
@endphp

<div class="content-grid">
    <!-- Form Absensi Manual -->
    <div class="logbook-form-section">
        <div class="ui-card">
            <div class="section-header">
                <i class="fas fa-user-edit"></i>
                <h5>Ajukan Absensi Manual</h5>
            </div>
            <p class="text-muted small">Lupa absen atau lupa mengisi logbook? Ajukan di sini beserta alasannya, lalu tunggu persetujuan pembimbing.</p>

            @if ($isFinished)
                <div class="bg-primary bg-opacity-10 p-4 rounded-4 text-center border border-primary border-opacity-20">
                    <div class="text-primary mb-2"><i class="fas fa-lock fa-3x"></i></div>
                    <h6 class="fw-bold text-dark mb-1">Fitur Dinonaktifkan</h6>
                    <p class="text-muted small mb-0">Masa magang Anda telah berakhir. Anda tidak dapat mengajukan absensi manual lagi.</p>
                </div>
            @else
                @if ($bagManual && $bagManual->any())
                    <div class="alert alert-danger p-2 mb-3 small">
                        <ul class="mb-0">
                            @foreach ($bagManual->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('siswa.pengajuan.store') }}" method="POST" enctype="multipart/form-data" id="formAbsensiManual">
                    @csrf

                    <div class="form-group">
                        <label class="form-label-custom">Jenis <span class="text-danger">*</span></label>
                        <select name="jenis" id="manualJenis" class="form-control-custom" required>
                            <option value="" disabled {{ $jenisLama ? '' : 'selected' }}>-- Pilih jenis --</option>
                            <option value="absensi" {{ $jenisLama === 'absensi' ? 'selected' : '' }}>Absensi (lupa absen masuk/pulang)</option>
                            <option value="kegiatan" {{ $jenisLama === 'kegiatan' ? 'selected' : '' }}>Logbook / Kegiatan</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label-custom">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" class="form-control-custom" value="{{ old('tanggal', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
                    </div>

                    <div id="manualFieldsAbsensi" class="{{ $jenisLama === 'absensi' ? '' : 'hidden' }}">
                        <div class="row g-2">
                            <div class="col-6 form-group">
                                <label class="form-label-custom">Jam Masuk</label>
                                <input type="time" name="jam_masuk" class="form-control-custom" value="{{ old('jam_masuk') }}">
                            </div>
                            <div class="col-6 form-group">
                                <label class="form-label-custom">Jam Pulang</label>
                                <input type="time" name="jam_pulang" class="form-control-custom" value="{{ old('jam_pulang') }}">
                            </div>
                        </div>
                        <small class="text-muted d-block mb-3">Isi salah satu atau keduanya. Kosongkan jam yang tidak terlewat.</small>
                    </div>

                    <div id="manualFieldsKegiatan" class="{{ $jenisLama === 'kegiatan' ? '' : 'hidden' }}">
                        <div class="form-group">
                            <label class="form-label-custom">Deskripsi Kegiatan <span class="text-danger">*</span></label>
                            <textarea name="deskripsi" class="form-control-custom" rows="3" placeholder="Jelaskan kegiatan yang kamu lakukan hari itu...">{{ old('deskripsi') }}</textarea>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label-custom">Alasan <span class="text-danger">*</span></label>
                        <textarea name="alasan_terlambat" class="form-control-custom" rows="3" maxlength="1000" required
                            placeholder="Mengapa absensi dilakukan manual? Contoh: HP mati, GPS error, lupa absen karena rapat.">{{ old('alasan_terlambat') }}</textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label-custom">Bukti Lampiran (Opsional)</label>
                        <input type="file" name="bukti" class="form-control-custom" accept=".jpg,.jpeg,.png,.pdf">
                        <small class="text-muted">JPG, PNG, atau PDF, maksimal 2 MB.</small>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane me-2"></i> Kirim Pengajuan
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Riwayat Absensi Manual -->
    <div class="logbook-history-section">
        <div class="ui-card">
            <div class="section-header">
                <i class="fas fa-history"></i>
                <h5>Riwayat Absensi Manual</h5>
            </div>
            <div class="table-container">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Detail</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pengajuans as $p)
                            <tr>
                                <td data-label="Tanggal" class="w-nowrap fw-bold">
                                    {{ \Carbon\Carbon::parse($p->tanggal)->translatedFormat('d M Y') }}
                                    <span class="d-block small text-muted fw-normal">{{ $p->jenis === 'absensi' ? 'Absensi' : 'Logbook' }}</span>
                                </td>
                                <td data-label="Detail">
                                    @if ($p->jenis === 'absensi')
                                        <div class="small">
                                            Masuk <strong>{{ $p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '--:--' }}</strong>
                                            · Pulang <strong>{{ $p->jam_pulang ? substr($p->jam_pulang, 0, 5) : '--:--' }}</strong>
                                        </div>
                                    @else
                                        <div class="small">{{ \Illuminate\Support\Str::limit($p->deskripsi, 100) }}</div>
                                    @endif
                                    <div class="small text-muted mt-1">Alasan: {{ \Illuminate\Support\Str::limit($p->alasan_terlambat, 100) }}</div>
                                    @if ($p->status === 'rejected' && $p->catatan_pembimbing)
                                        <div class="mt-2 p-2 rounded-3 bg-light border-start border-3 border-danger small">
                                            <span class="text-danger fw-bold">Catatan pembimbing:</span> "{{ $p->catatan_pembimbing }}"
                                        </div>
                                    @endif
                                </td>
                                <td data-label="Status" class="text-center">
                                    @if ($p->status === 'valid')
                                        <span class="badge-ui badge-success" title="Disetujui"><i class="fas fa-check"></i></span>
                                    @elseif ($p->status === 'pending')
                                        <span class="badge-ui badge-warning" title="Menunggu persetujuan"><i class="fas fa-clock"></i></span>
                                    @else
                                        <span class="badge-ui badge-danger" title="Ditolak"><i class="fas fa-times"></i></span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-5 text-muted">Belum ada pengajuan absensi manual.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
