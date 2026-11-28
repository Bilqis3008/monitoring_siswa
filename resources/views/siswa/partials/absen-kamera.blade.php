{{--
    Kamera + status lokasi untuk absen (logika di assets/js/siswa/absensi-kamera.js).
    Dipakai form absen masuk & pulang; hanya satu yang tampil per halaman, jadi id unik.
    Parameter: $label (judul di atas kamera)
--}}
<div class="absen-kamera" id="absenKamera">
    <label class="form-label-custom">{{ $label }}</label>

    <div class="absen-kamera__frame">
        <video id="kameraVideo" autoplay playsinline muted hidden></video>
        <img id="kameraHasil" alt="Hasil foto absensi" hidden>
        <div id="kameraPlaceholder" class="absen-kamera__placeholder">
            <i class="fas fa-camera"></i>
            <span>Kamera belum aktif</span>
        </div>
    </div>

    <div class="absen-kamera__aksi">
        <button type="button" id="btnBukaKamera" class="btn-kamera btn-kamera--utama">
            <i class="fas fa-video"></i> Buka Kamera
        </button>
        <button type="button" id="btnAmbilFoto" class="btn-kamera btn-kamera--utama" hidden>
            <i class="fas fa-camera"></i> Ambil Foto
        </button>
        <button type="button" id="btnUlangiFoto" class="btn-kamera" hidden>
            <i class="fas fa-rotate-right"></i> Ulangi
        </button>
    </div>

    <ul class="absen-status" aria-live="polite">
        <li id="statusLokasi" class="absen-status__item is-wait">
            <i class="fas fa-location-dot"></i> <span>Mencari lokasi GPS...</span>
        </li>
        <li id="statusFoto" class="absen-status__item is-wait">
            <i class="fas fa-camera"></i> <span>Foto belum diambil</span>
        </li>
    </ul>

    <div id="peringatanHttps" class="absen-peringatan" hidden>
        <i class="fas fa-triangle-exclamation"></i>
        Halaman ini tidak dibuka lewat HTTPS, sehingga browser memblokir kamera dan GPS.
        Buka lewat alamat <b>https://</b> atau <b>localhost</b>.
    </div>

    <small class="text-muted d-block mt-2">
        <i class="fas fa-info-circle me-1"></i> Tombol absen aktif setelah lokasi dan foto siap.
    </small>
</div>
