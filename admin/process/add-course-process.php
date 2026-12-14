<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function respondCourseCreation(string $message, bool $success, int $status, array $data = []): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message] + $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function courseRequestValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function generateCourseId(mysqli $connection): string
{
    $numberStatement = $connection->prepare(
        "SELECT MAX(CAST(SUBSTRING(courses_id, 5) AS UNSIGNED)) AS last_sequence
         FROM courses
         WHERE courses_id LIKE 'CRS-%'"
    );
    $numberStatement->execute();
    $numberResult = $numberStatement->get_result()->fetch_assoc();
    $numberStatement->close();

    $nextSequence = (int) ($numberResult['last_sequence'] ?? 0) + 1;
    if ($nextSequence > 999999) {
        throw new RuntimeException('Course ID sequence has reached its limit.');
    }

    return 'CRS-' . str_pad((string) $nextSequence, 6, '0', STR_PAD_LEFT);
}

if (!isset($_SESSION['admin_id'])) {
    respondCourseCreation('Administrator sign-in is required.', false, 401);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respondCourseCreation('Method not allowed.', false, 405);
}

$submittedToken = courseRequestValue('csrf_token');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    respondCourseCreation('Your session validation failed. Please refresh the page and try again.', false, 403);
}

$courseName = courseRequestValue('title');
$description = courseRequestValue('description');
$duration = courseRequestValue('duration');
$rawCredits = courseRequestValue('credits');
$rawDepartmentId = courseRequestValue('department_id');
$rawLecturerId = courseRequestValue('lecturer_id');
$rawStatusId = courseRequestValue('status_id');

if (
    $courseName === ''
    || $description === ''
    || $duration === ''
    || $rawCredits === ''
    || $rawDepartmentId === ''
    || $rawLecturerId === ''
    || $rawStatusId === ''
) {
    respondCourseCreation('Complete all required course fields.', false, 422);
}

if (
    strlen($courseName) > 150
    || strlen($description) > 500
    || strlen($duration) > 50
) {
    respondCourseCreation('One or more fields exceed the allowed length.', false, 422);
}

if (preg_match('/[\x00-\x1F\x7F]/', $courseName) || preg_match('/[\x00-\x1F\x7F]/', $duration)) {
    respondCourseCreation('Course Name and Duration contain unsupported control characters.', false, 422);
}

if (preg_match('/^\d+$/', $rawCredits) !== 1) {
    respondCourseCreation('Enter a whole number of credits between 1 and 30.', false, 422);
}
$credits = (int) $rawCredits;
if ($credits < 1 || $credits > 30) {
    respondCourseCreation('Enter a whole number of credits between 1 and 30.', false, 422);
}

$departmentId = filter_var($rawDepartmentId, FILTER_VALIDATE_INT);
$lecturerId = filter_var($rawLecturerId, FILTER_VALIDATE_INT);
$statusId = filter_var($rawStatusId, FILTER_VALIDATE_INT);
if (
    $departmentId === false || $departmentId === null || $departmentId < 1
    || $lecturerId === false || $lecturerId === null || $lecturerId < 1
    || $statusId === false || $statusId === null || $statusId < 1
) {
    respondCourseCreation('Choose a valid department, lecturer, and status.', false, 422);
}

require_once __DIR__ . '/../../config/connection.php';

try {
    $connection = Database::getConnection();

    $departmentStatement = $connection->prepare('SELECT department FROM department WHERE id = ? LIMIT 1');
    $departmentStatement->bind_param('i', $departmentId);
    $departmentStatement->execute();
    $department = $departmentStatement->get_result()->fetch_assoc();
    $departmentStatement->close();
    if (!$department) {
        respondCourseCreation('Choose a valid department.', false, 422);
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
        respondCourseCreation('Choose a valid assigned lecturer.', false, 422);
    }

    $statusStatement = $connection->prepare(
        "SELECT status FROM status WHERE id = ? AND LOWER(status) IN ('active', 'inactive') LIMIT 1"
    );
    $statusStatement->bind_param('i', $statusId);
    $statusStatement->execute();
    $status = $statusStatement->get_result()->fetch_assoc();
    $statusStatement->close();
    if (!$status) {
        respondCourseCreation('Choose a valid course status.', false, 422);
    }

    $courseCode = '';
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $courseCode = generateCourseId($connection);
        $insertStatement = $connection->prepare(
            'INSERT INTO courses
                (courses_id, courses_name, description, duration, credit, department_id, status_id, users_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insertStatement->bind_param(
            'ssssiiii',
            $courseCode,
            $courseName,
            $description,
            $duration,
            $credits,
            $departmentId,
            $statusId,
            $lecturerId
        );

        try {
            $insertStatement->execute();
            $insertStatement->close();
            break;
        } catch (mysqli_sql_exception $exception) {
            $insertStatement->close();
            if ($exception->getCode() !== 1062) {
                throw $exception;
            }
            if ($attempt === 4) {
                respondCourseCreation('A unique Course ID could not be generated. Please try again.', false, 500);
            }
        }
    }

    $lecturerName = trim((string) $lecturer['first_name'] . ' ' . (string) $lecturer['last_name']);
    $lecturerNumber = trim((string) $lecturer['lecturer_number']);
    if ($lecturerNumber !== '') {
        $lecturerName .= ' (' . $lecturerNumber . ')';
    }

    respondCourseCreation('Course added successfully.', true, 201, [
        'course' => [
            'code' => $courseCode,
            'title' => $courseName,
            'description' => $description,
            'duration' => $duration,
            'credits' => $credits,
            'departmentId' => (int) $departmentId,
            'lecturerId' => (int) $lecturerId,
            'statusId' => (int) $statusId,
            'department' => (string) $department['department'],
            'lecturer' => $lecturerName,
            'students' => 0,
            'academicPeriods' => '',
            'status' => ucfirst((string) $status['status']),
        ],
    ]);
} catch (mysqli_sql_exception $exception) {
    if ($exception->getCode() === 1062) {
        respondCourseCreation('A unique Course ID could not be generated. Please try again.', false, 500);
    }
    error_log('Course creation database error: ' . $exception->getMessage());
    respondCourseCreation('The course could not be added. Please try again later.', false, 500);
} catch (Throwable $exception) {
    error_log('Course creation error: ' . $exception->getMessage());
    respondCourseCreation('The course could not be added. Please try again later.', false, 500);
}
