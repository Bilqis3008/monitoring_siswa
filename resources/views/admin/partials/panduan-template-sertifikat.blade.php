{{-- Panduan untuk admin baru: mana yang digambar di template, mana yang diisi sistem --}}
<div class="izin-card mb-3">
    <h5 class="izin-card__title">Panduan Membuat Template</h5>
    <div class="row g-3">
        <div class="col-lg-6">
            <p class="small mb-2">
                Template adalah <strong>satu gambar sertifikat yang sudah jadi, tetapi bagian nama, predikat, dan tanggal dikosongkan</strong>.
                Bagian kosong itu diisi sistem untuk setiap peserta.
            </p>
            <table class="table table-sm table-bordered small mb-2">
                <thead class="table-light">
                    <tr><th class="w-50">Anda tulis di gambar</th><th>Diisi otomatis (jangan ditulis)</th></tr>
                </thead>
                <tbody>
                    <tr><td>Logo, bingkai, latar, hiasan</td><td>Nama peserta</td></tr>
                    <tr><td>Judul, mis. "SERTIFIKAT"</td><td>Predikat dari pembimbing</td></tr>
                    <tr><td>"Diberikan kepada" dan kalimat keterangan magang</td><td>Tanggal mulai dan selesai magang</td></tr>
                    <tr><td>Jabatan, tanda tangan, nama dan NIP pejabat</td><td>Bisa ditambahkan lewat penanda: NISN, sekolah, nilai rata-rata, nama pembimbing</td></tr>
                </tbody>
            </table>
            <ol class="small mb-0 ps-3">
                <li>Buat desain ukuran A4 (mis. di Canva, Word, atau PowerPoint), lalu simpan sebagai PNG atau JPG.</li>
                <li>Kosongkan ruang di tengah untuk nama, predikat, dan tanggal. Pakai latar terang di bagian itu karena tulisan sistem berwarna hitam.</li>
                <li>Unggah, geser posisi tulisan bila perlu, <strong>Simpan</strong>, lalu cek <strong>Pratinjau PDF</strong>.</li>
            </ol>
        </div>
        <div class="col-lg-6">
            <div class="small fw-semibold mb-1">Contoh hasil jadi (kotak kuning = diisi sistem)</div>
            <a href="{{ asset('assets/img/sertifikat/contoh-hasil.png') }}" target="_blank">
                <img src="{{ asset('assets/img/sertifikat/contoh-hasil.png') }}" alt="Contoh sertifikat dengan bagian yang diisi sistem ditandai kuning" class="img-fluid border rounded">
            </a>
            <div class="small fw-semibold mt-3 mb-1">Contoh template siap unggah</div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ asset('assets/img/sertifikat/contoh-template-klasik.png') }}" download class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-download me-1"></i> Contoh 1 (klasik)
                </a>
                <a href="{{ asset('assets/img/sertifikat/contoh-template-biru.png') }}" download class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-download me-1"></i> Contoh 2 (biru)
                </a>
            </div>
            <div class="form-text">Kotak "LOGO", "tanda tangan", dan nama pejabat hanya penanda. Ganti dengan yang resmi sebelum dipakai sungguhan.</div>
        </div>
    </div>
</div>

