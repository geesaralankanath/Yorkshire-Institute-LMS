(function () {
    if (!document.body.classList.contains('admin-settings-page')) return;

    const endpoint = 'process/settings-process.php';
    const adminId = document.body.dataset.adminId;
    const saveButton = document.getElementById('saveSettingsButton');
    const pageFeedback = document.getElementById('settingsPageFeedback');
    const accountForm = document.getElementById('settingsAccountForm');
    const passwordForm = document.getElementById('settingsPasswordForm');
    const accountFeedback = document.getElementById('settingsAccountFeedback');
    const securityFeedback = document.getElementById('settingsSecurityFeedback');
    const notificationInputs = Array.from(document.querySelectorAll('[data-notification-setting]'));
    const notificationStorageKey = 'yorkshire-admin-notifications-' + adminId + '-v1';
    let loadedProfile = null;
    let saving = false;

    function setFeedback(element, message, isError) {
        element.textContent = message;
        element.classList.remove('hidden', 'text-[#397050]', 'text-[#a94f55]');
        element.classList.add(isError ? 'text-[#a94f55]' : 'text-[#397050]');
    }

    function clearFeedback(element) {
        element.textContent = '';
        element.classList.add('hidden');
        element.classList.remove('text-[#397050]', 'text-[#a94f55]');
    }

    async function request(method, values) {
        const options = {
            method: method,
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        };
        if (method === 'POST') {
            options.headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
            options.body = new URLSearchParams(values).toString();
        }

        const response = await fetch(endpoint, options);
        let payload;
        try {
            payload = await response.json();
        } catch (error) {
            throw new Error('The server returned an invalid response.');
        }
        if (!response.ok || !payload.success) {
            throw new Error(payload.message || 'The settings request could not be completed.');
        }
        if (payload.csrfToken) {
            document.querySelectorAll('input[name="csrf_token"]').forEach(function (input) {
                input.value = payload.csrfToken;
            });
        }
        return payload;
    }

    function showPageFeedback(message, isError) {
        setFeedback(pageFeedback, message, isError);
        pageFeedback.className = 'mt-4 rounded-lg border px-4 py-3 text-[10px] ' +
            (isError
                ? 'border-[#ead1d1] bg-[#fbf4f4] text-[#a94f55]'
                : 'border-[#c9e2d2] bg-[#f0f8f3] text-[#397050]');
    }

    function applyProfile(profile) {
        loadedProfile = profile;
        accountForm.elements.first_name.value = profile.firstName;
        accountForm.elements.last_name.value = profile.lastName;
        accountForm.elements.email.value = profile.email;
        accountForm.elements.phone.value = profile.phone || '';
        document.getElementById('settingsAccountDisplayName').textContent =
            [profile.firstName, profile.lastName].filter(Boolean).join(' ');
        document.getElementById('settingsAccountEmailPreview').textContent = profile.email;
        saveButton.disabled = false;
    }

    function loadNotificationPreferences() {
        try {
            const saved = localStorage.getItem(notificationStorageKey);
            if (!saved) return;

            const preferences = JSON.parse(saved);
            notificationInputs.forEach(function (input) {
                if (typeof preferences[input.dataset.notificationSetting] === 'boolean') {
                    input.checked = preferences[input.dataset.notificationSetting];
                }
            });
        } catch (error) {
            showPageFeedback('Browser notification preferences could not be loaded.', true);
        }
    }

    function updateSaveButton() {
        const activeTab = document.querySelector('[data-settings-tab].is-active');
        const activePanel = activeTab
            ? document.querySelector('[data-settings-panel="' + activeTab.dataset.settingsTab + '"]')
            : null;
        if (!activeTab || !activePanel) return;

        const actions = {
            account: 'Save Profile',
            notifications: 'Save Preferences',
            security: 'Change Password'
        };
        saveButton.innerHTML = '<span class="text-[16px] leading-none" aria-hidden="true">&#10003;</span> ' +
            (actions[activeTab.dataset.settingsTab] || 'Read Only');
        saveButton.disabled = saving ||
            !actions[activeTab.dataset.settingsTab] ||
            (activeTab.dataset.settingsTab === 'account' && !loadedProfile);
    }

    async function saveProfile() {
        if (!accountForm.checkValidity()) {
            accountForm.reportValidity();
            return;
        }

        const values = Object.fromEntries(new FormData(accountForm).entries());
        values.action = 'profile';
        saving = true;
        saveButton.disabled = true;
        clearFeedback(accountFeedback);
        try {
            const payload = await request('POST', values);
            applyProfile(payload.profile);
            accountForm.elements.current_password.value = '';
            setFeedback(accountFeedback, payload.message, false);
            showPageFeedback(payload.message, false);
        } catch (error) {
            setFeedback(accountFeedback, error.message, true);
            showPageFeedback(error.message, true);
        } finally {
            saving = false;
            updateSaveButton();
        }
    }

    function saveNotificationPreferences() {
        const preferences = {};
        notificationInputs.forEach(function (input) {
            preferences[input.dataset.notificationSetting] = input.checked;
        });

        try {
            localStorage.setItem(notificationStorageKey, JSON.stringify(preferences));
            showPageFeedback('Notification preferences saved in this browser.', false);
        } catch (error) {
            showPageFeedback('Browser storage is unavailable; preferences were not saved.', true);
        }
    }

    async function changePassword() {
        if (!passwordForm.checkValidity()) {
            passwordForm.reportValidity();
            return;
        }

        const values = Object.fromEntries(new FormData(passwordForm).entries());
        values.action = 'password';
        saving = true;
        saveButton.disabled = true;
        clearFeedback(securityFeedback);
        try {
            const payload = await request('POST', values);
            passwordForm.reset();
            setFeedback(securityFeedback, payload.message, false);
            showPageFeedback(payload.message, false);
        } catch (error) {
            setFeedback(securityFeedback, error.message, true);
            showPageFeedback(error.message, true);
        } finally {
            saving = false;
            updateSaveButton();
        }
    }

    document.querySelectorAll('[data-settings-tab]').forEach(function (tab) {
        tab.addEventListener('click', function () {
            window.setTimeout(updateSaveButton, 0);
        });
    });

    saveButton.addEventListener('click', function () {
        const activeTab = document.querySelector('[data-settings-tab].is-active');
        if (!activeTab || saving) return;

        if (activeTab.dataset.settingsTab === 'account') saveProfile();
        else if (activeTab.dataset.settingsTab === 'notifications') saveNotificationPreferences();
        else if (activeTab.dataset.settingsTab === 'security') changePassword();
    });

    async function loadSettings() {
        try {
            const payload = await request('GET');
            applyProfile(payload.profile);
            document.getElementById('settingsPortalStatus').textContent = 'Operational';
            document.getElementById('settingsPortalStatus').className = 'text-[#397050]';
            document.getElementById('settingsDatabaseStatus').textContent = payload.databaseStatus;
            document.getElementById('settingsDatabaseStatus').className = 'text-[#397050]';
            document.getElementById('settingsServerTimezone').textContent = payload.timezone;
            clearFeedback(pageFeedback);
            loadNotificationPreferences();
        } catch (error) {
            document.getElementById('settingsPortalStatus').textContent = 'Unavailable';
            document.getElementById('settingsDatabaseStatus').textContent = 'Unavailable';
            document.getElementById('settingsServerTimezone').textContent = 'Unavailable';
            showPageFeedback(error.message, true);
        } finally {
            updateSaveButton();
        }
    }

    saveButton.disabled = true;
    updateSaveButton();
    loadSettings();
})();
