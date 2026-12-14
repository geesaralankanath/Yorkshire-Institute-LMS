<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function respondClassSessionUpdate(string $message, bool $success, int $status, array $data = []): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message] + $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function classSessionUpdateValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

if (!isset($_SESSION['admin_id'])) {
    respondClassSessionUpdate('Administrator sign-in is required.', false, 401);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respondClassSessionUpdate('Method not allowed.', false, 405);
}

$submittedToken = classSessionUpdateValue('csrf_token');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    respondClassSessionUpdate('Your session validation failed. Please refresh the page and try again.', false, 403);
}

$sessionId = filter_var(classSessionUpdateValue('session_id'), FILTER_VALIDATE_INT);
$title = classSessionUpdateValue('title');
$offeringId = filter_var(classSessionUpdateValue('offering_id'), FILTER_VALIDATE_INT);
$date = classSessionUpdateValue('date');
$startTime = classSessionUpdateValue('start');
$endTime = classSessionUpdateValue('end');
$location = classSessionUpdateValue('location');
$category = classSessionUpdateValue('classType');
$link = classSessionUpdateValue('link');
$status = classSessionUpdateValue('status');

if (
    $sessionId === false || $sessionId === null || $sessionId < 1
    || $title === ''
    || $offeringId === false || $offeringId === null || $offeringId < 1
    || $date === ''
    || $startTime === ''
    || $endTime === ''
    || $location === ''
    || $category === ''
    || $status === ''
) {
    respondClassSessionUpdate('Complete all required class fields and choose a course offering.', false, 422);
}

if (
    strlen($title) > 45
    || strlen($location) > 45
    || strlen($category) > 45
    || strlen($status) > 45
    || strlen($link) > 2048
) {
    respondClassSessionUpdate('One or more fields exceed the allowed length.', false, 422);
}

if (
    preg_match('/[\x00-\x1F\x7F]/', $title)
    || preg_match('/[\x00-\x1F\x7F]/', $location)
) {
    respondClassSessionUpdate('Class title and location contain unsupported control characters.', false, 422);
}

$validDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
$dateErrors = DateTimeImmutable::getLastErrors();
if (
    !$validDate
    || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
    || $validDate->format('Y-m-d') !== $date
) {
    respondClassSessionUpdate('Choose a valid class date.', false, 422);
}

if (
    !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $startTime)
    || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $endTime)
) {
    respondClassSessionUpdate('Enter valid start and end times.', false, 422);
}
if ($endTime <= $startTime) {
    respondClassSessionUpdate('End time must be after the start time.', false, 422);
}

if (!in_array($category, ['Physical', 'Online', 'Hybrid'], true)) {
    respondClassSessionUpdate('Choose a valid class category.', false, 422);
}
if (($category === 'Online' || $category === 'Hybrid') && $link === '') {
    respondClassSessionUpdate('Enter a Zoom or meeting link for Online or Hybrid classes.', false, 422);
}
if ($link !== '') {
    $linkParts = parse_url($link);
    if (
        filter_var($link, FILTER_VALIDATE_URL) === false
        || !is_array($linkParts)
        || !isset($linkParts['scheme'])
        || !in_array(strtolower($linkParts['scheme']), ['http', 'https'], true)
    ) {
        respondClassSessionUpdate('Enter a valid HTTP or HTTPS meeting link.', false, 422);
    }
}
if (!in_array($status, ['Scheduled', 'Completed', 'Cancelled'], true)) {
    respondClassSessionUpdate('Choose a valid class status.', false, 422);
}

require_once __DIR__ . '/../../config/connection.php';

$connection = null;
$transactionStarted = false;

