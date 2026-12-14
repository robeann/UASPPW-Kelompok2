(() => {
    const { apiRequest } = window.WebBempAuth;
    const panel = document.getElementById('aduan-panel');
    const info = document.getElementById('aduan-admin-info');
    const kategori = document.getElementById('aduan-kategori');
    const filterStatus = document.getElementById('aduan-status-filter');
    const tabel = document.getElementById('aduan-rows');
    const editor = document.getElementById('aduan-editor');
    const form = document.getElementById('aduan-editor-form');
    const infoEditor = document.getElementById('aduan-editor-info');
    const batal = document.getElementById('aduan-editor-cancel');
    const simpan = form.querySelector('[type="submit"]');
    const tanggal = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' });
    const labelStatus = { masuk: 'Masuk', diproses: 'Diproses', selesai: 'Selesai' };
    let aduanDipilih;
    let nomorPermintaan = 0;

    async function muatAduan(pesanSukses = '') {
        const permintaan = ++nomorPermintaan;
        const filter = new URLSearchParams();
        const kategoriAktif = kategori.querySelector('[aria-pressed="true"]').dataset.kategori;
        if (kategoriAktif) {
            filter.set('kategori', kategoriAktif);
        }
        if (filterStatus.value) {
            filter.set('status', filterStatus.value);
        }

        info.textContent = 'Memuat aduan...';
        tabel.replaceChildren();

        try {
            const { data: daftar } = await apiRequest('/api/aduan' + (filter.size ? '?' + filter : ''));

            if (permintaan !== nomorPermintaan) {
                return;
            }

            panel.hidden = false;
            info.textContent = [pesanSukses, daftar.length ? '' : 'Belum ada aduan.'].filter(Boolean).join(' ');

            for (const aduan of daftar) {
                const baris = tabel.insertRow();
                const nilai = [
                    tanggal.format(new Date(aduan.created_at)),
                    aduan.kategori,
                    aduan.nama || 'Anonim',
                    aduan.pesan,
                    labelStatus[aduan.status],
                ];

                // Isi aduan ditampilkan sebagai teks agar HTML kiriman tidak dijalankan.
                for (const kolom of nilai) {
                    baris.insertCell().textContent = kolom;
                }

                const edit = document.createElement('button');
                edit.type = 'button';
                edit.className = 'staf-outline-btn';
                edit.textContent = 'Edit';
                edit.addEventListener('click', () => {
                    aduanDipilih = aduan;
                    form.elements.status.value = aduan.status;
                    form.elements.tanggapan.value = aduan.tanggapan ?? '';
                    infoEditor.textContent = '';
                    editor.showModal();
                });
                baris.insertCell().append(edit);
            }
        } catch (error) {
            if (permintaan === nomorPermintaan) {
                panel.hidden = error.status === 403 || panel.hidden;
                info.textContent = error.message || 'Gagal memuat aduan.';
            }
        }
    }

    kategori.addEventListener('click', (event) => {
        const tombol = event.target.closest('[data-kategori]');
        if (!tombol) {
            return;
        }

        for (const pilihan of kategori.querySelectorAll('[data-kategori]')) {
            pilihan.classList.toggle('active', pilihan === tombol);
            pilihan.setAttribute('aria-pressed', pilihan === tombol);
        }

        muatAduan();
    });
    filterStatus.addEventListener('change', () => muatAduan());
    batal.addEventListener('click', () => editor.close());
    editor.addEventListener('cancel', (event) => {
        if (simpan.disabled) {
            event.preventDefault();
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        simpan.disabled = true;
        batal.disabled = true;
        infoEditor.textContent = '';
        const data = { status: form.elements.status.value };
        const tanggapan = form.elements.tanggapan.value.trim();
        if (tanggapan !== (aduanDipilih.tanggapan ?? '')) {
            data.tanggapan = tanggapan;
        }

        try {
            await apiRequest('/api/aduan/' + aduanDipilih.id_kritik_saran, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data),
            });

            editor.close();
            await muatAduan('Aduan berhasil diperbarui.');
        } catch (error) {
            if (error.status === 403) {
                editor.close();
                panel.hidden = true;
                info.textContent = error.message;
                return;
            }

            infoEditor.textContent = Object.values(error.errors || {}).flat()[0] || error.message || 'Gagal memperbarui aduan.';
        } finally {
            simpan.disabled = false;
            batal.disabled = false;
        }
    });

    muatAduan();
})();
