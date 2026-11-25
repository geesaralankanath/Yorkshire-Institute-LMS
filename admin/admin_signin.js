document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('adminSigninForm');
    const password = document.getElementById('adminPassword');
    const toggle = document.getElementById('adminPasswordToggle');
    const feedback = document.getElementById('adminSigninFeedback');
    const forgotLink = document.getElementById('adminForgotPasswordLink');
    const forgotModal = document.getElementById('adminForgotPasswordModal');
    const forgotClose = document.getElementById('adminForgotModalClose');
    const forgotReturn = document.getElementById('adminForgotModalReturn');
    const forgotForm = document.getElementById('adminForgotPasswordForm');
    const forgotEmail = document.getElementById('adminForgotEmail');
    const forgotFeedback = document.getElementById('adminForgotModalFeedback');
    const submitButton = form ? form.querySelector('button[type="submit"]') : null;

    if (toggle && password) toggle.addEventListener('click', function () {
        const visible = password.type === 'text';
        password.type = visible ? 'password' : 'text';
        toggle.setAttribute('aria-pressed', String(!visible));
        toggle.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
        password.focus();
    });

    if (form && feedback && submitButton) form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        feedback.textContent = '';
        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch('process/signin-process.php', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: new URLSearchParams({
                    email: form.elements.email.value.trim(),
                    password: form.elements.password.value,
                    remember: form.elements.remember.checked ? '1' : '0'
                })
            });

            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error('The server returned an invalid response.');
            }

            const result = await response.json();

            if (!response.ok || !result.success) {
                feedback.textContent = result.message || 'Unable to sign in. Please try again.';
                return;
            }

            feedback.textContent = result.message || 'Sign-in successful.';
            window.location.assign(result.redirect || 'index.php');
        } catch (error) {
            feedback.textContent = 'Unable to sign in. Please try again.';
            console.error('Administrator sign-in error:', error);
        } finally {
            submitButton.disabled = false;
            submitButton.removeAttribute('aria-busy');
        }
    });

    if (!forgotLink || !forgotModal || !forgotClose || !forgotReturn || !forgotForm || !forgotEmail || !forgotFeedback) return;

    forgotLink.addEventListener('click', function (event) {
        event.preventDefault();
        forgotEmail.value = document.getElementById('adminEmail').value.trim();
        forgotFeedback.textContent = '';
        document.body.classList.add('modal-open');
        forgotModal.showModal();
        window.setTimeout(function () {
            forgotEmail.focus();
        }, 0);
    });

    function closeForgotModal() {
        forgotModal.close();
    }

    forgotClose.addEventListener('click', closeForgotModal);
    forgotReturn.addEventListener('click', closeForgotModal);

    forgotModal.addEventListener('click', function (event) {
        if (event.target === forgotModal) closeForgotModal();
    });

    forgotModal.addEventListener('close', function () {
        document.body.classList.remove('modal-open');
        forgotLink.focus();
    });

    const forgotSubmitButton = forgotForm.querySelector('button[type="submit"]');

    forgotForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!forgotForm.checkValidity()) {
            forgotForm.reportValidity();
            return;
        }

        forgotFeedback.textContent = '';
        if (forgotSubmitButton) {
            forgotSubmitButton.disabled = true;
            forgotSubmitButton.setAttribute('aria-busy', 'true');
        }

        try {
            const response = await fetch('process/forgot-password-process.php', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: new URLSearchParams({
                    email: forgotEmail.value.trim(),
                    csrf_token: forgotForm.elements.csrf_token.value
                })
            });

            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error('The server returned an invalid response.');
            }

            const result = await response.json();
            if (!response.ok || !result.success) {
                forgotFeedback.textContent = result.message || 'Unable to send reset instructions. Please try again later.';
                return;
            }

            forgotFeedback.textContent = result.message;
        } catch (error) {
            forgotFeedback.textContent = 'Unable to send reset instructions. Please try again later.';
            console.error('Administrator password reset request failed:', error);
        } finally {
            if (forgotSubmitButton) {
                forgotSubmitButton.disabled = false;
                forgotSubmitButton.removeAttribute('aria-busy');
            }
        }
    });
});
