(() => {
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
            const response = await fetch(form.getAttribute('action'), {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify(Object.fromEntries(new FormData(form))),
            });

            if (response.status === 429) {
                info.textContent = 'Terlalu banyak kiriman, coba lagi sebentar.';
                return;
            }

            const data = await response.json();
            info.textContent = data.message || 'Aduan gagal dikirim.';

            if (response.status === 201) {
                form.reset();
            }

            if (response.status === 422) {
                for (const pesan of pesanField) {
                    const field = pesan.dataset.aduanError;
                    const error = data.errors?.[field]?.[0];

                    if (error) {
                        pesan.textContent = error;
                        form.elements[field].setAttribute('aria-invalid', 'true');
                    }
                }
            }
        } catch {
            info.textContent = 'Aduan gagal dikirim. Coba lagi sebentar.';
        } finally {
            tombol.disabled = false;
        }
    });
})();
