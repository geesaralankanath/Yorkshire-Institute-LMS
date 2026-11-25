<?php
$lecturerName = 'Dr. Alice Varrow';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Yorkshire Lecturer Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="lecturer.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/lecturer.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body class="admin-dashboard-page min-h-screen min-w-80 font-sans text-[#26323a] antialiased">
    <div id="lecturerSidebarBackdrop" class="fixed inset-0 z-40 hidden bg-[#071f32]/55 backdrop-blur-[2px] lg:hidden" aria-hidden="true"></div>
    <aside id="lecturerSidebar" class="fixed inset-y-0 left-0 z-50 flex w-[238px] -translate-x-full flex-col border-r border-[#dde5e9] bg-[#f8fafb] px-3 py-4 shadow-xl transition-transform duration-200 lg:translate-x-0 lg:shadow-none" aria-label="Lecturer navigation">
        <div class="flex items-center justify-between px-2">
            <a href="dashboard.php" class="flex items-center gap-2.5" aria-label="Yorkshire Institute lecturer portal"><img src="../icons/Yorkshire-logo.png" class="admin-sidebar-logo" alt="Yorkshire Institute"></a>
            <button id="closeLecturerSidebar" class="grid size-9 place-items-center rounded-lg text-[#63717c] hover:bg-[#eaf0f4] lg:hidden" type="button" aria-label="Close navigation">&times;</button>
        </div>
        <p class="px-3 pb-2 pt-5 text-[8px] font-bold tracking-[.7px] text-[#929ca3]">TEACHING WORKSPACE</p>
        <nav class="space-y-1 text-[12px]" aria-label="Main navigation">
            <a href="dashboard.php" class="admin-nav-link"><img src="../icons/dashboard.svg" alt="" aria-hidden="true">Dashboard</a>
            <a href="courses.php" class="admin-nav-link"><img src="../icons/book-outline.svg" alt="" aria-hidden="true">My Courses</a>
            <a href="schedule.php" class="admin-nav-link"><img src="../icons/schedule.svg" alt="" aria-hidden="true">Class Schedule</a>
            <a href="attendance.php" class="admin-nav-link"><img src="../icons/check-correct.svg" alt="" aria-hidden="true">Attendance</a>
            <a href="assignments.php" class="admin-nav-link"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true">Assignments <span class="ml-auto rounded-full bg-[#fff3cd] px-2 py-0.5 text-[8px] font-bold text-[#9a710b]">18</span></a>
            <a href="students.php" class="admin-nav-link"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">My Students</a>
            <a href="announcements.php" class="admin-nav-link"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true">Announcements</a>
            <a href="settings.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/dots-three-vertical-bold.svg" alt="" aria-hidden="true">Settings</a>
        </nav>
        <div class="mt-auto border-t border-[#dde5e9] px-2 pt-4 text-[8px] leading-[1.55] tracking-[.45px] text-[#8b959e]"><strong class="block font-semibold text-[#66737d]">YORKSHIRE INSTITUTE</strong>&copy; 2026 Lecturer Portal</div>
    </aside>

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
                        <span class="relative grid size-8 place-items-center overflow-hidden rounded-full bg-[#0a3d61] text-[10px] font-bold text-white"><span>AV</span><img id="settingsHeaderLecturerImage" class="absolute inset-0 hidden size-full object-cover" alt=""></span>
                        <span class="hidden leading-tight sm:block"><strong class="block text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></strong><small class="text-[8px] text-[#7c8790]">Faculty Portal</small></span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="lecturerProfileMenu" class="admin-popover absolute right-0 top-full mt-2 hidden w-56 py-1.5" role="menu">
                        <a href="settings.php" class="admin-menu-item" role="menuitem">Settings</a>
                        <a href="index.php" class="admin-menu-item admin-menu-signout" role="menuitem">Sign Out</a>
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
                        <div class="border-t border-[#e2e8ec] p-4 sm:p-5">
                            <div class="mb-5 flex flex-wrap items-center gap-4">
                                <div class="flex flex-col items-center gap-2">
                                    <span class="relative grid size-14 place-items-center overflow-hidden rounded-full bg-[#0a3d61] text-[13px] font-bold text-white">AV<img id="settingsProfileAvatarImage" class="absolute inset-0 hidden size-full object-cover" alt=""></span>
                                    <input id="settingsProfileImageInput" class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" aria-label="Choose profile photo">
                                    <div class="flex items-center gap-2">
                                        <button id="settingsChooseProfileImage" class="rounded-md border border-[#d6dee4] bg-white px-2 py-1 text-[8px] font-semibold text-[#35536a] hover:bg-[#f4f7f9]" type="button">Change photo</button>
                                        <button id="settingsRemoveProfileImage" class="hidden rounded-md border border-[#e5d7d7] bg-white px-2 py-1 text-[8px] font-semibold text-[#975256] hover:bg-[#fff7f7]" type="button">Remove</button>
                                    </div>
                                    <small class="text-center text-[7px] text-[#89949b]">JPG, PNG or WebP · Max 5 MB</small>
                                </div>
                                <div><strong class="block text-[12px]"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></strong><p class="mt-1 text-[9px] text-[#89949b]">alice.varrow@yorkshire.edu</p></div>
                            </div>
                            <p id="settingsProfileImageFeedback" class="mb-4 hidden text-[9px] text-[#526675]" role="status" aria-live="polite"></p>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="admin-settings-field"><span>Display Name</span><input id="lecturerSettingsName" type="text" value="<?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?>"></label>
                                <label class="admin-settings-field"><span>University Email</span><input id="lecturerSettingsEmail" type="email" value="alice.varrow@yorkshire.edu"></label>
                                <label class="admin-settings-field"><span>Phone Number</span><input type="tel" value="" placeholder="Add a contact number"></label>
                                <label class="admin-settings-field"><span>Office Location</span><input type="text" value="" placeholder="Building or room"></label>
                                <label class="admin-settings-field sm:col-span-2"><span>About</span><textarea rows="4" class="w-full resize-y rounded-lg border border-[#d6dee4] bg-white px-3 py-2.5 text-[10px] outline-none focus:border-[#7e9bb4] focus:ring-2 focus:ring-[#2f6e9a]/10" placeholder="Share a short professional introduction."></textarea></label>
                            </div>
                        </div>
                    </section>

                    <section class="admin-panel admin-settings-section hidden" data-lecturer-settings-panel="teaching">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Teaching Preferences</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Set defaults for class sessions and grading</p></header>
                        <div class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]">
                            <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5">
                                <label class="admin-settings-field"><span>Default Attendance Duration</span><select><option>10 minutes</option><option selected>15 minutes</option><option>20 minutes</option><option>30 minutes</option></select></label>
                                <label class="admin-settings-field"><span>Default Marking Scale</span><select><option selected>Out of 100</option><option>Out of 50</option><option>Letter grade</option></select></label>
                                <label class="admin-settings-field"><span>Calendar View</span><select><option selected>Weekly timetable</option><option>Daily schedule</option><option>Course list</option></select></label>
                                <label class="admin-settings-field"><span>Time Zone</span><select><option selected>Asia/Colombo (GMT+5:30)</option><option>UTC</option></select></label>
                            </div>
                            <label class="admin-toggle-row"><span><strong>Allow late submissions</strong><small>Keep assignments open after the published due date</small></span><input type="checkbox" checked><i></i></label>
                            <label class="admin-toggle-row"><span><strong>Show student contact details</strong><small>Display email addresses in the lecturer student roster</small></span><input type="checkbox" checked><i></i></label>
                        </div>
                    </section>

                    <section class="admin-panel admin-settings-section hidden" data-lecturer-settings-panel="notifications">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Notification Preferences</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Choose when the portal should notify you</p></header>
                        <div class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]">
                            <label class="admin-toggle-row"><span><strong>Assignment submissions</strong><small>Notify when a student submits or updates an assignment</small></span><input type="checkbox" checked><i></i></label>
                            <label class="admin-toggle-row"><span><strong>Attendance alerts</strong><small>Notify before scheduled attendance check-in begins</small></span><input type="checkbox" checked><i></i></label>
                            <label class="admin-toggle-row"><span><strong>Student progress</strong><small>Notify when a student needs follow-up or falls below a threshold</small></span><input type="checkbox" checked><i></i></label>
                            <label class="admin-toggle-row"><span><strong>Faculty announcements</strong><small>Receive institute-wide announcements and faculty updates</small></span><input type="checkbox" checked><i></i></label>
                            <label class="admin-toggle-row"><span><strong>Weekly teaching summary</strong><small>Receive a weekly overview of attendance and grading</small></span><input type="checkbox"><i></i></label>
                        </div>
                    </section>

                    <section class="admin-panel admin-settings-section hidden" data-lecturer-settings-panel="security">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Security</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Manage password and lecturer account security</p></header>
                        <div class="border-t border-[#e2e8ec] p-4 sm:p-5">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="admin-settings-field"><span>Current Password</span><input type="password" placeholder="••••••••"></label>
                                <label class="admin-settings-field"><span>New Password</span><input type="password" placeholder="••••••••"></label>
                            </div>
                            <div class="mt-5 divide-y divide-[#e2e8ec] rounded-lg border border-[#e2e8ec]">
                                <label class="admin-toggle-row"><span><strong>Two-factor Authentication</strong><small>Require a verification code when signing in</small></span><input type="checkbox" checked><i></i></label>
                                <label class="admin-toggle-row"><span><strong>Login Activity Alerts</strong><small>Notify after a new device signs in</small></span><input type="checkbox" checked><i></i></label>
                            </div>
                            <button class="admin-outline-button mt-4 px-4" type="button">View active sessions</button>
                        </div>
                    </section>

                    <section class="admin-attention-panel">
                        <span class="admin-attention-icon"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Preview Settings</strong><p>Changes are preview-only and are not stored until account services are connected.</p></div>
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
