{{-- Panduan untuk admin baru: gambar template hanya latar, semua tulisan diisi sistem --}}
<div class="izin-card mb-3">
    <h5 class="izin-card__title">Panduan Membuat Template</h5>
    <p class="small">
        <strong>Gambar yang diunggah hanya latarnya: logo, bingkai, dan hiasan.</strong>
        Jangan menulis judul, nama, kalimat, tanggal, atau tanda tangan di gambar, karena semuanya sudah diisi sistem
        (teksnya bisa diubah di Data Master → Sertifikat).
    </p>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="small fw-semibold mb-1">1. Yang Anda unggah</div>
            <img src="{{ asset('assets/img/sertifikat/contoh-template-bps.jpg') }}" alt="Contoh latar sertifikat berisi logo dan bingkai tanpa tulisan" class="img-fluid border rounded">
        </div>
        <div class="col-md-6">
            <div class="small fw-semibold mb-1">2. Hasil sertifikatnya</div>
            <img src="{{ asset('assets/img/sertifikat/contoh-hasil.png') }}" alt="Contoh sertifikat jadi setelah sistem mengisi tulisan" class="img-fluid border rounded">
        </div>
    </div>
    <ul class="small ps-3">
        <li>Ukuran A4 mendatar, simpan sebagai PNG atau JPG.</li>
        <li>Logo diletakkan di bagian atas (kira-kira seperempat tinggi halaman).</li>
        <li>Bagian tengah sampai bawah dibiarkan kosong dan terang untuk tulisan.</li>
    </ul>
    <div class="small fw-semibold mb-2">Contoh template siap unggah</div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ asset('assets/img/sertifikat/contoh-template-bps.jpg') }}" download="contoh-template-bps.jpg" class="btn btn-primary">
            <i class="fas fa-download me-1"></i> Unduh Contoh 1 (BPS)
        </a>
        <a href="{{ asset('assets/img/sertifikat/contoh-template-biru.png') }}" download="contoh-template-biru.png" class="btn btn-primary">
            <i class="fas fa-download me-1"></i> Unduh Contoh 2 (Biru)
        </a>
    </div>
</div>
