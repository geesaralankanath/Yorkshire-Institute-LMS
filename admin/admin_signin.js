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

    if (toggle && password) toggle.addEventListener('click', function () {
        const visible = password.type === 'text';
        password.type = visible ? 'password' : 'text';
        toggle.setAttribute('aria-pressed', String(!visible));
        toggle.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
        password.focus();
    });

    if (form && feedback) form.addEventListener('submit', function (event) {
        event.preventDefault();

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        feedback.textContent = 'Administrator authentication is not connected yet.';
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

    forgotForm.addEventListener('submit', function (event) {
        event.preventDefault();
        if (!forgotForm.checkValidity()) {
            forgotForm.reportValidity();
            return;
        }

        forgotFeedback.textContent = 'Password reset email delivery is not connected yet.';
    });
});
