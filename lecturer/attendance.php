<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/auth.php';
require_lecturer_auth();

$lecturerName = (string) $_SESSION['lecturer_name'];
try {
    $classes = Database::search(
        "SELECT cs.id, cs.session_title, cs.session_date, cs.start_time, cs.location, cs.session_status,
                c.courses_id, c.courses_name, ls.attendance_duration,
                EXISTS(SELECT 1 FROM attendance_registers r WHERE r.class_session_id = cs.id
                       AND r.closed_at IS NULL AND r.expires_at > NOW()) AS live
         FROM class_session cs
         JOIN course_offerings co ON co.course_offerings_id = cs.course_offerings_course_offerings_id
         JOIN courses c ON c.courses_id = co.programme_has_courses_courses_id
         JOIN status s ON s.id = c.status_id AND s.status = 'active'
         LEFT JOIN lecturer_settings ls ON ls.users_id = c.users_id
         WHERE c.users_id = ?
         ORDER BY live DESC, ABS(DATEDIFF(cs.session_date, CURRENT_DATE)), cs.start_time, cs.id",
        'i', [(int) $_SESSION['lecturer_id']]
    )->fetch_all(MYSQLI_ASSOC);
    $defaultDuration = (int) ($classes[0]['attendance_duration'] ?? 15);
} catch (Throwable $error) {
    error_log('Attendance classes: ' . $error->getMessage());
    http_response_code(503);
    exit('Classes could not be loaded. Please try again later.');
}
?>
<!DOCTYPE html>
<html lang="en" class="lecturer-portal-html">
<head>
    <meta charset="UTF-8">
    <script src="theme.js?v=<?= filemtime(__DIR__ . '/theme.js') ?>"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance | Yorkshire Lecturer Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="theme.css?v=<?= filemtime(__DIR__ . '/theme.css') ?>">
    <script src="lecturer.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/lecturer.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body class="admin-dashboard-page min-h-screen min-w-80 font-sans text-[#26323a] antialiased">
    <?php include __DIR__ . '/sidebar.php'; ?>


    <div class="admin-dashboard-shell min-h-screen lg:pl-[238px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/92 px-4 backdrop-blur-xl md:px-6">
            <button id="openLecturerSidebar" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] lg:hidden" type="button" aria-label="Open navigation"><img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true"></button>
            <h1 class="text-[14px] font-semibold text-[#273139]">Attendance</h1>
            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <button id="lecturerNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false"><img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true"></button>
                <div class="relative">
                    <button id="lecturerProfileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="lecturerProfileMenu">
                        <?php lecturer_header_avatar(); ?>
                        <span class="hidden leading-tight sm:block"><strong class="block text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></strong><small class="text-[8px] text-[#7c8790]">Faculty Portal</small></span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="lecturerProfileMenu" class="admin-popover absolute right-0 top-full mt-2 hidden w-56 py-1.5" role="menu">
                        <a href="settings.php" class="admin-menu-item" role="menuitem">Settings</a>
                        <?php lecturer_logout_form('admin-menu-item admin-menu-signout', true); ?>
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
                <span id="attendanceSessionStatus" class="inline-flex h-9 items-center gap-2 rounded-full border border-[#d9e3e8] bg-white px-3 text-[9px] font-bold text-[#7b8790]"><i class="size-2 rounded-full bg-[#9aa6ac]"></i> <?= $classes ? 'Checking status…' : 'No classes' ?></span>
            </section>

            <?php if (!$classes): ?>
                <p class="admin-panel mt-5 p-5">No scheduled classes found for your active courses.</p>
            <?php else: ?>
                <form id="startAttendanceForm" method="post" class="admin-panel mt-5 space-y-4 p-5 text-xs">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['lecturer_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <label class="block font-semibold">Course and class
                        <select id="attendanceCourse" name="class_id" class="mt-2 block w-full rounded-lg border bg-white p-3" required>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= (int) $class['id'] ?>" data-scheduled="<?= strtolower((string) $class['session_status']) === 'scheduled' ? 1 : 0 ?>"><?= htmlspecialchars(implode(' · ', array_filter([
                                    $class['courses_id'], $class['courses_name'], $class['session_title'],
                                    $class['session_date'], $class['start_time'], $class['location'], $class['session_status']
                                ])), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <div class="flex flex-wrap items-center gap-3">
                        <label>Register <select id="attendanceHistory" class="rounded-lg border bg-white p-2"></select></label>
                        <button id="refreshAttendance" type="button" class="admin-outline-button px-4">Refresh</button>
                    </div>
                    <fieldset id="attendanceSetup" disabled>
                        <div class="flex flex-wrap items-center gap-4">
                            <label>Duration <select name="duration" class="rounded-lg border bg-white p-2">
                                <?php foreach ([10, 15, 20, 30] as $minutes): ?>
                                    <option value="<?= $minutes ?>" <?= $minutes === $defaultDuration ? 'selected' : '' ?>><?= $minutes ?> minutes</option>
                                <?php endforeach; ?>
                            </select></label>
                            <label>Method <select name="method" class="rounded-lg border bg-white p-2">
                                <option value="code">Joining code required</option>
                                <option value="self">Student self check-in</option>
                                <option value="both">Self check-in or code</option>
                            </select></label>
                            <button type="submit" class="quick-action-button">Start attendance</button>
                        </div>
                    </fieldset>
                    <p role="status" id="attendanceFeedback" class="font-semibold"></p>
                </form>
                <section id="attendanceLiveSession" hidden class="admin-panel mt-5 space-y-4 p-5 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="font-semibold">Student check-in · <span id="attendanceTimer"></span></h3>
                        <button id="endAttendanceButton" class="admin-outline-button px-4 text-red-800" type="button">End session</button>
                    </div>
                    <p id="liveAttendanceCode"></p>
                    <label class="block">Class link
                        <input id="attendanceLink" class="mt-2 block w-full rounded-lg border bg-slate-50 p-3" readonly>
                    </label>
                    <div class="flex flex-wrap items-center gap-4">
                        <button id="copyAttendanceLink" type="button" class="quick-action-button">Copy link</button>
                        <a id="openAttendanceLink" class="underline" target="_blank" rel="noopener noreferrer">Open student link ↗</a>
                    </div>
                </section>
                <section class="admin-panel mt-5 overflow-x-auto p-5 text-xs">
                    <h3 id="attendanceTotals" class="mb-4 font-semibold"></h3>
                    <table class="w-full text-left">
                        <thead><tr><th>Student</th><th>Student ID</th><th>Recorded at</th><th>Status</th></tr></thead>
                        <tbody id="attendanceMarks"></tbody>
                    </table>
                </section>
            <?php endif; ?>
        </main>
        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between"><p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p><span>Lecturer Workspace &middot; 2026</span><a href="schedule.php" class="hover:text-[#234b67]">View schedule</a></footer>
    </div>
</body>
</html>
