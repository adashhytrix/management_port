import Chart from 'chart.js/auto';

export function renderDashboardCharts() {
    window.Chart = Chart;
    document.querySelectorAll('[data-dashboard-chart]').forEach((canvas) => {
        const labels = JSON.parse(canvas.dataset.labels);
        const values = JSON.parse(canvas.dataset.values);

        if (canvas.dataset.dashboardChart === 'trend') {
            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: canvas.dataset.series,
                        data: values,
                        backgroundColor: '#5375df',
                        hoverBackgroundColor: '#325bd4',
                        borderRadius: 5,
                        maxBarThickness: 36,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: '#728096' } },
                        y: { beginAtZero: true, ticks: { precision: 0, color: '#728096' }, grid: { color: '#eef1f6' }, border: { display: false } },
                    },
                },
            });
        } else if (canvas.dataset.dashboardChart === 'status') {
            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{ data: values, backgroundColor: ['#45ae82', '#dce4ef'], borderWidth: 0, spacing: 3 }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: { legend: { display: false } },
                },
            });
        }
    });
}
