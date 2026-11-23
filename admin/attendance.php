<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', (string) (60 * 60 * 24 * 30));
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header('Location: signin.php');
    exit;
}

$adminName = 'Administrator';
$adminEmail = isset($_SESSION['admin_email']) ? trim((string) $_SESSION['admin_email']) : '';

if ($adminEmail !== '') {
    $emailName = strstr($adminEmail, '@', true) ?: $adminEmail;
    $emailName = str_replace(['.', '_'], ' ', $emailName);
    $adminName = ucwords(trim($emailName)) ?: 'Administrator';
}

$sessions = [
    ['code' => 'MGT401', 'course' => 'Management Theory', 'lecturer' => 'Dr. Alice Varrow', 'room' => 'Room 111', 'time' => '09:00 - 10:30', 'present' => 42, 'absent' => 4, 'late' => 3, 'rate' => 86, 'status' => 'Completed'],
    ['code' => 'ECON202', 'course' => 'Macroeconomic Analysis', 'lecturer' => 'Prof. Robert Henderson', 'room' => 'Room 204', 'time' => '10:45 - 12:15', 'present' => 38, 'absent' => 3, 'late' => 2, 'status' => 'Completed', 'rate' => 88],
    ['code' => 'LEAD305', 'course' => 'Leadership Development', 'lecturer' => 'Dr. Marcus Thorne', 'room' => 'Room 302', 'time' => '13:00 - 14:30', 'present' => 31, 'absent' => 2, 'late' => 1, 'status' => 'In Progress', 'rate' => 91],
    ['code' => 'FIN201', 'course' => 'Corporate Finance & Risk', 'lecturer' => 'Dr. Michael Chan', 'room' => 'Room 118', 'time' => '14:45 - 16:15', 'present' => 36, 'absent' => 5, 'late' => 2, 'status' => 'Scheduled', 'rate' => 84],
    ['code' => 'MCS102', 'course' => 'Mathematics for Computer Science', 'lecturer' => 'Prof. Sarah Jenkins', 'room' => 'Lab 2', 'time' => '16:30 - 18:00', 'present' => 28, 'absent' => 4, 'late' => 3, 'status' => 'Scheduled', 'rate' => 80],
    ['code' => 'COMM110', 'course' => 'Business Communication', 'lecturer' => 'Emma Thompson', 'room' => 'Room 205', 'time' => '08:30 - 10:00', 'present' => 44, 'absent' => 2, 'late' => 1, 'status' => 'Completed', 'rate' => 94],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance | Yorkshire Administration</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="admin-dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/admin-dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="admin-dashboard-page min-h-screen min-w-80 font-sans text-[#26323a] antialiased">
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
            <a href="attendance.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/check-correct.svg" alt="" aria-hidden="true">Attendance</a>
            <a href="examinations.php" class="admin-nav-link"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true">Examinations</a>
            <a href="finance.php" class="admin-nav-link"><img src="../icons/payment-16-regular.svg" alt="" aria-hidden="true">Finance</a>
            <a href="announcements.php" class="admin-nav-link"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true">Announcements</a>
            <a href="settings.php" class="admin-nav-link"><img src="../icons/dots-three-vertical-bold.svg" alt="" aria-hidden="true">Settings</a>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">Attendance Management</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block">
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                    <input id="headerAttendanceSearch" type="search" placeholder="Search sessions..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
                </label>

                <div class="relative">
                    <button id="adminNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="adminNotificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                        <span class="absolute right-1.5 top-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span>
                    </button>
                    <div id="adminNotificationPanel" class="admin-popover absolute right-0 top-full mt-2 hidden w-80" role="region" aria-label="Notifications">
                        <div class="flex items-center justify-between border-b border-[#dde5e9] px-4 py-3">
                            <h2 class="text-[12px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]">3 new</span>
                        </div>
                        <a href="#" class="admin-notification-item"><span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]">1</span><span><strong>Attendance below threshold</strong><small>MCS102 is currently at 80% attendance.</small></span></a>
                        <a href="#" class="admin-notification-item"><span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]">2</span><span><strong>Missing attendance record</strong><small>One session requires lecturer review.</small></span></a>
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
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">DAILY ATTENDANCE</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Attendance Overview</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Thursday, November 19, 2026 • 6 scheduled sessions</p>
                </div>
                <div class="flex gap-2">
                    <button class="admin-date-button" type="button" id="attendancePreviousDate" aria-label="Previous day">&larr;</button>
                    <button class="admin-date-button admin-date-main" type="button">Nov 19, 2026</button>
                    <button class="admin-date-button" type="button" id="attendanceNextDate" aria-label="Next day">&rarr;</button>
                </div>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Attendance summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">OVERALL ATTENDANCE</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">87.6%</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/check-correct.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">+2.4% from last week</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">STUDENTS PRESENT</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">219</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across today's sessions</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ABSENT</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">20</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">8% of scheduled students</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">LATE ARRIVALS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">12</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Within the last 15 minutes</div></article>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_330px]">
                <section class="admin-panel overflow-hidden">
                    <div class="admin-student-toolbar">
                        <label class="admin-table-search">
                            <img src="../icons/search-rounded.svg" alt="" aria-hidden="true">
                            <input id="attendanceTableSearch" type="search" placeholder="Search course or lecturer">
                        </label>
                        <div class="admin-table-filters">
                            <select id="attendanceStatusFilter" aria-label="Filter by session status">
                                <option value="">All sessions</option>
                                <option>Completed</option>
                                <option>In Progress</option>
                                <option>Scheduled</option>
                            </select>
                            <button class="admin-filter-button" type="button" id="clearAttendanceFilters">Clear</button>
                        </div>
                    </div>

                    <div class="overflow-x-auto border-t border-[#e2e8ec]">
                        <table class="admin-student-table admin-directory-table">
                            <thead><tr><th>Course Session</th><th>Time & Room</th><th>Present</th><th>Absent</th><th>Late</th><th>Rate</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                            <tbody id="attendanceTableBody">
                                <?php foreach ($sessions as $session): ?>
                                    <tr data-search="<?= htmlspecialchars(strtolower($session['course'] . ' ' . $session['code'] . ' ' . $session['lecturer']), ENT_QUOTES, 'UTF-8') ?>" data-status="<?= htmlspecialchars($session['status'], ENT_QUOTES, 'UTF-8') ?>">
                                        <td><div class="flex items-center gap-2.5"><span class="admin-course-icon"><?= htmlspecialchars(substr($session['code'], 0, 2), ENT_QUOTES, 'UTF-8') ?></span><span><strong><?= htmlspecialchars($session['course'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($session['code'] . ' • ' . $session['lecturer'], ENT_QUOTES, 'UTF-8') ?></small></span></div></td>
                                        <td><strong class="block text-[10px] text-[#59666f]"><?= htmlspecialchars($session['time'], ENT_QUOTES, 'UTF-8') ?></strong><small class="mt-1 block text-[8px] text-[#99a2a7]"><?= htmlspecialchars($session['room'], ENT_QUOTES, 'UTF-8') ?></small></td>
                                        <td><strong class="text-[#397050]"><?= (int) $session['present'] ?></strong></td>
                                        <td><strong class="text-[#b25e62]"><?= (int) $session['absent'] ?></strong></td>
                                        <td><strong class="text-[#9a710b]"><?= (int) $session['late'] ?></strong></td>
                                        <td>
                                            <div class="admin-attendance-rate"><strong><?= (int) $session['rate'] ?>%</strong><span><i style="width: <?= (int) $session['rate'] ?>%"></i></span></div>
                                        </td>
                                        <td><span class="admin-status status-<?= strtolower(str_replace(' ', '-', $session['status'])) ?>"><?= htmlspecialchars($session['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td><button class="admin-row-action" type="button" aria-label="View <?= htmlspecialchars($session['course'], ENT_QUOTES, 'UTF-8') ?> attendance">•••</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex items-center justify-between border-t border-[#e2e8ec] px-4 py-3">
                        <p id="attendanceResultCount" class="text-[9px] text-[#89949b]">Showing 6 scheduled sessions</p>
                        <button class="admin-outline-button px-4" type="button">Export Report</button>
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Attendance by Status</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Today's student status</p></header>
                        <div class="border-t border-[#e2e8ec] p-4">
                            <div class="admin-donut" role="img" aria-label="87 percent present, 8 percent absent, 5 percent late">
                                <div><strong>87.6%</strong><small>Present</small></div>
                            </div>
                            <div class="mt-5 space-y-2.5 text-[9px]">
                                <div class="flex items-center justify-between"><span class="flex items-center gap-2"><i class="size-2 rounded-full bg-[#397050]"></i>Present</span><strong>219</strong></div>
                                <div class="flex items-center justify-between"><span class="flex items-center gap-2"><i class="size-2 rounded-full bg-[#b25e62]"></i>Absent</span><strong>20</strong></div>
                                <div class="flex items-center justify-between"><span class="flex items-center gap-2"><i class="size-2 rounded-full bg-[#d8ae4a]"></i>Late</span><strong>12</strong></div>
                            </div>
                        </div>
                    </section>

                    <section class="admin-attention-panel admin-attendance-alert">
                        <span class="admin-attention-icon"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Next Session</strong><p>Mathematics for Computer Science starts at 16:30.</p></div>
                    </section>
                </aside>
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
