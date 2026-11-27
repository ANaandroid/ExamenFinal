import { createChart } from './chart-theme';

/**
 * Gráficos de la pantalla de reportes. Cada <canvas data-chart="..."> lee sus
 * datos del JSON en <script id="report-data">.
 */
const dataElement = document.getElementById('report-data');

if (dataElement) {
    const data = JSON.parse(dataElement.textContent);
    const palette = ['#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#6b7280', '#0ea5e9', '#a855f7'];
    const base = { responsive: true, maintainAspectRatio: false };

    const configs = {
        ingresos: (rows) => ({
            type: 'bar',
            data: {
                labels: rows.map((r) => r[0]),
                datasets: [{ label: `Ingresos (${data.currency})`, data: rows.map((r) => r[1]), backgroundColor: palette[0] }],
            },
            options: { ...base, scales: { y: { beginAtZero: true } } },
        }),
        'citas-por-estado': (rows) => ({
            type: 'doughnut',
            data: { labels: rows.map((r) => r[0]), datasets: [{ data: rows.map((r) => r[1]), backgroundColor: palette }] },
            options: base,
        }),
        servicios: (rows) => ({
            type: 'bar',
            data: { labels: rows.map((r) => r[0]), datasets: [{ label: 'Citas', data: rows.map((r) => r[1]), backgroundColor: palette[1] }] },
            options: { ...base, indexAxis: 'y', scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } },
        }),
        especies: (rows) => ({
            type: 'pie',
            data: { labels: rows.map((r) => r[0]), datasets: [{ data: rows.map((r) => r[1]), backgroundColor: palette }] },
            options: base,
        }),
    };

    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const key = canvas.dataset.chart;
        createChart(canvas, configs[key](data.reports[key]));
    });
}
