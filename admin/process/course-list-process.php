<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function respondCourseList(bool $success, string $message, array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message] + $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

if (!isset($_SESSION['admin_id'])) {
    respondCourseList(false, 'Administrator sign-in is required.', [], 401);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    respondCourseList(false, 'Method not allowed.', [], 405);
}

require_once __DIR__ . '/../../config/connection.php';

try {
    $courseResult = Database::search(
        "SELECT c.courses_id, c.courses_name, c.description, c.duration, c.credit,
                c.department_id, c.users_id, c.status_id,
                d.department, s.status,
                u.first_name AS lecturer_first_name, u.last_name AS lecturer_last_name,
                (
                    SELECT COUNT(DISTINCT sp.id)
                    FROM course_offerings AS co
                    INNER JOIN student_profiles AS sp
                        ON sp.programme_id = co.programme_has_courses_programme_id
                    WHERE co.programme_has_courses_courses_id = c.courses_id
                ) AS programme_students,
                (
                    SELECT GROUP_CONCAT(DISTINCT ap.academic_period_name
                                        ORDER BY ap.academic_period_name SEPARATOR ', ')
                    FROM course_offerings AS co
                    INNER JOIN academic_periods AS ap ON ap.id = co.academic_periods_id
                    WHERE co.programme_has_courses_courses_id = c.courses_id
                ) AS academic_periods
         FROM courses AS c
         LEFT JOIN department AS d ON d.id = c.department_id
         LEFT JOIN status AS s ON s.id = c.status_id
         LEFT JOIN users AS u ON u.id = c.users_id
         ORDER BY c.courses_name, c.courses_id"
    );

    $courses = [];
    while ($row = $courseResult->fetch_assoc()) {
        $lecturer = trim((string) ($row['lecturer_first_name'] ?? '') . ' ' . (string) ($row['lecturer_last_name'] ?? ''));
        $courses[] = [
            'code' => (string) $row['courses_id'],
            'title' => (string) $row['courses_name'],
            'description' => (string) $row['description'],
            'duration' => (string) $row['duration'],
            'credits' => (int) $row['credit'],
            'departmentId' => (int) $row['department_id'],
            'lecturerId' => (int) $row['users_id'],
            'statusId' => (int) $row['status_id'],
            'department' => (string) ($row['department'] ?? ''),
            'lecturer' => $lecturer,
            'students' => (int) $row['programme_students'],
            'academicPeriods' => (string) ($row['academic_periods'] ?? ''),
            'status' => ucfirst((string) ($row['status'] ?? '')),
        ];
    }

    $departmentResult = Database::search('SELECT id, department FROM department ORDER BY department');
    $departments = [];
    $departmentOptions = [];
    while ($row = $departmentResult->fetch_assoc()) {
        $departments[] = (string) $row['department'];
        $departmentOptions[] = [
            'id' => (int) $row['id'],
            'name' => (string) $row['department'],
        ];
    }

    $statusResult = Database::search(
        "SELECT id, status FROM status WHERE LOWER(status) IN ('active', 'inactive') ORDER BY status"
    );
    $statuses = [];
    $statusOptions = [];
    while ($row = $statusResult->fetch_assoc()) {
        $statuses[] = ucfirst((string) $row['status']);
        $statusOptions[] = [
            'id' => (int) $row['id'],
            'name' => ucfirst((string) $row['status']),
        ];
    }

    $lecturerResult = Database::search(
        'SELECT u.id, u.first_name, u.last_name, lp.lecturer_number
         FROM lecturer_profiles AS lp
         INNER JOIN users AS u ON u.id = lp.users_id
         ORDER BY u.last_name, u.first_name'
    );
    $lecturers = [];
    while ($row = $lecturerResult->fetch_assoc()) {
        $name = trim((string) $row['first_name'] . ' ' . (string) $row['last_name']);
        $lecturerNumber = trim((string) $row['lecturer_number']);
        $lecturers[] = [
            'id' => (int) $row['id'],
            'name' => $lecturerNumber === '' ? $name : $name . ' (' . $lecturerNumber . ')',
        ];
    }

    $studentResult = Database::search(
        'SELECT COUNT(DISTINCT sp.id) AS programme_students
         FROM course_offerings AS co
         INNER JOIN student_profiles AS sp
            ON sp.programme_id = co.programme_has_courses_programme_id'
    );
    $studentRow = $studentResult->fetch_assoc();

    $activeCourses = 0;
    $inactiveCourses = 0;
    foreach ($courses as $course) {
        if (strtolower($course['status']) === 'active') {
            $activeCourses++;
        } elseif (strtolower($course['status']) === 'inactive') {
            $inactiveCourses++;
        }
    }

    respondCourseList(true, 'Courses loaded.', [
        'courses' => $courses,
        'departments' => $departments,
        'statuses' => $statuses,
        'department_options' => $departmentOptions,
        'status_options' => $statusOptions,
        'lecturers' => $lecturers,
        'stats' => [
            'total_courses' => count($courses),
            'active_courses' => $activeCourses,
            'inactive_courses' => $inactiveCourses,
            'programme_students' => (int) ($studentRow['programme_students'] ?? 0),
        ],
    ]);
} catch (Throwable $error) {
    error_log('Course dashboard lookup failed: ' . $error->getMessage());
    respondCourseList(false, 'Course records could not be loaded. Please try again.', [], 500);
}
