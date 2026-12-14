<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_lecturer_auth();

date_default_timezone_set('Asia/Colombo');

$lecturerName = (string) $_SESSION['lecturer_name'];
$lecturerId = (int) $_SESSION['lecturer_id'];
$todayDate = date('Y-m-d');
$weekStart = new DateTimeImmutable('monday this week');
$weekEnd = $weekStart->modify('+4 days');
$today = (int) date('N');
$classes = [];
$todayClasses = [];
$coursesThisWeek = [];
$roomsThisWeek = [];
$enrolledStudents = 0;
$pendingGradingTotal = 0;
$dataLoadError = false;

try {
    $classResult = Database::search(
        "SELECT cs.id, cs.session_date, cs.start_time, cs.end_time, cs.location,
                cs.session_title, c.courses_id, c.courses_name
         FROM class_session AS cs
         INNER JOIN course_offerings AS co
             ON co.course_offerings_id = cs.course_offerings_course_offerings_id
         INNER JOIN courses AS c ON c.courses_id = co.programme_has_courses_courses_id
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         WHERE c.users_id = ? AND cs.session_date >= ? AND cs.session_date <= ?
         ORDER BY cs.session_date, cs.start_time, cs.id",
        'iss',
        [$lecturerId, $weekStart->format('Y-m-d'), $weekEnd->format('Y-m-d')]
    );
    while ($session = $classResult->fetch_assoc()) {
        $sessionDate = (string) $session['session_date'];
        $startTime = (string) ($session['start_time'] ?? '');
        $endTime = (string) ($session['end_time'] ?? '');
        $sessionData = [
            'id' => (int) $session['id'],
            'day' => (int) (new DateTimeImmutable($sessionDate))->format('N'),
            'date' => $sessionDate,
            'time' => $startTime !== '' ? (new DateTimeImmutable($startTime))->format('g:i A') : 'Time not set',
            'end' => $endTime !== '' ? (new DateTimeImmutable($endTime))->format('g:i A') : 'End time not set',
            'code' => (string) $session['courses_id'],
            'course' => (string) ($session['session_title'] ?: $session['courses_name']),
            'room' => trim((string) ($session['location'] ?? '')),
        ];
        $classes[] = $sessionData;
        $coursesThisWeek[$sessionData['code']] = true;
        if ($sessionData['room'] !== '') {
            $roomsThisWeek[$sessionData['room']] = true;
        }
        if ($sessionDate === $todayDate) {
            $todayClasses[] = $sessionData;
        }
    }

    $enrollmentResult = Database::search(
        "SELECT c.courses_id,
                COUNT(DISTINCT CASE WHEN ast.id IS NOT NULL THEN sp.id END) AS enrolled_students
         FROM courses AS c
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         LEFT JOIN course_offerings AS co
             ON co.programme_has_courses_courses_id = c.courses_id
             AND co.start_date <= ? AND co.end_date >= ?
         LEFT JOIN student_profiles AS sp
             ON sp.programme_id = co.programme_has_courses_programme_id
         LEFT JOIN academic_status AS ast
             ON ast.id = sp.academic_status_id
             AND LOWER(ast.academic_status) IN ('active', 'enrolled')
         WHERE c.users_id = ?
         GROUP BY c.courses_id",
        'ssi',
        [$todayDate . ' 23:59:59', $todayDate . ' 00:00:00', $lecturerId]
    );
    while ($course = $enrollmentResult->fetch_assoc()) {
        $enrolledStudents += (int) $course['enrolled_students'];
    }

    $pendingResult = Database::search(
        "SELECT COUNT(DISTINCT submission.id) AS pending_submissions
         FROM assignments AS a
         INNER JOIN course_offerings AS co
             ON co.course_offerings_id = a.course_offerings_course_offerings_id
         INNER JOIN courses AS c ON c.courses_id = co.programme_has_courses_courses_id
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         INNER JOIN assignment_submissions AS submission ON submission.assignments_id = a.id
         LEFT JOIN grading_records AS grade
             ON grade.assignment_submissions_id = submission.id
             AND grade.marks_awarded IS NOT NULL
         WHERE c.users_id = ? AND grade.id IS NULL",
        'i',
        [$lecturerId]
    );
    $pendingGradingTotal = (int) ($pendingResult->fetch_assoc()['pending_submissions'] ?? 0);
} catch (Throwable $error) {
    error_log('Lecturer schedule page data query failed: ' . $error->getMessage());
    $classes = [];
    $todayClasses = [];
    $coursesThisWeek = [];
    $roomsThisWeek = [];
    $enrolledStudents = 0;
    $pendingGradingTotal = 0;
    $dataLoadError = true;
}
?>
<!DOCTYPE html>
<html lang="en" class="lecturer-portal-html">

