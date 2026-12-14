<?php
require_once __DIR__ . '/auth.php';
require_lecturer_auth();

$lecturerId = (int) $_SESSION['lecturer_id'];
try {
    $accountResult = Database::search(
        'SELECT u.email, u.first_name, u.last_name, u.phone, u.profile_photo_url,
                lp.about, ls.office_location, ls.attendance_duration,
                ls.marking_scale, ls.calendar_view, ls.timezone,
                ls.allow_late_submissions, ls.show_student_contacts,
                ls.notify_assignment_submissions, ls.notify_attendance_alerts,
                ls.notify_student_progress, ls.notify_faculty_announcements,
                ls.notify_weekly_summary
         FROM users AS u
         INNER JOIN lecturer_profiles AS lp ON lp.users_id = u.id
         LEFT JOIN lecturer_settings AS ls ON ls.users_id = u.id
         WHERE u.id = ?
         LIMIT 1',
        'i',
        [$lecturerId]
    );
    $account = $accountResult->fetch_assoc();
    if (!$account) {
        throw new RuntimeException('Lecturer account was not found.');
    }
} catch (Throwable $error) {
    error_log('Lecturer settings load failed: ' . $error->getMessage());
    http_response_code(503);
    exit('Settings are unavailable right now. Please try again later.');
}

