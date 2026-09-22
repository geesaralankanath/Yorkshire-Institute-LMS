
//sign in form validation and password toggle

document.addEventListener('DOMContentLoaded', function () {
    const password = document.getElementById('password');
    const toggle = document.getElementById('passwordToggle');
    const submitButton = document.getElementById('signinButton');

    if (!password || !toggle || !submitButton) return;

    toggle.addEventListener('click', function () {
        const showing = password.type === 'text';
        password.type = showing ? 'password' : 'text';
        toggle.setAttribute('aria-pressed', String(!showing));
        toggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
        password.focus();
    });

    submitButton.addEventListener('click', function () {
        signin();
    });
});

//reset password form validation

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('resetForm');
    const password = document.getElementById('newPassword');
    const confirmation = document.getElementById('confirmPassword');
    const submit = document.getElementById('resetSubmit');
    const toggle = document.getElementById('passwordToggle');

    if (!form || !password || !confirmation || !submit || !toggle) return;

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

async function signin() {
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const rememberInput = document.getElementById('remember');
    const submitButton = document.getElementById('signinButton');

    const email = emailInput.value.trim();
    const password = passwordInput.value;
    const remember = rememberInput.checked ? '1' : '0';

    if (email === '' || password === '') {
        alert('Please enter your email and password.');
        return;
    }

    submitButton.disabled = true;
    submitButton.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch('process/sign-in-process.php', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body: new URLSearchParams({ email, password, remember })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            alert(result.message || 'Unable to sign in. Please try again.');
            return;
        }

        window.location.assign(result.redirect || 'index.php');
    } catch (error) {
        alert('Unable to sign in. Please try again.');
        console.error('Sign-in error:', error);
    } finally {
        submitButton.disabled = false;
        submitButton.removeAttribute('aria-busy');
    }
}
