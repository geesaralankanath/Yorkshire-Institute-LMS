<?php
session_start();

$studentName = !empty($_SESSION['student_name']) ? trim((string) $_SESSION['student_name']) : 'Student Name';
$studentId = 'B-12345';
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

<body class="dashboard-page student-profile-page min-h-screen min-w-80 font-sans text-[#20262c] antialiased" data-student-name="<?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?>" data-student-id="<?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?>" data-student-initials="<?= htmlspecialchars($studentInitials, ENT_QUOTES, 'UTF-8') ?>">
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
                            <span class="rounded-full bg-[#eaf2f8] px-2 py-0.5 text-[8px] font-semibold text-[#35617e]">0 unread</span>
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
                        <a href="../transition.php?to=signin" class="profile-menu-signout block px-3 py-2 text-[10px]" role="menuitem">Sign Out</a>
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
                <p><strong>Frontend profile prototype:</strong> personal edits remain in this page session, while the profile photo and preferences stay in this browser only. No account, academic record or password is changed on a server. Academic details marked unavailable were not supplied in the sample profile.</p>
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
                                <img id="profilePhotoImage" alt="Student profile photo" hidden>
                            </div>
                            <div class="student-profile-photo-actions">
                                <input id="profilePhotoInput" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" hidden disabled aria-label="Choose a profile photo">
                                <button id="changePhotoButton" class="student-profile-text-action" type="button" disabled>Change Photo</button>
                                <button id="removePhotoButton" class="student-profile-text-action student-profile-remove-action" type="button" disabled hidden>Remove Photo</button>
                                <button id="restoreDefaultAvatarButton" class="student-profile-text-action" type="button" disabled>Restore Default Photo</button>
                                <small>JPG, PNG or WEBP · max 1 MB · saved in this browser only</small>
                            </div>
                        </div>
                        <div class="student-profile-summary-info">
                            <div class="flex flex-wrap items-center gap-2"><h3 id="profileSummaryHeading"><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?></h3><span class="student-profile-status-badge">Active Student <small>sample</small></span></div>
                            <p id="profilePreferredSummary" class="student-profile-preferred-summary" hidden></p>
                            <p class="student-profile-id-line">Student ID <strong><?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></strong></p>
                            <div class="student-profile-summary-meta">
                                <span><small>Programme</small><strong>Not available in sample profile</strong></span>
                                <span><small>Academic year / level</small><strong>2026/27 sample · level not supplied</strong></span>
                                <span><small>Primary institute email</small><strong>Not available in sample profile</strong></span>
                            </div>
                        </div>
                        <div class="student-profile-completeness-card">
                            <div class="flex items-center justify-between gap-2"><span>Profile Completeness</span><strong id="profileCompletenessValue">0%</strong></div>
                            <div class="student-profile-progress-track" role="progressbar" aria-label="Profile completeness" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span id="profileCompletenessBar"></span></div>
                            <small id="profileCompletenessHint">Add your contact information to complete your profile.</small>
                        </div>
                    </section>

                    <form id="profileForm" novalidate>
                        <section class="admin-panel student-profile-panel" aria-labelledby="personalInformationHeading">
                            <header class="student-profile-panel-heading"><div><h3 id="personalInformationHeading">Personal Information</h3><p>Only approved personal details can be edited.</p></div><span class="student-profile-section-icon"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></header>
                            <div class="student-profile-form-grid">
                                <label class="student-profile-field"><span>Full Name</span><input id="profileFullName" type="text" value="<?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?>" readonly aria-readonly="true"><small>Official identity field · read only</small></label>
                                <label class="student-profile-field"><span>Preferred Name</span><input id="preferredName" type="text" maxlength="60" data-profile-editable disabled placeholder="Add a preferred name"></label>
                                <label class="student-profile-field"><span>Date of Birth</span><input type="text" value="Not available in sample profile" readonly aria-readonly="true"></label>
                                <label class="student-profile-field"><span>Gender</span><input type="text" value="Not available in sample profile" readonly aria-readonly="true"></label>
                                <label class="student-profile-field"><span>Nationality</span><input type="text" value="Not available in sample profile" readonly aria-readonly="true"></label>
                                <label class="student-profile-field"><span>Mobile Number</span><input id="mobileNumber" type="tel" inputmode="tel" autocomplete="tel" maxlength="24" data-profile-editable disabled placeholder="Add mobile number"><small class="profile-field-error" data-error-for="mobileNumber"></small></label>
                                <label class="student-profile-field"><span>Personal Email</span><input id="personalEmail" type="email" inputmode="email" autocomplete="email" maxlength="120" data-profile-editable disabled placeholder="Add personal email"><small class="profile-field-error" data-error-for="personalEmail"></small></label>
                                <label class="student-profile-field student-profile-field-wide"><span>Address Line 1</span><input id="addressLine1" type="text" autocomplete="address-line1" maxlength="120" data-profile-editable disabled placeholder="Street address"></label>
                                <label class="student-profile-field student-profile-field-wide"><span>Address Line 2</span><input id="addressLine2" type="text" autocomplete="address-line2" maxlength="120" data-profile-editable disabled placeholder="Apartment, unit or additional address"></label>
                                <label class="student-profile-field"><span>City</span><input id="addressCity" type="text" autocomplete="address-level2" maxlength="70" data-profile-editable disabled></label>
                                <label class="student-profile-field"><span>State / Province</span><input id="addressRegion" type="text" autocomplete="address-level1" maxlength="70" data-profile-editable disabled></label>
                                <label class="student-profile-field"><span>Postal Code</span><input id="postalCode" type="text" autocomplete="postal-code" maxlength="20" data-profile-editable disabled></label>
                                <label class="student-profile-field"><span>Country</span><input id="addressCountry" type="text" autocomplete="country-name" maxlength="70" data-profile-editable disabled></label>
                            </div>
                        </section>

                        <section class="admin-panel student-profile-panel mt-5" aria-labelledby="contactInformationHeading">
                            <header class="student-profile-panel-heading"><div><h3 id="contactInformationHeading">Contact Information</h3><p>Institute email is read-only. Update personal contact details above.</p></div><span class="student-profile-section-icon"><img src="../icons/bell.svg" alt="" aria-hidden="true"></span></header>
                            <div class="student-profile-contact-grid">
                                <div><small>Institute Email</small><strong>Not available in sample profile</strong><span>Read-only</span></div>
                                <div><small>Personal Email</small><strong id="contactPersonalEmail">Not provided</strong><span>Editable in Personal Information</span></div>
                                <div><small>Mobile Number</small><strong id="contactMobileNumber">Not provided</strong><span>Editable in Personal Information</span></div>
                                <label class="student-profile-field"><span>Alternative Contact Number</span><input id="alternativeContactNumber" type="tel" inputmode="tel" autocomplete="tel-national" maxlength="24" data-profile-editable disabled placeholder="Optional alternative number"><small class="profile-field-error" data-error-for="alternativeContactNumber"></small></label>
                            </div>
                        </section>

                        <section class="admin-panel student-profile-panel mt-5" aria-labelledby="emergencyContactHeading">
                            <header class="student-profile-panel-heading"><div><h3 id="emergencyContactHeading">Emergency Contact</h3><p>Optional. If you enter an emergency contact, name, relationship and phone are required.</p></div><span class="student-profile-section-icon"><img src="../icons/user-outline.svg" alt="" aria-hidden="true"></span></header>
                            <div class="student-profile-form-grid">
                                <label class="student-profile-field"><span>Contact Name</span><input id="emergencyName" type="text" autocomplete="off" maxlength="100" data-profile-editable disabled><small class="profile-field-error" data-error-for="emergencyName"></small></label>
                                <label class="student-profile-field"><span>Relationship</span><input id="emergencyRelationship" type="text" maxlength="60" data-profile-editable disabled placeholder="e.g. Parent, partner, guardian"><small class="profile-field-error" data-error-for="emergencyRelationship"></small></label>
                                <label class="student-profile-field"><span>Phone Number</span><input id="emergencyPhone" type="tel" inputmode="tel" maxlength="24" data-profile-editable disabled><small class="profile-field-error" data-error-for="emergencyPhone"></small></label>
                                <label class="student-profile-field"><span>Alternative Phone</span><input id="emergencyAlternativePhone" type="tel" inputmode="tel" maxlength="24" data-profile-editable disabled></label>
                                <label class="student-profile-field student-profile-field-wide"><span>Email</span><input id="emergencyEmail" type="email" inputmode="email" maxlength="120" data-profile-editable disabled><small class="profile-field-error" data-error-for="emergencyEmail"></small></label>
                                <label class="student-profile-field student-profile-field-wide"><span>Address</span><textarea id="emergencyAddress" rows="2" maxlength="240" data-profile-editable disabled></textarea></label>
                            </div>
                        </section>

                        <div id="profileFormFeedback" class="student-profile-feedback" role="status" aria-live="polite"></div>
                        <div id="profileEditActions" class="student-profile-edit-actions" hidden>
                            <p>Changes are held in this browser page only; no profile data is sent to a server.</p>
                            <div><button id="cancelProfileEdit" class="schedule-cancel" type="button">Cancel</button><button id="saveProfileChanges" class="schedule-save" type="submit">Save Changes</button></div>
                        </div>
                    </form>
                </div>

                <aside class="space-y-5">
                    <section class="admin-panel student-profile-panel" aria-labelledby="academicInformationHeading">
                        <header class="student-profile-panel-heading"><div><h3 id="academicInformationHeading">Academic Information</h3><p>Official academic fields are read-only.</p></div><span class="student-profile-section-icon"><img src="../icons/book-outline.svg" alt="" aria-hidden="true"></span></header>
                        <dl class="student-profile-readonly-list">
                            <div><dt>Student ID</dt><dd><?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></dd></div>
                            <div><dt>Programme</dt><dd>Not available in sample profile</dd></div>
                            <div><dt>Department / Faculty</dt><dd>Not available in sample profile</dd></div>
                            <div><dt>Intake</dt><dd>Not available in sample profile</dd></div>
                            <div><dt>Academic Year</dt><dd>2026/27 <small>sample context</small></dd></div>
                            <div><dt>Current Level</dt><dd>Not available in sample profile</dd></div>
                            <div><dt>Enrollment Date</dt><dd>Not available in sample profile</dd></div>
                            <div><dt>Expected Completion</dt><dd>Not available in sample profile</dd></div>
                            <div><dt>Enrollment Status</dt><dd><span class="student-profile-status-badge">Active Student <small>sample</small></span></dd></div>
                            <div><dt>Study Mode</dt><dd>Not available in sample profile</dd></div>
                            <div><dt>Campus</dt><dd>Not available in sample profile</dd></div>
                        </dl>
                        <p class="student-profile-readonly-note">Student-side edits cannot change official academic records.</p>
                    </section>

                    <section class="admin-panel student-profile-panel" aria-labelledby="programmeSummaryHeading">
                        <header class="student-profile-panel-heading"><div><h3 id="programmeSummaryHeading">Programme Summary</h3><p>Derived from the six sample courses in My Courses.</p></div></header>
                        <div class="student-profile-programme-summary">
                            <div class="student-profile-summary-field"><small>Programme</small><strong>Not available in sample profile</strong></div>
                            <div class="student-profile-programme-stats">
                                <div><strong id="modulesEnrolled">6</strong><span>Modules Enrolled</span></div>
                                <div><strong id="modulesCompleted">1</strong><span>Modules Completed</span></div>
                                <div><strong id="creditsCompleted">8</strong><span>Credits Completed</span></div>
                            </div>
                            <div class="student-profile-progress-label"><span>Sample course completion</span><strong id="courseCompletionValue">17%</strong></div>
                            <div class="student-profile-progress-track" role="progressbar" aria-label="Sample course completion" aria-valuemin="0" aria-valuemax="100" aria-valuenow="17"><span id="courseCompletionBar"></span></div>
                            <small class="student-profile-progress-disclaimer">1 of 6 listed courses completed. This is not a programme award or official credit audit.</small>
                            <div class="student-profile-summary-field student-profile-expected-date"><small>Expected Completion</small><strong>Not available in sample profile</strong></div>
                        </div>
                    </section>

                    <section class="admin-panel student-profile-panel" aria-labelledby="identificationHeading">
                        <header class="student-profile-panel-heading"><div><h3 id="identificationHeading">Identification Details</h3><p>Protected details are not held in this prototype.</p></div><span class="student-profile-section-icon"><img src="../icons/user-outline.svg" alt="" aria-hidden="true"></span></header>
                        <dl class="student-profile-readonly-list student-profile-identity-list">
                            <div><dt>Student ID</dt><dd><?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></dd></div>
                            <div><dt>Passport / National ID</dt><dd>****4821 <small>sample mask only</small></dd></div>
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
                            <label class="student-profile-toggle-row" for="paymentReminders"><span><strong>Payment reminders</strong><small>Sample tuition and invoice reminders</small></span><input id="paymentReminders" type="checkbox"><i aria-hidden="true"></i></label>
                            <label class="student-profile-toggle-row" for="deadlineReminders"><span><strong>Academic deadline reminders</strong><small>Assignment and assessment due dates</small></span><input id="deadlineReminders" type="checkbox"><i aria-hidden="true"></i></label>
                        </div>
                        <p class="student-profile-settings-note">Language is a saved preference; this prototype interface remains in English.</p>
                        <p id="preferencesFeedback" class="student-profile-preferences-feedback" role="status" aria-live="polite"></p>
                    </section>
                </aside>
            </div>

            <section class="admin-panel student-profile-panel mt-5" aria-labelledby="currentModulesHeading">
                <header class="student-profile-panel-heading"><div><h3 id="currentModulesHeading">Current Modules</h3><p>Sample course progress and lecturers aligned with the Student Panel course data.</p></div><a href="courses.php" class="student-profile-row-link">View Courses</a></header>
                <div class="overflow-x-auto">
                    <table class="admin-student-table admin-directory-table student-profile-modules-table">
                        <thead><tr><th>Module Code</th><th>Module Name</th><th>Lecturer</th><th>Credits</th><th>Status</th></tr></thead>
                        <tbody>
                            <tr><td><strong class="admin-id">MGT401</strong></td><td>Management Theory &amp; Organizational Behavior</td><td>Dr. Alice Varrow</td><td>15</td><td><span class="student-profile-module-status is-progress">In Progress</span></td></tr>
                            <tr><td><strong class="admin-id">ECON202</strong></td><td>Macroeconomic Analysis</td><td>Prof. Robert Henderson</td><td>12</td><td><span class="student-profile-module-status is-progress">In Progress</span></td></tr>
                            <tr><td><strong class="admin-id">LEAD305</strong></td><td>Leadership Development</td><td>Dr. Marcus Thorne</td><td>10</td><td><span class="student-profile-module-status is-progress">In Progress</span></td></tr>
                            <tr><td><strong class="admin-id">FIN201</strong></td><td>Corporate Finance &amp; Risk</td><td>Dr. Michael Chan</td><td>15</td><td><span class="student-profile-module-status is-progress">In Progress</span></td></tr>
                            <tr><td><strong class="admin-id">COMM110</strong></td><td>Business Communication</td><td>Emma Thompson</td><td>8</td><td><span class="student-profile-module-status is-completed">Completed</span></td></tr>
                            <tr><td><strong class="admin-id">MKT301</strong></td><td>Strategic Marketing</td><td>Dr. Robert Vance</td><td>12</td><td><span class="student-profile-module-status is-not-started">Not Started</span></td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="mt-5 grid items-start gap-5 lg:grid-cols-2">
                <section class="admin-panel student-profile-panel" aria-labelledby="securityHeading">
                    <header class="student-profile-panel-heading"><div><h3 id="securityHeading">Security &amp; Account Access</h3><p>Illustrative profile details only; no session monitoring is connected.</p></div><span class="student-profile-section-icon"><img src="../icons/user-outline.svg" alt="" aria-hidden="true"></span></header>
                    <dl class="student-profile-security-grid">
                        <div><dt>Last Login</dt><dd id="lastLoginDate">25 Nov 2026 · 8:30 PM <small>sample record</small></dd></div>
                        <div><dt>Current Device</dt><dd>Windows PC · Chrome <small>sample record</small></dd></div>
                        <div><dt>Account Status</dt><dd><span class="student-profile-module-status is-completed">Active · sample</span></dd></div>
                        <div><dt>Password Last Updated</dt><dd>Not available <small>no password data stored</small></dd></div>
                    </dl>
                    <div class="student-profile-security-actions"><button id="securityChangePassword" class="student-profile-outline-action" type="button">Reset Password</button><button id="reviewLoginActivity" class="student-profile-outline-action" type="button">Review Login Activity</button><a id="forgotPasswordLink" class="student-profile-forgot-link" href="#securityHeading">Forgot Password?</a></div>
                </section>

                <section class="admin-panel student-profile-panel" aria-labelledby="documentsHeading">
                    <header class="student-profile-panel-heading"><div><h3 id="documentsHeading">My Documents</h3><p>Open the existing student document and finance modules.</p></div><span class="student-profile-section-icon"><img src="../icons/certificate-32-regular.svg" alt="" aria-hidden="true"></span></header>
                    <div class="student-profile-document-links">
                        <a href="certificates.php#documentCatalogueHeading"><span><img src="../icons/book-outline.svg" alt="" aria-hidden="true"></span><strong>Academic Transcript</strong><small>Request or preview from Academic Letters</small><b aria-hidden="true">›</b></a>
                        <a href="certificates.php#documentCatalogueHeading"><span><img src="../icons/certificate-32-regular.svg" alt="" aria-hidden="true"></span><strong>Student Confirmation Letter</strong><small>Open the existing document catalogue</small><b aria-hidden="true">›</b></a>
                        <a href="certificates.php"><span><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span><strong>Academic Letters &amp; Documents</strong><small>Track frontend-only document requests</small><b aria-hidden="true">›</b></a>
                        <a href="payments.php#paymentHistoryHeading"><span><img src="../icons/payment-16-regular.svg" alt="" aria-hidden="true"></span><strong>Payment Receipts</strong><small>View sample finance transactions</small><b aria-hidden="true">›</b></a>
                        <a href="payments.php#paymentHistoryHeading"><span><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span><strong>Finance Statements</strong><small>Open the existing payments and finance page</small><b aria-hidden="true">›</b></a>
                    </div>
                </section>
            </div>

            <div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(300px,.8fr)]">
                <section class="admin-panel student-profile-panel" aria-labelledby="privacyNoticeHeading">
                    <header class="student-profile-panel-heading"><div><h3 id="privacyNoticeHeading">Privacy &amp; Profile Safety</h3><p>Information on this page is an example of a student self-service profile.</p></div><span class="student-profile-section-icon"><img src="../icons/user-outline.svg" alt="" aria-hidden="true"></span></header>
                    <p class="student-profile-privacy-text">Your profile contains personal and academic information. Keep your account credentials secure. This prototype stores a selected profile photo in this browser only; it does not upload the photo, change your password or save personal edits to an institute server.</p>
                </section>
                <section class="admin-panel student-profile-panel" aria-labelledby="supportHeading">
                    <header class="student-profile-panel-heading"><div><h3 id="supportHeading">Need Help?</h3><p>Contact details below are reused from the project support page.</p></div><span class="student-profile-section-icon"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span></header>
                    <div class="student-profile-support-links">
                        <a href="mailto:support@yorkshire-institute.example?subject=Student%20Services%20Support">Contact Student Services</a>
                        <a href="mailto:support@yorkshire-institute.example?subject=Academic%20Support">Academic Support</a>
                        <a href="mailto:support@yorkshire-institute.example?subject=Finance%20Support">Finance Support</a>
                        <a href="mailto:support@yorkshire-institute.example?subject=Technical%20Support">Technical Support</a>
                    </div>
                    <p class="student-profile-support-contact"><a href="mailto:support@yorkshire-institute.example">support@yorkshire-institute.example</a><a href="tel:+94721234567">+94 72 123 4567</a><small>Project demo contact details.</small></p>
                </section>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="#supportHeading" class="hover:text-[#234b67]">Student Help</a><a href="profile.php#accountSettings" class="hover:text-[#234b67]">Account Settings</a></nav>
            <span>Student Profile · Demo</span>
        </footer>
    </div>

    <dialog class="schedule-modal student-profile-modal student-profile-reset-modal" id="passwordResetModal" aria-labelledby="passwordResetTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="passwordResetModal" aria-label="Close password reset">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/user-outline.svg" alt="" width="22" height="22"></span><div><h2 id="passwordResetTitle">Reset Password</h2><p>Verify your account using your registered email.</p></div></header>
            <div class="student-profile-reset-security"><strong>For account security, password resets are verified through your registered email.</strong><span>Email delivery and password changes are simulated in this prototype.</span></div>

            <section class="student-profile-reset-step" data-reset-step="account" aria-labelledby="resetAccountHeading">
                <h3 id="resetAccountHeading">Step 1 · Verify Account</h3>
                <dl class="student-profile-reset-account">
                    <div><dt>Student Name</dt><dd><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div><dt>Student ID</dt><dd><?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div><dt>Demo email destination</dt><dd>r*****@yorkshire.edu</dd></div>
                </dl>
                <p class="student-profile-reset-demo-note">The registered institute email is not connected in this demo. The masked address is an example only.</p>
                <p id="resetInstructionsFeedback" class="student-profile-feedback" role="status" aria-live="polite"></p>
                <div class="schedule-actions"><button id="sendResetCode" class="schedule-save" type="button">Send Verification Code</button></div>
            </section>

            <section class="student-profile-reset-step" data-reset-step="code" aria-labelledby="resetCodeHeading" hidden>
                <h3 id="resetCodeHeading">Step 2 · Verify Code</h3>
                <p class="student-profile-reset-copy">Reset instructions have been generated for this frontend demo.</p>
                <div class="student-profile-demo-code"><span>Demo Verification Code</span><strong id="demoVerificationCode">------</strong><small>This code is displayed for demonstration only. It was not emailed.</small></div>
                <label class="student-profile-field" for="resetVerificationCode"><span>6-digit Verification Code</span><input id="resetVerificationCode" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" aria-describedby="resetCodeExpiry" placeholder="Enter code"></label>
                <p id="resetCodeFeedback" class="student-profile-feedback" role="status" aria-live="polite"></p>
                <div class="student-profile-reset-countdowns"><span id="resetCodeExpiry">Code expires in 5 minutes.</span><span id="resetResendCountdown">Resend available in 60 seconds.</span></div>
                <div class="schedule-actions"><button id="resendResetCode" class="schedule-cancel" type="button" disabled>Resend Code</button><button id="verifyResetCode" class="schedule-save" type="button">Verify Code</button></div>
            </section>

            <section class="student-profile-reset-step" data-reset-step="password" aria-labelledby="resetNewPasswordHeading" hidden>
                <h3 id="resetNewPasswordHeading">Step 3 · Set New Password</h3>
                <p class="student-profile-reset-copy">The demo code was verified. Choose a new password for this simulated flow.</p>
                <form id="resetPasswordForm" class="student-profile-password-form" novalidate>
                    <label class="student-profile-field"><span>New Password</span><span class="student-profile-password-input"><input id="resetNewPassword" type="password" autocomplete="new-password" aria-describedby="resetPasswordRequirements resetPasswordStrengthText"><button type="button" data-toggle-password="resetNewPassword" aria-label="Show new password">Show</button></span></label>
                    <div class="student-profile-password-strength"><div class="flex items-center justify-between"><span>Password strength</span><strong id="resetPasswordStrengthText">Not entered</strong></div><div id="resetPasswordStrengthTrack" class="student-profile-progress-track" role="progressbar" aria-label="Password strength" aria-valuemin="0" aria-valuemax="5" aria-valuenow="0"><span id="resetPasswordStrengthBar"></span></div></div>
                    <ul id="resetPasswordRequirements" class="student-profile-password-requirements">
                        <li data-reset-password-rule="length">At least 8 characters</li><li data-reset-password-rule="uppercase">One uppercase letter</li><li data-reset-password-rule="lowercase">One lowercase letter</li><li data-reset-password-rule="number">One number</li><li data-reset-password-rule="special">One special character</li>
                    </ul>
                    <label class="student-profile-field"><span>Confirm New Password</span><span class="student-profile-password-input"><input id="resetConfirmPassword" type="password" autocomplete="new-password" aria-describedby="resetPasswordMatch"><button type="button" data-toggle-password="resetConfirmPassword" aria-label="Show confirmation password">Show</button></span></label>
                    <p id="resetPasswordMatch" class="student-profile-reset-match" role="status" aria-live="polite">Enter your password again to confirm.</p>
                    <p id="resetPasswordFeedback" class="student-profile-feedback" role="status" aria-live="polite"></p>
                    <div class="schedule-actions"><button id="backToResetCode" class="schedule-cancel" type="button">Back</button><button id="finishPasswordReset" class="schedule-save" type="submit" disabled>Reset Password</button></div>
                </form>
            </section>

            <section class="student-profile-reset-step" data-reset-step="success" aria-labelledby="resetSuccessHeading" hidden>
                <h3 id="resetSuccessHeading">Step 4 · Complete</h3>
                <p class="student-profile-reset-success" role="status">Password reset completed successfully in this frontend demo.</p>
                <p class="student-profile-reset-demo-note">No email was sent and no backend password was changed.</p>
                <div class="schedule-actions"><button class="schedule-save" type="button" data-close-dialog="passwordResetModal">Done</button></div>
            </section>
        </div>
    </dialog>

    <dialog class="schedule-modal student-profile-modal" id="loginActivityModal" aria-labelledby="loginActivityTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="loginActivityModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/time-line.svg" alt="" width="22" height="22"></span><div><h2 id="loginActivityTitle">Recent Login Activity</h2><p>Illustrative sample activity. No authentication logs are connected.</p></div></header>
            <div class="student-profile-activity-table-wrap"><table class="student-profile-activity-table"><thead><tr><th>Date / Time</th><th>Device / Browser</th><th>Approx. Location</th><th>Status</th></tr></thead><tbody id="loginActivityBody"></tbody></table></div>
            <div class="schedule-actions"><button class="schedule-cancel" type="button" data-close-dialog="loginActivityModal">Close</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal student-profile-modal" id="identificationModal" aria-labelledby="identificationModalTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="identificationModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/user-outline.svg" alt="" width="22" height="22"></span><div><h2 id="identificationModalTitle">Protected Identification Details</h2><p>Confirmation required to view the sample mask.</p></div></header>
            <p class="student-profile-confirm-copy">This demo contains no full passport or national ID number. The masked value <strong>****4821</strong> is a placeholder for interface demonstration only.</p>
            <label class="student-profile-confirm-check"><input id="identificationAcknowledgement" type="checkbox"><span>I understand no full identification value is available in this profile.</span></label>
            <p id="identificationFeedback" class="student-profile-feedback" role="status" aria-live="polite"></p>
            <div class="schedule-actions"><button class="schedule-cancel" type="button" data-close-dialog="identificationModal">Close</button><button id="confirmIdentificationView" class="schedule-save" type="button">Continue</button></div>
        </div>
    </dialog>

    <div id="profileToast" class="schedule-toast hidden" role="status" aria-live="polite"></div>
</body>
</html>
