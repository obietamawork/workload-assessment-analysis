import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    Legend,
    LinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, Legend, LinearScale, Tooltip);

// Warna dan huruf diambil dari token tema (app.css), jadi grafik sama dengan bagian lain halaman.
// Nilai cadangan dipakai kalau token tidak terbaca. Biru dan oranye: palet tervalidasi, aman untuk buta warna.
const token = (name, fallback) => getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
const SERIES = [token('--color-beban', '#2a78d6'), token('--color-hemat', '#eb6834')];
const TEXT = token('--color-muted', '#5b6b7f');
const GRID = token('--color-line', '#d9e0e8');
Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;

// Grafik membaca datanya dari atribut data-chart (JSON yang sudah di-escape server),
// jadi tidak ada script inline dan CSP tetap ketat.
for (const canvas of document.querySelectorAll('canvas[data-chart]')) {
    let config;
    try {
        config = JSON.parse(canvas.dataset.chart);
    } catch {
        continue; // data rusak: lewati; angka yang sama tetap ada di tabel halaman
    }

    const horizontal = Boolean(config.horizontal);
    const decimals = Number(config.decimals) || 0;
    const format = (value) => Number(value).toLocaleString('id-ID', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: config.labels,
            datasets: config.datasets.map((dataset, index) => ({
                ...dataset,
                backgroundColor: SERIES[index] ?? SERIES[0],
                borderRadius: 4,
                borderSkipped: 'start',
                maxBarThickness: 28,
            })),
        },
        options: {
            indexAxis: horizontal ? 'y' : 'x',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: config.datasets.length > 1,
                    position: 'bottom',
                    labels: { color: TEXT, boxWidth: 12, boxHeight: 12 },
                },
                tooltip: {
                    callbacks: {
                        label: (context) => `${context.dataset.label}: ${format(horizontal ? context.parsed.x : context.parsed.y)}`,
                    },
                },
            },
            scales: {
                x: { beginAtZero: true, grid: { display: horizontal, color: GRID }, ticks: { color: TEXT } },
                y: { beginAtZero: true, grid: { display: !horizontal, color: GRID }, ticks: { color: TEXT } },
            },
        },
    });
}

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

            // Sesi habis (401/419, atau dialihkan ke halaman login): muat ulang supaya pengguna diarahkan login.
            if (response.redirected || response.status === 401 || response.status === 419) {
                window.location.reload();
                return;
            }

            const isJson = (response.headers.get('Content-Type') || '').includes('application/json');

            if (response.ok && isJson) {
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

// Menu lipat di HP memakai <details>, jadi tetap bisa dibuka dan ditutup tanpa JavaScript.
// Skrip ini hanya menambah dua cara menutup yang biasa diharapkan: tombol Escape dan klik di luar menu.
const mobileMenu = document.querySelector('[data-mobile-menu]');

if (mobileMenu) {
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobileMenu.open) {
            mobileMenu.open = false;
            mobileMenu.querySelector('summary')?.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (mobileMenu.open && !mobileMenu.contains(event.target)) {
            mobileMenu.open = false;
        }
    });
}
