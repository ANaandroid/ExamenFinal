import { createChart } from './chart-theme';

/**
 * Curva de peso de la mascota. Lee los puntos de data-points del canvas:
 * [{ date: 'dd/mm/aaaa', weight: 12.4 }, ...]
 */
const canvas = document.getElementById('weight-chart');

if (canvas) {
    const points = JSON.parse(canvas.dataset.points);

    createChart(canvas, {
        type: 'line',
        data: {
            labels: points.map((p) => p.date),
            datasets: [{
                label: 'Peso (kg)',
                data: points.map((p) => p.weight),
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79, 70, 229, 0.15)',
                fill: true,
                tension: 0.3,
                pointRadius: 4,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { title: { display: true, text: 'kg' } } },
        },
    });
}
