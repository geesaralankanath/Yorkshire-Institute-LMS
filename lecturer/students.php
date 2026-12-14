<?php
require_once __DIR__ . '/auth.php';
require_lecturer_auth();

date_default_timezone_set('Asia/Colombo');
$lecturerName = (string) $_SESSION['lecturer_name'];
$lecturerNameParts = preg_split('/\s+/', trim($lecturerName), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$lecturerInitials = strtoupper(substr($lecturerNameParts[0] ?? '', 0, 1) . substr($lecturerNameParts[1] ?? '', 0, 1));
$lecturerId = (int) $_SESSION['lecturer_id'];
$today = date('Y-m-d');
$students = [];
$courseGroups = [];
$totalStudents = 0;
$studentProfileIds = [];
$totalAttendanceMarks = 0;
$totalPresentMarks = 0;
$averageAttendance = null;
$atRiskStudents = 0;
$atRiskProfileIds = [];
$pendingReviews = 0;
$dataLoadError = false;

try {
    $courseResult = Database::search(
        "SELECT c.courses_id, c.courses_name,
                COUNT(DISTINCT CASE WHEN ast.id IS NOT NULL THEN sp.id END) AS enrolled_students
         FROM courses AS c
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         INNER JOIN course_offerings AS co
             ON co.programme_has_courses_courses_id = c.courses_id
             AND co.start_date <= ? AND co.end_date >= ?
         LEFT JOIN student_profiles AS sp
             ON sp.programme_id = co.programme_has_courses_programme_id
         LEFT JOIN academic_status AS ast
             ON ast.id = sp.academic_status_id
             AND LOWER(ast.academic_status) IN ('active', 'enrolled')
         WHERE c.users_id = ?
         GROUP BY c.courses_id, c.courses_name
         ORDER BY c.courses_name",
        'ssi',
        [$today . ' 23:59:59', $today . ' 00:00:00', $lecturerId]
    );

    $courseColors = ['bg-[#315d78]', 'bg-[#d5a640]', 'bg-[#54836a]', 'bg-[#5793b7]'];
    while ($course = $courseResult->fetch_assoc()) {
        $courseCode = (string) $course['courses_id'];
        $courseGroups[$courseCode] = [
            'code' => $courseCode,
            'title' => (string) $course['courses_name'],
            'students' => (int) $course['enrolled_students'],
            'color' => $courseColors[count($courseGroups) % count($courseColors)],
        ];
    }

    $studentResult = Database::search(
        "SELECT DISTINCT sp.id AS profile_id, sp.student_number, sp.programme_id,
                u.first_name, u.last_name, u.email, c.courses_id, c.courses_name,
                (
                    SELECT COUNT(am.id)
                    FROM attendance_marks AS am
                    INNER JOIN attendance_registers AS ar ON ar.id = am.attendance_registers_id
                    INNER JOIN class_session AS cs ON cs.id = ar.class_session_id
                    INNER JOIN course_offerings AS attendance_offering
                        ON attendance_offering.course_offerings_id = cs.course_offerings_course_offerings_id
                    WHERE am.student_profiles_id = sp.id
                      AND am.attendance_status IS NOT NULL
                      AND attendance_offering.programme_has_courses_programme_id = sp.programme_id
                      AND attendance_offering.programme_has_courses_courses_id = c.courses_id
                ) AS attendance_total,
                (
                    SELECT SUM(CASE
                        WHEN LOWER(am.attendance_status) IN ('present', 'late', 'attended') THEN 1
                        ELSE 0
                    END)
                    FROM attendance_marks AS am
                    INNER JOIN attendance_registers AS ar ON ar.id = am.attendance_registers_id
                    INNER JOIN class_session AS cs ON cs.id = ar.class_session_id
                    INNER JOIN course_offerings AS attendance_offering
                        ON attendance_offering.course_offerings_id = cs.course_offerings_course_offerings_id
                    WHERE am.student_profiles_id = sp.id
                      AND am.attendance_status IS NOT NULL
                      AND attendance_offering.programme_has_courses_programme_id = sp.programme_id
                      AND attendance_offering.programme_has_courses_courses_id = c.courses_id
                ) AS attendance_present,
                (
                    SELECT MAX(am.marked_at)
                    FROM attendance_marks AS am
                    INNER JOIN attendance_registers AS ar ON ar.id = am.attendance_registers_id
                    INNER JOIN class_session AS cs ON cs.id = ar.class_session_id
                    INNER JOIN course_offerings AS attendance_offering
                        ON attendance_offering.course_offerings_id = cs.course_offerings_course_offerings_id
                    WHERE am.student_profiles_id = sp.id
                      AND attendance_offering.programme_has_courses_programme_id = sp.programme_id
                      AND attendance_offering.programme_has_courses_courses_id = c.courses_id
                ) AS latest_attendance,
                (
                    SELECT MAX(submission.submitted_at)
                    FROM assignment_submissions AS submission
                    INNER JOIN assignments AS assignment ON assignment.id = submission.assignments_id
                    INNER JOIN course_offerings AS submission_offering
                        ON submission_offering.course_offerings_id = assignment.course_offerings_course_offerings_id
                    WHERE submission.student_profiles_id = sp.id
                      AND submission_offering.programme_has_courses_programme_id = sp.programme_id
                      AND submission_offering.programme_has_courses_courses_id = c.courses_id
                ) AS latest_submission
         FROM courses AS c
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         INNER JOIN course_offerings AS co
             ON co.programme_has_courses_courses_id = c.courses_id
             AND co.start_date <= ? AND co.end_date >= ?
         INNER JOIN student_profiles AS sp
             ON sp.programme_id = co.programme_has_courses_programme_id
         INNER JOIN academic_status AS academic
             ON academic.id = sp.academic_status_id
             AND LOWER(academic.academic_status) IN ('active', 'enrolled')
         INNER JOIN users AS u ON u.id = sp.users_id
         WHERE c.users_id = ?
         ORDER BY c.courses_name, u.last_name, u.first_name, sp.id",
        'ssi',
        [$today . ' 23:59:59', $today . ' 00:00:00', $lecturerId]
    );

    while ($student = $studentResult->fetch_assoc()) {
        $profileId = (int) $student['profile_id'];
        $studentProfileIds[$profileId] = true;
        $courseCode = (string) $student['courses_id'];
        $attendanceTotal = (int) ($student['attendance_total'] ?? 0);
        $attendancePresent = (int) ($student['attendance_present'] ?? 0);
        $attendance = $attendanceTotal > 0
            ? (int) round($attendancePresent / $attendanceTotal * 100)
            : null;
        $name = trim((string) $student['first_name'] . ' ' . (string) $student['last_name']);
        $activityCandidates = array_filter([
            (string) ($student['latest_attendance'] ?? ''),
            (string) ($student['latest_submission'] ?? ''),
        ]);
        $activity = $activityCandidates ? max($activityCandidates) : '';
        $activityLabel = 'No activity recorded';
        if ($activity !== '') {
            $activityDate = new DateTimeImmutable($activity);
            $activityDay = $activityDate->format('Y-m-d');
            $activityLabel = $activityDay === $today
                ? 'Today' . ($activityDate->format('H:i:s') !== '00:00:00' ? ', ' . $activityDate->format('g:i A') : '')
                : ($activityDay === date('Y-m-d', strtotime('-1 day'))
                    ? 'Yesterday' . ($activityDate->format('H:i:s') !== '00:00:00' ? ', ' . $activityDate->format('g:i A') : '')
                    : $activityDate->format('M j' . ($activityDate->format('H:i:s') !== '00:00:00' ? ', g:i A' : '')));
        }

        $status = $attendance !== null && $attendance < 85 ? 'At risk' : 'Active';
        if ($status === 'At risk') {
            $atRiskProfileIds[$profileId] = true;
        }
        $students[] = [
            'initials' => strtoupper(substr((string) $student['first_name'], 0, 1) . substr((string) $student['last_name'], 0, 1)),
            'name' => $name !== '' ? $name : 'Student',
            'id' => (string) ($student['student_number'] ?? ''),
            'email' => (string) $student['email'],
            'course' => $courseCode,
            'attendance' => $attendance,
            'gpa' => '—',
            'activity' => $activityLabel,
            'status' => $status,
        ];
        $totalAttendanceMarks += $attendanceTotal;
        $totalPresentMarks += $attendancePresent;
    }
    $atRiskStudents = count($atRiskProfileIds);
    $totalStudents = count($studentProfileIds);

    if ($totalAttendanceMarks > 0) {
        $averageAttendance = (int) round($totalPresentMarks / $totalAttendanceMarks * 100);
    }

    $pendingResult = Database::search(
        "SELECT COUNT(*) AS pending_reviews
         FROM assignments AS a
         INNER JOIN course_offerings AS co
             ON co.course_offerings_id = a.course_offerings_course_offerings_id
         INNER JOIN courses AS c ON c.courses_id = co.programme_has_courses_courses_id
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         INNER JOIN assignment_submissions AS submission ON submission.assignments_id = a.id
         WHERE c.users_id = ?
           AND NOT EXISTS (
               SELECT 1
               FROM grading_records AS grade
               WHERE grade.assignment_submissions_id = submission.id
                 AND grade.marks_awarded IS NOT NULL
           )",
        'i',
        [$lecturerId]
    );
    $pendingReviews = (int) ($pendingResult->fetch_assoc()['pending_reviews'] ?? 0);

    $maximumCourseStudents = max(array_column($courseGroups, 'students') ?: [0]);
    foreach ($courseGroups as &$group) {
        $group['width'] = $maximumCourseStudents > 0
            ? (int) round($group['students'] / $maximumCourseStudents * 100)
            : 0;
    }
    unset($group);
} catch (Throwable $error) {
    error_log('Lecturer student roster query failed: ' . $error->getMessage());
    $students = [];
    $courseGroups = [];
    $totalStudents = 0;
    $studentProfileIds = [];
    $totalAttendanceMarks = 0;
    $totalPresentMarks = 0;
    $averageAttendance = null;
    $atRiskStudents = 0;
    $atRiskProfileIds = [];
    $pendingReviews = 0;
    $dataLoadError = true;
}

$studentEnrollmentCount = count($students);
?>
<!DOCTYPE html>
<html lang="en" class="lecturer-portal-html">

<head>
    <meta charset="UTF-8">
    <script src="theme.js?v=<?= filemtime(__DIR__ . '/theme.js') ?>"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Students | Yorkshire Lecturer Portal</title>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">My Students</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <div class="relative">
                    <button id="lecturerNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="lecturerNotificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                        <?php if ($atRiskStudents > 0 || $pendingReviews > 0): ?><span class="absolute right-1.5 top-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span><?php endif; ?>
                    </button>
                    <div id="lecturerNotificationPanel" class="admin-popover absolute right-0 top-full mt-2 hidden w-80" role="region" aria-label="Notifications">
                        <div class="flex items-center justify-between border-b border-[#dde5e9] px-4 py-3">
                            <h2 class="text-[12px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]"><?= ($atRiskStudents > 0 ? 1 : 0) + ($pendingReviews > 0 ? 1 : 0) ?> updates</span>
                        </div>
                        <?php if ($atRiskStudents > 0): ?>
                            <a href="#studentRoster" class="admin-notification-item">
                                <span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]">!</span>
                                <span><strong><?= $atRiskStudents ?> student<?= $atRiskStudents === 1 ? '' : 's' ?> need follow-up</strong><small>Recorded attendance is below 85%.</small></span>
                            </a>
                        <?php else: ?>
                            <a href="#studentRoster" class="admin-notification-item">
                                <span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]">i</span>
                                <span><strong>Attendance overview</strong><small><?= $totalAttendanceMarks > 0 ? 'No students are below the 85% follow-up threshold.' : 'No attendance marks have been recorded yet.' ?></small></span>
                            </a>
                        <?php endif; ?>
                        <a href="assignments.php" class="admin-notification-item">
                            <span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]"><?= $pendingReviews ?></span>
                            <span><strong><?= $pendingReviews > 0 ? 'Assignments to review' : 'Grading up to date' ?></strong><small><?= $pendingReviews > 0 ? $pendingReviews . ' submissions are waiting for grading.' : 'No submissions are waiting for grading.' ?></small></span>
                        </a>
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
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">My Students</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Monitor engagement, attendance, and academic progress across your classes.</p>
                </div>
                <a href="courses.php" class="admin-outline-button inline-flex items-center gap-2 px-4"><img src="../icons/book-outline.svg" class="size-3.5" alt="" aria-hidden="true">View courses</a>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Student summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ENROLLED STUDENTS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $totalStudents ?></strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across <?= count($courseGroups) ?> current courses</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">AVERAGE ATTENDANCE</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $averageAttendance !== null ? $averageAttendance . '%' : '—' ?></strong></div><span class="admin-summary-icon tone-green"><img src="../icons/check-correct.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]"><?= $totalAttendanceMarks > 0 ? 'Across recorded student marks' : 'No attendance marks recorded' ?></div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">NEEDS FOLLOW-UP</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $totalAttendanceMarks > 0 ? $atRiskStudents : '—' ?></strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]"><?= $totalAttendanceMarks > 0 ? 'Recorded attendance below 85%' : 'No attendance marks recorded' ?></div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">COURSE SECTIONS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= count($courseGroups) ?></strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/book-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Current course offerings</div></article>
            </section>

            <?php if ($dataLoadError): ?>
                <p class="mt-4 rounded-lg border border-[#efc5c5] bg-[#fff5f5] px-4 py-3 text-[10px] text-[#9b3d43]" role="alert">Student data could not be loaded. Please try again later.</p>
            <?php endif; ?>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_290px]">
                <section id="studentRoster" class="admin-panel min-w-0 overflow-hidden">
                    <div class="flex flex-col gap-3 border-b border-[#e2e8ec] p-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div><h3 class="text-[14px] font-semibold text-[#33444e]">Student roster</h3><p class="mt-0.5 text-[9px] text-[#89949b]">Current active and enrolled students in your course offerings.</p></div>
                            <span id="studentResultCount" class="text-[9px] text-[#89949b]">Showing <?= $studentEnrollmentCount ?> enrolment<?= $studentEnrollmentCount === 1 ? '' : 's' ?></span>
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
                                    <?php foreach ($courseGroups as $group): ?>
                                        <option value="<?= htmlspecialchars($group['code'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($group['code'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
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
                                        <td><span class="<?= $student['attendance'] !== null && $student['attendance'] < 85 ? 'text-[#b04a4f]' : 'text-[#4d7661]' ?> font-semibold"><?= $student['attendance'] !== null ? (int) $student['attendance'] . '%' : '—' ?></span></td>
                                        <td><?= htmlspecialchars($student['gpa'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($student['activity'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><span class="admin-status <?= $statusKey === 'at-risk' ? 'status-review' : 'status-active' ?>"><?= htmlspecialchars($student['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td><button class="view-student-button text-[9px] font-semibold text-[#244f6b] hover:underline" type="button"
                                            data-name="<?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-id="<?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-email="<?= htmlspecialchars($student['email'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-course="<?= htmlspecialchars($student['course'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-attendance="<?= $student['attendance'] !== null ? (int) $student['attendance'] : '' ?>"
                                            data-gpa="<?= htmlspecialchars($student['gpa'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-activity="<?= htmlspecialchars($student['activity'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-status="<?= htmlspecialchars($student['status'], ENT_QUOTES, 'UTF-8') ?>">View</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p id="studentEmptyState" class="<?= $students ? 'hidden ' : '' ?>border-t border-[#e2e8ec] p-8 text-center text-[10px] text-[#7b8790]"><?= $dataLoadError ? 'The roster is temporarily unavailable.' : 'No students are enrolled in your current course offerings.' ?></p>
                    <div class="flex flex-col gap-2 border-t border-[#e2e8ec] px-4 py-3 text-[9px] text-[#89949b] sm:flex-row sm:items-center sm:justify-between">
                        <span>Showing <strong id="studentVisibleCount"><?= $studentEnrollmentCount ?></strong> of <?= $studentEnrollmentCount ?> course enrolments &middot; <?= $totalStudents ?> unique students</span>
                        <span>GPA is not available in the current database</span>
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5"><h3 class="text-[14px] font-semibold">Course groups</h3><p class="mt-0.5 text-[9px] text-[#89949b]">Enrolment across your courses</p></header>
                        <div class="space-y-4 border-t border-[#e2e8ec] p-4">
                            <?php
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
                            <div><h3 class="text-[11px] font-semibold text-[#394b55]">Student support</h3><p class="mt-1 text-[9px] leading-[1.5] text-[#7b8790]"><?= $atRiskStudents > 0 ? $atRiskStudents . ' student' . ($atRiskStudents === 1 ? '' : 's') . ' have recorded attendance below 85%. Review the roster for details.' : ($totalAttendanceMarks > 0 ? 'No students are currently below the recorded attendance threshold.' : 'No attendance marks have been recorded yet.') ?></p></div>
                        </div>
                    </section>

                    <a href="assignments.php" class="admin-quick-card">
                        <span class="admin-quick-icon"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Assignments</strong><p><?= $pendingReviews > 0 ? 'Review ' . $pendingReviews . ' pending submission' . ($pendingReviews === 1 ? '' : 's') : 'No pending submissions' ?></p></div>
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
            <p class="mt-3 text-[8px] leading-[1.5] text-[#89949b]">GPA is not stored in the current database. Attendance and activity reflect recorded marks and assignment submissions.</p>
        </div>
    </dialog>
</body>

</html>
