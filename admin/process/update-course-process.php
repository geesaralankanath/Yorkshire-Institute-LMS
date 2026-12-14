<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function respondCourseUpdate(string $message, bool $success, int $status, array $data = []): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message] + $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function courseUpdateValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

if (!isset($_SESSION['admin_id'])) {
    respondCourseUpdate('Administrator sign-in is required.', false, 401);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respondCourseUpdate('Method not allowed.', false, 405);
}

$submittedToken = courseUpdateValue('csrf_token');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    respondCourseUpdate('Your session validation failed. Please refresh the page and try again.', false, 403);
}

$courseId = courseUpdateValue('course_code_original');
$courseName = courseUpdateValue('title');
$description = courseUpdateValue('description');
$duration = courseUpdateValue('duration');
$rawCredits = courseUpdateValue('credits');
$rawDepartmentId = courseUpdateValue('department_id');
$rawLecturerId = courseUpdateValue('lecturer_id');
$rawStatusId = courseUpdateValue('status_id');

if (
    $courseId === ''
    || $courseName === ''
    || $description === ''
    || $duration === ''
    || $rawCredits === ''
    || $rawDepartmentId === ''
    || $rawLecturerId === ''
    || $rawStatusId === ''
) {
    respondCourseUpdate('Complete all required course fields.', false, 422);
}

if (
    strlen($courseId) > 10
    || strlen($courseName) > 150
    || strlen($description) > 500
    || strlen($duration) > 50
) {
    respondCourseUpdate('One or more fields exceed the allowed length.', false, 422);
}

if (
    preg_match('/[\x00-\x1F\x7F]/', $courseId)
    || preg_match('/[\x00-\x1F\x7F]/', $courseName)
    || preg_match('/[\x00-\x1F\x7F]/', $duration)
) {
    respondCourseUpdate('Course ID, Course Name, and Duration contain unsupported control characters.', false, 422);
}

if (preg_match('/^\d+$/', $rawCredits) !== 1) {
    respondCourseUpdate('Enter a whole number of credits between 1 and 30.', false, 422);
}
$credits = (int) $rawCredits;
if ($credits < 1 || $credits > 30) {
    respondCourseUpdate('Enter a whole number of credits between 1 and 30.', false, 422);
}

$departmentId = filter_var($rawDepartmentId, FILTER_VALIDATE_INT);
$lecturerId = filter_var($rawLecturerId, FILTER_VALIDATE_INT);
$statusId = filter_var($rawStatusId, FILTER_VALIDATE_INT);
if (
    $departmentId === false || $departmentId === null || $departmentId < 1
    || $lecturerId === false || $lecturerId === null || $lecturerId < 1
    || $statusId === false || $statusId === null || $statusId < 1
) {
    respondCourseUpdate('Choose a valid department, lecturer, and status.', false, 422);
}

require_once __DIR__ . '/../../config/connection.php';

$connection = null;
$transactionStarted = false;

try {
    $connection = Database::getConnection();

    $departmentStatement = $connection->prepare('SELECT department FROM department WHERE id = ? LIMIT 1');
    $departmentStatement->bind_param('i', $departmentId);
    $departmentStatement->execute();
    $department = $departmentStatement->get_result()->fetch_assoc();
    $departmentStatement->close();
    if (!$department) {
        respondCourseUpdate('Choose a valid department.', false, 422);
    }

    $lecturerStatement = $connection->prepare(
        'SELECT u.first_name, u.last_name, lp.lecturer_number
         FROM lecturer_profiles AS lp
         INNER JOIN users AS u ON u.id = lp.users_id
         WHERE u.id = ?
         LIMIT 1'
    );
    $lecturerStatement->bind_param('i', $lecturerId);
    $lecturerStatement->execute();
    $lecturer = $lecturerStatement->get_result()->fetch_assoc();
    $lecturerStatement->close();
    if (!$lecturer) {
        respondCourseUpdate('Choose a valid assigned lecturer.', false, 422);
    }

    $statusStatement = $connection->prepare(
        "SELECT status FROM status WHERE id = ? AND LOWER(status) IN ('active', 'inactive') LIMIT 1"
    );
    $statusStatement->bind_param('i', $statusId);
    $statusStatement->execute();
    $status = $statusStatement->get_result()->fetch_assoc();
    $statusStatement->close();
    if (!$status) {
        respondCourseUpdate('Choose a valid course status.', false, 422);
    }

    $connection->begin_transaction();
    $transactionStarted = true;

    $courseStatement = $connection->prepare(
        'SELECT courses_id FROM courses WHERE courses_id = ? LIMIT 1 FOR UPDATE'
    );
    $courseStatement->bind_param('s', $courseId);
    $courseStatement->execute();
    $existingCourse = $courseStatement->get_result()->fetch_assoc();
    $courseStatement->close();
    if (!$existingCourse) {
        $connection->rollback();
        $transactionStarted = false;
        respondCourseUpdate('Course record not found.', false, 404);
    }

    $updateStatement = $connection->prepare(
        'UPDATE courses
         SET courses_name = ?, description = ?, duration = ?, credit = ?,
             department_id = ?, status_id = ?, users_id = ?
         WHERE courses_id = ?'
    );
    $updateStatement->bind_param(
        'sssiiiis',
        $courseName,
        $description,
        $duration,
        $credits,
        $departmentId,
        $statusId,
        $lecturerId,
        $courseId
    );
    $updateStatement->execute();
    $updateStatement->close();

    $connection->commit();
    $transactionStarted = false;

    $lecturerName = trim((string) $lecturer['first_name'] . ' ' . (string) $lecturer['last_name']);
    $lecturerNumber = trim((string) $lecturer['lecturer_number']);
    if ($lecturerNumber !== '') {
        $lecturerName .= ' (' . $lecturerNumber . ')';
    }

    respondCourseUpdate('Course updated successfully.', true, 200, [
        'course' => [
            'code' => (string) $existingCourse['courses_id'],
            'title' => $courseName,
            'description' => $description,
            'duration' => $duration,
            'credits' => $credits,
            'departmentId' => (int) $departmentId,
            'lecturerId' => (int) $lecturerId,
            'statusId' => (int) $statusId,
            'department' => (string) $department['department'],
            'lecturer' => $lecturerName,
            'status' => ucfirst((string) $status['status']),
        ],
    ]);
} catch (mysqli_sql_exception $exception) {
    if ($transactionStarted && $connection) {
        $connection->rollback();
    }
    error_log('Course update database error: ' . $exception->getMessage());
    respondCourseUpdate('The course could not be updated. Please try again later.', false, 500);
} catch (Throwable $exception) {
    if ($transactionStarted && $connection) {
        $connection->rollback();
    }
    error_log('Course update error: ' . $exception->getMessage());
    respondCourseUpdate('The course could not be updated. Please try again later.', false, 500);
}
