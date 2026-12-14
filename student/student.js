
//sign in form validation and password toggle

document.addEventListener('DOMContentLoaded', function () {
    const password = document.getElementById('password');
    const toggle = document.getElementById('passwordToggle');
    const submitButton = document.getElementById('signinButton');
    const form = document.getElementById('signinForm');

    if (!password || !toggle || !submitButton || !form) return;

    toggle.addEventListener('click', function () {
        const showing = password.type === 'text';
        password.type = showing ? 'password' : 'text';
        toggle.setAttribute('aria-pressed', String(!showing));
        toggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
        password.focus();
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        const feedback = document.getElementById('signinFeedback');
        const remember = document.getElementById('remember');

        if (!feedback || !remember) return;

        feedback.textContent = '';
        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch('process/sign-in-process.php', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: new URLSearchParams({
                    email: form.elements.email.value.trim(),
                    password: form.elements.password.value,
                    remember: remember.checked ? '1' : '0',
                    csrf_token: form.elements.csrf_token.value
                }),
                credentials: 'same-origin',
                cache: 'no-store'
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
            console.error('Student sign-in error:', error);
        } finally {
            submitButton.disabled = false;
            submitButton.removeAttribute('aria-busy');
        }
    });
});
// Responsive forgot-password dialog

document.addEventListener('DOMContentLoaded', function () {
    const link = document.getElementById('forgotPasswordLink');
    const modal = document.getElementById('forgotPasswordModal');
    const closeButton = document.getElementById('forgotModalClose');
    const returnButton = document.getElementById('forgotModalReturn');
    const form = document.getElementById('forgotPasswordForm');
    const email = document.getElementById('forgotEmail');
    const signinEmail = document.getElementById('email');
    const feedback = document.getElementById('forgotModalFeedback');

    if (!link || !modal || !closeButton || !returnButton || !form || !email || !feedback) return;

    function openModal(event) {
        event.preventDefault();
        email.value = signinEmail ? signinEmail.value.trim() : '';
        feedback.textContent = '';
        document.body.classList.add('modal-open');
        modal.showModal();
        window.setTimeout(function () {
            email.focus();
        }, 0);
    }

    function closeModal() {
        modal.close();
    }

    link.addEventListener('click', openModal);
    closeButton.addEventListener('click', closeModal);
    returnButton.addEventListener('click', closeModal);

    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeModal();
    });

    modal.addEventListener('close', function () {
        document.body.classList.remove('modal-open');
        link.focus();
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        const submitButton = form.querySelector('button[type="submit"]');
        const submitLabel = submitButton && submitButton.querySelector('[data-reset-link-label]');
        const loader = submitButton && submitButton.querySelector('[data-reset-link-loader]');
        const submitIcon = submitButton && submitButton.querySelector('[data-reset-link-icon]');
        feedback.textContent = '';
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
        }
        if (submitLabel) submitLabel.textContent = 'Sending...';
        if (loader) loader.hidden = false;
        if (submitIcon) submitIcon.hidden = true;
        feedback.textContent = 'Sending reset link...';

        try {
            const response = await fetch('process/forgot-password-process.php', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                credentials: 'same-origin',
                cache: 'no-store',
                body: new URLSearchParams(new FormData(form))
            });
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error('The server returned an invalid response.');
            }

            const result = await response.json();
            if (!response.ok || !result.success) {
                feedback.textContent = result.message || 'Unable to send reset instructions. Please try again later.';
                return;
            }

            feedback.textContent = result.message || 'If the account exists, reset instructions were sent.';
            if (result.success) {
                form.reset();
                email.value = '';
            }
        } catch (error) {
            feedback.textContent = 'Unable to send reset instructions right now. Please try again.';
            console.error('Student password recovery request failed:', error);
        } finally {
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.removeAttribute('aria-busy');
            }
            if (submitLabel) submitLabel.textContent = 'Send Reset Link';
            if (loader) loader.hidden = true;
            if (submitIcon) submitIcon.hidden = false;
        }
    });
});

