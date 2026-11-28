/**
 * Kamera + GPS untuk absensi siswa.
 *
 * Alur:
 * 1. Saat halaman dibuka, GPS langsung dipantau (watchPosition) dan statusnya ditampilkan.
 * 2. Siswa menekan "Buka Kamera" -> preview kamera depan (getUserMedia).
 * 3. "Ambil Foto" -> gambar diambil dari video, dikecilkan, disimpan sebagai Blob JPEG.
 * 4. Tombol absen baru aktif jika lokasi DAN foto sudah siap.
 *
 * Tidak ada pilihan unggah file/galeri. Server tetap memvalidasi ulang
 * (jam, radius, file) karena semua cek di browser bisa diakali.
 *
 * Modul ini membuka window.AbsensiKamera yang dipakai absensiKegiatan-siswa.js saat kirim.
 */
(function () {
    'use strict';

    const LEBAR_MAKS_FOTO = 1024; // px; cukup jelas untuk verifikasi, ukuran kecil
    const KUALITAS_JPEG = 0.8;

    const state = {
        lokasi: null, // { latitude, longitude, akurasi }
        foto: null,   // Blob JPEG
        stream: null,
    };

    let el = {};

    function setStatus(item, kondisi, teks) {
        if (!item) return;
        item.classList.remove('is-wait', 'is-ok', 'is-error');
        item.classList.add(kondisi);
        item.querySelector('span').textContent = teks;
    }

    function perbaruiTombolAbsen() {
        if (!el.tombolAbsen) return;
        const siap = state.lokasi !== null && state.foto !== null;
        el.tombolAbsen.disabled = !siap;
        el.tombolAbsen.setAttribute('aria-disabled', String(!siap));
    }

    // ---------- GPS ----------
    function mulaiGps() {
        if (!navigator.geolocation) {
            setStatus(el.statusLokasi, 'is-error', 'Browser tidak mendukung GPS. Gunakan Chrome/Firefox terbaru.');
            return;
        }

        navigator.geolocation.watchPosition(
            (pos) => {
                state.lokasi = {
                    latitude: pos.coords.latitude,
                    longitude: pos.coords.longitude,
                    akurasi: pos.coords.accuracy,
                };
                setStatus(el.statusLokasi, 'is-ok', `Lokasi siap (akurasi ±${Math.round(pos.coords.accuracy)} m)`);
                perbaruiTombolAbsen();
            },
            (err) => {
                const pesan = {
                    1: 'Izin lokasi ditolak. Izinkan lokasi untuk situs ini di pengaturan browser, lalu muat ulang halaman.',
                    2: 'Lokasi tidak dapat ditentukan. Pastikan GPS perangkat aktif.',
                    3: 'Mencari lokasi terlalu lama. Pastikan GPS aktif dan sinyal baik.',
                };
                // Kalau sebelumnya sudah dapat lokasi, error sesaat (mis. timeout) tidak membuang lokasi itu.
                if (state.lokasi === null || err.code === 1) {
                    state.lokasi = null;
                    setStatus(el.statusLokasi, 'is-error', pesan[err.code] || 'Gagal mengambil lokasi GPS.');
                    perbaruiTombolAbsen();
                }
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    }

    // ---------- Kamera ----------
    async function bukaKamera() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus(el.statusFoto, 'is-error', 'Browser tidak mendukung kamera. Gunakan Chrome/Firefox terbaru lewat HTTPS.');
            return;
        }

        el.btnBuka.disabled = true;
        try {
            state.stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } },
                audio: false,
            });
            el.video.srcObject = state.stream;
            await el.video.play();

            el.placeholder.hidden = true;
            el.hasil.hidden = true;
            el.video.hidden = false;
            el.btnBuka.hidden = true;
            el.btnUlangi.hidden = true;
            el.btnAmbil.hidden = false;
            setStatus(el.statusFoto, 'is-wait', 'Kamera aktif. Tekan "Ambil Foto".');
        } catch (err) {
            console.warn('Kamera error:', err);
            const pesan = err.name === 'NotAllowedError'
                ? 'Izin kamera ditolak. Izinkan kamera untuk situs ini di pengaturan browser.'
                : err.name === 'NotFoundError'
                    ? 'Kamera tidak ditemukan di perangkat ini.'
                    : 'Kamera tidak bisa dibuka. Tutup aplikasi lain yang memakai kamera, lalu coba lagi.';
            setStatus(el.statusFoto, 'is-error', pesan);
        } finally {
            el.btnBuka.disabled = false;
        }
    }

    function matikanKamera() {
        if (state.stream) {
            state.stream.getTracks().forEach((t) => t.stop());
            state.stream = null;
        }
        el.video.srcObject = null;
    }

    function ambilFoto() {
        const w = el.video.videoWidth;
        const h = el.video.videoHeight;
        if (!w || !h) {
            setStatus(el.statusFoto, 'is-error', 'Kamera belum siap. Tunggu sebentar lalu coba lagi.');
            return;
        }

        // Kecilkan ke lebar maksimal supaya ukuran file kecil.
        const skala = Math.min(1, LEBAR_MAKS_FOTO / w);
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(w * skala);
        canvas.height = Math.round(h * skala);
        canvas.getContext('2d').drawImage(el.video, 0, 0, canvas.width, canvas.height);

        canvas.toBlob((blob) => {
            if (!blob) {
                setStatus(el.statusFoto, 'is-error', 'Gagal memproses foto. Coba ambil ulang.');
                return;
            }
            state.foto = blob;

            if (el.hasil.src) URL.revokeObjectURL(el.hasil.src);
            el.hasil.src = URL.createObjectURL(blob);

            matikanKamera();
            el.video.hidden = true;
            el.hasil.hidden = false;
            el.btnAmbil.hidden = true;
            el.btnUlangi.hidden = false;
            setStatus(el.statusFoto, 'is-ok', `Foto siap (${Math.round(blob.size / 1024)} KB)`);
            perbaruiTombolAbsen();
        }, 'image/jpeg', KUALITAS_JPEG);
    }

    function ulangiFoto() {
        state.foto = null;
        perbaruiTombolAbsen();
        bukaKamera();
    }

    // ---------- Inisialisasi ----------
    document.addEventListener('DOMContentLoaded', () => {
        const wadah = document.getElementById('absenKamera');
        if (!wadah) return; // form absen tidak tampil (sudah absen / magang selesai)

        el = {
            video: document.getElementById('kameraVideo'),
            hasil: document.getElementById('kameraHasil'),
            placeholder: document.getElementById('kameraPlaceholder'),
            btnBuka: document.getElementById('btnBukaKamera'),
            btnAmbil: document.getElementById('btnAmbilFoto'),
            btnUlangi: document.getElementById('btnUlangiFoto'),
            statusLokasi: document.getElementById('statusLokasi'),
            statusFoto: document.getElementById('statusFoto'),
            peringatanHttps: document.getElementById('peringatanHttps'),
            tombolAbsen: wadah.closest('form')?.querySelector('button[type="submit"]'),
        };

        perbaruiTombolAbsen();

        // Kamera & GPS hanya jalan di HTTPS atau localhost.
        if (!window.isSecureContext) {
            el.peringatanHttps.hidden = false;
            setStatus(el.statusLokasi, 'is-error', 'GPS butuh koneksi HTTPS.');
            setStatus(el.statusFoto, 'is-error', 'Kamera butuh koneksi HTTPS.');
            el.btnBuka.disabled = true;
            return;
        }

        el.btnBuka.addEventListener('click', bukaKamera);
        el.btnAmbil.addEventListener('click', ambilFoto);
        el.btnUlangi.addEventListener('click', ulangiFoto);
        window.addEventListener('pagehide', matikanKamera);

        mulaiGps();
    });

    window.AbsensiKamera = {
        /** Data siap kirim, atau null jika lokasi/foto belum siap. */
        ambilData() {
            if (!state.lokasi || !state.foto) return null;
            return { ...state.lokasi, foto: state.foto };
        },
    };
})();
