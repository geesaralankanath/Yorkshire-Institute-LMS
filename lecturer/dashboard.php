<?php
date_default_timezone_set('Asia/Colombo');

$lecturerName = 'Dr. Alice Varrow';
$firstName = 'Alice';

$classes = [
    ['time' => '09:00 AM', 'end' => '10:30 AM', 'code' => 'MGT401', 'course' => 'Management Theory & Organizational Behavior', 'room' => 'Lecture Hall 2', 'status' => 'Next up'],
    ['time' => '11:00 AM', 'end' => '12:30 PM', 'code' => 'ECON202', 'course' => 'Macroeconomic Analysis', 'room' => 'Room 204', 'status' => 'Upcoming'],
];

$courses = [
    ['code' => 'MGT401', 'title' => 'Management Theory & Organizational Behavior', 'students' => 42, 'present' => 40, 'next' => 'Today, 9:00 AM', 'color' => 'navy'],
    ['code' => 'ECON202', 'title' => 'Macroeconomic Analysis', 'students' => 38, 'present' => 35, 'next' => 'Today, 11:00 AM', 'color' => 'gold'],
    ['code' => 'LEAD305', 'title' => 'Leadership Development', 'students' => 31, 'present' => 29, 'next' => 'Mon, 9:00 AM', 'color' => 'green'],
    ['code' => 'FIN201', 'title' => 'Corporate Finance & Risk', 'students' => 36, 'present' => 34, 'next' => 'Tue, 10:00 AM', 'color' => 'blue'],
];

$engagementTotal = array_sum(array_column($courses, 'students'));
$engagementPresent = array_sum(array_column($courses, 'present'));
$engagementRate = $engagementTotal > 0 ? (int) round($engagementPresent / $engagementTotal * 100) : 0;

$summaryCards = [
    ['label' => 'MY COURSES', 'value' => (string) count($courses), 'detail' => 'Across 2 departments', 'tone' => 'navy', 'icon' => '../icons/book-outline.svg'],
    ['label' => "TODAY'S CLASSES", 'value' => (string) count($classes), 'detail' => 'Next class at 9:00 AM', 'tone' => 'blue', 'icon' => '../icons/schedule.svg'],
    ['label' => 'TO GRADE', 'value' => '18', 'detail' => 'Across 3 assignments', 'tone' => 'gold', 'icon' => '../icons/assignment-outline.svg'],
    ['label' => 'ATTENDANCE RATE', 'value' => $engagementRate . '%', 'detail' => $engagementPresent . ' of ' . $engagementTotal . ' students present', 'tone' => 'green', 'icon' => '../icons/check-correct.svg'],
];

