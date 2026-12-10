{{-- Daftar logbook seluruh peserta bimbingan di halaman Persetujuan. --}}
@if ($logbooks->isEmpty())
    <div class="empty-state">
        <div class="empty-icon-wrapper">
            <i class="fas fa-book-open"></i>
        </div>
        <h6 class="empty-title">Tidak ada data</h6>
        <p class="empty-subtitle">Belum ada logbook dengan filter yang dipilih.</p>
    </div>
@else
    <div class="scrollable-table">
        <table class="premium-table">
            <thead>
                <tr>
                    <th class="col-student">Siswa & Tanggal</th>
                    <th class="col-reason">Kegiatan</th>
                    <th class="col-status">Status</th>
                    <th class="col-action">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($logbooks as $log)
                    <tr class="table-row">
                        <td class="cell-student">
                            <div class="student-profile">
                                <div class="avatar-wrapper">
                                    {{ strtoupper(substr($log->siswa->nama, 0, 1)) }}
                                </div>
                                <div class="student-info">
                                    <div class="student-name">{{ $log->siswa->nama }}</div>
                                    <a class="student-nisn" href="{{ route('pembimbing.logbook', $log->nisn) }}">Lihat semua logbook</a>
                                </div>
                            </div>
                            <div class="timestamp-info">
                                <i class="fas fa-calendar-day"></i> {{ \Carbon\Carbon::parse($log->tanggal)->translatedFormat('d M Y') }}
                            </div>
                        </td>

                        <td class="cell-reason">
                            <div class="reason-box">{{ $log->kegiatan }}</div>
                            @if ($log->foto)
                                <a href="{{ asset('storage/'.$log->foto) }}" target="_blank" class="attachment-link">
                                    <i class="fas fa-paperclip"></i> Lihat Bukti
                                </a>
                            @endif
                            @if ($log->catatan_pembimbing)
                                <div class="small mt-1">Catatan: {{ $log->catatan_pembimbing }}</div>
                            @endif
                        </td>

                        <td class="cell-status">
                            @if ($log->status === 'verified')
                                <div class="status-pill state-valid"><i class="fas fa-check-circle"></i>Disetujui</div>
                            @elseif ($log->status === 'rejected')
                                <div class="status-pill state-rejected"><i class="fas fa-times-circle"></i>Ditolak</div>
                            @else
                                <div class="status-pill state-pending"><i class="fas fa-hourglass-half"></i>Pending</div>
                            @endif
                        </td>

                        <td class="cell-action">
                            @if ($log->status === 'pending')
                                <div class="action-group">
                                    <form action="{{ route('pembimbing.logbook.validasi', $log->id_kegiatan) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="status" value="verified">
                                        <button type="submit" class="btn-icon-success" title="Setujui logbook">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>

                                    <form action="{{ route('pembimbing.logbook.validasi', $log->id_kegiatan) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="status" value="rejected">
                                        <input type="hidden" name="catatan_pembimbing" value="">
                                        <button type="submit" class="btn-icon-danger" title="Tolak logbook"
                                            onclick="var c = prompt('Catatan untuk peserta (boleh dikosongkan):'); if (c === null) { return false; } this.form.catatan_pembimbing.value = c.trim(); return true;">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                </div>
                            @else
                                <span class="text-completed">Selesai</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
