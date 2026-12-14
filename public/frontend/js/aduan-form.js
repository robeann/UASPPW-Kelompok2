(() => {
    const { apiRequest } = window.WebBempAuth;
    const form = document.getElementById('feedbackForm');
    const info = document.getElementById('aduan-form-info');
    const tombol = form.querySelector('[type="submit"]');
    const pesanField = form.querySelectorAll('[data-aduan-error]');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        tombol.disabled = true;
        info.textContent = '';

        for (const pesan of pesanField) {
            pesan.textContent = '';
            form.elements[pesan.dataset.aduanError].removeAttribute('aria-invalid');
        }

        try {
            const fields = new FormData(form);
            fields.delete('_token');
            const data = await apiRequest(form.getAttribute('action'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(Object.fromEntries(fields)),
            });
            info.textContent = data.message || 'Aduan berhasil dikirim.';
            form.reset();
        } catch (error) {
            if (error.status === 429) {
                info.textContent = 'Terlalu banyak kiriman, coba lagi sebentar.';
                return;
            }

            info.textContent = error.message || 'Aduan gagal dikirim. Coba lagi sebentar.';
            if (error.status === 422) {
                for (const pesan of pesanField) {
                    const field = pesan.dataset.aduanError;
                    const detail = error.errors[field]?.[0];

                    if (detail) {
                        pesan.textContent = detail;
                        form.elements[field].setAttribute('aria-invalid', 'true');
                    }
                }
            }
        } finally {
            tombol.disabled = false;
        }
    });
})();
