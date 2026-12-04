/**
 * Pratinjau langsung template sertifikat: tulisan digeser/diubah mengikuti isian form.
 * Rumusnya sama dengan SertifikatPdf (posisi dalam persen halaman, ukuran huruf dalam poin).
 */
(function () {
    const preview = document.getElementById('sertPreview');
    const form = document.getElementById('formKolom');
    if (!preview || !form) return;

    const lebarHalamanPt = parseFloat(preview.dataset.lebarPt);
    const contoh = window.SERT_CONTOH || {};
    const fonts = window.SERT_FONT || {};

    function isiPenanda(teks) {
        return teks.replace(/\{([a-z_]+)\}/g, (m, k) => (k in contoh ? contoh[k] : m));
    }

    // Sama dengan SertifikatPdf::ukuranMuat(): kecilkan huruf kalau teks terlalu panjang untuk satu baris.
    function ukuranMuat(teks, ukuran, lebarPt, tebal) {
        const panjang = Math.max(1, [...teks].length);
        const muat = lebarPt / (panjang * (tebal ? 0.62 : 0.55));
        return Math.max(ukuran * 0.6, Math.min(ukuran, muat));
    }

    function nilai(kunci, nama) {
        return form.elements[`kolom[${kunci}][${nama}]`];
    }

    function gambar() {
        const skala = preview.clientWidth / lebarHalamanPt; // piksel per poin
        preview.querySelectorAll('.sert-teks').forEach((el) => {
            const kunci = el.dataset.kolom;
            const aktif = nilai(kunci, 'aktif').checked;
            const kapital = nilai(kunci, 'kapital').checked;
            const tebal = nilai(kunci, 'tebal').checked;
            const lebarPt = lebarHalamanPt * Math.min(100, Math.max(5, parseFloat(nilai(kunci, 'lebar').value) || 80)) / 100;

            let teks = isiPenanda(nilai(kunci, 'teks').value);
            if (kapital) teks = teks.toLocaleUpperCase('id');

            el.style.display = aktif && teks.trim() !== '' ? 'block' : 'none';
            el.textContent = teks;
            el.style.width = (lebarPt * skala) + 'px';
            el.style.left = ((parseFloat(nilai(kunci, 'x').value) || 0) / 100 * preview.clientWidth - lebarPt * skala / 2) + 'px';
            el.style.top = ((parseFloat(nilai(kunci, 'y').value) || 0) / 100 * preview.clientHeight) + 'px';
            el.style.fontSize = (ukuranMuat(teks, parseFloat(nilai(kunci, 'ukuran').value) || 24, lebarPt, tebal) * skala) + 'px';
            el.style.color = nilai(kunci, 'warna').value;
            el.style.fontWeight = tebal ? 'bold' : 'normal';
            el.style.fontStyle = nilai(kunci, 'miring').checked ? 'italic' : 'normal';
            el.style.fontFamily = `'${fonts[nilai(kunci, 'font').value] || 'Times New Roman'}', serif`;

            const kartu = form.querySelector(`[data-kolom-form="${kunci}"]`);
            if (kartu) kartu.classList.toggle('nonaktif', !aktif);
        });
    }

    form.addEventListener('input', gambar);
    form.addEventListener('change', gambar);
    window.addEventListener('resize', gambar);
    const img = preview.querySelector('img');
    if (img && !img.complete) img.addEventListener('load', gambar);
    gambar();
})();
