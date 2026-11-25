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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Schedule | Yorkshire Administration</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>(function(){var t='light';try{t=localStorage.getItem('yorkshire-admin-theme')==='dark'?'dark':'light'}catch(e){}document.documentElement.setAttribute('data-theme',t);document.documentElement.style.colorScheme=t})()</script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="admin-dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/admin-dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="class_schedule.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/class_schedule.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body class="admin-dashboard-page min-h-screen min-w-80 font-sans text-[#26323a] antialiased">
    <div id="adminSidebarBackdrop" class="fixed inset-0 z-40 hidden bg-[#071f32]/55 backdrop-blur-[2px] lg:hidden" aria-hidden="true"></div>
    <aside id="adminSidebar" class="fixed inset-y-0 left-0 z-50 flex w-[238px] -translate-x-full flex-col border-r border-[#dde5e9] bg-[#f8fafb] px-3 py-4 shadow-xl transition-transform duration-200 lg:translate-x-0 lg:shadow-none" aria-label="Admin navigation">
        <div class="flex items-center justify-between px-2">
            <a href="index.php" class="flex items-center gap-2.5" aria-label="Yorkshire Institute administration"><img src="../icons/Yorkshire-logo.png" class="admin-sidebar-logo" alt="Yorkshire Institute"></a>
            <button id="closeAdminSidebar" class="grid size-9 place-items-center rounded-lg text-[#63717c] hover:bg-[#eaf0f4] lg:hidden" type="button" aria-label="Close navigation">&times;</button>
        </div>
        <nav class="mt-7 space-y-1 text-[12px]" aria-label="Main navigation">
            <a href="index.php" class="admin-nav-link"><img src="../icons/dashboard.svg" alt="" aria-hidden="true">Dashboard</a>
            <a href="students.php" class="admin-nav-link"><img src="../icons/user.svg" alt="" aria-hidden="true">Students</a>
            <a href="faculty.php" class="admin-nav-link"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">Faculty</a>
            <a href="courses.php" class="admin-nav-link"><img src="../icons/book-outline.svg" alt="" aria-hidden="true">Courses</a>
            <a href="class_schedule.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/schedule.svg" alt="" aria-hidden="true">Class Schedule</a>
            <a href="attendance.php" class="admin-nav-link"><img src="../icons/check-correct.svg" alt="" aria-hidden="true">Attendance</a>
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
            <button id="openAdminSidebar" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] lg:hidden" type="button" aria-label="Open navigation"><img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true"></button>
            <h1 class="text-[14px] font-semibold text-[#273139]">Class Schedule</h1>
            <div class="ml-auto flex items-center gap-3">
                <label class="relative hidden lg:block"><img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true"><input id="scheduleHeaderSearch" type="search" placeholder="Search classes..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none"></label>
                <button id="adminProfileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button"><span class="grid size-8 place-items-center rounded-full bg-[#0a3d61] text-[10px] font-bold text-white">AD</span><span class="hidden sm:block"><strong class="block text-[10px]"><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong><small class="text-[8px] text-[#7c8790]">System Administrator</small></span></button>
            </div>
        </header>

        <main class="admin-dashboard-content px-4 py-5 sm:px-6 lg:px-7">
            <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div><p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">ACADEMIC CALENDAR</p><h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px]">Class Schedule</h2><p class="mt-1 text-[11px] text-[#75818a]">Plan, manage and reschedule institutional classes.</p></div>
                <button id="scheduleClassButton" class="quick-action-button" type="button"><span class="text-[16px]" aria-hidden="true">+</span>Schedule Class</button>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Schedule summary">
                <article class="admin-summary-card"><p class="text-[9px] font-bold text-[#7d8992]">TOTAL SCHEDULED</p><strong id="totalScheduleStat" class="mt-2 block text-[24px]">0</strong></article>
                <article class="admin-summary-card"><p class="text-[9px] font-bold text-[#7d8992]">TODAY'S CLASSES</p><strong id="todayScheduleStat" class="mt-2 block text-[24px]">0</strong></article>
                <article class="admin-summary-card"><p class="text-[9px] font-bold text-[#7d8992]">UPCOMING CLASSES</p><strong id="upcomingScheduleStat" class="mt-2 block text-[24px]">0</strong></article>
                <article class="admin-summary-card"><p class="text-[9px] font-bold text-[#7d8992]">COMPLETED CLASSES</p><strong id="completedScheduleStat" class="mt-2 block text-[24px]">0</strong></article>
            </section>

            <section class="admin-panel schedule-panel mt-5 overflow-hidden">
                <div class="schedule-toolbar">
                    <div class="schedule-nav">
                        <button id="schedulePrev" type="button" aria-label="Previous">&larr;</button>
                        <button id="scheduleToday" type="button">Today</button>
                        <button id="scheduleNext" type="button" aria-label="Next">&rarr;</button>
                        <strong id="scheduleTitle"></strong>
                    </div>
                    <div class="schedule-view-tabs" aria-label="Calendar view">
                        <button type="button" data-view="month" class="is-active">Month</button>
                        <button type="button" data-view="week">Week</button>
                        <button type="button" data-view="day">Day</button>
                        <button type="button" data-view="list">List</button>
                    </div>
                </div>
                <div class="schedule-filter-row">
                    <label class="admin-table-search"><img src="../icons/search-rounded.svg" alt="" aria-hidden="true"><input id="scheduleSearch" type="search" placeholder="Search title, course or lecturer"></label>
                    <div class="schedule-filters">
                        <select id="scheduleCourseFilter" aria-label="Filter course"><option value="">All courses</option></select>
                        <select id="scheduleLecturerFilter" aria-label="Filter lecturer"><option value="">All lecturers</option></select>
                        <select id="scheduleTypeFilter" aria-label="Filter class type"><option value="">All class types</option><option>Physical</option><option>Online</option><option>Hybrid</option></select>
                        <select id="scheduleStatusFilter" aria-label="Filter status"><option value="">All statuses</option><option>Scheduled</option><option>Completed</option><option>Cancelled</option></select>
                        <button id="clearScheduleFilters" type="button">Clear</button>
                    </div>
                </div>
                <div id="scheduleCalendar" class="schedule-calendar" aria-live="polite"></div>
            </section>
        </main>
    </div>

    <dialog class="schedule-modal" id="scheduleFormModal" aria-labelledby="scheduleFormModalTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="scheduleFormModalClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/schedule.svg" alt="" width="22" height="22"></span><div><h2 id="scheduleFormModalTitle">Schedule Class</h2><p id="scheduleFormModalSubtitle">Create or update a class session.</p></div></header>
            <form id="scheduleForm" novalidate>
                <input type="hidden" name="event_id">
                <div class="schedule-form-grid">
                    <label><span>Class Title *</span><input name="title" type="text" maxlength="120" required></label>
                    <label><span>Course / Programme *</span><select name="course" required><option value="">Select course</option><option>Management Theory &amp; Organizational Behavior</option><option>Macroeconomic Analysis</option><option>Leadership Development</option><option>Corporate Finance &amp; Risk</option><option>Business Communication</option><option>Strategic Marketing</option><option>Mathematics for Computer Science</option><option>Human Resource Management</option></select></label>
                    <label><span>Assigned Lecturer *</span><select name="lecturer" required><option value="">Select lecturer</option><option>Dr. Alice Varrow</option><option>Prof. Robert Henderson</option><option>Dr. Marcus Thorne</option><option>Prof. Sarah Jenkins</option><option>James Worthington</option><option>Dr. Michael Chan</option><option>Emma Thompson</option><option>Dr. Robert Vance</option></select></label>
                    <label><span>Class Date *</span><input name="date" type="date" required></label>
                    <label><span>Start Time *</span><input name="start" type="time" required></label>
                    <label><span>End Time *</span><input name="end" type="time" required></label>
                    <label><span>Classroom / Location *</span><input name="location" type="text" maxlength="100" placeholder="Room 111 or Zoom" required></label>
                    <label><span>Class Type *</span><select name="classType" required><option value="">Select type</option><option>Physical</option><option>Online</option><option>Hybrid</option></select></label>
                    <label id="scheduleMeetingLinkField"><span>Meeting Link</span><input name="meetingLink" type="url" placeholder="https://"></label>
                    <label><span>Status *</span><select name="status" required><option>Scheduled</option><option>Completed</option><option>Cancelled</option></select></label>
                    <label class="schedule-grid-full"><span>Description / Notes</span><textarea name="notes" maxlength="500" rows="3"></textarea></label>
                </div>
                <p id="scheduleFormFeedback" class="schedule-feedback" role="status" aria-live="polite"></p>
                <div class="schedule-actions"><button id="cancelScheduleForm" class="schedule-cancel" type="button">Cancel</button><button id="saveSchedule" class="schedule-save" type="submit">Save Class</button></div>
            </form>
        </div>
    </dialog>

    <dialog class="schedule-modal" id="scheduleDetailsModal" aria-labelledby="scheduleDetailsTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="scheduleDetailsClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/schedule.svg" alt="" width="22" height="22"></span><div><h2 id="scheduleDetailsTitle">Class Details</h2><p>Scheduled class information.</p></div></header>
            <div id="scheduleDetails" class="schedule-details-grid"></div>
            <div class="schedule-actions"><button id="closeScheduleDetails" class="schedule-cancel" type="button">Close</button><button id="rescheduleClass" class="schedule-secondary" type="button">Reschedule</button><button id="editScheduleClass" class="schedule-save" type="button">Edit</button><button id="deleteScheduleClass" class="schedule-delete" type="button">Delete</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal schedule-confirm-modal" id="scheduleDeleteModal" aria-labelledby="scheduleDeleteTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="scheduleDeleteClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon schedule-danger-icon">&times;</span><div><h2 id="scheduleDeleteTitle">Delete Class</h2><p id="scheduleDeleteMessage">Remove this class from the schedule?</p></div></header>
            <div class="schedule-actions"><button id="cancelDeleteSchedule" class="schedule-cancel" type="button">Cancel</button><button id="confirmDeleteSchedule" class="schedule-delete" type="button">Delete Class</button></div>
        </div>
    </dialog>
    <div id="scheduleToast" class="schedule-toast hidden" role="status" aria-live="polite"></div>
</body>
</html>
