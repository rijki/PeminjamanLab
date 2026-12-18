/**
 * Grafik admin: Dashboard & Laporan Statistik (Chart.js, lewat Vite — bukan CDN).
 * Chart.js dimuat terpisah (dynamic import) hanya saat Dashboard dibuka, supaya halaman lain tetap ringan.
 * Satu seri per grafik → satu warna Marian, tanpa legenda; angka lengkap ada di tooltip & tabel.
 * Jenis: 'area' untuk tren waktu (per bulan), 'batang' untuk perbandingan antar-alat (horizontal/vertikal).
 */
const BIRU = '#263C92'; // marian-800
const GRID = '#EEF1FB'; // marian-50, garis bantu samar
const TEKS = '#4863C4'; // marian-500

function opsi(horizontal, satuan) {
    const sumbuNilai = { beginAtZero: true, ticks: { precision: 0, color: TEKS }, grid: { color: GRID }, border: { display: false } };
    const sumbuLabel = { ticks: { color: TEKS }, grid: { display: false }, border: { display: false } };
    if (!horizontal) {
        // Batang vertikal: nama alat panjang dipendekkan di sumbu; nama lengkap tetap tampil di tooltip
        sumbuLabel.ticks.callback = function (v) {
            const teks = String(this.getLabelForValue(v));
            return teks.length > 14 ? `${teks.slice(0, 13)}…` : teks;
        };
        sumbuLabel.ticks.maxRotation = 45;
    }

    return {
        indexAxis: horizontal ? 'y' : 'x',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#131E4A',
                padding: 10,
                displayColors: false,
                callbacks: { label: (ctx) => `${horizontal ? ctx.parsed.x : ctx.parsed.y} ${satuan}` },
            },
        },
        scales: horizontal ? { x: sumbuNilai, y: sumbuLabel } : { x: sumbuLabel, y: sumbuNilai },
    };
}

function area(nilai) {
    // Garis tren dengan isian lembut di bawahnya; titik tiap bulan supaya nilai mudah ditunjuk
    return [{ data: nilai, borderColor: BIRU, backgroundColor: 'rgba(38, 60, 146, 0.12)', fill: true, tension: 0.3, cubicInterpolationMode: 'monotone', // monotone: kurva tidak turun di bawah 0
        borderWidth: 2, pointRadius: 3, pointHoverRadius: 5, pointBackgroundColor: BIRU }];
}

function batang(nilai) {
    // Batang tipis dengan ujung data membulat 4px
    return [{ data: nilai, backgroundColor: BIRU, hoverBackgroundColor: '#1E2F72', borderRadius: 4, borderSkipped: 'start', maxBarThickness: 28 }];
}

/**
 * Grafik generik: daftar = [{ ref, label, nilai, jenis: 'area'|'batang', horizontal, satuan }].
 * Dipakai Dashboard (per bulan, Most Borrowed, frekuensi) dan Laporan Statistik Pemakaian.
 * Canvas dicari lewat x-ref; grafik yang canvas-nya tidak ada (data kosong) dilewati.
 */
export default (daftar) => ({
    async init() {
        const { Chart, BarController, BarElement, LineController, LineElement, PointElement, Filler, CategoryScale, LinearScale, Tooltip } = await import('chart.js');
        Chart.register(BarController, BarElement, LineController, LineElement, PointElement, Filler, CategoryScale, LinearScale, Tooltip);

        for (const g of daftar) {
            const kanvas = this.$refs[g.ref];
            if (!kanvas) continue;
            const garis = g.jenis === 'area';
            new Chart(kanvas, {
                type: garis ? 'line' : 'bar',
                data: { labels: g.label, datasets: garis ? area(g.nilai) : batang(g.nilai) },
                options: opsi(!garis && !!g.horizontal, g.satuan),
            });
        }
    },
});
