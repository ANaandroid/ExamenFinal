import Chart from 'chart.js/auto';

/**
 * Colores de Chart.js según el tema (claro u oscuro). Cada gráfico se
 * registra aquí para repintarse cuando cambia el tema.
 */
const charts = new Set();

function palette() {
    const dark = document.documentElement.classList.contains('dark');

    return {
        text: dark ? '#d1d5db' : '#4b5563',
        grid: dark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.06)',
        border: dark ? '#1f2937' : '#ffffff',
    };
}

function applyDefaults() {
    const colors = palette();
    Chart.defaults.color = colors.text;
    Chart.defaults.borderColor = colors.grid;
    Chart.defaults.font.family = 'Figtree, ui-sans-serif, system-ui, sans-serif';

    return colors;
}

function restyle(chart, colors) {
    Object.values(chart.options.scales ?? {}).forEach((scale) => {
        scale.ticks = { ...scale.ticks, color: colors.text };
        scale.grid = { ...scale.grid, color: colors.grid };
        if (scale.title) scale.title.color = colors.text;
    });
    if (chart.options.plugins?.legend?.labels) chart.options.plugins.legend.labels.color = colors.text;
    // Separación de las porciones en gráficos circulares.
    if (['pie', 'doughnut'].includes(chart.config.type)) {
        chart.data.datasets.forEach((dataset) => { dataset.borderColor = colors.border; });
    }
    chart.update('none');
}

export function createChart(canvas, config) {
    const colors = applyDefaults();
    // Sin animación inicial: el gráfico se dibuja completo de inmediato (también al imprimir).
    const chart = new Chart(canvas, { ...config, options: { ...config.options, animation: false } });
    restyle(chart, colors);
    charts.add(chart);

    return chart;
}

window.addEventListener('vetcare:theme', () => {
    const colors = applyDefaults();
    charts.forEach((chart) => restyle(chart, colors));
});