<head>
    <meta charset="UTF-8">
    <script src="theme.js?v=<?= filemtime(__DIR__ . '/theme.js') ?>"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Schedule | Yorkshire Lecturer Portal</title>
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
            <button id="openLecturerSidebar" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] lg:hidden" type="button" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">Class Schedule</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <div class="relative">
                    <button id="lecturerNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="lecturerNotificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                        <?php if ($pendingGradingTotal > 0): ?><span class="absolute right-1.5 top-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span><?php endif; ?>
                    </button>
                    <div id="lecturerNotificationPanel" class="admin-popover absolute right-0 top-full mt-2 hidden w-80" role="region" aria-label="Notifications">
                        <div class="flex items-center justify-between border-b border-[#dde5e9] px-4 py-3">
                            <h2 class="text-[12px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]"><?= $pendingGradingTotal ?> to review</span>
                        </div>
                        <?php if ($dataLoadError): ?>
                            <p class="px-4 py-4 text-[10px] text-[#89949b]" role="status">Notifications could not be loaded.</p>
                        <?php elseif ($pendingGradingTotal > 0): ?>
                            <a href="assignments.php" class="admin-notification-item">
                                <span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]"><?= $pendingGradingTotal ?></span>
                                <span><strong>Submissions ready to grade</strong><small><?= $pendingGradingTotal ?> submission<?= $pendingGradingTotal === 1 ? '' : 's' ?> are waiting for review.</small></span>
                            </a>
                        <?php else: ?>
                            <p class="px-4 py-4 text-[10px] text-[#89949b]">No submissions are waiting for review.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="relative">
                    <button id="lecturerProfileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="lecturerProfileMenu">
                        <?php lecturer_header_avatar(); ?>
                        <span class="hidden leading-tight sm:block">
                            <strong class="block text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <small class="text-[8px] text-[#7c8790]">Faculty Portal</small>
                        </span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="lecturerProfileMenu" class="admin-popover absolute right-0 top-full mt-2 hidden w-56 py-1.5" role="menu">
                        <div class="border-b border-[#dde5e9] px-3 py-2">
                            <p class="text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="mt-0.5 truncate text-[9px] text-[#89939b]"><?= htmlspecialchars((string) $_SESSION['lecturer_email'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <a href="settings.php" class="admin-menu-item" role="menuitem">Settings</a>
                        <?php lecturer_logout_form('admin-menu-item admin-menu-signout', true); ?>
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

            <?php if ($dataLoadError): ?>
                <p class="mt-4 rounded-lg border border-[#f0c9c9] bg-[#fff7f7] px-4 py-3 text-[10px] text-[#8b3c3c]" role="alert">Schedule data could not be loaded. Please try again later.</p>
            <?php endif; ?>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Schedule summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">SESSIONS THIS WEEK</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= count($classes) ?></strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/schedule.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across <?= count($coursesThisWeek) ?> courses</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TODAY&rsquo;S CLASSES</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= count($todayClasses) ?></strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]"><?= $todayClasses ? 'Check today’s sessions below' : 'No classes scheduled today' ?></div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ENROLLED STUDENTS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $enrolledStudents ?></strong></div><span class="admin-summary-icon tone-green"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across current course offerings</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ROOMS THIS WEEK</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= count($roomsThisWeek) ?></strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/location-fill.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Distinct teaching locations scheduled</div></article>
            </section>

            <section class="admin-panel mt-5 overflow-hidden" aria-labelledby="weeklyScheduleTitle">
                <header class="flex flex-col gap-2 border-b border-[#e2e8ec] px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 id="weeklyScheduleTitle" class="text-[15px] font-semibold">Weekly timetable</h3>
                        <p id="scheduleResultCount" class="mt-0.5 text-[9px] text-[#89949b]"><?= count($classes) ?> scheduled session<?= count($classes) === 1 ? '' : 's' ?> this week</p>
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
                        <section class="min-h-56 rounded-xl border <?= $isToday ? 'border-[#9db6c7] bg-[#f7fafc]' : 'border-[#e1e7eb] bg-white/65' ?> p-3" data-schedule-day="<?= $dayNumber ?>"                         data-today="<?= $isToday ? 'true' : 'false' ?>" aria-label="<?= htmlspecialchars($date->format('l, F j'), ENT_QUOTES, 'UTF-8') ?>">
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
