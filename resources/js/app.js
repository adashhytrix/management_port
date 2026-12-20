import './bootstrap';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

if (document.querySelector('[data-dashboard-chart]')) {
    import('./dashboard')
        .then(({ renderDashboardCharts }) => renderDashboardCharts())
        .catch((error) => console.error('Unable to load dashboard charts:', error));
}
