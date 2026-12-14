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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Examinations | Yorkshire Administration</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>(function(){var t='light';try{t=localStorage.getItem('yorkshire-admin-theme')==='dark'?'dark':'light'}catch(e){}document.documentElement.setAttribute('data-theme',t);document.documentElement.style.colorScheme=t})()</script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="admin-dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/admin-dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="examinations.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/examinations.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="admin-dashboard-page admin-examinations-page min-h-screen min-w-80 font-sans text-[#26323a] antialiased">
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
            <a href="examinations.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true">Examinations</a>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">Examination Management</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block">
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                    <input id="headerExamSearch" type="search" placeholder="Search examinations..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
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
                        <a href="#" class="admin-notification-item"><span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]">1</span><span><strong>Exam room assignment</strong><small>Three examination halls need confirmation.</small></span></a>
                        <a href="#" class="admin-notification-item"><span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]">2</span><span><strong>Draft exam paper</strong><small>Mathematics for Computer Science is awaiting review.</small></span></a>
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
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">SEMESTER EXAMINATION BOARD</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Examinations</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Manage examination assessments by course offering, due date, and maximum marks.</p>
                </div>
                <button class="quick-action-button" type="button" id="addExamButton">
                    <span class="text-[16px] leading-none" aria-hidden="true">+</span>
                    Schedule Exam
                </button>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Examination summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TOTAL ASSESSMENTS</p><strong id="examTotalStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Saved in the assignments table</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">UPCOMING</p><strong id="upcomingExamStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/schedule.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Due today or later</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">PAST DUE</p><strong id="pastDueExamStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Based on due date</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">MAXIMUM MARKS</p><strong id="examMarksStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across all assessments</div></article>
            </section>

            <p class="schedule-feedback is-info mt-4 text-left" role="note">Exam type is stored through the existing assignment category table. Add exam location and time details in the description; separate location and time fields, and multi-student results, are not available in the current schema.</p>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_330px]">
                <section class="admin-panel overflow-hidden">
                    <div class="admin-student-toolbar">
                        <label class="admin-table-search">
                            <img src="../icons/search-rounded.svg" alt="" aria-hidden="true">
                            <input id="examTableSearch" type="search" placeholder="Search assessment or course">
                        </label>
                        <div class="admin-table-filters">
                            <select id="examTypeFilter" aria-label="Filter by exam type">
                                <option value="">All exam types</option>
                            </select>
                            <select id="examStatusFilter" aria-label="Filter by examination status">
                                <option value="">All due dates</option>
                                <option>Upcoming</option>
                                <option>Past due</option>
                                <option>No due date</option>
                            </select>
                            <button class="admin-filter-button" type="button" id="clearExamFilters">Clear</button>
                        </div>
                    </div>

                    <div class="overflow-x-auto border-t border-[#e2e8ec]">
                        <table class="admin-student-table admin-directory-table">
                            <thead><tr><th>Assessment</th><th>Exam type</th><th>Course offering</th><th>Due date</th><th>Maximum marks</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                            <tbody id="examTableBody">
                            </tbody>
                        </table>
                    </div>
                    <div class="flex items-center justify-between border-t border-[#e2e8ec] px-4 py-3">
                        <p id="examResultCount" class="text-[9px] text-[#89949b]"></p>
                        <button id="downloadExamTimetable" class="admin-outline-button px-4" type="button">Download Assessments</button>
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="flex items-center justify-between px-4 py-3.5">
                            <div><h3 id="examCalendarTitle" class="text-[15px] font-semibold"></h3><p class="mt-0.5 text-[10px] text-[#89949b]">Assessment due dates</p></div>
                            <div class="flex gap-1"><button id="examCalendarPrev" class="admin-calendar-button" type="button" aria-label="Previous month">&larr;</button><button id="examCalendarNext" class="admin-calendar-button" type="button" aria-label="Next month">&rarr;</button></div>
                        </header>
                        <div class="border-t border-[#e2e8ec] p-4">
                            <div id="examCalendarGrid" class="admin-calendar-grid" aria-label="Assessment due-date calendar">
                                <span class="admin-calendar-week">S</span><span class="admin-calendar-week">M</span><span class="admin-calendar-week">T</span><span class="admin-calendar-week">W</span><span class="admin-calendar-week">T</span><span class="admin-calendar-week">F</span><span class="admin-calendar-week">S</span>
                            </div>
                        </div>
                    </section>

                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Next Assessment</h3><p id="nextExamDateText" class="mt-0.5 text-[10px] text-[#89949b]"></p></header>
                        <div class="border-t border-[#e2e8ec] p-4">
                            <div id="nextExamCard" class="flex items-start gap-3">
                            </div>
                            <button id="viewNextExam" class="admin-outline-button mt-4 w-full" type="button">View Assessment Details</button>
                        </div>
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

    <dialog class="schedule-modal" id="examFormModal" aria-labelledby="examFormModalTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="examFormModalClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/assignment-outline.svg" alt="" width="22" height="22"></span><div><h2 id="examFormModalTitle">Schedule Examination</h2><p id="examFormModalSubtitle">Create or update an examination assessment.</p></div></header>
            <form id="examForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="id">
                <div class="schedule-form-grid">
                    <label><span>Exam Title *</span><input name="title" type="text" maxlength="45" required></label>
                    <label><span>Exam Type *</span><select name="category_id" id="examCategorySelect" required><option value="">Loading exam types...</option></select></label>
                    <label><span>Course Offering *</span><select name="offering_id" id="examOfferingSelect" required><option value="">Loading course offerings...</option></select></label>
                    <label><span>Due Date *</span><input name="due_date" type="date" required></label>
                    <label><span>Maximum Marks *</span><input name="total_marks" type="number" min="1" max="9999999999" step="1" value="100" required></label>
                    <label class="schedule-grid-full"><span>Description</span><textarea name="description" id="examDescription" maxlength="150" rows="3" placeholder="e.g., Hall A, 09:00-12:00" aria-describedby="examDescriptionHelp"></textarea><small id="examDescriptionHelp" class="text-[9px] text-[#75818a]">Include the examination location and time details here (maximum 150 characters).</small></label>
                </div>
                <p id="examFormFeedback" class="schedule-feedback" role="status" aria-live="polite"></p>
                <div class="schedule-actions"><button id="cancelExamForm" class="schedule-cancel" type="button">Cancel</button><button id="saveExam" class="schedule-save" type="submit">Save Examination</button></div>
            </form>
        </div>
    </dialog>

    <dialog class="schedule-modal" id="examDetailsModal" aria-labelledby="examDetailsTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="examDetailsClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/assignment-outline.svg" alt="" width="22" height="22"></span><div><h2 id="examDetailsTitle">Examination Details</h2><p>Read-only assessment information.</p></div></header>
            <div id="examDetails" class="schedule-details-grid"></div>
            <div class="schedule-actions"><button id="closeExamDetails" class="schedule-cancel" type="button">Close</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal" id="examDeleteModal" aria-labelledby="examDeleteTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="examDeleteClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon schedule-danger-icon">&times;</span><div><h2 id="examDeleteTitle">Delete Examination</h2><p id="examDeleteMessage">Remove this examination?</p></div></header>
            <div class="schedule-actions"><button id="cancelDeleteExam" class="schedule-cancel" type="button">Cancel</button><button id="confirmDeleteExam" class="schedule-delete" type="button">Delete Examination</button></div>
        </div>
    </dialog>

    <div id="examToast" class="schedule-toast hidden" role="status" aria-live="polite"></div>
</body>
</html>
