/*
 * ============================================================================
 *  MODULE 9.0  Reports and Dashboard : bar graphs drawn with Chart.js
 * ============================================================================
 *  Used by : admin/index.php   (lk_9001 goals per match day)
 *            admin/reports.php (lk_9002 graph of the report)
 *  Loaded by includes/footer.php when the page sets $charts = true.
 *
 *  Every <canvas class="lk-chart" data-chart='{"labels":[...],"values":[...],
 *  "horizontal":false}'> on the page becomes a bar graph with one series in
 *  the LigaKita green. The value of each bar is written at its end, and
 *  pointing at a bar shows it in a tooltip.
 * ============================================================================
 */
(function () {
    if (typeof Chart === 'undefined') {
        return;
    }
    const green = getComputedStyle(document.documentElement).getPropertyValue('--lk-green').trim() || '#157347';
    const ink = '#495057';
    const grid = '#eceef1';

    // Writes the value at the end of each bar (selected labels: one number per bar).
    const valueLabels = {
        id: 'valueLabels',
        afterDatasetsDraw(chart) {
            const ctx = chart.ctx;
            const horizontal = chart.options.indexAxis === 'y';
            ctx.save();
            ctx.font = '600 12px system-ui, -apple-system, "Segoe UI", sans-serif';
            ctx.fillStyle = '#212529';
            chart.getDatasetMeta(0).data.forEach((bar, i) => {
                const v = chart.data.datasets[0].data[i];
                if (horizontal) {
                    ctx.textAlign = 'left';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(v, bar.x + 6, bar.y);
                } else {
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';
                    ctx.fillText(v, bar.x, bar.y - 4);
                }
            });
            ctx.restore();
        }
    };

    document.querySelectorAll('canvas.lk-chart').forEach(canvas => {
        const d = JSON.parse(canvas.dataset.chart);
        const valueAxis = { beginAtZero: true, grace: '12%', ticks: { precision: 0, color: ink }, grid: { color: grid }, border: { display: false } };
        const labelAxis = { ticks: { color: ink, autoSkip: false, maxRotation: 40 }, grid: { display: false } };
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: d.labels,
                datasets: [{ data: d.values, backgroundColor: green, hoverBackgroundColor: '#0f5132', borderRadius: 4, borderSkipped: 'start', maxBarThickness: d.horizontal ? 22 : 56 }]
            },
            options: {
                indexAxis: d.horizontal ? 'y' : 'x',
                maintainAspectRatio: false,
                animation: false,
                layout: { padding: { right: d.horizontal ? 28 : 0, top: 4 } },
                plugins: { legend: { display: false }, tooltip: { displayColors: false } },
                scales: d.horizontal ? { x: valueAxis, y: labelAxis } : { x: labelAxis, y: valueAxis }
            },
            plugins: [valueLabels]
        });
    });
})();
