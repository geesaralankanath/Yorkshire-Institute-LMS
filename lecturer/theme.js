(function () {
    const key = 'yorkshire-lecturer-theme';
    const root = document.documentElement;
    let toggle;

    function readTheme() {
        try {
            return localStorage.getItem(key) || localStorage.getItem('yorkshire-admin-theme');
        } catch {
            return null;
        }
    }

    function applyTheme(theme) {
        const dark = theme === 'dark';
        root.dataset.theme = dark ? 'dark' : 'light';
        root.style.colorScheme = root.dataset.theme;
        if (!toggle) return;

        toggle.firstElementChild.textContent = dark ? '☀' : '☾';
        toggle.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
        toggle.setAttribute('aria-label', toggle.title);
        toggle.setAttribute('aria-pressed', String(dark));
    }

    applyTheme(readTheme());

    document.addEventListener('DOMContentLoaded', function () {
        const bell = document.getElementById('lecturerNotificationButton');
        const signIn = document.querySelector('.signin-panel');
        if (!bell && !signIn) return;

        toggle = document.createElement('button');
        toggle.id = 'lecturerThemeToggle';
        toggle.type = 'button';
        toggle.className = 'admin-icon-button admin-theme-toggle';
        const icon = document.createElement('span');
        icon.className = 'admin-theme-icon';
        icon.setAttribute('aria-hidden', 'true');
        toggle.appendChild(icon);
        applyTheme(root.dataset.theme);

        toggle.addEventListener('click', function () {
            applyTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
            try {
                localStorage.setItem(key, root.dataset.theme);
            } catch {
                // The toggle still works when browser storage is disabled.
            }
        });

        if (bell) {
            const anchor = bell.parentElement.classList.contains('relative') ? bell.parentElement : bell;
            anchor.before(toggle);
        } else {
            signIn.prepend(toggle);
        }
    });

    window.addEventListener('storage', function (event) {
        if (event.key === key || event.key === null) applyTheme(readTheme());
    });
})();
