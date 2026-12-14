document.querySelectorAll('[data-checkin]').forEach(function (form) {
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const button = form.querySelector('button');
        const status = form.querySelector('[role="status"]');
        button.disabled = true;
        status.textContent = 'Checking in…';
        try {
            const response = await fetch('attendance.php', {
                method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            status.textContent = result.message;
            if (response.ok && result.success) {
                window.location.reload();
                return;
            }
        } catch {
            status.textContent = 'Could not confirm attendance. Refresh to check your record.';
        }
        button.disabled = false;
    });
});
