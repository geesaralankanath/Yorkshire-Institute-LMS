<?php
$lecturerName = 'Dr. Alice Varrow';
$students = [
    ['initials' => 'AM', 'name' => 'Amaya Mitchell', 'id' => 'ST-2846', 'email' => 'amaya.mitchell@yorkshire.edu', 'course' => 'MGT401', 'attendance' => 96, 'gpa' => '3.8', 'activity' => 'Today, 9:14 AM', 'status' => 'Active'],
    ['initials' => 'DR', 'name' => 'Daniel Roberts', 'id' => 'ST-2845', 'email' => 'daniel.roberts@yorkshire.edu', 'course' => 'ECON202', 'attendance' => 88, 'gpa' => '3.5', 'activity' => 'Yesterday, 3:42 PM', 'status' => 'Active'],
    ['initials' => 'SN', 'name' => 'Sophie Nguyen', 'id' => 'ST-2844', 'email' => 'sophie.nguyen@yorkshire.edu', 'course' => 'ECON202', 'attendance' => 98, 'gpa' => '3.9', 'activity' => 'Today, 8:26 AM', 'status' => 'Active'],
    ['initials' => 'JL', 'name' => 'James Lewis', 'id' => 'ST-2843', 'email' => 'james.lewis@yorkshire.edu', 'course' => 'LEAD305', 'attendance' => 91, 'gpa' => '3.4', 'activity' => 'Nov 19, 2:10 PM', 'status' => 'Active'],
    ['initials' => 'OP', 'name' => 'Olivia Parker', 'id' => 'ST-2842', 'email' => 'olivia.parker@yorkshire.edu', 'course' => 'MGT401', 'attendance' => 94, 'gpa' => '3.7', 'activity' => 'Nov 19, 11:35 AM', 'status' => 'Active'],
    ['initials' => 'EW', 'name' => 'Ethan Williams', 'id' => 'ST-2841', 'email' => 'ethan.williams@yorkshire.edu', 'course' => 'FIN201', 'attendance' => 82, 'gpa' => '3.1', 'activity' => 'Nov 17, 4:08 PM', 'status' => 'At risk'],
    ['initials' => 'IC', 'name' => 'Isabella Chen', 'id' => 'ST-2840', 'email' => 'isabella.chen@yorkshire.edu', 'course' => 'ECON202', 'attendance' => 96, 'gpa' => '3.8', 'activity' => 'Today, 7:52 AM', 'status' => 'Active'],
    ['initials' => 'NB', 'name' => 'Noah Bennett', 'id' => 'ST-2839', 'email' => 'noah.bennett@yorkshire.edu', 'course' => 'LEAD305', 'attendance' => 99, 'gpa' => '3.9', 'activity' => 'Nov 18, 1:24 PM', 'status' => 'Active'],
];
$averageAttendance = (int) round(array_sum(array_column($students, 'attendance')) / count($students));
$atRiskStudents = count(array_filter($students, static function (array $student): bool {
    return $student['status'] === 'At risk';
}));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Students | Yorkshire Lecturer Portal</title>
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
            <a href="courses.php" class="admin-nav-link"><img src="../icons/book-outline.svg" alt="" aria-hidden="true">My Courses</a>
            <a href="schedule.php" class="admin-nav-link"><img src="../icons/schedule.svg" alt="" aria-hidden="true">Class Schedule</a>
            <a href="attendance.php" class="admin-nav-link"><img src="../icons/check-correct.svg" alt="" aria-hidden="true">Attendance</a>
            <a href="assignments.php" class="admin-nav-link"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true">Assignments <span class="ml-auto rounded-full bg-[#fff3cd] px-2 py-0.5 text-[8px] font-bold text-[#9a710b]">18</span></a>
            <a href="students.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">My Students</a>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">My Students</h1>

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
                        <a href="#studentRoster" class="admin-notification-item">
                            <span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]">!</span>
                            <span><strong>Attendance needs attention</strong><small>One student is below the attendance target.</small></span>
                        </a>
                        <a href="assignments.php" class="admin-notification-item">
                            <span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]">18</span>
                            <span><strong>Assignments to review</strong><small>Student submissions are waiting for grading.</small></span>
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
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">My Students</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Monitor engagement, attendance, and academic progress across your classes.</p>
                </div>
                <a href="courses.php" class="admin-outline-button inline-flex items-center gap-2 px-4"><img src="../icons/book-outline.svg" class="size-3.5" alt="" aria-hidden="true">View courses</a>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Student summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ENROLLED STUDENTS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">147</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across 4 courses</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">AVERAGE ATTENDANCE</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $averageAttendance ?>%</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/check-correct.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across the sample roster</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">NEEDS FOLLOW-UP</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $atRiskStudents ?></strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Attendance below 85%</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">COURSE SECTIONS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">4</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/book-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Current academic year</div></article>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_290px]">
                <section id="studentRoster" class="admin-panel min-w-0 overflow-hidden">
                    <div class="flex flex-col gap-3 border-b border-[#e2e8ec] p-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div><h3 class="text-[14px] font-semibold text-[#33444e]">Student roster</h3><p class="mt-0.5 text-[9px] text-[#89949b]">A sample roster from your course groups.</p></div>
                            <span id="studentResultCount" class="text-[9px] text-[#89949b]">Showing <?= count($students) ?> sample students</span>
                        </div>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <label class="relative min-w-0 flex-1">
                                <span class="sr-only">Search students</span>
                                <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                                <input id="studentSearch" type="search" placeholder="Search name, student ID, or email" class="h-9 w-full rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[10px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
                            </label>
                            <label>
                                <span class="sr-only">Filter by course</span>
                                <select id="studentCourseFilter" class="admin-select h-9 w-full sm:w-36">
                                    <option value="">All courses</option>
                                    <option value="MGT401">MGT401</option>
                                    <option value="ECON202">ECON202</option>
                                    <option value="LEAD305">LEAD305</option>
                                    <option value="FIN201">FIN201</option>
                                </select>
                            </label>
                            <label>
                                <span class="sr-only">Filter by status</span>
                                <select id="studentStatusFilter" class="admin-select h-9 w-full sm:w-40">
                                    <option value="">All statuses</option>
                                    <option value="active">Active</option>
                                    <option value="at-risk">Needs follow-up</option>
                                </select>
                            </label>
                            <button id="clearStudentFilters" class="admin-filter-button" type="button">Clear</button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="admin-student-table min-w-[760px]">
                            <thead><tr><th>Student</th><th>Course</th><th>Attendance</th><th>GPA</th><th>Last activity</th><th>Status</th><th><span class="sr-only">Profile</span></th></tr></thead>
                            <tbody id="studentTableBody">
                                <?php foreach ($students as $student): ?>
                                    <?php $statusKey = $student['status'] === 'At risk' ? 'at-risk' : 'active'; ?>
                                    <tr data-search="<?= htmlspecialchars(strtolower($student['name'] . ' ' . $student['id'] . ' ' . $student['email'] . ' ' . $student['course']), ENT_QUOTES, 'UTF-8') ?>" data-course="<?= htmlspecialchars($student['course'], ENT_QUOTES, 'UTF-8') ?>" data-status="<?= $statusKey ?>">
                                        <td><div class="flex items-center gap-2.5"><span class="admin-avatar"><?= htmlspecialchars($student['initials'], ENT_QUOTES, 'UTF-8') ?></span><span><strong><?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8') ?></small></span></div></td>
                                        <td><strong class="admin-id"><?= htmlspecialchars($student['course'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                        <td><span class="<?= $student['attendance'] < 85 ? 'text-[#b04a4f]' : 'text-[#4d7661]' ?> font-semibold"><?= (int) $student['attendance'] ?>%</span></td>
                                        <td><?= htmlspecialchars($student['gpa'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($student['activity'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><span class="admin-status <?= $statusKey === 'at-risk' ? 'status-review' : 'status-active' ?>"><?= htmlspecialchars($student['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td><button class="view-student-button text-[9px] font-semibold text-[#244f6b] hover:underline" type="button"
                                            data-name="<?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-id="<?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-email="<?= htmlspecialchars($student['email'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-course="<?= htmlspecialchars($student['course'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-attendance="<?= (int) $student['attendance'] ?>"
                                            data-gpa="<?= htmlspecialchars($student['gpa'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-activity="<?= htmlspecialchars($student['activity'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-status="<?= htmlspecialchars($student['status'], ENT_QUOTES, 'UTF-8') ?>">View</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p id="studentEmptyState" class="hidden border-t border-[#e2e8ec] p-8 text-center text-[10px] text-[#7b8790]">No students match your filters.</p>
                    <div class="flex flex-col gap-2 border-t border-[#e2e8ec] px-4 py-3 text-[9px] text-[#89949b] sm:flex-row sm:items-center sm:justify-between">
                        <span>Showing <strong id="studentVisibleCount"><?= count($students) ?></strong> of <?= count($students) ?> sample records &middot; 147 enrolled students</span>
                        <span>Roster data is a UI preview</span>
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5"><h3 class="text-[14px] font-semibold">Course groups</h3><p class="mt-0.5 text-[9px] text-[#89949b]">Enrolment across your courses</p></header>
                        <div class="space-y-4 border-t border-[#e2e8ec] p-4">
                            <?php
                            $courseGroups = [
                                ['code' => 'MGT401', 'title' => 'Management Theory', 'students' => 42, 'width' => 100, 'color' => 'bg-[#315d78]'],
                                ['code' => 'ECON202', 'title' => 'Macroeconomic Analysis', 'students' => 38, 'width' => 90, 'color' => 'bg-[#d5a640]'],
                                ['code' => 'LEAD305', 'title' => 'Leadership Development', 'students' => 31, 'width' => 74, 'color' => 'bg-[#54836a]'],
                                ['code' => 'FIN201', 'title' => 'Corporate Finance & Risk', 'students' => 36, 'width' => 86, 'color' => 'bg-[#5793b7]'],
                            ];
                            foreach ($courseGroups as $group):
                            ?>
                                <div>
                                    <div class="flex items-center justify-between gap-2 text-[9px]">
                                        <span class="truncate font-semibold text-[#4c5c65]"><?= htmlspecialchars($group['code'], ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars($group['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <strong class="shrink-0 text-[#52636d]"><?= (int) $group['students'] ?></strong>
                                    </div>
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[#e8edf0]"><div class="h-full rounded-full <?= htmlspecialchars($group['color'], ENT_QUOTES, 'UTF-8') ?>" style="width: <?= (int) $group['width'] ?>%"></div></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section class="admin-panel p-4">
                        <div class="flex items-start gap-3">
                            <span class="admin-summary-icon tone-gold"><img src="../icons/question.png" alt="" aria-hidden="true"></span>
                            <div><h3 class="text-[11px] font-semibold text-[#394b55]">Student support</h3><p class="mt-1 text-[9px] leading-[1.5] text-[#7b8790]">One student may need an attendance check-in. Review the roster for details.</p></div>
                        </div>
                    </section>

                    <a href="assignments.php" class="admin-quick-card">
                        <span class="admin-quick-icon"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Assignments</strong><p>Review 18 pending submissions</p></div>
                    </a>
                </aside>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <span>Lecturer Workspace &middot; 2026</span>
            <a href="dashboard.php" class="hover:text-[#234b67]">Back to dashboard</a>
        </footer>
    </div>

    <dialog id="studentProfileDialog" class="w-[min(90vw,500px)] max-w-none rounded-2xl border border-[#d9e1e6] bg-white p-0 text-[#26323a] shadow-2xl backdrop:bg-[#071f32]/55" aria-labelledby="studentDialogName">
        <div class="flex items-start justify-between gap-4 border-b border-[#e2e8ec] px-5 py-4">
            <div class="flex items-center gap-3">
                <span id="studentDialogInitials" class="admin-avatar size-10 text-[11px]"></span>
                <span><h2 id="studentDialogName" class="text-[16px] font-semibold"></h2><p id="studentDialogId" class="mt-1 text-[9px] text-[#839098]"></p></span>
            </div>
            <button id="closeStudentDialog" class="grid size-8 shrink-0 place-items-center rounded-lg text-[20px] text-[#697780] hover:bg-[#edf2f5]" type="button" aria-label="Close student profile">&times;</button>
        </div>
        <div class="p-5">
            <a id="studentDialogEmail" class="break-all text-[10px] font-medium text-[#315d78] hover:underline"></a>
            <div class="mt-4 grid grid-cols-2 gap-3">
                <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold text-[#89949b]">COURSE</small><strong id="studentDialogCourse" class="mt-1 block text-[11px]"></strong></div>
                <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold text-[#89949b]">ATTENDANCE</small><strong id="studentDialogAttendance" class="mt-1 block text-[16px]"></strong></div>
                <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold text-[#89949b]">GPA</small><strong id="studentDialogGpa" class="mt-1 block text-[16px]"></strong></div>
                <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold text-[#89949b]">STATUS</small><strong id="studentDialogStatus" class="mt-1 block text-[11px]"></strong></div>
            </div>
            <p class="mt-4 border-t border-[#e2e8ec] pt-3 text-[9px] text-[#839098]">Last activity: <strong id="studentDialogActivity" class="font-semibold text-[#5b6971]"></strong></p>
            <p class="mt-3 text-[8px] leading-[1.5] text-[#89949b]">Student profile details are sample UI data.</p>
        </div>
    </dialog>
</body>

</html>