$assignments = [
    ['title' => 'Case Study: Market Entry', 'course' => 'MGT401', 'submitted' => 8, 'due' => 'Due today'],
    ['title' => 'Macroeconomic Analysis HW4', 'course' => 'ECON202', 'submitted' => 6, 'due' => 'Due Nov 24'],
    ['title' => 'Leadership Ethics Essay', 'course' => 'LEAD305', 'submitted' => 4, 'due' => 'Due Nov 27'],
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lecturer Dashboard | Yorkshire Institute</title>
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
            <a href="dashboard.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/dashboard.svg" alt="" aria-hidden="true">Dashboard</a>
            <a href="courses.php" class="admin-nav-link"><img src="../icons/book-outline.svg" alt="" aria-hidden="true">My Courses</a>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">Lecturer Dashboard</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block">
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                    <input id="courseSearch" type="search" placeholder="Search your courses..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10 xl:w-72">
                </label>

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
                        <a href="#announcements" class="admin-notification-item">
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

        <main id="dashboard" class="admin-dashboard-content px-4 py-5 sm:px-6 lg:px-7">
            <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]"><?= htmlspecialchars(strtoupper(date('l, F j, Y')), ENT_QUOTES, 'UTF-8') ?></p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Good morning, <?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Here is your teaching overview for today.</p>
                </div>
                <a href="schedule.php" class="quick-action-button"><span class="text-[15px] leading-none" aria-hidden="true">+</span>View today&rsquo;s schedule</a>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Teaching summary">
                <?php foreach ($summaryCards as $card): ?>
                    <article class="admin-summary-card">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]"><?= htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8') ?></p>
                                <strong class="mt-2 block text-[24px] leading-none tracking-[-.7px] text-[#263842]"><?= htmlspecialchars($card['value'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <span class="admin-summary-icon tone-<?= htmlspecialchars($card['tone'], ENT_QUOTES, 'UTF-8') ?>">
                                <img src="<?= htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true">
                            </span>
                        </div>
                        <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]"><?= htmlspecialchars($card['detail'], ENT_QUOTES, 'UTF-8') ?></div>
                    </article>
                <?php endforeach; ?>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_330px]">
                <div class="min-w-0 space-y-5">
                    <section id="schedule" class="admin-panel overflow-hidden">
                        <header class="flex items-center justify-between px-4 py-3.5">
                            <div>
                                <h3 class="text-[15px] font-semibold">Today&rsquo;s Class Schedule</h3>
                                <p class="mt-0.5 text-[10px] text-[#89949b]">Your classes and teaching sessions</p>
                            </div>
                            <span class="rounded-full bg-[#edf3f7] px-2.5 py-1 text-[8px] font-bold text-[#456778]"><?= count($classes) ?> CLASSES</span>
                        </header>
                        <div class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]">
                            <?php foreach ($classes as $class): ?>
                                <article class="flex flex-col gap-3 px-4 py-3.5 sm:flex-row sm:items-center">
                                    <div class="w-24 shrink-0">
                                        <strong class="block text-[10px] text-[#334653]"><?= htmlspecialchars($class['time'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <small class="mt-0.5 block text-[8px] text-[#89949b]"><?= htmlspecialchars($class['end'], ENT_QUOTES, 'UTF-8') ?></small>
                                    </div>
                                    <div class="min-w-0 flex-1 border-l-2 border-[#cbd9e2] pl-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="text-[11px] font-semibold text-[#354650]"><?= htmlspecialchars($class['course'], ENT_QUOTES, 'UTF-8') ?></h4>
                                            <span class="rounded bg-[#edf3f7] px-1.5 py-0.5 text-[8px] font-bold text-[#456778]"><?= htmlspecialchars($class['code'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <p class="mt-1 text-[9px] text-[#89949b]"><?= htmlspecialchars($class['room'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                    <span class="admin-status <?= $class['status'] === 'Next up' ? 'status-in-progress' : 'status-scheduled' ?>"><?= htmlspecialchars($class['status'], ENT_QUOTES, 'UTF-8') ?></span>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section id="courses">
                        <div class="mb-3 flex items-end justify-between gap-3">
                            <div>
                                <h3 class="text-[15px] font-semibold text-[#2c3941]">My Courses</h3>
                                <p class="mt-0.5 text-[10px] text-[#89949b]">An overview of your active teaching</p>
                            </div>
                            <span id="courseResultCount" class="text-[9px] text-[#89949b]">4 courses</span>
                        </div>
                        <div id="courseList" class="grid gap-3 md:grid-cols-2">
                            <?php foreach ($courses as $course): ?>
                                <article class="admin-panel p-4" data-course="<?= htmlspecialchars(strtolower($course['code'] . ' ' . $course['title']), ENT_QUOTES, 'UTF-8') ?>">
                                    <div class="flex items-start justify-between gap-3">
                                        <span class="admin-summary-icon tone-<?= htmlspecialchars($course['color'], ENT_QUOTES, 'UTF-8') ?>">
                                            <img src="../icons/book-outline.svg" alt="" aria-hidden="true">
                                        </span>
                                        <span class="rounded bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]"><?= htmlspecialchars($course['code'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <h4 class="mt-3 min-h-9 text-[12px] font-semibold leading-[1.45] text-[#33444e]"><?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?></h4>
                                    <div class="mt-3 flex items-center justify-between border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">
                                        <span class="flex items-center gap-1.5"><img src="../icons/user.svg" class="size-3" alt="" aria-hidden="true"><?= htmlspecialchars((string) $course['students'], ENT_QUOTES, 'UTF-8') ?> students</span>
                                        <span>Next: <?= htmlspecialchars($course['next'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        <p id="courseEmptyState" class="admin-panel hidden p-5 text-center text-[10px] text-[#7b8790]">No courses match your search.</p>
                    </section>

                    <section id="assignments" class="admin-panel overflow-hidden">
                        <header class="flex items-center justify-between px-4 py-3.5">
                            <div>
                                <h3 class="text-[15px] font-semibold">Assignments to Review</h3>
                                <p class="mt-0.5 text-[10px] text-[#89949b]">Submitted work waiting for your feedback</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <a href="assignments.php" class="text-[9px] font-semibold text-[#35536a] hover:underline">View all</a>
                                <span class="rounded-full bg-[#fff4d8] px-2.5 py-1 text-[8px] font-bold text-[#9a710b]">18 TO GRADE</span>
                            </div>
                        </header>
                        <div class="overflow-x-auto border-t border-[#e2e8ec]">
                            <table class="admin-student-table min-w-[560px]">
                                <thead>
                                    <tr><th>Assignment</th><th>Course</th><th>Submissions</th><th>Due</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($assignments as $assignment): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($assignment['title'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars($assignment['course'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) $assignment['submitted'], ENT_QUOTES, 'UTF-8') ?> to review</td>
                                            <td><span class="admin-status <?= $assignment['due'] === 'Due today' ? 'status-pending' : 'status-scheduled' ?>"><?= htmlspecialchars($assignment['due'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <aside class="space-y-5">
                    <section id="students" class="admin-panel overflow-hidden">
                        <header class="flex items-center justify-between gap-3 px-4 py-3.5">
                            <div>
                                <h3 class="text-[15px] font-semibold">Student Engagement</h3>
                                <p class="mt-0.5 text-[10px] text-[#89949b]">Attendance across your courses</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]"><?= count($courses) ?> COURSES</span>
                        </header>
                        <div class="border-t border-[#e2e8ec] p-4">
                            <div class="flex items-end justify-between">
                                <div><small class="block text-[8px] font-bold tracking-[.45px] text-[#89949b]">AVERAGE ATTENDANCE</small><strong class="mt-1 block text-[24px]"><?= $engagementRate ?>%</strong></div>
                                <span class="text-right text-[8px] text-[#89949b]">This semester<br><strong class="text-[#65737d]"><?= $engagementPresent ?> / <?= $engagementTotal ?> students</strong></span>
                            </div>
                            <div class="mt-4 h-2 overflow-hidden rounded-full bg-[#e7ecef]" role="progressbar" aria-label="Average student attendance" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $engagementRate ?>">
                                <div class="h-full rounded-full bg-[#397050]" style="width: <?= $engagementRate ?>%"></div>
                            </div>
                            <div class="mt-5 border-t border-[#e7ecef] pt-4">
                                <h4 class="mb-3 text-[8px] font-bold tracking-[.45px] text-[#89949b]">ATTENDANCE BY COURSE</h4>
                                <div class="space-y-4">
                                    <?php foreach ($courses as $course): ?>
                                        <?php $courseAttendance = $course['students'] > 0 ? (int) round($course['present'] / $course['students'] * 100) : 0; ?>
                                        <article>
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <p class="truncate text-[9px] font-semibold text-[#43545d]" title="<?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($course['code'], ENT_QUOTES, 'UTF-8') ?> <span class="font-normal text-[#89949b]">· <?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?></span></p>
                                                    <p class="mt-1 text-[8px] text-[#89949b]"><?= (int) $course['present'] ?> of <?= (int) $course['students'] ?> students present</p>
                                                </div>
                                                <strong class="shrink-0 text-[9px] text-[#43545d]"><?= $courseAttendance ?>%</strong>
                                            </div>
                                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[#e7ecef]" role="progressbar" aria-label="<?= htmlspecialchars($course['code'], ENT_QUOTES, 'UTF-8') ?> attendance" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $courseAttendance ?>">
                                                <div class="h-full rounded-full bg-[#547f68]" style="width: <?= $courseAttendance ?>%"></div>
                                            </div>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <a href="attendance.php" class="admin-outline-button mt-4 flex w-full items-center justify-center">Start or review attendance</a>
                        </div>
                    </section>

                    <div class="admin-attention-panel">
                        <span class="admin-attention-icon"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Portal Status: Operational</strong><p>All teaching tools are running normally.</p></div>
                    </div>
                </aside>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <span>Lecturer Workspace &middot; 2026</span>
            <a href="index.php" class="hover:text-[#234b67]">Sign out</a>
        </footer>
    </div>
</body>

</html>
