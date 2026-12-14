<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', (string) (60 * 60 * 24 * 30));
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header('Location: signin.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$adminName = 'Administrator';
$adminEmail = isset($_SESSION['admin_email']) ? trim((string) $_SESSION['admin_email']) : '';

if ($adminEmail !== '') {
    $emailName = strstr($adminEmail, '@', true) ?: $adminEmail;
    $emailName = str_replace(['.', '_'], ' ', $emailName);
    $adminName = ucwords(trim($emailName)) ?: 'Administrator';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Yorkshire Administration</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>(function(){var t='light';try{t=localStorage.getItem('yorkshire-admin-theme')==='dark'?'dark':'light'}catch(e){}document.documentElement.setAttribute('data-theme',t);document.documentElement.style.colorScheme=t})()</script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="admin-dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/admin-dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="settings.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/settings.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="admin-dashboard-page admin-settings-page min-h-screen min-w-80 font-sans text-[#26323a] antialiased" data-admin-id="<?= (int) $_SESSION['admin_id'] ?>">
    <div id="adminSidebarBackdrop" class="fixed inset-0 z-40 hidden bg-[#071f32]/55 backdrop-blur-[2px] lg:hidden" aria-hidden="true"></div>

    <aside id="adminSidebar" class="fixed inset-y-0 left-0 z-50 flex w-[238px] -translate-x-full flex-col border-r border-[#dde5e9] bg-[#f8fafb] px-3 py-4 shadow-xl transition-transform duration-200 lg:translate-x-0 lg:shadow-none" aria-label="Admin navigation">
        <div class="flex items-center justify-between px-2">
            <a href="index.php" class="flex items-center gap-2.5" aria-label="Yorkshire Institute administration">
                <img src="../icons/Yorkshire-logo.png" class="admin-sidebar-logo" alt="Yorkshire Institute">
            </a>
            <button id="closeAdminSidebar" class="grid size-9 place-items-center rounded-lg text-[#63717c] hover:bg-[#eaf0f4] lg:hidden" type="button" aria-label="Close navigation">&times;</button>
        </div>

        <nav class="mt-7 space-y-1 text-[12px]" aria-label="Main navigation">
            <a href="index.php" class="admin-nav-link"><img src="../icons/dashboard.svg" alt="" aria-hidden="true">Dashboard</a>
            <a href="students.php" class="admin-nav-link"><img src="../icons/user.svg" alt="" aria-hidden="true">Students</a>
            <a href="faculty.php" class="admin-nav-link"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">Faculty</a>
            <a href="courses.php" class="admin-nav-link"><img src="../icons/book-outline.svg" alt="" aria-hidden="true">Courses</a>
            <a href="class_schedule.php" class="admin-nav-link"><img src="../icons/schedule.svg" alt="" aria-hidden="true">Class Schedule</a>
            <a href="attendance.php" class="admin-nav-link"><img src="../icons/check-correct.svg" alt="" aria-hidden="true">Attendance</a>
            <a href="examinations.php" class="admin-nav-link"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true">Examinations</a>
            <a href="finance.php" class="admin-nav-link"><img src="../icons/payment-16-regular.svg" alt="" aria-hidden="true">Finance</a>
            <a href="announcements.php" class="admin-nav-link"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true">Announcements</a>
            <a href="settings.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/dots-three-vertical-bold.svg" alt="" aria-hidden="true">Settings</a>
        </nav>

        <div class="mt-auto border-t border-[#dde5e9] px-2 pt-4 text-[8px] leading-[1.55] tracking-[.45px] text-[#8b959e]">
            <strong class="block font-semibold text-[#66737d]">YORKSHIRE INSTITUTE</strong>
            &copy; 2026 Administration
        </div>
    </aside>

    <div class="admin-dashboard-shell min-h-screen lg:pl-[238px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/92 px-4 backdrop-blur-xl md:px-6">
            <button id="openAdminSidebar" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] lg:hidden" type="button" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">System Settings</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <div class="relative">
                    <button id="adminNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="adminNotificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                    </button>
                    <div id="adminNotificationPanel" class="admin-popover absolute right-0 top-full mt-2 hidden w-80" role="region" aria-label="Notifications">
                        <div class="flex items-center justify-between border-b border-[#dde5e9] px-4 py-3">
                            <h2 class="text-[12px] font-semibold">Notifications</h2>
                        </div>
                        <p class="px-4 py-3 text-[10px] text-[#89949b]">Live notification delivery is not configured.</p>
                    </div>
                </div>

                <div class="relative">
                    <button id="adminProfileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="adminProfileMenu">
                        <span class="grid size-8 place-items-center rounded-full bg-[#0a3d61] text-[10px] font-bold text-white">AD</span>
                        <span class="hidden leading-tight sm:block">
                            <strong class="block text-[10px] font-semibold"><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <small class="text-[8px] text-[#7c8790]">System Administrator</small>
                        </span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="adminProfileMenu" class="admin-popover absolute right-0 top-full mt-2 hidden w-56 py-1.5" role="menu">
                        <div class="border-b border-[#dde5e9] px-3 py-2">
                            <p class="text-[10px] font-semibold"><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="mt-0.5 truncate text-[9px] text-[#89939b]"><?= htmlspecialchars($adminEmail ?: 'Administrator account', ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <a href="#" class="admin-menu-item" role="menuitem">Account Profile</a>
                        <a href="#" class="admin-menu-item" role="menuitem">System Settings</a>
                        <a href="../transition.php?to=admin-signin" class="admin-menu-item admin-menu-signout" role="menuitem">Sign Out</a>
                    </div>
                </div>
            </div>
        </header>

        <main class="admin-dashboard-content px-4 py-5 sm:px-6 lg:px-7">
            <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">CONFIGURATION</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Settings</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Manage institution details, administrator preferences, and system configuration.</p>
                </div>
                <button class="quick-action-button" type="button" id="saveSettingsButton">
                    <span class="text-[16px] leading-none" aria-hidden="true">&#10003;</span>
                    Save Changes
                </button>
            </section>
            <p id="settingsPageFeedback" class="mt-4 hidden rounded-lg border px-4 py-3 text-[10px]" role="status" aria-live="polite"></p>

            <div class="mt-5 grid gap-5 lg:grid-cols-[220px_minmax(0,1fr)]">
                <nav class="admin-settings-nav" aria-label="Settings sections">
                    <button type="button" class="is-active" data-settings-tab="institution"><img src="../icons/school-filled.svg" alt="" aria-hidden="true">Institution</button>
                    <button type="button" data-settings-tab="account"><img src="../icons/user.svg" alt="" aria-hidden="true">Account</button>
                    <button type="button" data-settings-tab="notifications"><img src="../icons/bell.svg" alt="" aria-hidden="true">Notifications</button>
                    <button type="button" data-settings-tab="security"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true">Security</button>
                    <button type="button" data-settings-tab="system"><img src="../icons/dots-three-vertical-bold.svg" alt="" aria-hidden="true">System</button>
                </nav>

                <div class="min-w-0 space-y-5">
                    <section class="admin-panel admin-settings-section" data-settings-panel="institution">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Institution Profile</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Basic details displayed across the institute portal</p></header>
                        <div class="border-t border-[#e2e8ec] p-4 sm:p-5">
                            <div class="rounded-lg border border-[#dbe6ec] bg-[#f1f6f9] px-4 py-3 text-[10px] leading-relaxed text-[#536d7c]">
                                Institution-wide name, contact, address, academic-year, and time-zone settings are not stored in the current database. They are read-only here so changes are not shown as saved when they cannot persist.
                            </div>
                        </div>
                    </section>

                    <section class="admin-panel admin-settings-section hidden" data-settings-panel="account">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Administrator Account</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Personal account and profile information</p></header>
                        <div class="border-t border-[#e2e8ec] p-4 sm:p-5">
                            <div class="mb-5 flex items-center gap-3">
                                <span class="grid size-14 place-items-center rounded-full bg-[#0a3d61] text-[13px] font-bold text-white">AD</span>
                                <div><strong id="settingsAccountDisplayName" class="block text-[12px]"><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong><p id="settingsAccountEmailPreview" class="mt-1 text-[9px] text-[#89949b]"><?= htmlspecialchars($adminEmail ?: 'Administrator account', ENT_QUOTES, 'UTF-8') ?></p></div>
                            </div>
                            <form id="settingsAccountForm" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <label class="admin-settings-field"><span>First Name</span><input id="settingsFirstName" name="first_name" type="text" maxlength="50" autocomplete="given-name" required></label>
                                    <label class="admin-settings-field"><span>Last Name</span><input id="settingsLastName" name="last_name" type="text" maxlength="50" autocomplete="family-name" required></label>
                                    <label class="admin-settings-field"><span>Email Address</span><input id="settingsEmail" name="email" type="email" maxlength="150" autocomplete="email" required></label>
                                    <label class="admin-settings-field"><span>Phone Number</span><input id="settingsPhone" name="phone" type="tel" maxlength="20" autocomplete="tel"></label>
                                    <label class="admin-settings-field sm:col-span-2"><span>Current Password (required only when changing email)</span><input id="settingsProfileCurrentPassword" name="current_password" type="password" autocomplete="current-password"></label>
                                </div>
                                <p id="settingsAccountFeedback" class="mt-3 hidden text-[10px]" role="status" aria-live="polite"></p>
                            </form>
                        </div>
                    </section>

                    <section class="admin-panel admin-settings-section hidden" data-settings-panel="notifications">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Notification Preferences</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Choose which notification categories you prefer</p></header>
                        <div class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]">
                            <label class="admin-toggle-row"><span><strong>Admissions</strong><small>Preference for new student application alerts</small></span><input type="checkbox" data-notification-setting="admissions" checked><i></i></label>
                            <label class="admin-toggle-row"><span><strong>Financial Alerts</strong><small>Preference for overdue payment and reconciliation alerts</small></span><input type="checkbox" data-notification-setting="financialAlerts" checked><i></i></label>
                            <label class="admin-toggle-row"><span><strong>Academic Updates</strong><small>Preference for attendance, examination, and course updates</small></span><input type="checkbox" data-notification-setting="academicUpdates" checked><i></i></label>
                            <label class="admin-toggle-row"><span><strong>Weekly Summary</strong><small>Preference for a weekly institutional activity summary</small></span><input type="checkbox" data-notification-setting="weeklySummary"><i></i></label>
                        </div>
                        <p class="border-t border-[#e2e8ec] px-4 py-3 text-[9px] text-[#75818a]">These preferences are saved in this browser. The current system does not have a notification delivery service.</p>
                    </section>

                    <section class="admin-panel admin-settings-section hidden" data-settings-panel="security">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Security Settings</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Change your administrator password</p></header>
                        <div class="border-t border-[#e2e8ec] p-4 sm:p-5">
                            <form id="settingsPasswordForm" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <label class="admin-settings-field"><span>Current Password</span><input id="settingsCurrentPassword" name="current_password" type="password" autocomplete="current-password" required></label>
                                    <label class="admin-settings-field"><span>New Password</span><input id="settingsNewPassword" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
                                    <label class="admin-settings-field"><span>Confirm New Password</span><input id="settingsConfirmPassword" name="confirm_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
                                </div>
                                <p class="mt-2 text-[9px] text-[#75818a]">Use 8–72 characters, including an uppercase letter and a number or symbol.</p>
                                <p id="settingsSecurityFeedback" class="mt-3 hidden text-[10px]" role="status" aria-live="polite"></p>
                            </form>
                            <p class="mt-4 rounded-lg border border-[#dbe6ec] bg-[#f1f6f9] px-3 py-2 text-[9px] leading-relaxed text-[#536d7c]">Two-factor authentication and active-session management are not available in the current sign-in system.</p>
                        </div>
                    </section>

                    <section class="admin-panel admin-settings-section hidden" data-settings-panel="system">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">System Status</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Live application and database information</p></header>
                        <div class="border-t border-[#e2e8ec] p-4 sm:p-5">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="admin-system-status"><span>Portal Status</span><strong id="settingsPortalStatus">Checking</strong></div>
                                <div class="admin-system-status"><span>System Version</span><strong>v1.0</strong></div>
                                <div class="admin-system-status"><span>Server Time Zone</span><strong id="settingsServerTimezone">Checking</strong></div>
                                <div class="admin-system-status"><span>Database Status</span><strong id="settingsDatabaseStatus">Checking</strong></div>
                            </div>
                            <p class="mt-4 text-[9px] text-[#75818a]">Institution-wide configuration and backup scheduling need dedicated storage and service support, which are not present in the current schema.</p>
                        </div>
                    </section>

                    <section class="admin-attention-panel">
                        <span class="admin-attention-icon"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Settings Scope</strong><p>Account details and password are saved to your administrator account. Notification preferences are stored in this browser.</p></div>
                    </section>
                </div>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="#" class="hover:text-[#234b67]">System Help</a><a href="#" class="hover:text-[#234b67]">Privacy Policy</a><a href="#" class="hover:text-[#234b67]">Audit Log</a></nav>
            <span>System Version: v1.0</span>
        </footer>
    </div>
</body>
</html>
