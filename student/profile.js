document.addEventListener('DOMContentLoaded', () => {
    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
    const editableFieldIds = [
        'mobileNumber',
        'addressLine1',
        'addressLine2',
        'addressCity',
        'addressRegion',
        'addressCountry',
        'emergencyPhone'
    ];
    const preferenceStorageKey = 'yorkshire-student-profile-preferences';
    const preferenceDefaults = {
        language: 'English',
        dateFormat: 'd MMM yyyy',
        timeFormat: '12',
        emailNotifications: true,
        announcementNotifications: true,
        paymentReminders: true,
        deadlineReminders: true,
        defaultTheme: 'light'
    };
    const profileForm = $('#profileForm');
    const photoInput = $('#profilePhotoInput');
    const profilePhoto = $('#profilePhotoImage');
    const profileFeedback = $('#profileFormFeedback');
    const profileState = Object.fromEntries(editableFieldIds.map((id) => [id, $(`#${id}`).value]));
    let preferences = { ...preferenceDefaults };
    let preferencesAvailable = true;
    let isEditing = false;
    let savedPhotoUrl = profilePhoto.dataset.photoUrl || '';
    let draftPhotoUrl = savedPhotoUrl;
    let pendingPhotoFile = null;
    let pendingPhotoObjectUrl = '';
    let photoRemoved = false;

    function safeStorageRead(key) {
        try {
            return window.localStorage.getItem(key);
        } catch (error) {
            preferencesAvailable = false;
            return null;
        }
    }

    function safeStorageWrite(key, value) {
        try {
            window.localStorage.setItem(key, value);
            return true;
        } catch (error) {
            preferencesAvailable = false;
            return false;
        }
    }

    function showPreferencesMessage(message, isError = false) {
        const feedback = $('#preferencesFeedback');
        feedback.textContent = message;
        feedback.classList.toggle('is-error', isError);
        feedback.classList.toggle('is-success', !isError);
    }

    function loadPreferences() {
        const stored = safeStorageRead(preferenceStorageKey);
        if (stored) {
            try {
                preferences = { ...preferenceDefaults, ...JSON.parse(stored) };
            } catch (error) {
                preferences = { ...preferenceDefaults };
                showPreferencesMessage('Saved preferences could not be read. Defaults are shown.', true);
            }
        }

        const activeTheme = document.documentElement.getAttribute('data-theme');
        preferences.defaultTheme = activeTheme === 'dark' ? 'dark' : 'light';
        $('#languagePreference').value = preferences.language;
        $('#dateFormatPreference').value = preferences.dateFormat;
        $('#timeFormatPreference').value = String(preferences.timeFormat);
        $('#defaultThemePreference').value = preferences.defaultTheme;
        ['emailNotifications', 'announcementNotifications', 'paymentReminders', 'deadlineReminders'].forEach((id) => {
            $(`#${id}`).checked = Boolean(preferences[id]);
        });
        if (!preferencesAvailable) showPreferencesMessage('Browser storage is unavailable; preferences may not persist.', true);
    }

    function savePreferences(message) {
        if (safeStorageWrite(preferenceStorageKey, JSON.stringify(preferences))) {
            preferencesAvailable = true;
            showPreferencesMessage(message);
        } else {
            showPreferencesMessage('Could not save this preference in browser storage.', true);
        }
    }

    function showToast(message) {
        const toast = $('#profileToast');
        toast.textContent = message;
        toast.classList.remove('hidden');
        toast.classList.add('is-visible');
        window.clearTimeout(showToast.timeoutId);
        showToast.timeoutId = window.setTimeout(() => {
            toast.classList.remove('is-visible');
            window.setTimeout(() => toast.classList.add('hidden'), 180);
        }, 3300);
    }

    function collectFormValues() {
        return Object.fromEntries(editableFieldIds.map((id) => [id, $(`#${id}`).value.trim()]));
    }

    function hasUnsavedChanges() {
        const currentValues = collectFormValues();
        return editableFieldIds.some((id) => currentValues[id] !== profileState[id])
            || Boolean(pendingPhotoFile)
            || photoRemoved
            || $('#removeAddress').checked;
    }

    function updateUnsavedState() {
        const dirty = isEditing && hasUnsavedChanges();
        $('#profileUnsavedBanner').hidden = !dirty;
        window.onbeforeunload = dirty ? (event) => {
            event.preventDefault();
            event.returnValue = '';
        } : null;
    }

    function setEditing(enabled) {
        isEditing = enabled;
        $$('[data-profile-editable]').forEach((field) => {
            field.disabled = !enabled;
        });
        photoInput.disabled = !enabled;
        $('#changePhotoButton').disabled = !enabled;
        $('#removePhotoButton').disabled = !enabled || !draftPhotoUrl;
        $('#restoreDefaultAvatarButton').disabled = !enabled || !draftPhotoUrl;
        $('#removeAddress').disabled = !enabled;
        $('#profileEditActions').hidden = !enabled;
        $('#editProfileButton').textContent = enabled ? 'Editing Profile' : 'Edit Profile';
        $('#editProfileButton').setAttribute('aria-pressed', String(enabled));
        updateUnsavedState();
    }

    function updateContactSummary() {
        $('#contactMobileNumber').textContent = profileState.mobileNumber.trim() || 'Not provided';
    }

    function updatePhotoDisplay() {
        const fallback = $('#profileAvatarFallback');
        if (draftPhotoUrl) {
            profilePhoto.src = draftPhotoUrl;
            profilePhoto.hidden = false;
            fallback.hidden = true;
        } else {
            profilePhoto.removeAttribute('src');
            profilePhoto.hidden = true;
            fallback.hidden = false;
        }

        $('#removePhotoButton').hidden = !draftPhotoUrl;
        $('#removePhotoButton').disabled = !isEditing || !draftPhotoUrl;
        $('#restoreDefaultAvatarButton').hidden = !draftPhotoUrl;
        $('#restoreDefaultAvatarButton').disabled = !isEditing || !draftPhotoUrl;
        window.dispatchEvent(new CustomEvent('yorkshire-student-profile-photo-change', {
            detail: { photoUrl: draftPhotoUrl }
        }));
        updateUnsavedState();
    }

    function revokePendingPhoto() {
        if (pendingPhotoObjectUrl) URL.revokeObjectURL(pendingPhotoObjectUrl);
        pendingPhotoObjectUrl = '';
    }

    function resetPhotoDraft() {
        revokePendingPhoto();
        pendingPhotoFile = null;
        photoRemoved = false;
        draftPhotoUrl = savedPhotoUrl;
        photoInput.value = '';
        updatePhotoDisplay();
    }

    function validateProfileForm() {
        $$('[data-error-for]').forEach((error) => {
            error.textContent = '';
            error.classList.remove('is-visible');
        });
        $$('[aria-invalid="true"]').forEach((field) => field.removeAttribute('aria-invalid'));
        profileFeedback.textContent = '';
        profileFeedback.classList.remove('is-error', 'is-success');

        const values = collectFormValues();
        let valid = true;
        const validPhone = (value) => /^[0-9+().\-\s]{7,20}$/.test(value) && value.replace(/\D/g, '').length >= 7;

        if (!validPhone(values.mobileNumber)) {
            $('#mobileNumber').setAttribute('aria-invalid', 'true');
            $('[data-error-for="mobileNumber"]').textContent = 'Enter a valid phone number with at least 7 digits.';
            valid = false;
        }
        if (values.emergencyPhone && !validPhone(values.emergencyPhone)) {
            $('#emergencyPhone').setAttribute('aria-invalid', 'true');
            $('[data-error-for="emergencyPhone"]').textContent = 'Enter a valid emergency contact number or leave it blank.';
            valid = false;
        }

        const addressValues = [values.addressLine1, values.addressLine2, values.addressCity, values.addressRegion, values.addressCountry];
        if (addressValues.some(Boolean)
            && (!values.addressLine1 || !values.addressCity || !values.addressRegion || !values.addressCountry)) {
            profileFeedback.textContent = 'For an address, enter address line 1, city, state, and country.';
            profileFeedback.classList.add('is-error');
            valid = false;
        }
        if (!valid && !profileFeedback.textContent) {
            profileFeedback.textContent = 'Check the highlighted fields before saving.';
            profileFeedback.classList.add('is-error');
        }
        return valid;
    }

    async function saveProfileChanges(event) {
        event.preventDefault();
        if (!validateProfileForm()) return;

        const submitButton = $('#saveProfileChanges');
        const formData = new FormData(profileForm);
        formData.set('remove_photo', photoRemoved ? '1' : '0');
        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');
        profileFeedback.textContent = 'Saving your student record...';
        profileFeedback.classList.remove('is-error', 'is-success');

        try {
            const response = await fetch(profileForm.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: formData,
                credentials: 'same-origin',
                cache: 'no-store'
            });
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error('The server returned an invalid response.');
            }

            const result = await response.json();
            if (!response.ok || !result.success) {
                profileFeedback.textContent = result.message || 'Your profile could not be saved.';
                profileFeedback.classList.add('is-error');
                return;
            }

            Object.assign(profileState, collectFormValues());
            savedPhotoUrl = typeof result.photo_url === 'string' ? result.photo_url : '';
            draftPhotoUrl = savedPhotoUrl;
            profilePhoto.dataset.photoUrl = savedPhotoUrl;
            profilePhoto.removeAttribute('src');
            revokePendingPhoto();
            pendingPhotoFile = null;
            photoRemoved = false;
            $('#removeAddress').checked = false;
            photoInput.value = '';
            profileFeedback.textContent = result.message;
            profileFeedback.classList.add('is-success');
            updatePhotoDisplay();
            updateContactSummary();
            setEditing(false);
            showToast('Profile changes saved.');
        } catch (error) {
            profileFeedback.textContent = 'Unable to save your profile right now. Please try again.';
            profileFeedback.classList.add('is-error');
            console.error('Student profile save failed:', error);
        } finally {
            submitButton.disabled = false;
            submitButton.removeAttribute('aria-busy');
        }
    }

    function cancelProfileChanges() {
        if (hasUnsavedChanges() && !window.confirm('Discard your unsaved profile changes?')) return;
        editableFieldIds.forEach((id) => {
            $(`#${id}`).value = profileState[id];
        });
        $('#removeAddress').checked = false;
        resetPhotoDraft();
        profileFeedback.textContent = '';
        profileFeedback.classList.remove('is-error', 'is-success');
        setEditing(false);
        updateContactSummary();
    }

    function selectProfilePhoto(file) {
        if (!file) return;
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!allowedTypes.includes(file.type) || file.size < 1 || file.size > 1048576) {
            showToast('Choose a valid JPG, PNG or WEBP image no larger than 1 MB.');
            photoInput.value = '';
            return;
        }

        revokePendingPhoto();
        pendingPhotoObjectUrl = URL.createObjectURL(file);
        pendingPhotoFile = file;
        photoRemoved = false;
        draftPhotoUrl = pendingPhotoObjectUrl;
        updatePhotoDisplay();
    }

    function removeProfilePhoto() {
        revokePendingPhoto();
        pendingPhotoFile = null;
        photoRemoved = Boolean(savedPhotoUrl);
        draftPhotoUrl = '';
        photoInput.value = '';
        updatePhotoDisplay();
    }

    async function sendPasswordReset(event) {
        event.preventDefault();
        const form = $('#profileResetForm');
        const button = $('#profileResetSubmit');
        const feedback = $('#profileResetFeedback');
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        feedback.textContent = 'Sending password reset instructions...';
        feedback.classList.remove('is-error', 'is-success');

        try {
            const response = await fetch('process/forgot-password-process.php', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: new URLSearchParams(new FormData(form)),
                credentials: 'same-origin',
                cache: 'no-store'
            });
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error('The server returned an invalid response.');
            }
            const result = await response.json();
            feedback.textContent = result.message || 'Unable to send password reset instructions.';
            feedback.classList.add(response.ok && result.success ? 'is-success' : 'is-error');
        } catch (error) {
            feedback.textContent = 'Unable to send password reset instructions right now.';
            feedback.classList.add('is-error');
            console.error('Student password reset request failed:', error);
        } finally {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        }
    }

    function bindEvents() {
        $('#editProfileButton').addEventListener('click', () => {
            if (!isEditing) {
                profileFeedback.textContent = '';
                setEditing(true);
                $('#mobileNumber').focus();
            }
        });
        profileForm.addEventListener('submit', saveProfileChanges);
        $('#cancelProfileEdit').addEventListener('click', cancelProfileChanges);
        $('#bannerSaveProfile').addEventListener('click', () => profileForm.requestSubmit());
        $('#changePhotoButton').addEventListener('click', () => photoInput.click());
        photoInput.addEventListener('change', (event) => selectProfilePhoto(event.target.files[0]));
        $('#removePhotoButton').addEventListener('click', removeProfilePhoto);
        $('#restoreDefaultAvatarButton').addEventListener('click', removeProfilePhoto);
        $('#removeAddress').addEventListener('change', (event) => {
            if (event.target.checked) {
                ['addressLine1', 'addressLine2', 'addressCity', 'addressRegion', 'addressCountry'].forEach((id) => {
                    $(`#${id}`).value = '';
                });
            }
            updateUnsavedState();
        });

        editableFieldIds.forEach((id) => {
            $(`#${id}`).addEventListener('input', () => {
                updateUnsavedState();
                updateContactSummary();
            });
        });
        document.addEventListener('click', (event) => {
            const link = event.target.closest('a[href]');
            if (!link || !isEditing || !hasUnsavedChanges()) return;
            const target = new URL(link.href, window.location.href);
            if (target.origin === window.location.origin && target.pathname === window.location.pathname) return;
            if (!window.confirm('You have unsaved changes. Leave without saving?')) event.preventDefault();
        });

        $('#openPasswordButton').addEventListener('click', () => $('#passwordResetModal').showModal());
        $('#securityChangePassword').addEventListener('click', () => $('#passwordResetModal').showModal());
        $('#forgotPasswordLink').addEventListener('click', (event) => {
            event.preventDefault();
            $('#passwordResetModal').showModal();
        });
        $('#profileResetForm').addEventListener('submit', sendPasswordReset);
        $('#reviewLoginActivity').addEventListener('click', () => $('#loginActivityModal').showModal());
        $('#viewIdentificationDetails').addEventListener('click', () => {
            $('#identificationFeedback').textContent = '';
            $('#identificationModal').showModal();
        });
        $('#confirmIdentificationView').addEventListener('click', () => {
            $('#identificationFeedback').textContent = 'No passport or national identification record is stored.';
        });

        $('#languagePreference').addEventListener('change', (event) => {
            preferences.language = event.target.value;
            savePreferences('Language preference saved. The portal interface remains in English.');
        });
        $('#dateFormatPreference').addEventListener('change', (event) => {
            preferences.dateFormat = event.target.value;
            savePreferences('Date format preference saved in this browser.');
        });
        $('#timeFormatPreference').addEventListener('change', (event) => {
            preferences.timeFormat = event.target.value;
            savePreferences('Time format preference saved in this browser.');
        });
        $('#defaultThemePreference').addEventListener('change', (event) => {
            const themeToggle = $('#studentThemeToggle');
            if (!themeToggle) {
                showPreferencesMessage('The shared theme switcher is unavailable on this page.', true);
                return;
            }
            const selectedTheme = event.target.value === 'dark' ? 'dark' : 'light';
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
            if (currentTheme !== selectedTheme) themeToggle.click();
        });
        ['emailNotifications', 'announcementNotifications', 'paymentReminders', 'deadlineReminders'].forEach((id) => {
            $(`#${id}`).addEventListener('change', (event) => {
                preferences[id] = event.target.checked;
                savePreferences('Notification preference saved in this browser.');
            });
        });
        window.addEventListener('yorkshire-theme-change', (event) => {
            const theme = event.detail && event.detail.theme;
            if (theme !== 'light' && theme !== 'dark') return;
            preferences.defaultTheme = theme;
            $('#defaultThemePreference').value = theme;
            savePreferences('Theme preference saved in this browser.');
        });
        window.addEventListener('storage', (event) => {
            if (event.key === preferenceStorageKey) loadPreferences();
        });
        document.addEventListener('click', (event) => {
            const closeButton = event.target.closest('[data-close-dialog]');
            if (closeButton) $(`#${closeButton.dataset.closeDialog}`).close();
            const dialog = event.target.closest('dialog');
            if (dialog && event.target === dialog) dialog.close();
        });
        window.addEventListener('pagehide', revokePendingPhoto);
    }

    function initialize() {
        loadPreferences();
        updatePhotoDisplay();
        updateContactSummary();
        $('#loginActivityBody').innerHTML = '<tr><td colspan="4">Login history is not stored in this database.</td></tr>';
        bindEvents();
        setEditing(false);
    }

    initialize();
});
