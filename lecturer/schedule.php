<?php
date_default_timezone_set('Asia/Colombo');

$lecturerName = 'Dr. Alice Varrow';
$classes = [
    ['day' => 1, 'time' => '09:00 AM', 'end' => '10:30 AM', 'code' => 'LEAD305', 'course' => 'Leadership Development', 'room' => 'Room 302', 'color' => 'green'],
    ['day' => 2, 'time' => '10:00 AM', 'end' => '11:30 AM', 'code' => 'FIN201', 'course' => 'Corporate Finance & Risk', 'room' => 'Room 118', 'color' => 'blue'],
    ['day' => 5, 'time' => '09:00 AM', 'end' => '10:30 AM', 'code' => 'MGT401', 'course' => 'Management Theory & Organizational Behavior', 'room' => 'Lecture Hall 2', 'color' => 'navy'],
    ['day' => 5, 'time' => '11:00 AM', 'end' => '12:30 PM', 'code' => 'ECON202', 'course' => 'Macroeconomic Analysis', 'room' => 'Room 204', 'color' => 'gold'],
];
$weekStart = new DateTimeImmutable('monday this week');
$weekEnd = $weekStart->modify('+4 days');
$today = (int) date('N');
$todayClasses = array_filter($classes, static function (array $class) use ($today): bool {
    return $class['day'] === $today;
});
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Schedule | Yorkshire Lecturer Portal</title>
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
            <a href="schedule.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/schedule.svg" alt="" aria-hidden="true">Class Schedule</a>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">Class Schedule</h1>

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
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]"><?= htmlspecialchars(strtoupper($weekStart->format('M j') . ' – ' . $weekEnd->format('M j, Y')), ENT_QUOTES, 'UTF-8') ?></p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Your Class Schedule</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">A weekly view of your teaching sessions and locations.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="attendance.php" class="admin-outline-button inline-flex h-9 items-center gap-2 px-3"><img src="../icons/check-correct.svg" class="size-3.5" alt="" aria-hidden="true">Start attendance</a>
                    <label class="flex items-center gap-2 text-[9px] font-semibold text-[#6e7c85]">
                        <span>Show</span>
                        <select id="scheduleDayFilter" class="admin-select">
                            <option value="">All weekdays</option>
                            <option value="today">Today only</option>
                            <option value="1">Monday</option>
                            <option value="2">Tuesday</option>
                            <option value="3">Wednesday</option>
                            <option value="4">Thursday</option>
                            <option value="5">Friday</option>
                        </select>
                    </label>
                </div>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Schedule summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">SESSIONS THIS WEEK</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= count($classes) ?></strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/schedule.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across 4 courses</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TODAY&rsquo;S CLASSES</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= count($todayClasses) ?></strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]"><?= $todayClasses ? 'Check today’s sessions below' : 'No classes scheduled today' ?></div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ENROLLED STUDENTS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">147</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across your active courses</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ROOMS THIS WEEK</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">4</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/location-fill.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Teaching locations assigned</div></article>
            </section>

            <section class="admin-panel mt-5 overflow-hidden" aria-labelledby="weeklyScheduleTitle">
                <header class="flex flex-col gap-2 border-b border-[#e2e8ec] px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 id="weeklyScheduleTitle" class="text-[15px] font-semibold">Weekly timetable</h3>
                        <p id="scheduleResultCount" class="mt-0.5 text-[9px] text-[#89949b]"><?= count($classes) ?> scheduled sessions this week</p>
                    </div>
                    <span class="flex items-center gap-1.5 text-[8px] text-[#859199]"><i class="size-2 rounded-full bg-[#315d78]"></i> Scheduled class</span>
                </header>

                <div id="scheduleDays" class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-5">
                    <?php for ($dayNumber = 1; $dayNumber <= 5; $dayNumber++): ?>
                        <?php
                        $date = $weekStart->modify('+' . ($dayNumber - 1) . ' days');
                        $dayClasses = array_filter($classes, static function (array $class) use ($dayNumber): bool {
                            return $class['day'] === $dayNumber;
                        });
                        $isToday = $dayNumber === $today;
                        ?>
                        <section class="min-h-56 rounded-xl border <?= $isToday ? 'border-[#9db6c7] bg-[#f7fafc]' : 'border-[#e1e7eb] bg-white/65' ?> p-3" data-schedule-day="<?= $dayNumber ?>" data-today="<?= $isToday ? 'true' : 'false' ?>" aria-label="<?= htmlspecialchars($date->format('l, F j'), ENT_QUOTES, 'UTF-8') ?>">
                            <header class="mb-3 flex items-center justify-between border-b border-[#e8edf0] pb-2.5">
                                <span>
                                    <strong class="block text-[10px] font-semibold text-[#394b55]"><?= htmlspecialchars($date->format('l'), ENT_QUOTES, 'UTF-8') ?></strong>
                                    <small class="mt-0.5 block text-[8px] text-[#87949c]"><?= htmlspecialchars($date->format('M j'), ENT_QUOTES, 'UTF-8') ?></small>
                                </span>
                                <?php if ($isToday): ?><span class="rounded-full bg-[#e5edf3] px-2 py-1 text-[7px] font-bold tracking-[.35px] text-[#315d78]">TODAY</span><?php endif; ?>
                            </header>

                            <?php if ($dayClasses): ?>
                                <div class="space-y-2">
                                    <?php foreach ($dayClasses as $class): ?>
                                        <article class="schedule-session rounded-lg border border-[#e1e8ed] border-l-[3px] border-l-[#315d78] bg-white p-2.5 shadow-[0_1px_2px_rgba(17,40,59,.04)]">
                                            <p class="text-[8px] font-bold text-[#456778]"><?= htmlspecialchars($class['time'], ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars($class['end'], ENT_QUOTES, 'UTF-8') ?></p>
                                            <h4 class="mt-1.5 text-[10px] font-semibold leading-[1.4] text-[#374953]"><?= htmlspecialchars($class['course'], ENT_QUOTES, 'UTF-8') ?></h4>
                                            <span class="mt-1 inline-block rounded bg-[#edf3f7] px-1.5 py-0.5 text-[7px] font-bold text-[#456778]"><?= htmlspecialchars($class['code'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <p class="mt-2 flex items-center gap-1.5 text-[8px] text-[#87939a]"><img src="../icons/location-fill.svg" class="size-3" alt="" aria-hidden="true"><?= htmlspecialchars($class['room'], ENT_QUOTES, 'UTF-8') ?></p>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="pt-6 text-center text-[8px] leading-[1.5] text-[#9aa4aa]">No sessions scheduled</p>
                            <?php endif; ?>
                        </section>
                    <?php endfor; ?>
                </div>
                <p id="scheduleEmptyState" class="hidden border-t border-[#e2e8ec] px-4 py-6 text-center text-[10px] text-[#7b8790]">No scheduled sessions for this day.</p>
            </section>

            <section class="mt-5 grid gap-4 md:grid-cols-2">
                <article class="admin-panel flex items-start gap-3 p-4">
                    <span class="admin-summary-icon tone-blue"><img src="../icons/question.png" alt="" aria-hidden="true"></span>
                    <div><h3 class="text-[11px] font-semibold text-[#394b55]">Need to change a class?</h3><p class="mt-1 text-[9px] leading-[1.5] text-[#7b8790]">Contact the academic office to request a timetable update or room change.</p></div>
                </article>
                <article class="admin-panel flex items-start gap-3 p-4">
                    <span class="admin-summary-icon tone-green"><img src="../icons/verified.png" alt="" aria-hidden="true"></span>
                    <div><h3 class="text-[11px] font-semibold text-[#394b55]">Schedule synced</h3><p class="mt-1 text-[9px] leading-[1.5] text-[#7b8790]">This timetable reflects the current academic week, <?= htmlspecialchars($weekStart->format('M j'), ENT_QUOTES, 'UTF-8') ?>–<?= htmlspecialchars($weekEnd->format('M j'), ENT_QUOTES, 'UTF-8') ?>.</p></div>
                </article>
            </section>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <span>Lecturer Workspace &middot; 2026</span>
            <a href="dashboard.php" class="hover:text-[#234b67]">Back to dashboard</a>
        </footer>
    </div>
</body>

</html>
