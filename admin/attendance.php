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
$csrfToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $csrfToken;
}

$sessions = [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance | Yorkshire Administration</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>(function(){var t='light';try{t=localStorage.getItem('yorkshire-admin-theme')==='dark'?'dark':'light'}catch(e){}document.documentElement.setAttribute('data-theme',t);document.documentElement.style.colorScheme=t})()</script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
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
            <a href="class_schedule.php" class="admin-nav-link"><img src="../icons/schedule.svg" alt="" aria-hidden="true">Class Schedule</a>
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
                            <span class="rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]">Live</span>
                        </div>
                        <p class="px-4 py-3 text-[9px] leading-relaxed text-[#75818a]">Attendance marks and registers are loaded from the database.</p>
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
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">LIVE CLASS ATTENDANCE</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Attendance Overview</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Select a course to start a 30-minute attendance session.</p>
                </div>
                <div class="flex gap-2">
                    <span id="attendanceSessionStatus" class="inline-flex h-9 items-center gap-2 rounded-full border border-[#d9e3e8] bg-white px-3 text-[9px] font-bold text-[#7b8790]"><i class="size-2 rounded-full bg-[#9aa6ac]"></i> Attendance not started</span>
                    <button class="quick-action-button" type="button" id="markAttendanceButton">Start Attendance</button>
                    <button class="admin-outline-button px-4" type="button" id="printAttendanceButton">Print</button>
                </div>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Attendance summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TOTAL RECORDS</p><strong id="totalAttendanceStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">All attendance entries</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">PRESENT</p><strong id="presentAttendanceStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/check-correct.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Present students</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ABSENT / LATE</p><strong id="absentLateAttendanceStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0 / 0</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Absent and late entries</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">OVERALL ATTENDANCE</p><strong id="overallAttendanceStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0%</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Present and late included</div></article>
            </section>

            <section id="attendanceLiveSession" class="admin-panel mt-5 hidden overflow-hidden">
                <header class="flex flex-col gap-3 border-b border-[#e2e8ec] px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div><p class="text-[8px] font-bold tracking-[.5px] text-[#89949b]">ACTIVE ATTENDANCE SESSION</p><h3 id="liveAttendanceTitle" class="mt-1 text-[14px] font-semibold"></h3><p id="liveAttendanceMeta" class="mt-1 text-[9px] text-[#89949b]"></p></div>
                    <div class="flex items-center gap-2"><span id="attendanceTimer" class="rounded-full bg-[#edf7f1] px-3 py-1.5 text-[9px] font-bold text-[#397050]">30:00 remaining</span><button id="endAttendanceButton" class="h-9 rounded-lg border border-[#ecc9cb] px-3 text-[9px] font-bold text-[#a24b50] hover:bg-[#fff4f4]" type="button">End Attendance</button></div>
                </header>
                <div class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-[9px] text-[#89949b]">Mark each student below. This session closes automatically when the timer expires.</p>
                    <span id="liveMarkedCount" class="text-[9px] font-semibold text-[#52616a]">0 marked</span>
                </div>
                <div class="overflow-x-auto border-t border-[#e2e8ec]">
                    <table class="admin-student-table min-w-[620px]">
                        <thead><tr><th>Student</th><th>Student ID</th><th>Attendance Status</th><th><span class="sr-only">Action</span></th></tr></thead>
                        <tbody id="liveAttendanceRows"></tbody>
                    </table>
                </div>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_330px]">
                <section class="admin-panel overflow-hidden">
                    <div class="admin-student-toolbar">
                        <label class="admin-table-search">
                            <img src="../icons/search-rounded.svg" alt="" aria-hidden="true">
                            <input id="attendanceTableSearch" type="search" placeholder="Search student or register">
                        </label>
                        <div class="admin-table-filters">
                            <select id="attendanceRegisterFilter" aria-label="Filter by attendance register">
                                <option value="">All registers</option>
                            </select>
                            <input id="attendanceDateFilter" type="date" aria-label="Filter by attendance date">
                            <select id="attendanceStatusFilter" aria-label="Filter by attendance status">
                                <option value="">All statuses</option>
                                <option>Present</option>
                                <option>Absent</option>
                                <option>Late</option>
                            </select>
                            <button class="admin-filter-button" type="button" id="clearAttendanceFilters">Clear</button>
                        </div>
                    </div>

                    <div class="overflow-x-auto border-t border-[#e2e8ec]">
                        <table class="admin-student-table admin-directory-table">
                            <thead><tr><th>Student</th><th>Student ID</th><th>Register</th><th>Opened</th><th>Status</th></tr></thead>
                            <tbody id="attendanceTableBody">
                            </tbody>
                        </table>
                    </div>
                    <div class="flex items-center justify-between border-t border-[#e2e8ec] px-4 py-3">
                        <p id="attendanceResultCount" class="text-[9px] text-[#89949b]"></p>
                        <nav id="attendancePagination" class="admin-pagination" aria-label="Attendance table pages"></nav>
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Attendance by Status</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Saved student marks</p></header>
                        <div class="border-t border-[#e2e8ec] p-4">
                            <div class="admin-donut is-empty" id="attendanceDonut" role="img" aria-label="Attendance status distribution: no marks yet.">
                                <div><strong id="attendanceDonutPercent">0%</strong><small>Present</small></div>
                            </div>
                            <div class="mt-5 space-y-2.5 text-[9px]">
                                <div class="flex items-center justify-between"><span class="flex items-center gap-2"><i class="size-2 rounded-full bg-[#397050]"></i>Present</span><strong id="attendancePresentLegend">0</strong></div>
                                <div class="flex items-center justify-between"><span class="flex items-center gap-2"><i class="size-2 rounded-full bg-[#b25e62]"></i>Absent</span><strong id="attendanceAbsentLegend">0</strong></div>
                                <div class="flex items-center justify-between"><span class="flex items-center gap-2"><i class="size-2 rounded-full bg-[#d8ae4a]"></i>Late</span><strong id="attendanceLateLegend">0</strong></div>
                            </div>
                            <div id="attendanceRegisterSummary" class="mt-5 border-t border-[#e2e8ec] pt-3"></div>
                        </div>
                    </section>

                    <section class="admin-attention-panel admin-attendance-alert">
                        <span class="admin-attention-icon"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Course roster</strong><p>Students are listed from the selected course programme. The current database cannot permanently link an attendance register to a course.</p></div>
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

    <dialog class="add-student-modal" id="attendanceFormModal" aria-labelledby="attendanceFormModalTitle">
        <div class="add-student-modal-content">
            <button class="add-student-modal-close" id="attendanceFormModalClose" type="button" aria-label="Close attendance form">&times;</button>
            <header class="add-student-modal-header"><span class="add-student-modal-icon" aria-hidden="true"><img src="../icons/check-correct.svg" alt="" width="22" height="22"></span><div><h2 id="attendanceFormModalTitle">Start Attendance</h2><p id="attendanceFormModalSubtitle">Choose a course to open attendance for 30 minutes.</p></div></header>
            <form id="startAttendanceForm" novalidate>
                <input name="csrf_token" type="hidden" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <label class="mt-4 block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Course <b aria-hidden="true">*</b></span><select name="offering_id" id="attendanceCourseSelect" required class="h-11 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2]"><option value="">Select course</option></select></label>
                <p id="attendanceCoursePreview" class="mt-2 text-[9px] text-[#75818a]"></p>
                <p class="add-student-feedback" id="attendanceFormFeedback" role="status" aria-live="polite"></p>
                <div class="add-student-actions"><button id="cancelAttendanceForm" class="add-student-cancel" type="button">Cancel</button><button id="startAttendanceButton" class="add-student-save" type="submit" disabled>Start Attendance</button></div>
            </form>
        </div>
    </dialog>
    <div id="attendanceToast" class="student-page-toast hidden" role="status" aria-live="polite"></div>
</body>
</html>
