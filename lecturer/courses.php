<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_lecturer_auth();

date_default_timezone_set('Asia/Colombo');

$lecturerName = (string) $_SESSION['lecturer_name'];
$lecturerId = (int) $_SESSION['lecturer_id'];
$today = date('Y-m-d');
$courses = [];
$pendingAssignments = [];
$totalStudents = 0;
$attendanceTotal = 0;
$attendancePresent = 0;
$pendingGradingTotal = 0;
$dataLoadError = false;

try {
    $courseResult = Database::search(
        "SELECT c.courses_id, c.courses_name, c.credit, d.department,
                COUNT(DISTINCT CASE WHEN ast.id IS NOT NULL THEN sp.id END) AS enrolled_students
         FROM courses AS c
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         LEFT JOIN department AS d ON d.id = c.department_id
         LEFT JOIN course_offerings AS co
             ON co.programme_has_courses_courses_id = c.courses_id
             AND co.start_date <= ? AND co.end_date >= ?
         LEFT JOIN student_profiles AS sp
             ON sp.programme_id = co.programme_has_courses_programme_id
         LEFT JOIN academic_status AS ast
             ON ast.id = sp.academic_status_id
             AND LOWER(ast.academic_status) IN ('active', 'enrolled')
         WHERE c.users_id = ?
         GROUP BY c.courses_id, c.courses_name, c.credit, d.department
         ORDER BY c.courses_name",
        'ssi',
        [$today . ' 23:59:59', $today . ' 00:00:00', $lecturerId]
    );
    while ($course = $courseResult->fetch_assoc()) {
        $courseCode = (string) $course['courses_id'];
        $courses[$courseCode] = [
            'code' => $courseCode,
            'title' => (string) $course['courses_name'],
            'department' => (string) ($course['department'] ?? ''),
            'students' => (int) $course['enrolled_students'],
            'credits' => (string) ($course['credit'] ?? '—'),
            'attendance' => null,
            'next' => 'No upcoming class',
            'room' => 'Location not set',
            'color' => 'navy',
        ];
    }

    $classResult = Database::search(
        "SELECT cs.session_date, cs.start_time, cs.location, c.courses_id
         FROM class_session AS cs
         INNER JOIN course_offerings AS co
             ON co.course_offerings_id = cs.course_offerings_course_offerings_id
         INNER JOIN courses AS c ON c.courses_id = co.programme_has_courses_courses_id
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         WHERE c.users_id = ? AND cs.session_date >= ?
         ORDER BY cs.session_date, cs.start_time, cs.id",
        'is',
        [$lecturerId, $today]
    );
    while ($class = $classResult->fetch_assoc()) {
        $courseCode = (string) $class['courses_id'];
        if (!isset($courses[$courseCode]) || $courses[$courseCode]['next'] !== 'No upcoming class') {
            continue;
        }

        $sessionDate = (string) $class['session_date'];
        $startTime = (string) ($class['start_time'] ?? '');
        $timeLabel = $startTime !== '' ? (new DateTimeImmutable($sessionDate . ' ' . $startTime))->format('g:i A') : 'Time not set';
        $courses[$courseCode]['next'] = $sessionDate === $today
            ? 'Today, ' . $timeLabel
            : (new DateTimeImmutable($sessionDate))->format('l, ') . $timeLabel;
        $courses[$courseCode]['room'] = (string) ($class['location'] ?? 'Location not set');
    }

    $attendanceResult = Database::search(
        "SELECT c.courses_id, COUNT(am.id) AS total_marks,
                SUM(CASE
                    WHEN LOWER(am.attendance_status) IN ('present', 'late', 'attended') THEN 1
                    ELSE 0
                END) AS attended_marks
         FROM courses AS c
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         INNER JOIN course_offerings AS co
             ON co.programme_has_courses_courses_id = c.courses_id
         INNER JOIN class_session AS cs
             ON cs.course_offerings_course_offerings_id = co.course_offerings_id
         INNER JOIN attendance_registers AS ar ON ar.class_session_id = cs.id
         INNER JOIN attendance_marks AS am
             ON am.attendance_registers_id = ar.id
             AND am.attendance_status IS NOT NULL
         WHERE c.users_id = ?
         GROUP BY c.courses_id",
        'i',
        [$lecturerId]
    );
    while ($attendance = $attendanceResult->fetch_assoc()) {
        $totalMarks = (int) $attendance['total_marks'];
        $presentMarks = (int) $attendance['attended_marks'];
        $attendanceTotal += $totalMarks;
        $attendancePresent += $presentMarks;
        $courseCode = (string) $attendance['courses_id'];
        if (isset($courses[$courseCode]) && $totalMarks > 0) {
            $courses[$courseCode]['attendance'] = (int) round($presentMarks / $totalMarks * 100);
        }
    }

    $pendingResult = Database::search(
        "SELECT a.id, a.title, c.courses_id, c.courses_name,
                COUNT(DISTINCT CASE
                    WHEN submission.id IS NOT NULL AND grade.id IS NULL THEN submission.id
                END) AS pending_submissions
         FROM assignments AS a
         INNER JOIN course_offerings AS co
             ON co.course_offerings_id = a.course_offerings_course_offerings_id
         INNER JOIN courses AS c ON c.courses_id = co.programme_has_courses_courses_id
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         LEFT JOIN assignment_submissions AS submission ON submission.assignments_id = a.id
         LEFT JOIN grading_records AS grade
             ON grade.assignment_submissions_id = submission.id
             AND grade.marks_awarded IS NOT NULL
         WHERE c.users_id = ?
         GROUP BY a.id, a.title, c.courses_id, c.courses_name
         HAVING pending_submissions > 0
         ORDER BY a.id",
        'i',
        [$lecturerId]
    );
    while ($assignment = $pendingResult->fetch_assoc()) {
        $pending = (int) $assignment['pending_submissions'];
        $pendingGradingTotal += $pending;
        $pendingAssignments[] = [
            'title' => (string) $assignment['title'],
            'course' => (string) $assignment['courses_id'],
            'courseTitle' => (string) $assignment['courses_name'],
            'pending' => $pending,
        ];
    }

    $courses = array_values($courses);
    $colors = ['navy', 'gold', 'green', 'blue'];
    foreach ($courses as $index => &$course) {
        $course['color'] = $colors[$index % count($colors)];
    }
    unset($course);
    $totalStudents = array_sum(array_column($courses, 'students'));
} catch (Throwable $error) {
    error_log('Lecturer courses page data query failed: ' . $error->getMessage());
    $courses = [];
    $pendingAssignments = [];
    $totalStudents = 0;
    $attendanceTotal = 0;
    $attendancePresent = 0;
    $pendingGradingTotal = 0;
    $dataLoadError = true;
}

