document.addEventListener('DOMContentLoaded', function () {
    const codeForm = document.getElementById('adminResetCodeForm');
    const codeInput = document.getElementById('adminResetCode');
    const verifyStep = document.getElementById('adminVerifyStep');
    const passwordStep = document.getElementById('adminPasswordStep');
    const backButton = document.getElementById('adminResetBack');
    const feedback = document.getElementById('adminResetFeedback');
    const stepIndicators = Array.from(document.querySelectorAll('[data-reset-step-indicator]'));
    const passwordInput = document.getElementById('adminNewPassword');
    const confirmInput = document.getElementById('adminConfirmPassword');
    const passwordToggle = document.getElementById('adminNewPasswordToggle');
    const resetForm = document.getElementById('adminResetPasswordForm');
    const resetButton = document.getElementById('adminResetSubmit');

    function showStep(step) {
        if (!verifyStep || !passwordStep) return;
        const verificationVisible = step === 'verify';
        verifyStep.hidden = !verificationVisible;
        passwordStep.hidden = verificationVisible;
        stepIndicators.forEach(function (indicator) {
            indicator.classList.toggle('is-active', indicator.dataset.resetStepIndicator === step);
        });
        if (feedback) {
            feedback.textContent = '';
            feedback.classList.remove('reset-error');
        }
    }

    if (codeInput) {
        codeInput.addEventListener('input', function () {
            codeInput.value = codeInput.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 8);
        });
    }

    if (codeForm && codeInput) {
        codeForm.addEventListener('submit', function (event) {
            event.preventDefault();
            const code = codeInput.value.trim();
            if (!/^(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{8}$/.test(code)) {
                if (feedback) {
                    feedback.textContent = 'Enter an 8-character code containing uppercase letters and numbers.';
                    feedback.classList.add('reset-error');
                }
                codeInput.focus();
                return;
            }

            if (feedback) {
                feedback.textContent = '';
                feedback.classList.remove('reset-error');
            }
            codeForm.submit();
        });
    }

    if (backButton) {
        backButton.addEventListener('click', function () {
            showStep('verify');
            if (codeInput) codeInput.focus();
        });
    }

    if (passwordToggle && passwordInput) {
        passwordToggle.addEventListener('click', function () {
            const showing = passwordInput.type === 'text';
            passwordInput.type = showing ? 'password' : 'text';
            passwordToggle.setAttribute('aria-pressed', String(!showing));
            passwordToggle.setAttribute('aria-label', showing ? 'Show new password' : 'Hide new password');
            passwordInput.focus();
        });
    }

    function updatePasswordRequirements() {
        if (!passwordInput || !confirmInput || !resetButton) return;
        const password = passwordInput.value;
        const rules = [
            [document.getElementById('adminRuleLength'), password.length >= 8],
            [document.getElementById('adminRuleCapital'), /[A-Z]/.test(password)],
            [document.getElementById('adminRuleSymbol'), /[\d\p{P}\p{S}]/u.test(password)],
            [document.getElementById('adminRuleMatch'), password.length > 0 && password === confirmInput.value]
        ];

        let allRulesPassed = true;
        rules.forEach(function (rule) {
            if (!rule[0]) return;
            rule[0].classList.toggle('met', rule[1]);
            rule[0].classList.toggle('not-met', password.length > 0 && !rule[1]);
            if (!rule[1]) allRulesPassed = false;
        });
        resetButton.disabled = !allRulesPassed;
    }

    if (passwordInput && confirmInput) {
        passwordInput.addEventListener('input', updatePasswordRequirements);
        confirmInput.addEventListener('input', updatePasswordRequirements);
    }

    if (resetForm && feedback) {
        resetForm.addEventListener('submit', function (event) {
            updatePasswordRequirements();
            if (resetButton && !resetButton.disabled) {
                feedback.textContent = '';
                feedback.classList.remove('reset-error');
                return;
            }
            event.preventDefault();
            feedback.textContent = 'Meet all password requirements before continuing.';
            feedback.classList.add('reset-error');
        });
    }
});
