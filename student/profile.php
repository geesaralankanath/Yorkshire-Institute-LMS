<?php
require_once __DIR__ . '/student-data.php';
$student = studentRequireAuth();

try {
    $profile = studentLoadProfileData($student);
} catch (Throwable $error) {
    error_log('Student profile data lookup failed: ' . $error->getMessage());
    http_response_code(503);
    exit('Profile data is temporarily unavailable. Please try again later.');
}

$studentName = trim($profile['first_name'] . ' ' . $profile['last_name']);
$studentId = (string) ($profile['student_number'] ?? '');
$studentPhotoUrl = studentSafeProfilePhotoUrl($profile['profile_photo_url'] ?? null);
$studentProfileCsrf = studentCsrfToken();
$studentResetCsrf = studentCsrfToken('student_reset_csrf');
$currentOfferings = $profile['current_offerings'];
$currentCredits = array_sum(array_map(
    static function (array $course): float {
        return is_numeric($course['credit'] ?? null) ? (float) $course['credit'] : 0.0;
    },
    $currentOfferings
));
$nameParts = preg_split('/\s+/', $studentName, -1, PREG_SPLIT_NO_EMPTY);
$studentInitials = '';
foreach (array_slice($nameParts ?: [], 0, 2) as $namePart) {
    $studentInitials .= strtoupper(substr($namePart, 0, 1));
}
$studentInitials = $studentInitials !== '' ? $studentInitials : 'ST';
?>