$lecturerName = trim((string) $account['first_name'] . ' ' . (string) $account['last_name']);
$lecturerEmail = (string) $account['email'];
$profilePhotoUrl = trim((string) ($account['profile_photo_url'] ?? ''));
$settings = [
    'office_location' => (string) ($account['office_location'] ?? ''),
    'attendance_duration' => (int) ($account['attendance_duration'] ?? 15),
    'marking_scale' => (string) ($account['marking_scale'] ?? '100'),
    'calendar_view' => (string) ($account['calendar_view'] ?? 'weekly'),
    'timezone' => (string) ($account['timezone'] ?? 'Asia/Colombo'),
    'allow_late_submissions' => (int) ($account['allow_late_submissions'] ?? 1),
    'show_student_contacts' => (int) ($account['show_student_contacts'] ?? 1),
    'notify_assignment_submissions' => (int) ($account['notify_assignment_submissions'] ?? 1),
    'notify_attendance_alerts' => (int) ($account['notify_attendance_alerts'] ?? 1),
    'notify_student_progress' => (int) ($account['notify_student_progress'] ?? 1),
    'notify_faculty_announcements' => (int) ($account['notify_faculty_announcements'] ?? 1),
    'notify_weekly_summary' => (int) ($account['notify_weekly_summary'] ?? 0),
];
$csrfToken = htmlspecialchars(
    (string) ($_SESSION['lecturer_csrf_token'] ?? ''),
    ENT_QUOTES,
    'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="en" class="lecturer-portal-html">
<head>
    <meta charset="UTF-8">
    <script src="theme.js?v=<?= filemtime(__DIR__ . '/theme.js') ?>"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Yorkshire Lecturer Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="theme.css?v=<?= filemtime(__DIR__ . '/theme.css') ?>">
    <script src="lecturer.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/lecturer.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body class="admin-dashboard-page min-h-screen min-w-80 font-sans text-[#26323a] antialiased">
    <?php include __DIR__ . '/sidebar.php'; ?>


    <div class="admin-dashboard-shell min-h-screen lg:pl-[238px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/92 px-4 backdrop-blur-xl md:px-6">
            <button id="openLecturerSidebar" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] lg:hidden" type="button" aria-label="Open navigation"><img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true"></button>
            <h1 class="text-[14px] font-semibold text-[#273139]">Settings</h1>
            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <button id="lecturerNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="lecturerNotificationPanel">
                    <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true"><span class="absolute right-1.5 top-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span>
                </button>
                <div class="relative">
                    <button id="lecturerProfileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="lecturerProfileMenu">
                        <?php lecturer_header_avatar(); ?>
                        <span class="hidden leading-tight sm:block"><strong class="block text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></strong><small class="text-[8px] text-[#7c8790]">Faculty Portal</small></span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="lecturerProfileMenu" class="admin-popover absolute right-0 top-full mt-2 hidden w-56 py-1.5" role="menu">
                        <a href="settings.php" class="admin-menu-item" role="menuitem">Settings</a>
                        <?php lecturer_logout_form('admin-menu-item admin-menu-signout', true); ?>
                    </div>
                </div>
            </div>
        </header>

        <main class="admin-dashboard-content px-4 py-5 sm:px-6 lg:px-7">
            <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">LECTURER PREFERENCES</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Settings</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Manage your account, teaching preferences, notifications, and security.</p>
                </div>
                <button id="saveLecturerSettings" class="quick-action-button" type="button"><span class="text-[16px] leading-none" aria-hidden="true">&#10003;</span>Save changes</button>
            </section>

            <p id="lecturerSettingsFeedback" class="mt-4 hidden rounded-lg border border-[#c9e2d2] bg-[#f0f8f3] px-4 py-3 text-[10px] text-[#397050]" role="status"></p>

            <div class="mt-5 grid gap-5 lg:grid-cols-[220px_minmax(0,1fr)]">
                <nav class="admin-settings-nav" aria-label="Lecturer settings sections">
                    <button type="button" class="is-active" data-lecturer-settings-tab="profile"><img src="../icons/user.svg" alt="" aria-hidden="true">Account</button>
                    <button type="button" data-lecturer-settings-tab="teaching"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">Teaching</button>
                    <button type="button" data-lecturer-settings-tab="notifications"><img src="../icons/bell.svg" alt="" aria-hidden="true">Notifications</button>
                    <button type="button" data-lecturer-settings-tab="security"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true">Security</button>
                </nav>

                <div class="min-w-0 space-y-5">
                    <section class="admin-panel admin-settings-section" data-lecturer-settings-panel="profile">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Account Information</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Your lecturer identity and contact details</p></header>
                        <form id="lecturerSettingsForm" class="border-t border-[#e2e8ec] p-4 sm:p-5">
                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                            <div class="mb-5 flex flex-wrap items-center gap-4">
                                <div class="flex flex-col items-center gap-2">
                                    <span class="relative grid size-14 place-items-center overflow-hidden rounded-full bg-[#0a3d61] text-[13px] font-bold text-white"><?= htmlspecialchars(strtoupper(substr((string) $account['first_name'], 0, 1) . substr((string) $account['last_name'], 0, 1)), ENT_QUOTES, 'UTF-8') ?><img id="settingsProfileAvatarImage" src="<?= htmlspecialchars($profilePhotoUrl, ENT_QUOTES, 'UTF-8') ?>" class="absolute inset-0 <?= $profilePhotoUrl === '' ? 'hidden' : '' ?> size-full object-cover" alt=""></span>
                                    <input id="settingsProfileImageInput" class="sr-only" type="file" name="profile_photo" form="lecturerSettingsForm" accept="image/jpeg,image/png,image/webp" aria-label="Choose profile photo">
                                    <div class="flex items-center gap-2">
                                        <button id="settingsChooseProfileImage" class="rounded-md border border-[#d6dee4] bg-white px-2 py-1 text-[8px] font-semibold text-[#35536a] hover:bg-[#f4f7f9]" type="button">Change photo</button>
                                        <button id="settingsRemoveProfileImage" class="<?= $profilePhotoUrl === '' ? 'hidden ' : '' ?>rounded-md border border-[#e5d7d7] bg-white px-2 py-1 text-[8px] font-semibold text-[#975256] hover:bg-[#fff7f7]" type="button">Remove</button>
                                    </div>
                                    <small class="text-center text-[7px] text-[#89949b]">JPG, PNG or WebP · Max 5 MB</small>
                                </div>
                                <div><strong class="block text-[12px]"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></strong><p class="mt-1 text-[9px] text-[#89949b]"><?= htmlspecialchars($lecturerEmail, ENT_QUOTES, 'UTF-8') ?></p></div>
                            </div>
                            <p id="settingsProfileImageFeedback" class="mb-4 hidden text-[9px] text-[#526675]" role="status" aria-live="polite"></p>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="admin-settings-field"><span>Display Name</span><input id="lecturerSettingsName" name="name" type="text" maxlength="101" required value="<?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?>"></label>
                                <label class="admin-settings-field"><span>University Email</span><input id="lecturerSettingsEmail" name="email" type="email" maxlength="150" required value="<?= htmlspecialchars($lecturerEmail, ENT_QUOTES, 'UTF-8') ?>"></label>
                                <label class="admin-settings-field"><span>Phone Number</span><input id="lecturerSettingsPhone" name="phone" type="tel" maxlength="20" value="<?= htmlspecialchars((string) $account['phone'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Add a contact number"></label>
                                <label class="admin-settings-field"><span>Office Location</span><input id="lecturerSettingsOffice" name="office_location" type="text" maxlength="80" value="<?= htmlspecialchars($settings['office_location'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Building or room"></label>
                                <label class="admin-settings-field sm:col-span-2"><span>About</span><textarea id="lecturerSettingsAbout" name="about" rows="4" maxlength="600" class="w-full resize-y rounded-lg border border-[#d6dee4] bg-white px-3 py-2.5 text-[10px] outline-none focus:border-[#7e9bb4] focus:ring-2 focus:ring-[#2f6e9a]/10" placeholder="Share a short professional introduction."><?= htmlspecialchars((string) $account['about'], ENT_QUOTES, 'UTF-8') ?></textarea></label>
                            </div>
                        </form>
                    </section>

                    <section class="admin-panel admin-settings-section hidden" data-lecturer-settings-panel="teaching">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Teaching Preferences</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Set defaults for class sessions and grading</p></header>
                        <div class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]">
                            <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5">
                                <label class="admin-settings-field"><span>Default Attendance Duration</span><select form="lecturerSettingsForm" name="attendance_duration"><option value="10" <?= $settings['attendance_duration'] === 10 ? 'selected' : '' ?>>10 minutes</option><option value="15" <?= $settings['attendance_duration'] === 15 ? 'selected' : '' ?>>15 minutes</option><option value="20" <?= $settings['attendance_duration'] === 20 ? 'selected' : '' ?>>20 minutes</option><option value="30" <?= $settings['attendance_duration'] === 30 ? 'selected' : '' ?>>30 minutes</option></select></label>
                                <label class="admin-settings-field"><span>Default Marking Scale</span><select form="lecturerSettingsForm" name="marking_scale"><option value="100" <?= $settings['marking_scale'] === '100' ? 'selected' : '' ?>>Out of 100</option><option value="50" <?= $settings['marking_scale'] === '50' ? 'selected' : '' ?>>Out of 50</option><option value="letter" <?= $settings['marking_scale'] === 'letter' ? 'selected' : '' ?>>Letter grade</option></select></label>
                                <label class="admin-settings-field"><span>Calendar View</span><select form="lecturerSettingsForm" name="calendar_view"><option value="weekly" <?= $settings['calendar_view'] === 'weekly' ? 'selected' : '' ?>>Weekly timetable</option><option value="daily" <?= $settings['calendar_view'] === 'daily' ? 'selected' : '' ?>>Daily schedule</option><option value="courses" <?= $settings['calendar_view'] === 'courses' ? 'selected' : '' ?>>Course list</option></select></label>
                                <label class="admin-settings-field"><span>Time Zone</span><select form="lecturerSettingsForm" name="timezone"><option value="Asia/Colombo" <?= $settings['timezone'] === 'Asia/Colombo' ? 'selected' : '' ?>>Asia/Colombo (GMT+5:30)</option><option value="UTC" <?= $settings['timezone'] === 'UTC' ? 'selected' : '' ?>>UTC</option></select></label>
                            </div>
                            <label class="admin-toggle-row"><span><strong>Allow late submissions</strong><small>Keep assignments open after the published due date</small></span><input form="lecturerSettingsForm" type="checkbox" name="allow_late_submissions" value="1" <?= $settings['allow_late_submissions'] ? 'checked' : '' ?>><i></i></label>
                            <label class="admin-toggle-row"><span><strong>Show student contact details</strong><small>Display email addresses in the lecturer student roster</small></span><input form="lecturerSettingsForm" type="checkbox" name="show_student_contacts" value="1" <?= $settings['show_student_contacts'] ? 'checked' : '' ?>><i></i></label>
                        </div>
                    </section>

                    <section class="admin-panel admin-settings-section hidden" data-lecturer-settings-panel="notifications">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Notification Preferences</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Save preferences for future portal notification delivery</p></header>
                        <div class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]">
                            <label class="admin-toggle-row"><span><strong>Assignment submissions</strong><small>Notify when a student submits or updates an assignment</small></span><input form="lecturerSettingsForm" type="checkbox" name="notify_assignment_submissions" value="1" <?= $settings['notify_assignment_submissions'] ? 'checked' : '' ?>><i></i></label>
                            <label class="admin-toggle-row"><span><strong>Attendance alerts</strong><small>Notify before scheduled attendance check-in begins</small></span><input form="lecturerSettingsForm" type="checkbox" name="notify_attendance_alerts" value="1" <?= $settings['notify_attendance_alerts'] ? 'checked' : '' ?>><i></i></label>
                            <label class="admin-toggle-row"><span><strong>Student progress</strong><small>Notify when a student needs follow-up or falls below a threshold</small></span><input form="lecturerSettingsForm" type="checkbox" name="notify_student_progress" value="1" <?= $settings['notify_student_progress'] ? 'checked' : '' ?>><i></i></label>
                            <label class="admin-toggle-row"><span><strong>Faculty announcements</strong><small>Receive institute-wide announcements and faculty updates</small></span><input form="lecturerSettingsForm" type="checkbox" name="notify_faculty_announcements" value="1" <?= $settings['notify_faculty_announcements'] ? 'checked' : '' ?>><i></i></label>
                            <label class="admin-toggle-row"><span><strong>Weekly teaching summary</strong><small>Receive a weekly overview of attendance and grading</small></span><input form="lecturerSettingsForm" type="checkbox" name="notify_weekly_summary" value="1" <?= $settings['notify_weekly_summary'] ? 'checked' : '' ?>><i></i></label>
                        </div>
                    </section>

                    <section class="admin-panel admin-settings-section hidden" data-lecturer-settings-panel="security">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Security</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Manage password and lecturer account security</p></header>
                        <div class="border-t border-[#e2e8ec] p-4 sm:p-5">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="admin-settings-field"><span>Current Password</span><input id="lecturerCurrentPassword" type="password" autocomplete="current-password"></label>
                                <label class="admin-settings-field"><span>New Password</span><input id="lecturerNewPassword" type="password" autocomplete="new-password" minlength="8"></label>
                            </div>
                            <p id="lecturerPasswordFeedback" class="mt-3 hidden text-[9px]" role="status" aria-live="polite"></p>
                            <button id="lecturerChangePasswordButton" class="admin-outline-button mt-3 px-4" type="button">Update password</button>
                            <div class="mt-5 divide-y divide-[#e2e8ec] rounded-lg border border-[#e2e8ec]">
                                <label class="admin-toggle-row"><span><strong>Two-factor Authentication</strong><small>Unavailable until sign-in verification is implemented</small></span><input type="checkbox" disabled aria-label="Two-factor authentication unavailable"><i></i></label>
                                <label class="admin-toggle-row"><span><strong>Login Activity Alerts</strong><small>Unavailable until account alert delivery is configured</small></span><input type="checkbox" disabled aria-label="Login activity alerts unavailable"><i></i></label>
                            </div>
                            <button class="admin-outline-button mt-4 px-4" type="button" disabled title="Session tracking is not configured">View active sessions</button>
                            <p class="mt-2 text-[9px] text-[#89949b]">Active-session tracking and revocation are not configured for this portal.</p>
                        </div>
                    </section>

                    <section class="admin-attention-panel">
                        <span class="admin-attention-icon"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Settings are connected</strong><p>Account and preference changes are saved. Notification delivery and applying teaching defaults to class workflows are not connected yet. Two-factor authentication, login alerts, and session management are unavailable.</p></div>
                    </section>
                </div>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <span>Lecturer Workspace &middot; 2026</span>
            <a href="dashboard.php" class="hover:text-[#234b67]">Back to dashboard</a>
        </footer>
    </div>
</body>
</html>
