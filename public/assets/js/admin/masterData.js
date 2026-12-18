document.addEventListener('DOMContentLoaded', function() {
    const container = document.querySelector('.management-container');
    const activeTab = container ? container.dataset.activeTab : null;

    // Edit Sekolah Modal
    document.querySelectorAll('.btn-edit-sekolah').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            document.getElementById('formEditSekolah').action = `${window.BASE_URL}/admin/sekolah/${id}`;
            document.getElementById('edit_sekolah_npsn').value = this.getAttribute('data-npsn');
            document.getElementById('edit_sekolah_nama').value = this.getAttribute('data-nama');
            document.getElementById('edit_sekolah_jenjang').value = this.getAttribute('data-jenjang');
            document.getElementById('edit_sekolah_status').value = this.getAttribute('data-status');
            document.getElementById('edit_sekolah_alamat').value = this.getAttribute('data-alamat');
        });
    });

    // Edit Periode Modal (Safely guarded)
    const formEditPeriode = document.getElementById('formEditPeriode');
    if (formEditPeriode) {
        document.querySelectorAll('.btn-edit-periode').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                formEditPeriode.action = `${window.BASE_URL}/admin/periode/${id}`;
                const elTahun = document.getElementById('edit_ta_tahun');
                if (elTahun) elTahun.value = this.getAttribute('data-tahun');
                const elMulai = document.getElementById('edit_ta_mulai');
                if (elMulai) elMulai.value = this.getAttribute('data-mulai');
                const elSelesai = document.getElementById('edit_ta_selesai');
                if (elSelesai) elSelesai.value = this.getAttribute('data-selesai');
                const elStatus = document.getElementById('edit_ta_status');
                if (elStatus) elStatus.value = this.getAttribute('data-status');
            });
        });
    }

    // Edit Prodi Modal
    document.querySelectorAll('.btn-edit-prodi').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            document.getElementById('formEditProdi').action = `${window.BASE_URL}/admin/prodi/${id}`;
            document.getElementById('edit_prodi_nama').value = this.getAttribute('data-nama');
            document.getElementById('edit_prodi_jenjang').value = this.getAttribute('data-jenjang');
            document.getElementById('edit_prodi_warna').value = this.getAttribute('data-warna');
            document.getElementById('edit_prodi_urutan').value = this.getAttribute('data-urutan');
            document.getElementById('edit_prodi_aktif').value = this.getAttribute('data-aktif');
        });
    });

    // Handle active tab from session or local storage
    if(activeTab) {
        const tabId = activeTab + "-tab";
        const tabTrigger = document.getElementById(tabId);
        if(tabTrigger) {
            const tab = new bootstrap.Tab(tabTrigger);
            tab.show();
        }
    }
});

// Misi Field Logic
window.addMisiField = function() {
    const container = document.getElementById('misi-container');
    if (!container) return;
    const itemCount = container.querySelectorAll('.misi-item-premium').length + 1;
    
    const html = `
        <div class="d-flex misi-item-premium mb-3">
            <div class="misi-number">${itemCount}</div>
            <textarea name="misi[]" class="misi-textarea" rows="2" placeholder="Tuliskan misi..."></textarea>
            <div class="d-flex align-items-center px-2 border-start">
                <button type="button" class="btn-remove-misi" onclick="this.closest('.misi-item-premium').remove(); updateMisiNumbers();" title="Hapus Misi">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
        </div>
    `;
    
    container.insertAdjacentHTML('beforeend', html);
    updateMisiNumbers();
};

window.updateMisiNumbers = function() {
    const container = document.getElementById('misi-container');
    if (!container) return;
    const items = container.querySelectorAll('.misi-item-premium');
    items.forEach((item, index) => {
        item.querySelector('.misi-number').innerText = (index + 1);
    });
};
