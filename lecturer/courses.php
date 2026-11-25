<?php
date_default_timezone_set('Asia/Colombo');

$lecturerName = 'Dr. Alice Varrow';
$courses = [
    ['code' => 'MGT401', 'title' => 'Management Theory & Organizational Behavior', 'department' => 'Management', 'students' => 42, 'modules' => 24, 'attendance' => 94, 'next' => 'Today, 9:00 AM', 'room' => 'Lecture Hall 2', 'color' => 'navy'],
    ['code' => 'ECON202', 'title' => 'Macroeconomic Analysis', 'department' => 'Economics', 'students' => 38, 'modules' => 18, 'attendance' => 91, 'next' => 'Today, 11:00 AM', 'room' => 'Room 204', 'color' => 'gold'],
    ['code' => 'LEAD305', 'title' => 'Leadership Development', 'department' => 'Leadership', 'students' => 31, 'modules' => 12, 'attendance' => 96, 'next' => 'Monday, 9:00 AM', 'room' => 'Room 302', 'color' => 'green'],
    ['code' => 'FIN201', 'title' => 'Corporate Finance & Risk', 'department' => 'Finance', 'students' => 36, 'modules' => 20, 'attendance' => 92, 'next' => 'Tuesday, 10:00 AM', 'room' => 'Room 118', 'color' => 'blue'],
];
$totalStudents = array_sum(array_column($courses, 'students'));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses | Yorkshire Lecturer Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="lecturer.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/lecturer.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="admin-dashboard-page min-h-screen min-w-80 font-sans text-[#26323a] antialiased">
    <div id="lecturerSidebarBackdrop" class="fixed inset-0 z-40 hidden bg-[#071f32]/55 backdrop-blur-[2px] lg:hidden" aria-hidden="true"></div>

    <aside id="lecturerSidebar" class="fixed inset-y-0 left-0 z-50 flex w-[238px] -translate-x-full flex-col border-r border-[#dde5e9] bg-[#f8fafb] px-3 py-4 shadow-xl transition-transform duration-200 lg:translate-x-0 lg:shadow-none" aria-label="Lecturer navigation">
        <div class="flex items-center justify-between px-2">
            <a href="dashboard.php" class="flex items-center gap-2.5" aria-label="Yorkshire Institute lecturer portal">
                <img src="../icons/Yorkshire-logo.png" class="admin-sidebar-logo" alt="Yorkshire Institute">
            </a>
            <button id="closeLecturerSidebar" class="grid size-9 place-items-center rounded-lg text-[#63717c] hover:bg-[#eaf0f4] lg:hidden" type="button" aria-label="Close navigation">&times;</button>
        </div>

        <p class="px-3 pb-2 pt-5 text-[8px] font-bold tracking-[.7px] text-[#929ca3]">TEACHING WORKSPACE</p>
        <nav class="space-y-1 text-[12px]" aria-label="Main navigation">
            <a href="dashboard.php" class="admin-nav-link"><img src="../icons/dashboard.svg" alt="" aria-hidden="true">Dashboard</a>
            <a href="courses.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/book-outline.svg" alt="" aria-hidden="true">My Courses</a>
            <a href="schedule.php" class="admin-nav-link"><img src="../icons/schedule.svg" alt="" aria-hidden="true">Class Schedule</a>
            <a href="attendance.php" class="admin-nav-link"><img src="../icons/check-correct.svg" alt="" aria-hidden="true">Attendance</a>
            <a href="assignments.php" class="admin-nav-link"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true">Assignments <span class="ml-auto rounded-full bg-[#fff3cd] px-2 py-0.5 text-[8px] font-bold text-[#9a710b]">18</span></a>
            <a href="students.php" class="admin-nav-link"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">My Students</a>
            <a href="announcements.php" class="admin-nav-link"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true">Announcements</a>
            <a href="settings.php" class="admin-nav-link"><img src="../icons/dots-three-vertical-bold.svg" alt="" aria-hidden="true">Settings</a>
        </nav>

        <div class="mt-auto border-t border-[#dde5e9] px-2 pt-4 text-[8px] leading-[1.55] tracking-[.45px] text-[#8b959e]">
            <strong class="block font-semibold text-[#66737d]">YORKSHIRE INSTITUTE</strong>
            &copy; 2026 Lecturer Portal
        </div>
    </aside>

    <div class="admin-dashboard-shell min-h-screen lg:pl-[238px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/92 px-4 backdrop-blur-xl md:px-6">
            <button id="openLecturerSidebar" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] lg:hidden" type="button" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">My Courses</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <div class="relative">
                    <button id="lecturerNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="lecturerNotificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                        <span class="absolute right-1.5 top-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span>
                    </button>
                    <div id="lecturerNotificationPanel" class="admin-popover absolute right-0 top-full mt-2 hidden w-80" role="region" aria-label="Notifications">
                        <div class="flex items-center justify-between border-b border-[#dde5e9] px-4 py-3">
                            <h2 class="text-[12px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]">2 new</span>
                        </div>
                        <a href="assignments.php" class="admin-notification-item">
                            <span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]">8</span>
                            <span><strong>Submissions ready to grade</strong><small>8 students submitted the MGT401 case study.</small></span>
                        </a>
                        <a href="announcements.php" class="admin-notification-item">
                            <span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]">!</span>
                            <span><strong>Faculty meeting reminder</strong><small>Tomorrow at 10:00 AM in Conference Hall A.</small></span>
                        </a>
                    </div>
                </div>

                <div class="relative">
                    <button id="lecturerProfileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="lecturerProfileMenu">
                        <span class="grid size-8 place-items-center rounded-full bg-[#0a3d61] text-[10px] font-bold text-white">AV</span>
                        <span class="hidden leading-tight sm:block">
                            <strong class="block text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <small class="text-[8px] text-[#7c8790]">Faculty Portal</small>
                        </span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="lecturerProfileMenu" class="admin-popover absolute right-0 top-full mt-2 hidden w-56 py-1.5" role="menu">
                        <div class="border-b border-[#dde5e9] px-3 py-2">
                            <p class="text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="mt-0.5 truncate text-[9px] text-[#89939b]">alice.varrow@yorkshire.edu</p>
                        </div>
                        <a href="settings.php" class="admin-menu-item" role="menuitem">Settings</a>
                        <a href="index.php" class="admin-menu-item admin-menu-signout" role="menuitem">Sign Out</a>
                    </div>
                </div>
            </div>
        </header>

        <main class="admin-dashboard-content px-4 py-5 sm:px-6 lg:px-7">
            <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">TEACHING WORKSPACE</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">My Courses</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Your assigned courses, class details, and student groups.</p>
                </div>
                <span class="rounded-lg border border-[#d9e1e6] bg-white/75 px-3 py-2 text-[9px] font-semibold text-[#526675]">Academic Year 2026/27</span>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Course summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ASSIGNED COURSES</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= count($courses) ?></strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/book-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Current academic year</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ENROLLED STUDENTS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $totalStudents ?></strong></div><span class="admin-summary-icon tone-green"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across all your courses</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">AVERAGE ATTENDANCE</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">93%</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/check-correct.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">This semester</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">PENDING GRADING</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">18</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Submitted assignments</div></article>
            </section>

            <section class="admin-panel mt-5 overflow-hidden">
                <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-[14px] font-semibold text-[#33444e]">Course list</h3>
                        <p class="mt-0.5 text-[9px] text-[#89949b]">Select a course to review its teaching details.</p>
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <label class="relative">
                            <span class="sr-only">Search courses</span>
                            <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                            <input id="courseSearch" type="search" placeholder="Search course name or code" class="h-9 w-full rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[10px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10 sm:w-56">
                        </label>
                        <label>
                            <span class="sr-only">Filter by department</span>
                            <select id="courseDepartmentFilter" class="admin-select h-9 w-full sm:w-40">
                                <option value="">All departments</option>
                                <?php foreach (array_unique(array_column($courses, 'department')) as $department): ?>
                                    <option value="<?= htmlspecialchars($department, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($department, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-between border-t border-[#e2e8ec] px-4 py-2.5">
                    <p id="courseResultCount" class="text-[9px] text-[#89949b]">Showing <?= count($courses) ?> courses</p>
                    <button id="clearCourseFilters" class="text-[9px] font-semibold text-[#35536a] hover:underline" type="button">Clear filters</button>
                </div>

                <div id="courseList" class="grid gap-3 border-t border-[#e2e8ec] p-4 md:grid-cols-2">
                    <?php foreach ($courses as $course): ?>
                        <article class="admin-panel p-4 transition duration-200 hover:-translate-y-0.5 hover:border-[#c5d3dc] hover:shadow-md" data-course="<?= htmlspecialchars(strtolower($course['code'] . ' ' . $course['title'] . ' ' . $course['department']), ENT_QUOTES, 'UTF-8') ?>" data-department="<?= htmlspecialchars($course['department'], ENT_QUOTES, 'UTF-8') ?>">
                            <div class="flex items-start justify-between gap-3">
                                <span class="admin-summary-icon tone-<?= htmlspecialchars($course['color'], ENT_QUOTES, 'UTF-8') ?>"><img src="../icons/book-outline.svg" alt="" aria-hidden="true"></span>
                                <span class="rounded bg-[#edf3f7] px-2 py-1 text-[8px] font-bold tracking-[.35px] text-[#456778]"><?= htmlspecialchars($course['code'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="mt-3 text-[8px] font-bold tracking-[.55px] text-[#82909a]"><?= htmlspecialchars(strtoupper($course['department']), ENT_QUOTES, 'UTF-8') ?></p>
                            <h4 class="mt-1 min-h-9 text-[13px] font-semibold leading-[1.4] text-[#33444e]"><?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?></h4>

                            <div class="mt-4 grid grid-cols-2 gap-3 border-y border-[#e6ecef] py-3">
                                <div><small class="block text-[8px] font-bold tracking-[.35px] text-[#929da4]">STUDENTS</small><strong class="mt-1 block text-[12px] text-[#394c57]"><?= (int) $course['students'] ?></strong></div>
                                <div><small class="block text-[8px] font-bold tracking-[.35px] text-[#929da4]">MODULES</small><strong class="mt-1 block text-[12px] text-[#394c57]"><?= (int) $course['modules'] ?></strong></div>
                                <div><small class="block text-[8px] font-bold tracking-[.35px] text-[#929da4]">ATTENDANCE</small><strong class="mt-1 block text-[12px] text-[#394c57]"><?= (int) $course['attendance'] ?>%</strong></div>
                                <div><small class="block text-[8px] font-bold tracking-[.35px] text-[#929da4]">NEXT CLASS</small><strong class="mt-1 block truncate text-[10px] text-[#394c57]"><?= htmlspecialchars($course['next'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                            </div>

                            <div class="mt-3 flex items-center justify-between gap-3">
                                <span class="flex min-w-0 items-center gap-1.5 truncate text-[9px] text-[#7b8790]"><img src="../icons/location-fill.svg" class="size-3 shrink-0" alt="" aria-hidden="true"><?= htmlspecialchars($course['room'], ENT_QUOTES, 'UTF-8') ?></span>
                                <button class="view-course-button shrink-0 text-[9px] font-semibold text-[#244f6b] hover:underline" type="button"
                                    data-code="<?= htmlspecialchars($course['code'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-title="<?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-department="<?= htmlspecialchars($course['department'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-students="<?= (int) $course['students'] ?>"
                                    data-modules="<?= (int) $course['modules'] ?>"
                                    data-attendance="<?= (int) $course['attendance'] ?>"
                                    data-next="<?= htmlspecialchars($course['next'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-room="<?= htmlspecialchars($course['room'], ENT_QUOTES, 'UTF-8') ?>">View course <span aria-hidden="true">&rarr;</span>
                                </button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <p id="courseEmptyState" class="hidden border-t border-[#e2e8ec] p-8 text-center text-[10px] text-[#7b8790]">No courses match your filters.</p>
            </section>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <span>Lecturer Workspace &middot; 2026</span>
            <a href="dashboard.php" class="hover:text-[#234b67]">Back to dashboard</a>
        </footer>
    </div>

    <dialog id="courseDetailsDialog" class="w-[min(90vw,540px)] max-w-none rounded-2xl border border-[#d9e1e6] bg-white p-0 text-[#26323a] shadow-2xl backdrop:bg-[#071f32]/55" aria-labelledby="courseDialogTitle">
        <div class="flex items-start justify-between gap-4 border-b border-[#e2e8ec] px-5 py-4">
            <div>
                <p id="courseDialogCode" class="text-[8px] font-bold tracking-[.7px] text-[#718694]"></p>
                <h2 id="courseDialogTitle" class="mt-1 text-[18px] font-semibold"></h2>
                <p id="courseDialogDepartment" class="mt-1 text-[10px] text-[#7b8790]"></p>
            </div>
            <button id="closeCourseDialog" class="grid size-8 shrink-0 place-items-center rounded-lg text-[20px] text-[#697780] hover:bg-[#edf2f5]" type="button" aria-label="Close course details">&times;</button>
        </div>
        <div class="grid grid-cols-2 gap-3 p-5">
            <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold tracking-[.4px] text-[#89949b]">ENROLLED STUDENTS</small><strong id="courseDialogStudents" class="mt-1 block text-[18px]"></strong></div>
            <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold tracking-[.4px] text-[#89949b]">COURSE MODULES</small><strong id="courseDialogModules" class="mt-1 block text-[18px]"></strong></div>
            <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold tracking-[.4px] text-[#89949b]">AVERAGE ATTENDANCE</small><strong id="courseDialogAttendance" class="mt-1 block text-[18px]"></strong></div>
            <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold tracking-[.4px] text-[#89949b]">NEXT CLASS</small><strong id="courseDialogNext" class="mt-1 block text-[11px]"></strong></div>
            <p class="col-span-2 flex items-center gap-2 border-t border-[#e2e8ec] pt-4 text-[10px] text-[#6f7e87]"><img src="../icons/location-fill.svg" class="size-4" alt="" aria-hidden="true"><span id="courseDialogRoom"></span></p>
        </div>
    </dialog>
</body>

</html>
