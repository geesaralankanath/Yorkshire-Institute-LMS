
//sign in form validation and password toggle

document.addEventListener('DOMContentLoaded', function () {
    const password = document.getElementById('password');
    const toggle = document.getElementById('passwordToggle');
    const form = document.getElementById('signinForm');

    toggle.addEventListener('click', function () {
        const showing = password.type === 'text';
        password.type = showing ? 'password' : 'text';
        toggle.setAttribute('aria-pressed', String(!showing));
        toggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
        password.focus();
    });

    form.addEventListener('submit', function (event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
        }
    });
});

//reset password form validation

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('resetForm');
    const password = document.getElementById('newPassword');
    const confirmation = document.getElementById('confirmPassword');
    const submit = document.getElementById('resetSubmit');
    const toggle = document.getElementById('passwordToggle');

    const rules = [
        { element: document.getElementById('ruleLength'), passes: value => value.length >= 8, active: value => value.length > 0 },
        { element: document.getElementById('ruleCapital'), passes: value => /[A-Z]/.test(value), active: value => value.length > 0 },
        { element: document.getElementById('ruleSymbol'), passes: value => /[\d\p{P}\p{S}]/u.test(value), active: value => value.length > 0 },
        { element: document.getElementById('ruleMatch'), passes: (value, confirmationValue) => value.length > 0 && value === confirmationValue, active: (value, confirmationValue) => confirmationValue.length > 0 }
    ];

    // Function to check password rules and update the UI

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
        event.preventDefault();
        checkPasswords();
        if (submit.disabled) return;

        let feedback = form.querySelector('.reset-feedback');
        if (!feedback) {
            feedback = document.createElement('p');
            feedback.className = 'reset-feedback';
            feedback.setAttribute('role', 'status');
            form.appendChild(feedback);
        }
        feedback.textContent = 'Password reset is not connected to an account service yet.';
    });
});

