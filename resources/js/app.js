const toggle = document.getElementById('sidebar-toggle');
const sidebar = document.getElementById('sidebar');

if (toggle && sidebar) {
    const desktop = window.matchMedia('(min-width: 64rem)');

    function setCollapsed(collapsed) {
        const label = collapsed ? 'Desplegar menú lateral' : 'Plegar menú lateral';
        sidebar.parentElement.classList.toggle('is-collapsed', collapsed);
        sidebar.inert = collapsed;
        toggle.setAttribute('aria-expanded', String(!collapsed));
        toggle.setAttribute('aria-label', label);
        toggle.title = label;
        toggle.firstElementChild.textContent = collapsed ? '›' : '‹';
    }

    toggle.addEventListener('click', () => setCollapsed(!sidebar.inert));
    desktop.addEventListener('change', () => setCollapsed(false));
}
