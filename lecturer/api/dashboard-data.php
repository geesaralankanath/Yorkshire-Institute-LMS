<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../auth.php';
date_default_timezone_set('Asia/Colombo');

function respondLecturerDashboard(bool $success, string $message, array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message, 'data' => $data],
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    respondLecturerDashboard(false, 'Method not allowed.', [], 405);
}

require_lecturer_auth(true);
$lecturerId = (int) $_SESSION['lecturer_id'];
$today = date('Y-m-d');
$now = new DateTimeImmutable();

try {
    $profileResult = Database::search(
        'SELECT u.email, u.first_name, u.last_name, u.phone, u.profile_photo_url,
                lp.lecturer_number, lp.appointed_date, lp.about,
                d.department, ds.designation
         FROM lecturer_profiles AS lp
         INNER JOIN users AS u ON u.id = lp.users_id
         LEFT JOIN department AS d ON d.id = lp.department_id
         LEFT JOIN designation AS ds ON ds.id = lp.designation_id
         WHERE lp.users_id = ?
         LIMIT 1',
        'i',
        [$lecturerId]
    );
    $profileRecord = $profileResult->fetch_assoc();

    if (!$profileRecord) {
        respondLecturerDashboard(false, 'Lecturer profile was not found.', [], 403);
    }

    $courseResult = Database::search(
        "SELECT c.courses_id, c.courses_name, d.department,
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
         GROUP BY c.courses_id, c.courses_name, d.department
         ORDER BY c.courses_name",
        'ssi',
        [$today . ' 23:59:59', $today . ' 00:00:00', $lecturerId]
    );
    $courses = [];
    while ($course = $courseResult->fetch_assoc()) {
        $courses[(string) $course['courses_id']] = [
            'code' => (string) $course['courses_id'],
            'title' => (string) $course['courses_name'],
            'department' => (string) ($course['department'] ?? ''),
            'students' => (int) $course['enrolled_students'],
            'next' => '',
            'color' => 'navy',
        ];
    }

    $classResult = Database::search(
        "SELECT cs.id, cs.session_title, cs.session_date, cs.start_time, cs.end_time,
                cs.location, c.courses_id, c.courses_name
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
    $todayClasses = [];
    while ($class = $classResult->fetch_assoc()) {
        $sessionDate = (string) ($class['session_date'] ?? '');
        $startTime = (string) ($class['start_time'] ?? '');
        $endTime = (string) ($class['end_time'] ?? '');
        $start = $sessionDate !== '' && $startTime !== ''
            ? new DateTimeImmutable($sessionDate . ' ' . $startTime)
            : null;
        $end = $sessionDate !== '' && $endTime !== ''
            ? new DateTimeImmutable($sessionDate . ' ' . $endTime)
            : null;
        $status = $start && $end && $now >= $start && $now <= $end
            ? 'In progress'
            : (($end && $now > $end) ? 'Completed' : 'Upcoming');

        $courseCode = (string) $class['courses_id'];
        $timeLabel = $start ? $start->format('g:i A') : 'Time not set';
        $dateLabel = $sessionDate === $today
            ? 'Today, ' . $timeLabel
            : (new DateTimeImmutable($sessionDate))->format('D, ') . $timeLabel;

        $classData = [
            'id' => (int) $class['id'],
            'date' => $sessionDate,
            'time' => $start ? $start->format('g:i A') : 'Time not set',
            'end' => $end ? $end->format('g:i A') : '',
            'code' => $courseCode,
            'course' => (string) ($class['session_title'] ?: $class['courses_name']),
            'courseTitle' => (string) $class['courses_name'],
            'room' => (string) ($class['location'] ?? ''),
            'status' => $status,
        ];
        if ($sessionDate === $today) {
            $todayClasses[] = $classData;
        }

        if (isset($courses[$courseCode]) && $courses[$courseCode]['next'] === '') {
            $courses[$courseCode]['next'] = $dateLabel;
        }
    }

    $courseList = array_values($courses);
    $colors = ['navy', 'gold', 'green', 'blue'];
    foreach ($courseList as $index => &$course) {
        $course['color'] = $colors[$index % count($colors)];
        if ($course['next'] === '') {
            $course['next'] = 'No upcoming class';
        }
    }
    unset($course);

    $assignmentResult = Database::search(
        "SELECT a.id, a.title, a.due_date, c.courses_id, c.courses_name,
                (
                    SELECT COUNT(*)
                    FROM assignment_submissions AS submission
                    WHERE submission.assignments_id = a.id
                      AND submission.submission_status = 'Submitted'
                      AND submission.submitted_at IS NOT NULL
                      AND NOT EXISTS (
                          SELECT 1
                          FROM grading_records AS grade
                          WHERE grade.assignment_submissions_id = submission.id
                            AND grade.marks_awarded IS NOT NULL
                      )
                ) AS pending_submissions
         FROM assignments AS a
         INNER JOIN course_offerings AS co
             ON co.course_offerings_id = a.course_offerings_course_offerings_id
         INNER JOIN courses AS c ON c.courses_id = co.programme_has_courses_courses_id
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         WHERE c.users_id = ?
         ORDER BY a.due_date IS NULL, a.due_date, a.id",
        'i',
        [$lecturerId]
    );
    $assignments = [];
    $toGradeTotal = 0;
    while ($assignment = $assignmentResult->fetch_assoc()) {
        $pending = (int) $assignment['pending_submissions'];
        $toGradeTotal += $pending;

        if ($pending === 0) {
            continue;
        }

        $dueDate = (string) ($assignment['due_date'] ?? '');
        if ($dueDate === '') {
            $dueLabel = 'No due date';
            $dueToday = false;
        } elseif ($dueDate === $today) {
            $dueLabel = 'Due today';
            $dueToday = true;
        } elseif ($dueDate < $today) {
            $dueLabel = 'Overdue · ' . (new DateTimeImmutable($dueDate))->format('M j');
            $dueToday = false;
        } else {
            $dueLabel = 'Due · ' . (new DateTimeImmutable($dueDate))->format('M j');
            $dueToday = false;
        }

        $assignments[] = [
            'title' => (string) ($assignment['title'] ?? 'Untitled assignment'),
            'course' => (string) $assignment['courses_id'],
            'courseTitle' => (string) $assignment['courses_name'],
            'pending' => $pending,
            'due' => $dueLabel,
            'dueToday' => $dueToday,
        ];
    }

    $attendanceByCourse = [];
    $attendanceTotal = 0;
    $attendancePresent = 0;
    $attendanceAvailable = true;
    $attendanceMessage = '';
    try {
        $attendanceResult = Database::search(
            "SELECT c.courses_id, c.courses_name,
                    COUNT(am.id) AS total_marks,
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
             GROUP BY c.courses_id, c.courses_name
             ORDER BY c.courses_name",
            'i',
            [$lecturerId]
        );
        while ($attendance = $attendanceResult->fetch_assoc()) {
            $totalMarks = (int) $attendance['total_marks'];
            $presentMarks = (int) $attendance['attended_marks'];
            $attendanceTotal += $totalMarks;
            $attendancePresent += $presentMarks;
            $attendanceByCourse[] = [
                'code' => (string) $attendance['courses_id'],
                'title' => (string) $attendance['courses_name'],
                'total' => $totalMarks,
                'present' => $presentMarks,
                'rate' => $totalMarks > 0 ? (int) round($presentMarks / $totalMarks * 100) : 0,
            ];
        }
    } catch (Throwable $attendanceError) {
        error_log('Lecturer dashboard attendance data unavailable: ' . $attendanceError->getMessage());
        $attendanceAvailable = false;
        $attendanceMessage = 'Attendance data could not be loaded with the current database schema.';
        $attendanceByCourse = [];
        $attendanceTotal = 0;
        $attendancePresent = 0;
    }

    $attendanceRate = $attendanceTotal > 0
        ? (int) round($attendancePresent / $attendanceTotal * 100)
        : null;

    $notifications = [];
    foreach ($assignments as $assignment) {
        $notifications[] = [
            'title' => $assignment['pending'] . ' submission' . ($assignment['pending'] === 1 ? '' : 's') . ' to review',
            'detail' => $assignment['title'] . ' · ' . $assignment['course'],
            'href' => 'assignments.php',
        ];
    }
    foreach ($todayClasses as $class) {
        if (in_array($class['status'], ['Upcoming', 'In progress'], true)) {
            $notifications[] = [
                'title' => 'Class ' . strtolower($class['status']),
                'detail' => $class['courseTitle'] . ' · ' . $class['time'],
                'href' => 'schedule.php',
            ];
        }
    }
    $notifications = array_slice($notifications, 0, 5);

    $fullName = trim((string) $profileRecord['first_name'] . ' ' . (string) $profileRecord['last_name']);
    $attendanceDetail = !$attendanceAvailable
        ? $attendanceMessage
        : ($attendanceTotal > 0
            ? $attendancePresent . ' of ' . $attendanceTotal . ' attendance marks recorded'
            : 'No attendance marks have been recorded yet.');

    respondLecturerDashboard(
        true,
        'Dashboard data loaded.',
        [
            'profile' => [
                'fullName' => $fullName,
                'firstName' => (string) $profileRecord['first_name'],
                'email' => (string) $profileRecord['email'],
                'phone' => (string) ($profileRecord['phone'] ?? ''),
                'photoUrl' => (string) ($profileRecord['profile_photo_url'] ?? ''),
                'lecturerNumber' => (string) $profileRecord['lecturer_number'],
                'department' => (string) ($profileRecord['department'] ?? ''),
                'designation' => (string) ($profileRecord['designation'] ?? ''),
                'appointedDate' => (string) $profileRecord['appointed_date'],
                'about' => (string) ($profileRecord['about'] ?? ''),
            ],
            'statistics' => [
                'myCourses' => [
                    'available' => true,
                    'value' => count($courseList),
                    'detail' => 'Courses assigned to your account.',
                ],
                'todayClasses' => [
                    'available' => true,
                    'value' => count($todayClasses),
                    'detail' => count($todayClasses) . ' classes scheduled for today.',
                ],
                'toGrade' => [
                    'available' => true,
                    'value' => $toGradeTotal,
                    'detail' => $toGradeTotal . ' submissions need review.',
                ],
                'attendanceRate' => [
                    'available' => $attendanceAvailable && $attendanceRate !== null,
                    'value' => $attendanceRate,
                    'detail' => $attendanceDetail,
                ],
                'modules' => [
                    'available' => true,
                    'value' => null,
                    'detail' => '',
                ],
                'enrolledStudents' => [
                    'available' => true,
                    'value' => array_sum(array_column($courseList, 'students')),
                    'detail' => 'Active students in the programmes for current course offerings.',
                ],
            ],
            'courses' => $courseList,
            'todayClasses' => $todayClasses,
            'assignments' => array_slice($assignments, 0, 8),
            'attendance' => [
                'available' => $attendanceAvailable,
                'message' => $attendanceMessage,
                'total' => $attendanceTotal,
                'present' => $attendancePresent,
                'rate' => $attendanceRate,
                'byCourse' => $attendanceByCourse,
            ],
            'notifications' => $notifications,
        ]
    );
} catch (Throwable $error) {
    error_log('Lecturer dashboard data query failed: ' . $error->getMessage());
    respondLecturerDashboard(false, 'Dashboard data could not be loaded. Please try again later.', [], 500);
}