// IT Helpdesk contact dialog

document.addEventListener('DOMContentLoaded', function () {
    const link = document.getElementById('itHelpdeskLink');
    const modal = document.getElementById('helpdeskModal');
    const closeButton = document.getElementById('helpdeskModalClose');

    if (!link || !modal || !closeButton) return;

    function closeHelpdeskModal() {
        modal.classList.add('hidden');
        document.body.classList.remove('modal-open');
        link.focus();
    }

    link.addEventListener('click', function (event) {
        event.preventDefault();
        modal.classList.remove('hidden');
        document.body.classList.add('modal-open');
        closeButton.focus();
    });

    closeButton.addEventListener('click', closeHelpdeskModal);
    modal.querySelectorAll('[data-helpdesk-close]').forEach(function (closeControl) {
        closeControl.addEventListener('click', closeHelpdeskModal);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeHelpdeskModal();
    });
});

//reset password form validation

document.addEventListener('DOMContentLoaded', function () {
    const resetCodeInput = document.getElementById('resetVerificationCode');
    if (resetCodeInput) {
        resetCodeInput.addEventListener('input', function () {
            resetCodeInput.value = resetCodeInput.value.replace(/[^A-Za-z0-9]/g, '').toUpperCase().slice(0, 8);
        });
    }

    const resetCodeForm = document.getElementById('resetCodeForm');
    if (resetCodeForm) {
        resetCodeForm.addEventListener('submit', function () {
            const button = resetCodeForm.querySelector('button[type="submit"]');
            if (!button) return;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.textContent = 'Verifying code...';
        });
    }

    const form = document.getElementById('resetForm');
    const password = document.getElementById('newPassword');
    const confirmation = document.getElementById('confirmPassword');
    const submit = document.getElementById('resetSubmit');
    const toggle = document.getElementById('passwordToggle');
    const successAlert = document.getElementById('resetSuccessAlert');
    const successClose = document.getElementById('resetSuccessClose');
    let successTimeout;

    if (!form || !password || !confirmation || !submit || !toggle || !successAlert || !successClose) return;

    const rules = [
        { element: document.getElementById('ruleLength'), passes: value => value.length >= 8, active: value => value.length > 0 },
        { element: document.getElementById('ruleCapital'), passes: value => /[A-Z]/.test(value), active: value => value.length > 0 },
        { element: document.getElementById('ruleSymbol'), passes: value => /[\d\p{P}\p{S}]/u.test(value), active: value => value.length > 0 },
        { element: document.getElementById('ruleMatch'), passes: (value, confirmationValue) => value.length > 0 && value === confirmationValue, active: (value, confirmationValue) => confirmationValue.length > 0 }
    ];

    // function to check password rules and update the UI

    function checkPasswords() {
        const value = password.value;
        const confirmationValue = confirmation.value;
        const valid = rules.map(rule => {
            const passed = rule.passes(value, confirmationValue);
            rule.element.classList.toggle('met', passed);
            rule.element.classList.toggle('not-met', rule.active(value, confirmationValue) && !passed);
            return passed;
        });

        submit.disabled = !valid.every(Boolean);
    }

    password.addEventListener('input', checkPasswords);
    confirmation.addEventListener('input', checkPasswords);

    toggle.addEventListener('click', function () {
        const visible = password.type === 'text';
        password.type = visible ? 'password' : 'text';
        toggle.setAttribute('aria-pressed', String(!visible));
        toggle.setAttribute('aria-label', visible ? 'Show new password' : 'Hide new password');
        password.focus();
    });

    form.addEventListener('submit', function (event) {
        checkPasswords();
        if (!form.checkValidity() || submit.disabled) {
            event.preventDefault();
            form.reportValidity();
            return;
        }
        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
    });

    successClose.addEventListener('click', function () {
        successAlert.hidden = true;
        window.clearTimeout(successTimeout);
    });
});
