<?php
$lecturerName = 'Dr. Alice Varrow';
$courses = [
    ['code' => 'MGT401', 'title' => 'Management Theory & Organizational Behavior', 'room' => 'Lecture Hall 2', 'time' => '9:00 AM - 10:30 AM', 'students' => 42],
    ['code' => 'ECON202', 'title' => 'Macroeconomic Analysis', 'room' => 'Room 204', 'time' => '11:00 AM - 12:30 PM', 'students' => 38],
    ['code' => 'LEAD305', 'title' => 'Leadership Development', 'room' => 'Room 302', 'time' => '9:00 AM - 10:30 AM', 'students' => 31],
    ['code' => 'FIN201', 'title' => 'Corporate Finance & Risk', 'room' => 'Room 118', 'time' => '10:00 AM - 11:30 AM', 'students' => 36],
];
$sessions = [
    ['course' => 'MGT401', 'title' => 'Management Theory & Organizational Behavior', 'date' => 'Nov 23, 2026', 'time' => '9:00 AM - 10:30 AM', 'present' => 38, 'total' => 42, 'status' => 'Completed'],
    ['course' => 'ECON202', 'title' => 'Macroeconomic Analysis', 'date' => 'Nov 20, 2026', 'time' => '11:00 AM - 12:30 PM', 'present' => 34, 'total' => 38, 'status' => 'Completed'],
    ['course' => 'LEAD305', 'title' => 'Leadership Development', 'date' => 'Nov 18, 2026', 'time' => '9:00 AM - 10:30 AM', 'present' => 29, 'total' => 31, 'status' => 'Completed'],
];
$sampleMarked = [
    ['initials' => 'AM', 'name' => 'Amaya Mitchell', 'id' => 'ST-2846', 'time' => '9:03 AM', 'method' => 'Code'],
    ['initials' => 'OP', 'name' => 'Olivia Parker', 'id' => 'ST-2842', 'time' => '9:04 AM', 'method' => 'Code'],
    ['initials' => 'SN', 'name' => 'Sophie Nguyen', 'id' => 'ST-2844', 'time' => '9:06 AM', 'method' => 'Code'],
    ['initials' => 'JL', 'name' => 'James Lewis', 'id' => 'ST-2843', 'time' => '9:08 AM', 'method' => 'Code'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance | Yorkshire Lecturer Portal</title>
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
            <a href="attendance.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/check-correct.svg" alt="" aria-hidden="true">Attendance</a>
            <a href="assignments.php" class="admin-nav-link"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true">Assignments <span class="ml-auto rounded-full bg-[#fff3cd] px-2 py-0.5 text-[8px] font-bold text-[#9a710b]">18</span></a>
            <a href="students.php" class="admin-nav-link"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">My Students</a>
            <a href="announcements.php" class="admin-nav-link"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true">Announcements</a>
            <a href="settings.php" class="admin-nav-link"><img src="../icons/dots-three-vertical-bold.svg" alt="" aria-hidden="true">Settings</a>
        </nav>
        <div class="mt-auto border-t border-[#dde5e9] px-2 pt-4 text-[8px] leading-[1.55] tracking-[.45px] text-[#8b959e]"><strong class="block font-semibold text-[#66737d]">YORKSHIRE INSTITUTE</strong>&copy; 2026 Lecturer Portal</div>
    </aside>

    <div class="admin-dashboard-shell min-h-screen lg:pl-[238px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/92 px-4 backdrop-blur-xl md:px-6">
            <button id="openLecturerSidebar" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] lg:hidden" type="button" aria-label="Open navigation"><img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true"></button>
            <h1 class="text-[14px] font-semibold text-[#273139]">Attendance</h1>
            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <button id="lecturerNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false"><img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true"></button>
                <div class="relative">
                    <button id="lecturerProfileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="lecturerProfileMenu">
                        <span class="grid size-8 place-items-center rounded-full bg-[#0a3d61] text-[10px] font-bold text-white">AV</span>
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
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">LIVE CLASS CHECK-IN</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Start Attendance</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Open student check-in for a scheduled class and monitor responses.</p>
                </div>
                <span id="attendanceSessionStatus" class="inline-flex h-9 items-center gap-2 rounded-full border border-[#d9e3e8] bg-white px-3 text-[9px] font-bold text-[#7b8790]"><i class="size-2 rounded-full bg-[#9aa6ac]"></i> Attendance not started</span>
            </section>

            <section class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1.45fr)_minmax(300px,.55fr)]">
                <div class="space-y-5">
                    <section id="attendanceSetup" class="admin-panel p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div><p class="text-[8px] font-bold tracking-[.5px] text-[#89949b]">SESSION SETUP</p><h3 class="mt-1 text-[14px] font-semibold">Choose a class</h3></div>
                            <span class="admin-summary-icon tone-blue"><img src="../icons/check-correct.svg" alt="" aria-hidden="true"></span>
                        </div>
                        <form id="startAttendanceForm" class="mt-5">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="block sm:col-span-2">
                                    <span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Course and session</span>
                                    <select id="attendanceCourse" name="course" required class="h-11 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
                                        <?php foreach ($courses as $course): ?>
                                            <option value="<?= htmlspecialchars($course['code'], ENT_QUOTES, 'UTF-8') ?>" data-title="<?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?>" data-room="<?= htmlspecialchars($course['room'], ENT_QUOTES, 'UTF-8') ?>" data-time="<?= htmlspecialchars($course['time'], ENT_QUOTES, 'UTF-8') ?>" data-students="<?= (int) $course['students'] ?>"><?= htmlspecialchars($course['code'] . ' — ' . $course['title'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Check-in duration</span><select id="attendanceDuration" name="duration" class="h-11 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2]"><option value="10">10 minutes</option><option value="15" selected>15 minutes</option><option value="20">20 minutes</option><option value="30">30 minutes</option></select></label>
                                <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Mark method</span><select id="attendanceMethod" name="method" class="h-11 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2]"><option value="code">Joining code</option><option value="self">Student self check-in</option><option value="both">Code and self check-in</option></select></label>
                            </div>
                            <div class="mt-4 grid gap-3 rounded-xl border border-[#e3eaee] bg-[#f8fafb] p-4 sm:grid-cols-3">
                                <div><small class="block text-[8px] font-bold tracking-[.35px] text-[#929da4]">ROOM</small><strong id="attendancePreviewRoom" class="mt-1 block text-[10px]"><?= htmlspecialchars($courses[0]['room'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                <div><small class="block text-[8px] font-bold tracking-[.35px] text-[#929da4]">TIME</small><strong id="attendancePreviewTime" class="mt-1 block text-[10px]"><?= htmlspecialchars($courses[0]['time'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                <div><small class="block text-[8px] font-bold tracking-[.35px] text-[#929da4]">ENROLLED</small><strong id="attendancePreviewStudents" class="mt-1 block text-[10px]"><?= (int) $courses[0]['students'] ?> students</strong></div>
                            </div>
                            <button id="startAttendanceButton" class="quick-action-button mt-5 h-11 w-full sm:w-auto" type="submit"><svg class="mr-2 size-4" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M5 3.5a.75.75 0 0 1 1.14-.64l7 4.5a.75.75 0 0 1 0 1.28l-7 4.5A.75.75 0 0 1 5 12.5v-9Z"/></svg>Start attendance</button>
                        </form>
                    </section>

                    <section id="attendanceLiveSession" class="admin-panel hidden overflow-hidden">
                        <header class="flex flex-col gap-3 border-b border-[#e2e8ec] px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div><p class="text-[8px] font-bold tracking-[.5px] text-[#89949b]">ACTIVE SESSION</p><h3 id="liveAttendanceTitle" class="mt-1 text-[14px] font-semibold"></h3><p id="liveAttendanceMeta" class="mt-1 text-[9px] text-[#89949b]"></p></div>
                            <div class="flex items-center gap-2"><span id="attendanceTimer" class="rounded-full bg-[#edf7f1] px-3 py-1.5 text-[9px] font-bold text-[#397050]">15:00 remaining</span><button id="endAttendanceButton" class="h-9 rounded-lg border border-[#ecc9cb] px-3 text-[9px] font-bold text-[#a24b50] hover:bg-[#fff4f4]" type="button">End session</button></div>
                        </header>
                        <div class="grid gap-3 border-b border-[#e2e8ec] p-4 sm:grid-cols-3">
                            <article class="rounded-lg bg-[#f7f9fa] p-3"><small class="block text-[8px] font-bold text-[#89949b]">JOINING CODE</small><div class="mt-1 flex items-center gap-2"><strong id="liveAttendanceCode" class="text-[20px] tracking-[5px] text-[#315d78]"></strong><button id="copyAttendanceCode" class="ml-auto rounded border border-[#d7e0e5] bg-white px-2 py-1 text-[8px] font-semibold text-[#52616a]" type="button">Copy</button></div></article>
                            <article class="rounded-lg bg-[#f7f9fa] p-3"><small class="block text-[8px] font-bold text-[#89949b]">MARKED PRESENT</small><strong id="liveMarkedCount" class="mt-1 block text-[20px] text-[#397050]">4</strong></article>
                            <article class="rounded-lg bg-[#f7f9fa] p-3"><small class="block text-[8px] font-bold text-[#89949b]">NOT MARKED</small><strong id="liveNotMarkedCount" class="mt-1 block text-[20px] text-[#9a710b]">38</strong></article>
                        </div>
                        <div class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <p id="attendancePreviewFeedback" class="text-[9px] text-[#89949b]" role="status">Preview check-ins update when students submit.</p>
                            <button id="refreshAttendancePreview" class="admin-outline-button px-3" type="button">Refresh preview</button>
                        </div>
                        <div class="overflow-x-auto border-t border-[#e2e8ec]">
                            <table class="admin-student-table min-w-[620px]">
                                <thead><tr><th>Student</th><th>Student ID</th><th>Marked at</th><th>Method</th><th>Status</th></tr></thead>
                                <tbody id="liveAttendanceRows">
                                    <?php foreach ($sampleMarked as $student): ?>
                                        <tr><td><div class="flex items-center gap-2.5"><span class="admin-avatar"><?= htmlspecialchars($student['initials'], ENT_QUOTES, 'UTF-8') ?></span><span><strong><?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?></strong></span></div></td><td><strong class="admin-id"><?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8') ?></strong></td><td><?= htmlspecialchars($student['time'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($student['method'], ENT_QUOTES, 'UTF-8') ?></td><td><span class="admin-status status-active">Present</span></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5"><h3 class="text-[14px] font-semibold">Recent sessions</h3><p class="mt-0.5 text-[9px] text-[#89949b]">Latest completed attendance</p></header>
                        <div class="border-t border-[#e2e8ec]">
                            <?php foreach ($sessions as $session): ?>
                                <article class="border-b border-[#edf1f3] px-4 py-3.5 last:border-b-0">
                                    <div class="flex items-start justify-between gap-3"><div><span class="rounded bg-[#edf3f7] px-1.5 py-0.5 text-[7px] font-bold text-[#456778]"><?= htmlspecialchars($session['course'], ENT_QUOTES, 'UTF-8') ?></span><h4 class="mt-2 text-[10px] font-semibold"><?= htmlspecialchars($session['title'], ENT_QUOTES, 'UTF-8') ?></h4><p class="mt-1 text-[8px] text-[#89949b]"><?= htmlspecialchars($session['date'] . ' · ' . $session['time'], ENT_QUOTES, 'UTF-8') ?></p></div><strong class="text-[12px] text-[#397050]"><?= (int) round($session['present'] / $session['total'] * 100) ?>%</strong></div>
                                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-[#e8edf0]"><div class="h-full rounded-full bg-[#397050]" style="width: <?= (int) round($session['present'] / $session['total'] * 100) ?>%"></div></div>
                                    <p class="mt-2 text-[8px] text-[#89949b]"><?= (int) $session['present'] ?> of <?= (int) $session['total'] ?> marked present</p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <section class="admin-panel p-4"><div class="flex items-start gap-3"><span class="admin-summary-icon tone-gold"><img src="../icons/question.png" alt="" aria-hidden="true"></span><div><h3 class="text-[11px] font-semibold">Attendance tips</h3><p class="mt-1 text-[9px] leading-[1.5] text-[#7b8790]">Start check-in once all students are in the classroom. End the session to lock preview submissions.</p></div></div></section>
                </aside>
            </section>
        </main>
        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between"><p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p><span>Lecturer Workspace &middot; 2026</span><a href="schedule.php" class="hover:text-[#234b67]">View schedule</a></footer>
    </div>
</body>
</html>