try {
    $connection = Database::getConnection();
    $connection->begin_transaction();
    $transactionStarted = true;

    $existingStatement = $connection->prepare('SELECT id FROM class_session WHERE id = ? LIMIT 1 FOR UPDATE');
    $existingStatement->bind_param('i', $sessionId);
    $existingStatement->execute();
    $existingSession = $existingStatement->get_result()->fetch_assoc();
    $existingStatement->close();
    if (!$existingSession) {
        $connection->rollback();
        $transactionStarted = false;
        respondClassSessionUpdate('Class session not found.', false, 404);
    }

    $offeringStatement = $connection->prepare(
        'SELECT co.start_date, co.end_date, c.courses_id, c.courses_name, c.users_id,
                p.programme, ap.academic_period_name,
                u.first_name AS lecturer_first_name, u.last_name AS lecturer_last_name
         FROM course_offerings AS co
         INNER JOIN programme_has_courses AS phc
            ON phc.programme_id = co.programme_has_courses_programme_id
            AND phc.courses_id = co.programme_has_courses_courses_id
         INNER JOIN courses AS c ON c.courses_id = phc.courses_id
         INNER JOIN programme AS p ON p.id = phc.programme_id
         INNER JOIN academic_periods AS ap ON ap.id = co.academic_periods_id
         LEFT JOIN users AS u ON u.id = c.users_id
         WHERE co.course_offerings_id = ?
         LIMIT 1
         FOR UPDATE'
    );
    $offeringStatement->bind_param('i', $offeringId);
    $offeringStatement->execute();
    $offering = $offeringStatement->get_result()->fetch_assoc();
    $offeringStatement->close();
    if (!$offering) {
        $connection->rollback();
        $transactionStarted = false;
        respondClassSessionUpdate('Choose a valid course offering.', false, 422);
    }

    $offeringStart = substr((string) $offering['start_date'], 0, 10);
    $offeringEnd = substr((string) $offering['end_date'], 0, 10);
    if ($date < $offeringStart || $date > $offeringEnd) {
        $connection->rollback();
        $transactionStarted = false;
        respondClassSessionUpdate('Class date must fall within the selected course offering dates.', false, 422);
    }

    if ($status !== 'Cancelled') {
        $conflictStatement = $connection->prepare(
            "SELECT cs.id
             FROM class_session AS cs
             INNER JOIN course_offerings AS existing_offering
                ON existing_offering.course_offerings_id = cs.course_offerings_course_offerings_id
             INNER JOIN programme_has_courses AS existing_phc
                ON existing_phc.programme_id = existing_offering.programme_has_courses_programme_id
                AND existing_phc.courses_id = existing_offering.programme_has_courses_courses_id
             INNER JOIN courses AS existing_course ON existing_course.courses_id = existing_phc.courses_id
             WHERE cs.session_date = ?
               AND cs.id <> ?
               AND LOWER(COALESCE(NULLIF(cs.session_status, ''), 'Scheduled')) <> 'cancelled'
               AND cs.start_time < ?
               AND cs.end_time > ?
               AND (cs.location = ? OR existing_course.users_id = ?)
             LIMIT 1"
        );
        $lecturerUserId = (int) $offering['users_id'];
        $conflictStatement->bind_param('sisssi', $date, $sessionId, $endTime, $startTime, $location, $lecturerUserId);
        $conflictStatement->execute();
        $conflict = $conflictStatement->get_result()->fetch_assoc();
        $conflictStatement->close();
        if ($conflict) {
            $connection->rollback();
            $transactionStarted = false;
            respondClassSessionUpdate('Schedule conflict: the lecturer or location is already booked during that time.', false, 409);
        }
    }

    $updateStatement = $connection->prepare(
        'UPDATE class_session
         SET session_title = ?, session_date = ?, start_time = ?, end_time = ?,
             location = ?, session_status = ?, link = ?, course_offerings_course_offerings_id = ?
         WHERE id = ?'
    );
    $updateStatement->bind_param(
        'sssssssii',
        $title,
        $date,
        $startTime,
        $endTime,
        $location,
        $status,
        $link,
        $offeringId,
        $sessionId
    );
    $updateStatement->execute();
    $updateStatement->close();

    $categoryCheck = $connection->prepare('SELECT id FROM class_category WHERE class_session_id = ? LIMIT 1');
    $categoryCheck->bind_param('i', $sessionId);
    $categoryCheck->execute();
    $categoryRow = $categoryCheck->get_result()->fetch_assoc();
    $categoryCheck->close();

    if ($categoryRow) {
        $categoryStatement = $connection->prepare(
            'UPDATE class_category SET category_name = ? WHERE class_session_id = ?'
        );
        $categoryStatement->bind_param('si', $category, $sessionId);
    } else {
        $categoryStatement = $connection->prepare(
            'INSERT INTO class_category (class_session_id, category_name) VALUES (?, ?)'
        );
        $categoryStatement->bind_param('is', $sessionId, $category);
    }
    $categoryStatement->execute();
    $categoryStatement->close();

    $connection->commit();
    $transactionStarted = false;

    $lecturer = trim((string) ($offering['lecturer_first_name'] ?? '') . ' ' . (string) ($offering['lecturer_last_name'] ?? ''));
    respondClassSessionUpdate('Class updated successfully.', true, 200, [
        'session' => [
            'id' => (string) $sessionId,
            'title' => $title,
            'offeringId' => (int) $offeringId,
            'courseId' => (string) $offering['courses_id'],
            'course' => (string) $offering['courses_name'],
            'programme' => (string) $offering['programme'],
            'lecturer' => $lecturer,
            'date' => $date,
            'start' => $startTime,
            'end' => $endTime,
            'location' => $location,
            'meetingLink' => $link,
            'classType' => $category,
            'status' => $status,
        ],
    ]);
} catch (mysqli_sql_exception $error) {
    if ($transactionStarted && $connection) {
        $connection->rollback();
    }
    error_log('Class session update database error: ' . $error->getMessage());
    respondClassSessionUpdate('The class could not be updated. Please try again later.', false, 500);
} catch (Throwable $error) {
    if ($transactionStarted && $connection) {
        $connection->rollback();
    }
    error_log('Class session update error: ' . $error->getMessage());
    respondClassSessionUpdate('The class could not be updated. Please try again later.', false, 500);
}
