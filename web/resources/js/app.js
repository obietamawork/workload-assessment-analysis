// Panel "Analisis AI" di dashboard: selama run berjalan, status diambil tiap 3 detik
// dan ditulis dengan textContent (bukan innerHTML), jadi teks apa pun tampil sebagai teks.
// Setelah run selesai, halaman dimuat ulang untuk menampilkan hasilnya.
const panel = document.querySelector('[data-analysis-panel]');

if (panel) {
    const url = panel.dataset.statusUrl;
    const active = panel.dataset.active === '1';

    const render = (state) => {
        for (const element of panel.querySelectorAll('[data-field]')) {
            const value = state[element.dataset.field];
            element.textContent = value === null || value === undefined || value === '' ? '—' : String(value);
        }

        const progress = panel.querySelector('progress');
        if (progress) {
            progress.max = Math.max(Number(state.total_steps) || 1, 1);
            progress.value = Number(state.done_steps) || 0;
        }

        const button = panel.querySelector('[data-analysis-button]');
        if (button) {
            button.disabled = Boolean(state.active);
        }
    };

    const poll = async () => {
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });

            if (response.ok) {
                const state = await response.json();
                render(state);

                if (!state.active) {
                    window.location.reload();
                    return;
                }
            }
        } catch {
            // Jaringan putus sesaat: coba lagi di putaran berikutnya.
        }

        setTimeout(poll, 3000);
    };

    if (active) {
        setTimeout(poll, 3000);
    }
}
