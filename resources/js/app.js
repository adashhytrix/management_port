import './bootstrap';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

document.querySelectorAll('[data-sidebar-section]').forEach((toggle) => {
    const key = `sidebar:${toggle.dataset.sidebarSection}`;
    const panel = document.getElementById(toggle.dataset.sidebarSection);
    const hasActiveItem = Boolean(panel?.querySelector('.nav-link.active'));
    const storedState = localStorage.getItem(key);

    if (!hasActiveItem && storedState === 'open') {
        panel?.classList.add('show');
        toggle.setAttribute('aria-expanded', 'true');
    } else if (!hasActiveItem && storedState === 'closed') {
        panel?.classList.remove('show');
        toggle.setAttribute('aria-expanded', 'false');
    }

    panel?.addEventListener('shown.bs.collapse', () => {
        localStorage.setItem(key, 'open');
        toggle.setAttribute('aria-expanded', 'true');
    });
    panel?.addEventListener('hidden.bs.collapse', () => {
        localStorage.setItem(key, 'closed');
        toggle.setAttribute('aria-expanded', 'false');
    });
});

document.querySelectorAll('[data-demo-workspace]').forEach((workspace) => {
    const roles = [...workspace.querySelectorAll('[data-demo-role]')];
    const panels = [...workspace.querySelectorAll('[data-demo-panel]')];

    roles.forEach((role) => {
        role.addEventListener('click', () => {
            roles.forEach((item) => {
                const selected = item === role;
                item.classList.toggle('active', selected);
                item.setAttribute('aria-selected', String(selected));
            });

            panels.forEach((panel) => {
                panel.hidden = panel.dataset.demoPanel !== role.dataset.demoRole;
            });
        });
    });
});

if (document.querySelector('[data-dashboard-chart]')) {
    import('./dashboard')
        .then(({ renderDashboardCharts }) => renderDashboardCharts())
        .catch((error) => console.error('Unable to load dashboard charts:', error));
}
