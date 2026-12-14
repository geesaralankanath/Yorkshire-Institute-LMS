<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../auth.php';
$student = studentRequireAuth();

function respondStudentAttendance(bool $success, array $data = [], int $status = 200): never
{
    studentRespondJson(['success' => $success] + $data, $status, 'Student attendance');
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    respondStudentAttendance(false, ['message' => 'Method not allowed.'], 405);
}

try {
    $recordsResult = Database::search(
        'SELECT am.id AS attendance_mark_id, am.attendance_status, am.marked_at,
                am.attendance_registers_id, ar.opened_at, ar.closed_at
         FROM attendance_marks am
         INNER JOIN attendance_registers ar ON ar.id = am.attendance_registers_id
         WHERE am.student_profiles_id = ?
         ORDER BY COALESCE(am.marked_at, ar.closed_at, ar.opened_at) DESC, am.id DESC',
        [(int) $student['student_profile_id']]
    );

    $records = [];
    foreach ($recordsResult->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $markedAt = $row['marked_at'] !== null ? (string) $row['marked_at'] : null;
        $closedAt = $row['closed_at'] !== null ? (string) $row['closed_at'] : null;
        $openedAt = $row['opened_at'] !== null ? (string) $row['opened_at'] : null;
        $timelineAt = $markedAt ?: ($closedAt ?: $openedAt);
        $timelineSource = $markedAt !== null
            ? 'Attendance marked'
            : ($closedAt !== null ? 'Register closed' : ($openedAt !== null ? 'Register opened' : 'Date unavailable'));

        $records[] = [
            'id' => (int) $row['attendance_mark_id'],
            'register_id' => (int) $row['attendance_registers_id'],
            'raw_status' => trim((string) ($row['attendance_status'] ?? '')),
            'marked_at' => $markedAt,
            'opened_at' => $openedAt,
            'closed_at' => $closedAt,
            'timeline_at' => $timelineAt,
            'timeline_source' => $timelineSource,
        ];
    }

    $nextClass = null;
    $programmeId = filter_var($student['programme_id'] ?? null, FILTER_VALIDATE_INT);
    if ($programmeId !== false && $programmeId > 0) {
        $nextClassResult = Database::search(
            "SELECT cs.session_title, cs.session_date, cs.start_time, cs.end_time, cs.location,
                    c.courses_name, lecturer.first_name AS lecturer_first_name,
                    lecturer.last_name AS lecturer_last_name
             FROM student_profiles sp
             INNER JOIN course_offerings co
                ON co.programme_has_courses_programme_id = sp.programme_id
             INNER JOIN programme_has_courses phc
                ON phc.programme_id = co.programme_has_courses_programme_id
                AND phc.courses_id = co.programme_has_courses_courses_id
             INNER JOIN class_session cs
                ON cs.course_offerings_course_offerings_id = co.course_offerings_id
             INNER JOIN courses c ON c.courses_id = phc.courses_id
             LEFT JOIN users lecturer ON lecturer.id = c.users_id
             WHERE sp.id = ? AND sp.programme_id = ?
                AND cs.session_date IS NOT NULL AND cs.start_time IS NOT NULL
                AND (
                    cs.session_date > CURDATE()
                    OR (cs.session_date = CURDATE() AND cs.start_time >= CURTIME())
                )
                AND LOWER(TRIM(COALESCE(cs.session_status, ''))) NOT LIKE '%cancel%'
             ORDER BY cs.session_date, cs.start_time, cs.id
             LIMIT 1",
            [
                (int) $student['student_profile_id'],
                $programmeId,
            ]
        );
        $nextClassRow = $nextClassResult->fetch(PDO::FETCH_ASSOC);
        if ($nextClassRow) {
            $nextClass = [
                'course' => (string) $nextClassRow['courses_name'],
                'title' => trim((string) ($nextClassRow['session_title'] ?? '')) ?: 'Class session',
                'date' => (string) $nextClassRow['session_date'],
                'start' => (string) $nextClassRow['start_time'],
                'end' => $nextClassRow['end_time'] !== null ? (string) $nextClassRow['end_time'] : null,
                'location' => trim((string) ($nextClassRow['location'] ?? '')) ?: 'Location not listed',
                'lecturer' => trim((string) ($nextClassRow['lecturer_first_name'] ?? '') . ' ' . (string) ($nextClassRow['lecturer_last_name'] ?? '')) ?: 'Lecturer not listed',
            ];
        }
    }

    respondStudentAttendance(true, [
        'records' => $records,
        'next_class' => $nextClass,
        'limitations' => [
            'course_sessions_unavailable' => true,
            'message' => 'Attendance marks are not linked to class sessions or courses. The next class is selected from programme course offerings, not individual enrollment records.',
        ],
    ]);
} catch (Throwable $exception) {
    error_log('Student attendance lookup failed: ' . $exception->getMessage());
    respondStudentAttendance(false, ['message' => 'Attendance data is temporarily unavailable. Please try again later.'], 500);
}