$averageAttendance = $attendanceTotal > 0
    ? (int) round($attendancePresent / $attendanceTotal * 100)
    : null;
$departments = array_values(array_filter(array_unique(array_column($courses, 'department'))));
?>
<!DOCTYPE html>
<html lang="en" class="lecturer-portal-html">

<head>
    <meta charset="UTF-8">
    <script src="theme.js?v=<?= filemtime(__DIR__ . '/theme.js') ?>"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses | Yorkshire Lecturer Portal</title>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">My Courses</h1>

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
                        <?php elseif ($pendingAssignments): ?>
                            <?php foreach (array_slice($pendingAssignments, 0, 5) as $assignment): ?>
                                <a href="assignments.php" class="admin-notification-item">
                                    <span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]"><?= $assignment['pending'] ?></span>
                                    <span><strong><?= $assignment['pending'] ?> submission<?= $assignment['pending'] === 1 ? '' : 's' ?> to review</strong><small><?= htmlspecialchars($assignment['title'] . ' · ' . $assignment['course'], ENT_QUOTES, 'UTF-8') ?></small></span>
                                </a>
                            <?php endforeach; ?>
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
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">TEACHING WORKSPACE</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">My Courses</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Your assigned courses, class details, and student groups.</p>
                </div>
                <span class="rounded-lg border border-[#d9e1e6] bg-white/75 px-3 py-2 text-[9px] font-semibold text-[#526675]">Current course offerings</span>
            </section>

            <?php if ($dataLoadError): ?>
                <p class="mt-4 rounded-lg border border-[#f0c9c9] bg-[#fff7f7] px-4 py-3 text-[10px] text-[#8b3c3c]" role="alert">Course data could not be loaded. Please try again later.</p>
            <?php endif; ?>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Course summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ASSIGNED COURSES</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= count($courses) ?></strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/book-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Active courses assigned to you</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ENROLLED STUDENTS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $totalStudents ?></strong></div><span class="admin-summary-icon tone-green"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across current course offerings</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">AVERAGE ATTENDANCE</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $averageAttendance === null ? '—' : $averageAttendance . '%' ?></strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/check-correct.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]"><?= $attendanceTotal > 0 ? $attendanceTotal . ' recorded attendance marks' : 'No attendance marks recorded' ?></div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">PENDING GRADING</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $pendingGradingTotal ?></strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Submitted work awaiting a grade</div></article>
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
                                <?php foreach ($departments as $department): ?>
                                    <option value="<?= htmlspecialchars($department, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($department, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-between border-t border-[#e2e8ec] px-4 py-2.5">
                    <p id="courseResultCount" class="text-[9px] text-[#89949b]">Showing <?= count($courses) ?> course<?= count($courses) === 1 ? '' : 's' ?></p>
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
                                <div><small class="block text-[8px] font-bold tracking-[.35px] text-[#929da4]">CREDITS</small><strong class="mt-1 block text-[12px] text-[#394c57]"><?= htmlspecialchars($course['credits'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                <div><small class="block text-[8px] font-bold tracking-[.35px] text-[#929da4]">ATTENDANCE</small><strong class="mt-1 block text-[12px] text-[#394c57]"><?= $course['attendance'] === null ? '—' : $course['attendance'] . '%' ?></strong></div>
                                <div><small class="block text-[8px] font-bold tracking-[.35px] text-[#929da4]">NEXT CLASS</small><strong class="mt-1 block truncate text-[10px] text-[#394c57]"><?= htmlspecialchars($course['next'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                            </div>

                            <div class="mt-3 flex items-center justify-between gap-3">
                                <span class="flex min-w-0 items-center gap-1.5 truncate text-[9px] text-[#7b8790]"><img src="../icons/location-fill.svg" class="size-3 shrink-0" alt="" aria-hidden="true"><?= htmlspecialchars($course['room'], ENT_QUOTES, 'UTF-8') ?></span>
                                <button class="view-course-button shrink-0 text-[9px] font-semibold text-[#244f6b] hover:underline" type="button"
                                    data-code="<?= htmlspecialchars($course['code'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-title="<?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-department="<?= htmlspecialchars($course['department'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-students="<?= (int) $course['students'] ?>"
                                    data-credits="<?= htmlspecialchars($course['credits'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-attendance="<?= $course['attendance'] === null ? '' : (int) $course['attendance'] ?>"
                                    data-next="<?= htmlspecialchars($course['next'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-room="<?= htmlspecialchars($course['room'], ENT_QUOTES, 'UTF-8') ?>">View course <span aria-hidden="true">&rarr;</span>
                                </button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <p id="courseEmptyState" class="<?= $courses ? 'hidden' : 'border-t border-[#e2e8ec] p-8 text-center text-[10px] text-[#7b8790]' ?>"><?= $dataLoadError ? 'Course data is temporarily unavailable.' : 'No active courses are assigned to your account.' ?></p>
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
            <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold tracking-[.4px] text-[#89949b]">COURSE CREDITS</small><strong id="courseDialogCredits" class="mt-1 block text-[18px]"></strong></div>
            <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold tracking-[.4px] text-[#89949b]">AVERAGE ATTENDANCE</small><strong id="courseDialogAttendance" class="mt-1 block text-[18px]"></strong></div>
            <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold tracking-[.4px] text-[#89949b]">NEXT CLASS</small><strong id="courseDialogNext" class="mt-1 block text-[11px]"></strong></div>
            <p class="col-span-2 flex items-center gap-2 border-t border-[#e2e8ec] pt-4 text-[10px] text-[#6f7e87]"><img src="../icons/location-fill.svg" class="size-4" alt="" aria-hidden="true"><span id="courseDialogRoom"></span></p>
        </div>
    </dialog>
</body>

</html>
