document.documentElement.classList.add('admin-theme-ready');

function applyAdminTheme(theme) {
    const resolvedTheme = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', resolvedTheme);
    document.documentElement.style.colorScheme = resolvedTheme;
}

let savedTheme = 'light';
try {
    savedTheme = localStorage.getItem('yorkshire-admin-theme') === 'dark' ? 'dark' : 'light';
} catch (error) {
    savedTheme = 'light';
}
applyAdminTheme(savedTheme);

document.addEventListener('DOMContentLoaded', function () {
    const notificationButton = document.getElementById('adminNotificationButton');
    if (!notificationButton) return;

    const existingToggle = document.getElementById('adminThemeToggle');
    if (existingToggle) existingToggle.remove();

    const toggle = document.createElement('button');
    toggle.id = 'adminThemeToggle';
    toggle.type = 'button';
    toggle.className = 'admin-icon-button admin-theme-toggle';

    function syncThemeToggle() {
        const dark = document.documentElement.getAttribute('data-theme') === 'dark';
        toggle.innerHTML = dark
            ? '<span class="admin-theme-icon" aria-hidden="true">&#9728;</span>'
            : '<span class="admin-theme-icon" aria-hidden="true">&#9790;</span>';
        toggle.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
        toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
        toggle.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
    }

    toggle.addEventListener('click', function () {
        const dark = document.documentElement.getAttribute('data-theme') === 'dark';
        const nextTheme = dark ? 'light' : 'dark';
        applyAdminTheme(nextTheme);
        try {
            localStorage.setItem('yorkshire-admin-theme', nextTheme);
        } catch (error) {
            // Theme switching still works for the current page.
        }
        window.dispatchEvent(new CustomEvent('yorkshire-theme-change', { detail: { theme: nextTheme } }));
        syncThemeToggle();
    });

    syncThemeToggle();
    notificationButton.parentElement.insertAdjacentElement('beforebegin', toggle);
});
