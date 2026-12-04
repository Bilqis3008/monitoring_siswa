/**
 * Tab "Absensi Manual" di halaman Absensi & Kegiatan:
 * menampilkan kolom jam (absensi) atau deskripsi (logbook) sesuai jenis yang dipilih.
 */
document.addEventListener('DOMContentLoaded', function () {
    const jenis = document.getElementById('manualJenis');
    const fieldsAbsensi = document.getElementById('manualFieldsAbsensi');
    const fieldsKegiatan = document.getElementById('manualFieldsKegiatan');
    const deskripsi = document.querySelector('#formAbsensiManual textarea[name="deskripsi"]');

    if (!jenis || !fieldsAbsensi || !fieldsKegiatan) return;

    function terapkan() {
        fieldsAbsensi.classList.toggle('hidden', jenis.value !== 'absensi');
        fieldsKegiatan.classList.toggle('hidden', jenis.value !== 'kegiatan');
        if (deskripsi) deskripsi.required = jenis.value === 'kegiatan';
    }

    jenis.addEventListener('change', terapkan);
    terapkan();
});
