document.addEventListener('DOMContentLoaded', () => {
    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
    const preferencesStorageKey = 'yorkshire-student-profile-preferences';
    const profilePhotoStorageKey = 'yorkshire-student-profile-photo';
    const maxProfilePhotoBytes = 1024 * 1024;
    const editableFieldIds = [
        'preferredName',
        'mobileNumber',
        'personalEmail',
        'addressLine1',
        'addressLine2',
        'addressCity',
        'addressRegion',
        'postalCode',
        'addressCountry',
        'alternativeContactNumber',
        'emergencyName',
        'emergencyRelationship',
        'emergencyPhone',
        'emergencyAlternativePhone',
        'emergencyEmail',
        'emergencyAddress'
    ];
    const preferenceDefaults = {
        language: 'English',
        dateFormat: 'd MMM yyyy',
        timeFormat: '12',
        emailNotifications: true,
        announcementNotifications: true,
        paymentReminders: true,
        deadlineReminders: true
    };
    const student = {
        name: document.body.dataset.studentName || 'Student Name',
        id: document.body.dataset.studentId || 'B-12345',
        initials: document.body.dataset.studentInitials || 'ST'
    };
    const profileState = Object.fromEntries(editableFieldIds.map((id) => [id, '']));
    let preferences = { ...preferenceDefaults };
    let isEditing = false;
    let savedPhotoDataUrl = '';
    let draftPhotoDataUrl = '';
    let draftPhotoPreviewUrl = '';
    let pendingPhotoObjectUrl = '';
    let pendingPhotoFile = null;
    let pendingPhotoRead = null;
    let pendingPhotoReadError = '';
    let preferencesAvailable = true;
    let resetVerificationCode = '';
    let resetCodeVerified = false;
    let resetCodeExpiresAt = 0;
    let resendCodeAvailableAt = 0;
    let resetCountdownTimer = null;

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

    function loadPreferences() {
        const stored = safeStorageRead(preferencesStorageKey);
        if (stored) {
            try {
                const parsed = JSON.parse(stored);
                preferences = { ...preferenceDefaults, ...parsed };
            } catch (error) {
                preferences = { ...preferenceDefaults };
                showPreferencesMessage('Saved preferences could not be read. Default preferences are shown.', true);
            }
        }
        const sharedTheme = document.documentElement.getAttribute('data-theme');
        preferences.defaultTheme = sharedTheme === 'dark' ? 'dark' : 'light';
        syncPreferenceControls();
        if (!preferencesAvailable) showPreferencesMessage('Browser storage is unavailable; preferences may not persist.', true);
    }

    function syncPreferenceControls() {
        $('#languagePreference').value = preferences.language;
        $('#dateFormatPreference').value = preferences.dateFormat;
        $('#timeFormatPreference').value = String(preferences.timeFormat);
        $('#defaultThemePreference').value = preferences.defaultTheme || 'light';
        $('#emailNotifications').checked = Boolean(preferences.emailNotifications);
        $('#announcementNotifications').checked = Boolean(preferences.announcementNotifications);
        $('#paymentReminders').checked = Boolean(preferences.paymentReminders);
        $('#deadlineReminders').checked = Boolean(preferences.deadlineReminders);
    }

    function showPreferencesMessage(message, isError = false) {
        const feedback = $('#preferencesFeedback');
        feedback.textContent = message;
        feedback.classList.toggle('is-error', isError);
        feedback.classList.toggle('is-success', !isError);
    }

    function savePreferences(message = 'Preference saved in this browser.') {
        const saved = safeStorageWrite(preferencesStorageKey, JSON.stringify(preferences));
        if (saved) {
            preferencesAvailable = true;
            showPreferencesMessage(message);
        } else {
            showPreferencesMessage('Could not save this preference in browser storage. It applies only until you leave this page.', true);
        }
    }

    function setSharedTheme(theme) {
        const normalizedTheme = theme === 'dark' ? 'dark' : 'light';
        const activeTheme = document.documentElement.getAttribute('data-theme') || 'light';
        if (activeTheme === normalizedTheme) {
            preferences.defaultTheme = normalizedTheme;
            savePreferences('Theme preference saved in this browser.');
            return;
        }
        const sharedToggle = $('#studentThemeToggle');
        if (!sharedToggle) {
            showPreferencesMessage('The shared theme switcher is unavailable on this page.', true);
            return;
        }
        sharedToggle.click();
    }

    function formatDate(date) {
        const value = date instanceof Date ? date : new Date(date);
        if (Number.isNaN(value.getTime())) return 'Not available';
        const year = String(value.getFullYear());
        const month = String(value.getMonth() + 1).padStart(2, '0');
        const day = String(value.getDate()).padStart(2, '0');
        if (preferences.dateFormat === 'dd/MM/yyyy') return `${day}/${month}/${year}`;
        if (preferences.dateFormat === 'MM/dd/yyyy') return `${month}/${day}/${year}`;
        if (preferences.dateFormat === 'yyyy-MM-dd') return `${year}-${month}-${day}`;
        return new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }).format(value);
    }

    function formatTime(date) {
        const value = date instanceof Date ? date : new Date(date);
        if (Number.isNaN(value.getTime())) return '—';
        return new Intl.DateTimeFormat('en-GB', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: preferences.timeFormat !== '24'
        }).format(value);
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

    function displayValue(value) {
        return String(value || '').trim() || 'Not provided';
    }

    function collectFormValues() {
        return Object.fromEntries(editableFieldIds.map((id) => [id, $(`#${id}`).value.trim()]));
    }

    function hasUnsavedChanges() {
        const currentValues = collectFormValues();
        const changedFields = editableFieldIds.some((id) => currentValues[id] !== profileState[id]);
        const changedPhoto = Boolean(pendingPhotoFile) || draftPhotoDataUrl !== savedPhotoDataUrl;
        return changedFields || changedPhoto;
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
        $('#profilePhotoInput').disabled = !enabled;
        $('#changePhotoButton').disabled = !enabled;
        $('#removePhotoButton').disabled = !enabled || !draftPhotoPreviewUrl;
        $('#restoreDefaultAvatarButton').disabled = !enabled || !draftPhotoPreviewUrl;
        $('#profileEditActions').hidden = !enabled;
        $('#editProfileButton').textContent = enabled ? 'Editing Profile' : 'Edit Profile';
        $('#editProfileButton').setAttribute('aria-pressed', String(enabled));
        updateUnsavedState();
    }

    function clearFieldErrors() {
        $$('[data-error-for]').forEach((error) => {
            error.textContent = '';
            error.classList.remove('is-visible');
        });
        $$('[aria-invalid="true"]').forEach((field) => field.removeAttribute('aria-invalid'));
    }

    function setFieldError(id, message) {
        const field = $(`#${id}`);
        const error = $(`[data-error-for="${id}"]`);
        if (field) field.setAttribute('aria-invalid', 'true');
        if (error) {
            error.textContent = message;
            error.classList.add('is-visible');
        }
    }

    function isValidPhone(value) {
        if (!value) return true;
        const digitCount = value.replace(/\D/g, '').length;
        return /^[+0-9\s().-]+$/.test(value) && digitCount >= 7 && digitCount <= 15;
    }

    function validateProfileForm() {
        clearFieldErrors();
        $('#profileFormFeedback').textContent = '';
        let valid = true;
        const values = collectFormValues();
        if (values.personalEmail && !$('#personalEmail').checkValidity()) {
            setFieldError('personalEmail', 'Enter a valid email address.');
            valid = false;
        }
        ['mobileNumber', 'alternativeContactNumber', 'emergencyPhone', 'emergencyAlternativePhone'].forEach((id) => {
            if (values[id] && !isValidPhone(values[id])) {
                setFieldError(id, 'Enter a valid phone number with at least 7 digits.');
                valid = false;
            }
        });
        if (values.emergencyEmail && !$('#emergencyEmail').checkValidity()) {
            setFieldError('emergencyEmail', 'Enter a valid email address.');
            valid = false;
        }
        const hasEmergencyDetails = ['emergencyName', 'emergencyRelationship', 'emergencyPhone', 'emergencyAlternativePhone', 'emergencyEmail', 'emergencyAddress']
            .some((id) => values[id]);
        if (hasEmergencyDetails) {
            ['emergencyName', 'emergencyRelationship', 'emergencyPhone'].forEach((id) => {
                if (!values[id]) {
                    setFieldError(id, 'Required when adding an emergency contact.');
                    valid = false;
                }
            });
        }
        if (!valid) $('#profileFormFeedback').textContent = 'Check the highlighted fields before saving.';
        return valid;
    }

    function updateContactSummary() {
        $('#contactPersonalEmail').textContent = displayValue(profileState.personalEmail);
        $('#contactMobileNumber').textContent = displayValue(profileState.mobileNumber);
    }

    function updatePreferredNameSummary() {
        const preferredName = profileState.preferredName.trim();
        const summary = $('#profilePreferredSummary');
        summary.textContent = preferredName ? `Preferred name: ${preferredName}` : '';
        summary.hidden = !preferredName;
    }

    function updateProfileCompleteness() {
        const values = isEditing ? collectFormValues() : profileState;
        const photoComplete = Boolean(draftPhotoPreviewUrl);
        const mobileComplete = Boolean(values.mobileNumber.trim());
        const emailComplete = Boolean(values.personalEmail.trim());
        const addressComplete = Boolean([values.addressLine1, values.addressCity, values.addressCountry].some((value) => String(value || '').trim()));
        const emergencyComplete = Boolean(values.emergencyName.trim() && values.emergencyPhone.trim());
        const completed = [photoComplete, mobileComplete, emailComplete, addressComplete, emergencyComplete].filter(Boolean).length;
        const percentage = Math.round((completed / 5) * 100);
        $('#profileCompletenessValue').textContent = `${percentage}%`;
        $('#profileCompletenessBar').style.width = `${percentage}%`;
        const progress = $('#profileCompletenessBar').parentElement;
        progress.setAttribute('aria-valuenow', String(percentage));
        const missing = [
            !photoComplete && 'profile photo',
            !mobileComplete && 'mobile number',
            !emailComplete && 'personal email',
            !addressComplete && 'address',
            !emergencyComplete && 'emergency contact'
        ].filter(Boolean);
        $('#profileCompletenessHint').textContent = percentage === 100
            ? 'Personal profile details are complete in this demo.'
            : `Add ${missing.slice(0, 3).join(', ')}${missing.length > 3 ? ' and other details' : ''} to improve completeness.`;
    }

    function isSupportedProfilePhotoDataUrl(value) {
        return typeof value === 'string' && /^data:image\/(?:jpeg|png|webp);base64,/i.test(value);
    }

    function notifyStudentPhotoChanged(photoUrl) {
        window.dispatchEvent(new CustomEvent('yorkshire-student-profile-photo-change', {
            detail: { photoUrl }
        }));
    }

    function loadProfilePhoto() {
        try {
            const storedPhoto = window.localStorage.getItem(profilePhotoStorageKey);
            if (storedPhoto && isSupportedProfilePhotoDataUrl(storedPhoto)) {
                savedPhotoDataUrl = storedPhoto;
                draftPhotoDataUrl = storedPhoto;
                draftPhotoPreviewUrl = storedPhoto;
            } else if (storedPhoto) {
                showToast('The saved profile photo is not a supported image. Select a new photo to replace it.');
            }
        } catch (error) {
            showToast('Browser storage is unavailable. A selected photo cannot persist across pages or refreshes.');
        }
        syncPhotoDisplay();
    }

    function syncPhotoDisplay() {
        const image = $('#profilePhotoImage');
        const fallback = $('#profileAvatarFallback');
        if (draftPhotoPreviewUrl) {
            image.src = draftPhotoPreviewUrl;
            image.hidden = false;
            fallback.hidden = true;
        } else {
            image.removeAttribute('src');
            image.hidden = true;
            fallback.hidden = false;
        }
        $('#removePhotoButton').hidden = !draftPhotoPreviewUrl;
        $('#removePhotoButton').disabled = !isEditing || !draftPhotoPreviewUrl;
        $('#restoreDefaultAvatarButton').disabled = !isEditing || !draftPhotoPreviewUrl;
        notifyStudentPhotoChanged(draftPhotoPreviewUrl);
        updateProfileCompleteness();
        updateUnsavedState();
    }

    function revokePendingPhoto() {
        if (pendingPhotoObjectUrl) URL.revokeObjectURL(pendingPhotoObjectUrl);
        pendingPhotoObjectUrl = '';
    }

    function clearPendingPhoto() {
        revokePendingPhoto();
        pendingPhotoFile = null;
        pendingPhotoRead = null;
        pendingPhotoReadError = '';
    }

    function resetPhotoDraft() {
        clearPendingPhoto();
        draftPhotoDataUrl = savedPhotoDataUrl;
        draftPhotoPreviewUrl = savedPhotoDataUrl;
        $('#profilePhotoInput').value = '';
        syncPhotoDisplay();
    }

    function readProfilePhoto(file, mimeType) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.addEventListener('load', () => {
                if (!isSupportedProfilePhotoDataUrl(reader.result)) {
                    reject(new Error('The selected photo could not be prepared for browser storage.'));
                    return;
                }
                resolve(reader.result);
            });
            reader.addEventListener('error', () => {
                reject(reader.error || new Error('The selected photo could not be read.'));
            });
            const imageFile = file.type ? file : new Blob([file], { type: mimeType });
            reader.readAsDataURL(imageFile);
        });
    }

    async function saveProfileChanges(event) {
        event.preventDefault();
        if (!validateProfileForm()) return;

        let nextPhotoDataUrl = draftPhotoDataUrl;
        if (pendingPhotoFile && pendingPhotoRead) {
            nextPhotoDataUrl = await pendingPhotoRead;
            if (!nextPhotoDataUrl) {
                $('#profileFormFeedback').textContent = pendingPhotoReadError || 'The selected photo could not be prepared. Please choose it again.';
                $('#profileFormFeedback').classList.add('is-error');
                return;
            }
        }

        const photoChanged = nextPhotoDataUrl !== savedPhotoDataUrl;
        if (photoChanged) {
            try {
                if (nextPhotoDataUrl) {
                    window.localStorage.setItem(profilePhotoStorageKey, nextPhotoDataUrl);
                } else {
                    window.localStorage.removeItem(profilePhotoStorageKey);
                }
            } catch (error) {
                const quotaExceeded = error && (
                    error.name === 'QuotaExceededError'
                    || error.code === 22
                    || error.code === 1014
                );
                const message = quotaExceeded
                    ? 'The profile photo could not be saved because browser storage is full. Choose a smaller image and try again.'
                    : 'The profile photo could not be saved in this browser. Check storage access and try again.';
                $('#profileFormFeedback').textContent = message;
                $('#profileFormFeedback').classList.add('is-error');
                return;
            }
        }

        Object.assign(profileState, collectFormValues());
        savedPhotoDataUrl = nextPhotoDataUrl;
        draftPhotoDataUrl = nextPhotoDataUrl;
        draftPhotoPreviewUrl = nextPhotoDataUrl;
        clearPendingPhoto();
        $('#profileFormFeedback').textContent = photoChanged
            ? 'Profile details updated for this page session; the profile photo is saved in this browser only.'
            : 'Profile changes updated for this page session only.';
        $('#profileFormFeedback').classList.add('is-success');
        $('#profilePhotoInput').value = '';
        updateContactSummary();
        updatePreferredNameSummary();
        syncPhotoDisplay();
        setEditing(false);
        showToast(photoChanged
            ? 'Profile details updated; photo saved in this browser only.'
            : 'Profile changes saved in this page session.');
    }

    function cancelProfileChanges() {
        if (hasUnsavedChanges() && !window.confirm('Discard your unsaved profile changes?')) return;
        editableFieldIds.forEach((id) => {
            $(`#${id}`).value = profileState[id];
        });
        resetPhotoDraft();
        clearFieldErrors();
        $('#profileFormFeedback').textContent = '';
        $('#profileFormFeedback').classList.remove('is-success');
        setEditing(false);
        updateContactSummary();
    }

    function updatePhotoFromInput(file) {
        if (!file) return;
        const extension = file.name.split('.').pop().toLowerCase();
        const mimeTypeByExtension = {
            jpg: 'image/jpeg',
            jpeg: 'image/jpeg',
            png: 'image/png',
            webp: 'image/webp'
        };
        if (!mimeTypeByExtension[extension] || (file.type && file.type !== mimeTypeByExtension[extension])) {
            showToast('Choose a JPG, JPEG, PNG or WEBP image.');
            $('#profilePhotoInput').value = '';
            return;
        }
        if (file.size === 0 || file.size > maxProfilePhotoBytes) {
            showToast('Choose an image no larger than 1 MB so it can be saved safely in this browser.');
            $('#profilePhotoInput').value = '';
            return;
        }
        revokePendingPhoto();
        pendingPhotoObjectUrl = URL.createObjectURL(file);
        pendingPhotoFile = file;
        pendingPhotoReadError = '';
        draftPhotoDataUrl = '';
        draftPhotoPreviewUrl = pendingPhotoObjectUrl;
        pendingPhotoRead = readProfilePhoto(file, mimeTypeByExtension[extension]).then((dataUrl) => {
            if (pendingPhotoFile !== file) return null;
            draftPhotoDataUrl = dataUrl;
            updateUnsavedState();
            return dataUrl;
        }).catch((error) => {
            if (pendingPhotoFile === file) {
                pendingPhotoReadError = error.message || 'The selected photo could not be read.';
                $('#profileFormFeedback').textContent = pendingPhotoReadError;
                $('#profileFormFeedback').classList.add('is-error');
            }
            return null;
        });
        syncPhotoDisplay();
        showToast(`${file.name} selected for local preview. Save changes to keep it in this browser.`);
    }

    function removeSelectedPhoto() {
        restoreDefaultAvatar();
    }

    function restoreDefaultAvatar() {
        clearPendingPhoto();
        draftPhotoDataUrl = '';
        draftPhotoPreviewUrl = '';
        $('#profilePhotoInput').value = '';
        syncPhotoDisplay();
    }

    function showResetStep(step) {
        $$('[data-reset-step]').forEach((section) => {
            section.hidden = section.dataset.resetStep !== step;
        });
    }

    function stopResetCountdown() {
        if (resetCountdownTimer) window.clearInterval(resetCountdownTimer);
        resetCountdownTimer = null;
    }

    function hideResetPasswords() {
        $$('[data-toggle-password]').forEach((button) => {
            const field = $(`#${button.dataset.togglePassword}`);
            field.type = 'password';
            button.textContent = 'Show';
            button.setAttribute('aria-pressed', 'false');
        });
    }

    function resetPasswordResetFlow() {
        stopResetCountdown();
        resetVerificationCode = '';
        resetCodeVerified = false;
        resetCodeExpiresAt = 0;
        resendCodeAvailableAt = 0;
        $('#resetVerificationCode').value = '';
        $('#demoVerificationCode').textContent = '------';
        $('#resetInstructionsFeedback').textContent = '';
        $('#resetCodeFeedback').textContent = '';
        $('#resetPasswordFeedback').textContent = '';
        $('#resetPasswordFeedback').classList.remove('is-error', 'is-success');
        $('#resetPasswordForm').reset();
        hideResetPasswords();
        updateResetPasswordState();
        showResetStep('account');
    }

    function openPasswordResetDialog() {
        resetPasswordResetFlow();
        const modal = $('#passwordResetModal');
        if (!modal.open) modal.showModal();
        $('#sendResetCode').focus();
    }

    function createResetCode() {
        let code = String(Math.floor(Math.random() * 1000000)).padStart(6, '0');
        if (code === resetVerificationCode) {
            code = String((Number(code) + 1) % 1000000).padStart(6, '0');
        }
        return code;
    }

    function updateResetCountdown() {
        const now = Date.now();
        const codeSeconds = Math.max(0, Math.ceil((resetCodeExpiresAt - now) / 1000));
        const resendSeconds = Math.max(0, Math.ceil((resendCodeAvailableAt - now) / 1000));
        if (codeSeconds) {
            const minutes = Math.floor(codeSeconds / 60);
            const seconds = String(codeSeconds % 60).padStart(2, '0');
            $('#resetCodeExpiry').textContent = `Code expires in ${minutes}:${seconds}.`;
        } else {
            $('#resetCodeExpiry').textContent = 'The demo code has expired. Request a new code to continue.';
        }
        $('#resetResendCountdown').textContent = resendSeconds
            ? `Resend available in ${resendSeconds} seconds.`
            : 'You can request a new code now.';
        $('#resendResetCode').disabled = resendSeconds > 0;
    }

    function startResetCountdown() {
        stopResetCountdown();
        updateResetCountdown();
        resetCountdownTimer = window.setInterval(updateResetCountdown, 1000);
    }

    function sendResetCode() {
        resetVerificationCode = createResetCode();
        resetCodeVerified = false;
        resetCodeExpiresAt = Date.now() + (5 * 60 * 1000);
        resendCodeAvailableAt = Date.now() + 60000;
        $('#demoVerificationCode').textContent = resetVerificationCode;
        $('#resetVerificationCode').value = '';
        $('#resetCodeFeedback').textContent = '';
        showResetStep('code');
        startResetCountdown();
        $('#resetVerificationCode').focus();
    }

    function verifyResetCode() {
        const code = $('#resetVerificationCode').value;
        if (Date.now() >= resetCodeExpiresAt) {
            $('#resetCodeFeedback').textContent = 'The demo verification code has expired. Request a new code.';
            $('#resetCodeFeedback').classList.add('is-error');
            return;
        }
        if (!/^\d{6}$/.test(code) || code !== resetVerificationCode) {
            $('#resetCodeFeedback').textContent = 'That verification code is incorrect. Check the demo code and try again.';
            $('#resetCodeFeedback').classList.add('is-error');
            return;
        }
        resetCodeVerified = true;
        $('#resetCodeFeedback').textContent = '';
        $('#resetCodeFeedback').classList.remove('is-error');
        showResetStep('password');
        $('#resetNewPassword').focus();
    }

    function updateResetPasswordState() {
        const value = $('#resetNewPassword').value;
        const confirmation = $('#resetConfirmPassword').value;
        const checks = {
            length: value.length >= 8,
            uppercase: /[A-Z]/.test(value),
            lowercase: /[a-z]/.test(value),
            number: /\d/.test(value),
            special: /[^A-Za-z0-9]/.test(value)
        };
        Object.entries(checks).forEach(([rule, passed]) => {
            const item = $(`[data-reset-password-rule="${rule}"]`);
            item.classList.toggle('is-met', passed);
        });
        const score = Object.values(checks).filter(Boolean).length;
        let strength = 'Not entered';
        let level = 0;
        if (value) {
            if (score <= 2) {
                strength = 'Weak';
                level = 1;
            } else if (score < 5 || value.length < 12) {
                strength = 'Medium';
                level = 3;
            } else {
                strength = 'Strong';
                level = 5;
            }
        }
        $('#resetPasswordStrengthText').textContent = strength;
        $('#resetPasswordStrengthBar').style.width = `${(level / 5) * 100}%`;
        $('#resetPasswordStrengthBar').className = level ? `level-${level}` : '';
        $('#resetPasswordStrengthTrack').setAttribute('aria-valuenow', String(level));

        const passwordsMatch = Boolean(value && confirmation && value === confirmation);
        const matchFeedback = $('#resetPasswordMatch');
        matchFeedback.textContent = !confirmation
            ? 'Enter your password again to confirm.'
            : passwordsMatch ? 'Passwords match.' : 'Passwords do not match.';
        matchFeedback.classList.toggle('is-success', passwordsMatch);
        matchFeedback.classList.toggle('is-error', Boolean(confirmation) && !passwordsMatch);
        $('#finishPasswordReset').disabled = !resetCodeVerified || !Object.values(checks).every(Boolean) || !passwordsMatch;
        return { checks, passwordsMatch };
    }

    function finishPasswordReset(event) {
        event.preventDefault();
        const result = updateResetPasswordState();
        if (!resetCodeVerified) {
            $('#resetPasswordFeedback').textContent = 'Verify the demo code before setting a new password.';
            $('#resetPasswordFeedback').classList.add('is-error');
            return;
        }
        if (!Object.values(result.checks).every(Boolean)) {
            $('#resetPasswordFeedback').textContent = 'Meet every password requirement before continuing.';
            $('#resetPasswordFeedback').classList.add('is-error');
            return;
        }
        if (!result.passwordsMatch) {
            $('#resetPasswordFeedback').textContent = 'The passwords do not match.';
            $('#resetPasswordFeedback').classList.add('is-error');
            return;
        }

        stopResetCountdown();
        resetVerificationCode = '';
        resetCodeVerified = false;
        $('#resetPasswordForm').reset();
        hideResetPasswords();
        updateResetPasswordState();
        showResetStep('success');
    }

    function returnToResetCode() {
        if (Date.now() >= resetCodeExpiresAt) {
            $('#resetCodeFeedback').textContent = 'The demo verification code has expired. Request a new code.';
            $('#resetCodeFeedback').classList.add('is-error');
        }
        resetCodeVerified = false;
        $('#resetPasswordForm').reset();
        hideResetPasswords();
        updateResetPasswordState();
        showResetStep('code');
        $('#resetVerificationCode').focus();
    }

    function renderLoginActivity() {
        const now = new Date();
        const activity = [
            { date: new Date(now.getTime() - (2 * 60 * 60 * 1000)), device: 'Windows PC', browser: 'Chrome', location: 'Not available in demo', status: 'Successful' },
            { date: new Date(now.getTime() - (2 * 24 * 60 * 60 * 1000)), device: 'Mobile device', browser: 'Safari', location: 'Not available in demo', status: 'Successful' },
            { date: new Date(now.getTime() - (7 * 24 * 60 * 60 * 1000)), device: 'Windows PC', browser: 'Edge', location: 'Not available in demo', status: 'Successful' }
        ];
        $('#loginActivityBody').innerHTML = activity.map((item) => `<tr><td>${escapeHTML(formatDate(item.date))}<small>${escapeHTML(formatTime(item.date))}</small></td><td><strong>${escapeHTML(item.device)}</strong><small>${escapeHTML(item.browser)}</small></td><td>${escapeHTML(item.location)}</td><td><span class="student-profile-module-status is-completed">${escapeHTML(item.status)}</span></td></tr>`).join('');
        $('#lastLoginDate').innerHTML = `${escapeHTML(formatDate(activity[0].date))} · ${escapeHTML(formatTime(activity[0].date))} <small>sample record</small>`;
    }

    function bindEvents() {
        $('#editProfileButton').addEventListener('click', () => {
            if (!isEditing) {
                $('#profileFormFeedback').textContent = '';
                setEditing(true);
                $('#preferredName').focus();
            }
        });
        $('#profileForm').addEventListener('submit', saveProfileChanges);
        $('#cancelProfileEdit').addEventListener('click', cancelProfileChanges);
        $('#bannerSaveProfile').addEventListener('click', () => $('#profileForm').requestSubmit());
        $('#changePhotoButton').addEventListener('click', () => $('#profilePhotoInput').click());
        $('#profilePhotoInput').addEventListener('change', (event) => updatePhotoFromInput(event.target.files[0]));
        $('#removePhotoButton').addEventListener('click', removeSelectedPhoto);
        $('#restoreDefaultAvatarButton').addEventListener('click', restoreDefaultAvatar);
        editableFieldIds.forEach((id) => {
            $(`#${id}`).addEventListener('input', () => {
                const error = $(`[data-error-for="${id}"]`);
                if (error) {
                    error.textContent = '';
                    error.classList.remove('is-visible');
                }
                $(`#${id}`).removeAttribute('aria-invalid');
                updateProfileCompleteness();
                updateUnsavedState();
            });
        });
        document.addEventListener('click', (event) => {
            const link = event.target.closest('a[href]');
            if (!link || !isEditing || !hasUnsavedChanges()) return;
            const target = new URL(link.href, window.location.href);
            if (target.origin === window.location.origin && target.pathname === window.location.pathname) return;
            if (!window.confirm('You have unsaved changes. Leave without saving?')) event.preventDefault();
        });
        $('#openPasswordButton').addEventListener('click', openPasswordResetDialog);
        $('#securityChangePassword').addEventListener('click', openPasswordResetDialog);
        $('#forgotPasswordLink').addEventListener('click', (event) => {
            event.preventDefault();
            openPasswordResetDialog();
        });
        $('#sendResetCode').addEventListener('click', sendResetCode);
        $('#resendResetCode').addEventListener('click', () => {
            if (Date.now() >= resendCodeAvailableAt) sendResetCode();
        });
        $('#verifyResetCode').addEventListener('click', verifyResetCode);
        $('#resetVerificationCode').addEventListener('input', (event) => {
            event.target.value = event.target.value.replace(/\D/g, '').slice(0, 6);
            $('#resetCodeFeedback').textContent = '';
            $('#resetCodeFeedback').classList.remove('is-error');
        });
        $('#resetPasswordForm').addEventListener('submit', finishPasswordReset);
        $('#resetNewPassword').addEventListener('input', updateResetPasswordState);
        $('#resetConfirmPassword').addEventListener('input', updateResetPasswordState);
        $$('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const field = $(`#${button.dataset.togglePassword}`);
                const showing = field.type === 'password';
                field.type = showing ? 'text' : 'password';
                button.textContent = showing ? 'Hide' : 'Show';
                button.setAttribute('aria-pressed', String(showing));
                button.setAttribute('aria-label', `${showing ? 'Hide' : 'Show'} ${field.id === 'resetNewPassword' ? 'new password' : 'confirmation password'}`);
                field.focus();
            });
        });
        $('#backToResetCode').addEventListener('click', returnToResetCode);
        $('#passwordResetModal').addEventListener('close', resetPasswordResetFlow);
        $('#reviewLoginActivity').addEventListener('click', () => $('#loginActivityModal').showModal());
        $('#viewIdentificationDetails').addEventListener('click', () => {
            $('#identificationAcknowledgement').checked = false;
            $('#identificationFeedback').textContent = '';
            $('#identificationModal').showModal();
        });
        $('#confirmIdentificationView').addEventListener('click', () => {
            if (!$('#identificationAcknowledgement').checked) {
                $('#identificationFeedback').textContent = 'Confirm the notice to continue.';
                return;
            }
            $('#identificationFeedback').textContent = 'Only the sample mask is available; no full identification value is stored.';
        });
        $('#languagePreference').addEventListener('change', (event) => {
            preferences.language = event.target.value;
            savePreferences('Language preference saved. The prototype interface remains in English.');
        });
        $('#dateFormatPreference').addEventListener('change', (event) => {
            preferences.dateFormat = event.target.value;
            renderLoginActivity();
            savePreferences('Date format preference saved in this browser.');
        });
        $('#timeFormatPreference').addEventListener('change', (event) => {
            preferences.timeFormat = event.target.value;
            renderLoginActivity();
            savePreferences('Time format preference saved in this browser.');
        });
        $('#defaultThemePreference').addEventListener('change', (event) => setSharedTheme(event.target.value));
        ['emailNotifications', 'announcementNotifications', 'paymentReminders', 'deadlineReminders'].forEach((id) => {
            $(`#${id}`).addEventListener('change', (event) => {
                const preferenceName = {
                    emailNotifications: 'emailNotifications',
                    announcementNotifications: 'announcementNotifications',
                    paymentReminders: 'paymentReminders',
                    deadlineReminders: 'deadlineReminders'
                }[id];
                preferences[preferenceName] = event.target.checked;
                savePreferences('Notification preference saved in this browser.');
            });
        });
        window.addEventListener('yorkshire-theme-change', (event) => {
            const theme = event.detail?.theme;
            if (theme !== 'light' && theme !== 'dark') return;
            preferences.defaultTheme = theme;
            $('#defaultThemePreference').value = theme;
            savePreferences('Theme preference saved in this browser.');
        });
        window.addEventListener('storage', (event) => {
            if (event.key === profilePhotoStorageKey) {
                const storedPhoto = isSupportedProfilePhotoDataUrl(event.newValue) ? event.newValue : '';
                if (!isEditing || (!pendingPhotoFile && draftPhotoDataUrl === savedPhotoDataUrl)) {
                    savedPhotoDataUrl = storedPhoto;
                    draftPhotoDataUrl = storedPhoto;
                    draftPhotoPreviewUrl = storedPhoto;
                    syncPhotoDisplay();
                }
            }
            if (event.key === 'yorkshire-admin-theme') {
                const theme = event.newValue === 'dark' ? 'dark' : 'light';
                preferences.defaultTheme = theme;
                $('#defaultThemePreference').value = theme;
            }
            if (event.key === preferencesStorageKey) loadPreferences();
        });
        document.addEventListener('click', (event) => {
            const closeButton = event.target.closest('[data-close-dialog]');
            if (closeButton) $(`#${closeButton.dataset.closeDialog}`).close();
            const dialog = event.target.closest('dialog');
            if (dialog && event.target === dialog) dialog.close();
        });
        window.addEventListener('pagehide', () => {
            clearPendingPhoto();
            stopResetCountdown();
        });
    }

    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, (character) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        })[character]);
    }

    function initialize() {
        editableFieldIds.forEach((id) => {
            $(`#${id}`).value = profileState[id];
        });
        loadPreferences();
        loadProfilePhoto();
        updateContactSummary();
        updatePreferredNameSummary();
        updateProfileCompleteness();
        renderLoginActivity();
        bindEvents();
        setEditing(false);
    }

    initialize();
});
