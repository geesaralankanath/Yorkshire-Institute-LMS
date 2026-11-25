(function () {
    const storageKey = 'yorkshire-admin-theme';

    function applyTheme(theme) {
        const resolvedTheme = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', resolvedTheme);
        document.documentElement.style.colorScheme = resolvedTheme;
        syncToggle(resolvedTheme);
    }

    function syncToggle(theme) {
        const toggle = document.getElementById('studentThemeToggle');
        if (!toggle) return;

        const dark = theme === 'dark';
        toggle.innerHTML = dark
            ? '<span class="admin-theme-icon" aria-hidden="true">&#9728;</span>'
            : '<span class="admin-theme-icon" aria-hidden="true">&#9790;</span>';
        toggle.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
        toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
        toggle.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
    }

    let savedTheme = 'light';
    try {
        savedTheme = localStorage.getItem(storageKey) === 'dark' ? 'dark' : 'light';
    } catch (error) {
        savedTheme = 'light';
    }
    applyTheme(savedTheme);

    document.addEventListener('DOMContentLoaded', function () {
        const notificationButton = document.getElementById('notificationButton');
        if (!notificationButton || document.getElementById('studentThemeToggle')) return;

        const toggle = document.createElement('button');
        toggle.id = 'studentThemeToggle';
        toggle.type = 'button';
        toggle.className = 'admin-icon-button admin-theme-toggle';
        toggle.addEventListener('click', function () {
            const nextTheme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            applyTheme(nextTheme);
            try {
                localStorage.setItem(storageKey, nextTheme);
            } catch (error) {
                // Theme switching remains active for the current page.
            }
            window.dispatchEvent(new CustomEvent('yorkshire-theme-change', { detail: { theme: nextTheme } }));
        });

        notificationButton.parentElement.insertAdjacentElement('beforebegin', toggle);
        syncToggle(document.documentElement.getAttribute('data-theme'));
    });

    window.addEventListener('yorkshire-theme-change', function (event) {
        if (event.detail && event.detail.theme) applyTheme(event.detail.theme);
    });

    window.addEventListener('storage', function (event) {
        if (event.key === storageKey) applyTheme(event.newValue);
    });
})();