<!DOCTYPE html>
<html lang="en" class="student-profile-document">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Yorkshire Student Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="profile.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/profile.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="announcements.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/announcements.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="profile.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/profile.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="dashboard-page student-profile-page min-h-screen min-w-80 font-sans text-[#20262c] antialiased" data-student-name="<?= studentEscape($studentName) ?>" data-student-id="<?= studentEscape($studentId) ?>" data-student-initials="<?= studentEscape($studentInitials) ?>" data-student-photo-url="<?= studentEscape($studentPhotoUrl) ?>">
    <?php
    $studentSidebarActive = 'profile';
    include __DIR__ . '/sidebar.php';
    ?>

    <div class="dashboard-shell min-h-screen md:pl-[218px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/90 px-4 backdrop-blur-xl md:px-6">
            <button id="openSidebar" type="button" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] md:hidden" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">My Profile</h1>
            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <div class="relative">
                    <button id="notificationButton" class="relative grid size-9 place-items-center rounded-lg text-[#52606b] transition hover:bg-[#e7eef3]" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                    </button>
                    <div id="notificationPanel" class="notification-panel absolute top-full right-0 z-40 mt-2 hidden w-80 overflow-hidden rounded-lg border border-[#d9e1e6] bg-white text-[#334653] shadow-lg" role="region" aria-label="Notifications">
                        <div class="notification-panel-header flex items-center justify-between border-b border-[#d9e1e6] px-3 py-2.5">
                            <h2 class="text-[11px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#eaf2f8] px-2 py-0.5 text-[8px] font-semibold text-[#35617e]">Announcements</span>
                        </div>
                        <div class="notification-list max-h-60 overflow-y-auto"></div>
                        <a href="announcements.php" class="notification-panel-footer block border-t border-[#d9e1e6] px-3 py-2.5 text-center text-[9px] font-semibold text-[#35536a] transition hover:bg-[#f4f7f9]">View all announcements</a>
                    </div>
                </div>
                <div class="relative">
                    <button id="profileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="profileMenu">
                        <span class="grid size-8 place-items-center rounded-full bg-[#dfe8ee] text-[10px] font-bold text-[#23445c]"><?= htmlspecialchars($studentInitials, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="hidden leading-tight sm:block"><strong class="block text-[10px] font-semibold"><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?></strong><small class="text-[8px] text-[#7c8790]">Student ID: <?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></small></span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="profileMenu" class="notification-panel profile-menu absolute top-full right-0 z-40 mt-2 hidden w-64 overflow-hidden rounded-lg py-1.5 shadow-lg" role="menu" aria-labelledby="profileButton">
                        <div class="profile-menu-header px-3 py-2"><p class="text-[10px] font-semibold">Account</p><p class="profile-menu-student-id mt-0.5 truncate text-[9px]"><?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></p></div>
                        <a href="profile.php" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">My Profile</a>
                        <a href="profile.php#accountSettings" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">Account Settings</a>
                        <div class="profile-menu-divider my-1"></div>
                        <form action="process/sign-out-process.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?= studentEscape(studentCsrfToken()) ?>">
                            <button type="submit" class="profile-menu-signout block w-full px-3 py-2 text-left text-[10px]" role="menuitem">Sign Out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="dashboard-scrollbar px-4 py-5 sm:px-6 lg:px-7">
            <section class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">STUDENT ACCOUNT</p>
                    <h2 class="mt-1 text-[25px] leading-tight font-semibold tracking-[-.7px] text-[#25313a]">My Profile</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Manage your personal information, academic profile and account preferences.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button id="editProfileButton" class="admin-outline-button px-4" type="button">Edit Profile</button>
                    <button id="openPasswordButton" class="student-profile-primary-action" type="button">Reset Password</button>
                </div>
            </section>

            <div class="student-profile-demo-notice" role="note">
                <span aria-hidden="true">i</span>
                <p><strong>Profile data is connected to your student record.</strong> Changes to supported contact fields and your profile photo are saved to the institute database. Information not represented in the database is shown as unavailable.</p>
            </div>

            <div id="profileUnsavedBanner" class="student-profile-unsaved-banner" role="status" hidden>
                <span>You have unsaved profile changes.</span>
                <button id="bannerSaveProfile" type="button">Save changes</button>
            </div>

            <div class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1.25fr)_minmax(330px,.75fr)]">
                <div class="space-y-5">
                    <section class="admin-panel student-profile-summary" aria-labelledby="profileSummaryHeading">
                        <div class="student-profile-avatar-wrap">
                            <div class="student-profile-avatar">
                                <span id="profileAvatarFallback" aria-hidden="true"><?= htmlspecialchars($studentInitials, ENT_QUOTES, 'UTF-8') ?></span>
                                <img id="profilePhotoImage" <?= $studentPhotoUrl ? 'src="' . studentEscape($studentPhotoUrl) . '"' : '' ?> data-photo-url="<?= studentEscape($studentPhotoUrl) ?>" alt="Student profile photo" <?= $studentPhotoUrl ? '' : 'hidden' ?>>
                            </div>
                            <div class="student-profile-photo-actions">
                                <input id="profilePhotoInput" name="profile_photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" hidden disabled aria-label="Choose a profile photo">
                                <button id="changePhotoButton" class="student-profile-text-action" type="button" disabled>Change Photo</button>
                                <button id="removePhotoButton" class="student-profile-text-action student-profile-remove-action" type="button" disabled hidden>Remove Photo</button>
                                <button id="restoreDefaultAvatarButton" class="student-profile-text-action" type="button" disabled>Restore Default Photo</button>
                                <small>JPG, PNG or WEBP · max 1 MB</small>
                            </div>
                        </div>
                        <div class="student-profile-summary-info">
                            <div class="flex flex-wrap items-center gap-2"><h3 id="profileSummaryHeading"><?= studentEscape($studentName) ?></h3><span class="student-profile-status-badge"><?= studentEscape($student['academic_status'] ?: 'Active student') ?></span></div>
                            <p id="profilePreferredSummary" class="student-profile-preferred-summary" hidden></p>
                            <p class="student-profile-id-line">Student ID <strong><?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></strong></p>
                            <div class="student-profile-summary-meta">
                                <span><small>Programme</small><strong><?= studentEscape($profile['programme'] ?: 'Not recorded') ?></strong></span>
                                <span><small>Intake</small><strong><?= studentEscape($profile['intake'] ?: 'Not recorded') ?></strong></span>
                                <span><small>Primary institute email</small><strong><?= studentEscape($profile['email']) ?></strong></span>
                            </div>
                        </div>
                        <div class="student-profile-completeness-card">
                            <div class="flex items-center justify-between gap-2"><span>Profile Data</span><strong>Connected</strong></div>
                            <small>Optional and unsupported fields are not treated as missing records.</small>
                        </div>
                    </section>

                    <form id="profileForm" action="process/profile-process.php" method="post" enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= studentEscape($studentProfileCsrf) ?>">
                        <input type="hidden" name="remove_photo" id="removeProfilePhoto" value="0">
                        <section class="admin-panel student-profile-panel" aria-labelledby="personalInformationHeading">
                            <header class="student-profile-panel-heading"><div><h3 id="personalInformationHeading">Personal Information</h3><p>Only approved personal details can be edited.</p></div><span class="student-profile-section-icon"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></header>
                            <div class="student-profile-form-grid">
                                <label class="student-profile-field"><span>Full Name</span><input id="profileFullName" type="text" value="<?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?>" readonly aria-readonly="true"><small>Official identity field · read only</small></label>
                                <label class="student-profile-field"><span>Preferred Name</span><input type="text" value="Not recorded in this database" disabled></label>
                                <label class="student-profile-field"><span>Date of Birth</span><input type="text" value="<?= studentEscape($profile['dob'] ?: 'Not recorded') ?>" readonly aria-readonly="true"></label>
                                <label class="student-profile-field"><span>Gender</span><input type="text" value="Not recorded in this database" disabled></label>
                                <label class="student-profile-field"><span>Nationality</span><input type="text" value="Not recorded in this database" disabled></label>
                                <label class="student-profile-field"><span>Mobile Number</span><input id="mobileNumber" type="tel" name="phone" inputmode="tel" autocomplete="tel" maxlength="20" data-profile-editable disabled value="<?= studentEscape($profile['phone']) ?>" required><small class="profile-field-error" data-error-for="mobileNumber"></small></label>
                                <label class="student-profile-field"><span>Personal Email</span><input type="text" value="Not available in this database" disabled></label>
                                <label class="student-profile-field student-profile-field-wide"><span>Address Line 1</span><input id="addressLine1" name="address_line1" type="text" autocomplete="address-line1" maxlength="150" data-profile-editable disabled value="<?= studentEscape($profile['address_line1']) ?>" placeholder="Street address"></label>
                                <label class="student-profile-field student-profile-field-wide"><span>Address Line 2</span><input id="addressLine2" name="address_line2" type="text" autocomplete="address-line2" maxlength="150" data-profile-editable disabled value="<?= studentEscape($profile['address_line2']) ?>" placeholder="Apartment, unit or additional address"></label>
                                <label class="student-profile-field"><span>City</span><input id="addressCity" name="city" type="text" autocomplete="address-level2" maxlength="100" data-profile-editable disabled value="<?= studentEscape($profile['city']) ?>"></label>
                                <label class="student-profile-field"><span>State / Province</span><input id="addressRegion" name="state" type="text" autocomplete="address-level1" maxlength="75" data-profile-editable disabled value="<?= studentEscape($profile['state']) ?>"></label>
                                <label class="student-profile-field"><span>Postal Code</span><input type="text" value="Not available in this database" disabled></label>
                                <label class="student-profile-field"><span>Country</span><input id="addressCountry" name="country" type="text" autocomplete="country-name" maxlength="50" data-profile-editable disabled value="<?= studentEscape($profile['country']) ?>"></label>
                                <label class="student-profile-field student-profile-field-wide"><span><input id="removeAddress" name="remove_address" type="checkbox" value="1" disabled> Remove saved address</span></label>
                            </div>
                        </section>

                        <section class="admin-panel student-profile-panel mt-5" aria-labelledby="contactInformationHeading">
                            <header class="student-profile-panel-heading"><div><h3 id="contactInformationHeading">Contact Information</h3><p>Institute email is read-only. Update supported contact details above.</p></div><span class="student-profile-section-icon"><img src="../icons/bell.svg" alt="" aria-hidden="true"></span></header>
                            <div class="student-profile-contact-grid">
                                <div><small>Institute Email</small><strong><?= studentEscape($profile['email']) ?></strong><span>Read-only</span></div>
                                <div><small>Personal Email</small><strong id="contactPersonalEmail">Not available in this database</strong><span>Not stored</span></div>
                                <div><small>Mobile Number</small><strong id="contactMobileNumber">Not provided</strong><span>Editable in Personal Information</span></div>
                                <label class="student-profile-field"><span>Alternative Contact Number</span><input type="text" value="Not recorded in this database" disabled></label>
                            </div>
                        </section>

                        <section class="admin-panel student-profile-panel mt-5" aria-labelledby="emergencyContactHeading">
                            <header class="student-profile-panel-heading"><div><h3 id="emergencyContactHeading">Emergency Contact</h3><p>The student record stores an emergency contact number only.</p></div><span class="student-profile-section-icon"><img src="../icons/user-outline.svg" alt="" aria-hidden="true"></span></header>
                            <div class="student-profile-form-grid">
                                <label class="student-profile-field"><span>Emergency Contact Number</span><input id="emergencyPhone" name="emergency_contact" type="tel" inputmode="tel" maxlength="20" data-profile-editable disabled value="<?= studentEscape($profile['emergency_contact']) ?>"><small class="profile-field-error" data-error-for="emergencyPhone"></small></label>
                                <label class="student-profile-field"><span>Contact Name</span><input type="text" value="Not recorded in this database" disabled></label>
                            </div>
                        </section>

                        <div id="profileFormFeedback" class="student-profile-feedback" role="status" aria-live="polite"></div>
                        <div id="profileEditActions" class="student-profile-edit-actions" hidden>
                            <p>Changes to supported fields are saved to your student record.</p>
                            <div><button id="cancelProfileEdit" class="schedule-cancel" type="button">Cancel</button><button id="saveProfileChanges" class="schedule-save" type="submit">Save Changes</button></div>
                        </div>
                    </form>
                </div>

                <aside class="space-y-5">
                    <section class="admin-panel student-profile-panel" aria-labelledby="academicInformationHeading">
                        <header class="student-profile-panel-heading"><div><h3 id="academicInformationHeading">Academic Information</h3><p>Official academic fields are read-only.</p></div><span class="student-profile-section-icon"><img src="../icons/book-outline.svg" alt="" aria-hidden="true"></span></header>
                        <dl class="student-profile-readonly-list">
                            <div><dt>Student ID</dt><dd><?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></dd></div>
                            <div><dt>Programme</dt><dd><?= studentEscape($profile['programme'] ?: 'Not recorded') ?></dd></div>
                            <div><dt>Department / Faculty</dt><dd>Not recorded in the student programme schema</dd></div>
                            <div><dt>Intake</dt><dd><?= studentEscape($profile['intake'] ?: 'Not recorded') ?></dd></div>
                            <div><dt>Academic Period</dt><dd><?= studentEscape($currentCourses[0]['academic_period_name'] ?? 'Not recorded') ?></dd></div>
                            <div><dt>Current Level</dt><dd>Not recorded</dd></div>
                            <div><dt>Enrollment Date</dt><dd>Not recorded</dd></div>
                            <div><dt>Expected Completion</dt><dd><?= studentEscape($profile['expected_Completion_year'] ?: 'Not recorded') ?></dd></div>
                            <div><dt>Account Status</dt><dd><?= studentEscape($student['account_status']) ?></dd></div>
                            <div><dt>Study Mode</dt><dd>Not recorded</dd></div>
                            <div><dt>Campus</dt><dd>Not recorded</dd></div>
                        </dl>
                        <p class="student-profile-readonly-note">Student-side edits cannot change official academic records.</p>
                    </section>

                    <section class="admin-panel student-profile-panel" aria-labelledby="programmeSummaryHeading">
                        <header class="student-profile-panel-heading"><div><h3 id="programmeSummaryHeading">Programme Summary</h3><p>Based on current course offerings in your student programme.</p></div></header>
                        <div class="student-profile-programme-summary">
                            <div class="student-profile-summary-field"><small>Programme</small><strong><?= studentEscape($profile['programme'] ?: 'Not recorded') ?></strong></div>
                            <div class="student-profile-programme-stats">
                                <div><strong><?= count($currentOfferings) ?></strong><span>Current Course Offerings</span></div>
                                <div><strong><?= studentEscape($currentCredits) ?></strong><span>Current Credits</span></div>
                                <div><strong>Unavailable</strong><span>GPA scale not recorded</span></div>
                            </div>
                            <div class="student-profile-summary-field student-profile-expected-date"><small>Expected Completion</small><strong><?= studentEscape($profile['expected_Completion_year'] ?: 'Not recorded') ?></strong></div>
                        </div>
                    </section>

                    <section class="admin-panel student-profile-panel" aria-labelledby="identificationHeading">
                        <header class="student-profile-panel-heading"><div><h3 id="identificationHeading">Identification Details</h3><p>These details are not stored in the current database.</p></div><span class="student-profile-section-icon"><img src="../icons/user-outline.svg" alt="" aria-hidden="true"></span></header>
                        <dl class="student-profile-readonly-list student-profile-identity-list">
                            <div><dt>Student ID</dt><dd><?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></dd></div>
                            <div><dt>Passport / National ID</dt><dd>Not recorded</dd></div>
                            <div><dt>Country of Issue</dt><dd>Not available</dd></div>
                            <div><dt>Expiry Date</dt><dd>Not available</dd></div>
                        </dl>
                        <button id="viewIdentificationDetails" class="student-profile-outline-action w-full" type="button">View Details</button>
                    </section>

                    <section id="accountSettings" class="admin-panel student-profile-panel" aria-labelledby="accountSettingsHeading">
                        <header class="student-profile-panel-heading"><div><h3 id="accountSettingsHeading">Account Settings</h3><p>Preferences are saved in this browser only.</p></div><span class="student-profile-section-icon"><img src="../icons/dashboard.svg" alt="" aria-hidden="true"></span></header>
                        <div class="student-profile-settings-grid">
                            <label class="student-profile-setting-select"><span>Language preference</span><select id="languagePreference"><option>English</option><option>French</option><option>Spanish</option></select></label>
                            <label class="student-profile-setting-select"><span>Date format</span><select id="dateFormatPreference"><option value="d MMM yyyy">25 Nov 2026</option><option value="dd/MM/yyyy">25/11/2026</option><option value="MM/dd/yyyy">11/25/2026</option><option value="yyyy-MM-dd">2026-11-25</option></select></label>
                            <label class="student-profile-setting-select"><span>Time format</span><select id="timeFormatPreference"><option value="12">12-hour</option><option value="24">24-hour</option></select></label>
                            <label class="student-profile-setting-select"><span>Default theme</span><select id="defaultThemePreference"><option value="light">Light</option><option value="dark">Dark</option></select></label>
                        </div>
                        <div class="student-profile-preference-toggles">
                            <label class="student-profile-toggle-row" for="emailNotifications"><span><strong>Email notifications</strong><small>General account updates</small></span><input id="emailNotifications" type="checkbox"><i aria-hidden="true"></i></label>
                            <label class="student-profile-toggle-row" for="announcementNotifications"><span><strong>Announcement notifications</strong><small>Institute and academic notices</small></span><input id="announcementNotifications" type="checkbox"><i aria-hidden="true"></i></label>
                            <label class="student-profile-toggle-row" for="paymentReminders"><span><strong>Payment reminders</strong><small>Local preference only; payment notifications are not connected</small></span><input id="paymentReminders" type="checkbox"><i aria-hidden="true"></i></label>
                            <label class="student-profile-toggle-row" for="deadlineReminders"><span><strong>Academic deadline reminders</strong><small>Assignment and assessment due dates</small></span><input id="deadlineReminders" type="checkbox"><i aria-hidden="true"></i></label>
                        </div>
                        <p class="student-profile-settings-note">Language is a saved preference; this prototype interface remains in English.</p>
                        <p id="preferencesFeedback" class="student-profile-preferences-feedback" role="status" aria-live="polite"></p>
                    </section>
                </aside>
            </div>

            <section class="admin-panel student-profile-panel mt-5" aria-labelledby="currentModulesHeading">
                <header class="student-profile-panel-heading"><div><h3 id="currentModulesHeading">Current Course Offerings</h3><p>Available now to your programme; individual enrollment is not recorded.</p></div><a href="courses.php" class="student-profile-row-link">View Offerings</a></header>
                <div class="overflow-x-auto">
                    <table class="admin-student-table admin-directory-table student-profile-modules-table">
                        <thead><tr><th>Course ID</th><th>Course Name</th><th>Academic Period</th><th>Credits</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if (!$currentOfferings): ?>
                                <tr><td colspan="5">No current programme course offerings are available.</td></tr>
                            <?php else: ?>
                                <?php foreach ($currentOfferings as $course): ?>
                                    <tr>
                                        <td><strong class="admin-id"><?= (int) $course['courses_id'] ?></strong></td>
                                        <td><?= studentEscape($course['courses_name']) ?></td>
                                        <td><?= studentEscape($course['academic_period_name'] ?: 'Not recorded') ?></td>
                                        <td><?= studentEscape($course['credit']) ?></td>
                                        <td><span class="student-profile-module-status is-progress">Offered now</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="mt-5 grid items-start gap-5 lg:grid-cols-2">
                <section class="admin-panel student-profile-panel" aria-labelledby="securityHeading">
                    <header class="student-profile-panel-heading"><div><h3 id="securityHeading">Security &amp; Account Access</h3><p>Account status and credential update date from your student account record.</p></div><span class="student-profile-section-icon"><img src="../icons/user-outline.svg" alt="" aria-hidden="true"></span></header>
                    <dl class="student-profile-security-grid">
                        <div><dt>Last Login</dt><dd>Not recorded in this database</dd></div>
                        <div><dt>Current Device</dt><dd>Not recorded in this database</dd></div>
                        <div><dt>Account Status</dt><dd><span class="student-profile-module-status is-completed"><?= studentEscape($student['account_status']) ?></span></dd></div>
                        <div><dt>Credential Updated</dt><dd><?= studentEscape($student['credential_updated_at']) ?></dd></div>
                    </dl>
                    <div class="student-profile-security-actions"><button id="securityChangePassword" class="student-profile-outline-action" type="button">Reset Password</button><button id="reviewLoginActivity" class="student-profile-outline-action" type="button">Review Login Activity</button><a id="forgotPasswordLink" class="student-profile-forgot-link" href="#securityHeading">Forgot Password?</a></div>
                </section>

                <section class="admin-panel student-profile-panel" aria-labelledby="documentsHeading">
                    <header class="student-profile-panel-heading"><div><h3 id="documentsHeading">My Documents</h3><p>Open the existing student document and finance modules.</p></div><span class="student-profile-section-icon"><img src="../icons/certificate-32-regular.svg" alt="" aria-hidden="true"></span></header>
                    <div class="student-profile-document-links">
                        <a href="certificates.php#documentCatalogueHeading"><span><img src="../icons/book-outline.svg" alt="" aria-hidden="true"></span><strong>Academic Transcript</strong><small>Availability is shown in Academic Letters</small><b aria-hidden="true">›</b></a>
                        <a href="certificates.php#documentCatalogueHeading"><span><img src="../icons/certificate-32-regular.svg" alt="" aria-hidden="true"></span><strong>Student Confirmation Letter</strong><small>Open the existing document catalogue</small><b aria-hidden="true">›</b></a>
                        <a href="certificates.php"><span><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span><strong>Academic Letters &amp; Documents</strong><small>View letter services supported by institutional records</small><b aria-hidden="true">›</b></a>
                        <a href="payments.php#paymentHistoryHeading"><span><img src="../icons/payment-16-regular.svg" alt="" aria-hidden="true"></span><strong>Payment Receipts</strong><small>View sample finance transactions</small><b aria-hidden="true">›</b></a>
                        <a href="payments.php#paymentHistoryHeading"><span><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span><strong>Finance Statements</strong><small>Open the existing payments and finance page</small><b aria-hidden="true">›</b></a>
                    </div>
                </section>
            </div>

            <div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(300px,.8fr)]">
                <section class="admin-panel student-profile-panel" aria-labelledby="privacyNoticeHeading">
                    <header class="student-profile-panel-heading"><div><h3 id="privacyNoticeHeading">Privacy &amp; Profile Safety</h3><p>Supported profile fields are read and saved from your student account record.</p></div><span class="student-profile-section-icon"><img src="../icons/user-outline.svg" alt="" aria-hidden="true"></span></header>
                    <p class="student-profile-privacy-text">Your profile contains personal and academic information. Keep your account credentials secure. Supported contact details and profile photos are saved to your student record; fields not represented in the database are unavailable.</p>
                </section>
                <section class="admin-panel student-profile-panel" aria-labelledby="supportHeading">
                    <header class="student-profile-panel-heading"><div><h3 id="supportHeading">Need Help?</h3><p>Official support contact details are not configured in the current application.</p></div><span class="student-profile-section-icon"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span></header>
                    <div class="student-profile-support-links">
                        <span>Student Services</span>
                        <span>Academic Support</span>
                        <span>Finance Support</span>
                        <span>Technical Support</span>
                    </div>
                    <p class="student-profile-support-contact"><small>Contact details are unavailable. Use the institute's official support channel.</small></p>
                </section>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="#supportHeading" class="hover:text-[#234b67]">Student Help</a><a href="profile.php#accountSettings" class="hover:text-[#234b67]">Account Settings</a></nav>
            <span>Student Profile</span>
        </footer>
    </div>

    <dialog class="schedule-modal student-profile-modal student-profile-reset-modal" id="passwordResetModal" aria-labelledby="passwordResetTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="passwordResetModal" aria-label="Close password reset">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/user-outline.svg" alt="" width="22" height="22"></span><div><h2 id="passwordResetTitle">Reset Password</h2><p>We will send a secure reset link to your registered institute email.</p></div></header>
            <form id="profileResetForm" action="process/forgot-password-process.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= studentEscape($studentResetCsrf) ?>">
                <input type="hidden" name="email" value="<?= studentEscape($profile['email']) ?>">
                <p class="student-profile-reset-copy">Reset instructions will be sent to <strong><?= studentEscape($profile['email']) ?></strong>. The email contains a time-limited link and verification code.</p>
                <p id="profileResetFeedback" class="student-profile-feedback" role="status" aria-live="polite"></p>
                <div class="schedule-actions">
                    <button class="schedule-cancel" type="button" data-close-dialog="passwordResetModal">Cancel</button>
                    <button id="profileResetSubmit" class="schedule-save" type="submit">Send Reset Instructions</button>
                </div>
            </form>
        </div>
    </dialog>

    <dialog class="schedule-modal student-profile-modal" id="loginActivityModal" aria-labelledby="loginActivityTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="loginActivityModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/time-line.svg" alt="" width="22" height="22"></span><div><h2 id="loginActivityTitle">Recent Login Activity</h2><p>Login history is not stored in the current database.</p></div></header>
            <div class="student-profile-activity-table-wrap"><table class="student-profile-activity-table"><thead><tr><th>Date / Time</th><th>Device / Browser</th><th>Approx. Location</th><th>Status</th></tr></thead><tbody id="loginActivityBody"></tbody></table></div>
            <div class="schedule-actions"><button class="schedule-cancel" type="button" data-close-dialog="loginActivityModal">Close</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal student-profile-modal" id="identificationModal" aria-labelledby="identificationModalTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="identificationModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/user-outline.svg" alt="" width="22" height="22"></span><div><h2 id="identificationModalTitle">Protected Identification Details</h2><p>Identification records are not supported by the current database.</p></div></header>
            <p class="student-profile-confirm-copy">No passport or national identification details are stored in this student record.</p>
            <p id="identificationFeedback" class="student-profile-feedback" role="status" aria-live="polite"></p>
            <div class="schedule-actions"><button class="schedule-cancel" type="button" data-close-dialog="identificationModal">Close</button><button id="confirmIdentificationView" class="schedule-save" type="button">OK</button></div>
        </div>
    </dialog>

    <div id="profileToast" class="schedule-toast hidden" role="status" aria-live="polite"></div>
</body>
</html>
