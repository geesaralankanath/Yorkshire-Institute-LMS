<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function respondClassSchedule(string $message, bool $success, int $status, array $data = []): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message] + $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function classScheduleValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function loadClassScheduleOptions(): array
{
    $result = Database::search(
        'SELECT c.courses_id, c.courses_name,
                co.course_offerings_id, co.start_date, co.end_date,
                p.programme, ap.academic_period_name,
                u.first_name AS lecturer_first_name, u.last_name AS lecturer_last_name
         FROM courses AS c
         LEFT JOIN programme_has_courses AS phc ON phc.courses_id = c.courses_id
         LEFT JOIN course_offerings AS co
            ON co.programme_has_courses_programme_id = phc.programme_id
            AND co.programme_has_courses_courses_id = phc.courses_id
         LEFT JOIN programme AS p ON p.id = phc.programme_id
         LEFT JOIN academic_periods AS ap ON ap.id = co.academic_periods_id
         LEFT JOIN users AS u ON u.id = c.users_id
         ORDER BY c.courses_name, p.programme, co.start_date'
    );

    $courses = [];
    $offerings = [];
    while ($row = $result->fetch_assoc()) {
        $courseId = (string) $row['courses_id'];
        if (!isset($courses[$courseId])) {
            $courses[$courseId] = [
                'id' => $courseId,
                'name' => (string) $row['courses_name'],
                'offerings' => [],
            ];
        }

        if ($row['course_offerings_id'] === null) {
            continue;
        }

        $lecturer = trim((string) ($row['lecturer_first_name'] ?? '') . ' ' . (string) ($row['lecturer_last_name'] ?? ''));
        $offering = [
            'id' => (int) $row['course_offerings_id'],
            'courseId' => $courseId,
            'course' => (string) $row['courses_name'],
            'programme' => (string) $row['programme'],
            'academicPeriod' => (string) $row['academic_period_name'],
            'lecturer' => $lecturer,
            'startDate' => substr((string) $row['start_date'], 0, 10),
            'endDate' => substr((string) $row['end_date'], 0, 10),
            'label' => (string) $row['programme'] . ' / ' . (string) $row['academic_period_name']
                . ' (' . substr((string) $row['start_date'], 0, 10) . ' to ' . substr((string) $row['end_date'], 0, 10) . ')',
        ];
        $courses[$courseId]['offerings'][] = $offering;
        $offerings[] = $offering;
    }

    return [
        'courses' => array_values($courses),
        'offerings' => $offerings,
    ];
}

if (!isset($_SESSION['admin_id'])) {
    respondClassSchedule('Administrator sign-in is required.', false, 401);
}

$method = $_SERVER['REQUEST_METHOD'] ?? '';
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    respondClassSchedule('Method not allowed.', false, 405);
}

require_once __DIR__ . '/../../config/connection.php';

if ($method === 'GET') {
    try {
        $connection = Database::getConnection();
        $connection->query(
            "UPDATE class_session
             SET session_status = 'Completed'
             WHERE COALESCE(NULLIF(session_status, ''), 'Scheduled') = 'Scheduled'
               AND TIMESTAMP(session_date, end_time) <= CURRENT_TIMESTAMP"
        );

        $options = loadClassScheduleOptions();
        $offerings = $options['offerings'];
        $sessionResult = Database::search(
            "SELECT cs.id, cs.session_title, cs.session_date, cs.start_time, cs.end_time,
                    cs.location, cs.link, COALESCE(NULLIF(cs.session_status, ''), 'Scheduled') AS session_status,
                    co.course_offerings_id, c.courses_id, c.courses_name, p.programme,
                    u.first_name AS lecturer_first_name, u.last_name AS lecturer_last_name,
                    COALESCE(category.category_name, '') AS category_name
             FROM class_session AS cs
             INNER JOIN course_offerings AS co
                ON co.course_offerings_id = cs.course_offerings_course_offerings_id
             INNER JOIN programme_has_courses AS phc
                ON phc.programme_id = co.programme_has_courses_programme_id
                AND phc.courses_id = co.programme_has_courses_courses_id
             INNER JOIN courses AS c ON c.courses_id = phc.courses_id
             INNER JOIN programme AS p ON p.id = phc.programme_id
             LEFT JOIN users AS u ON u.id = c.users_id
             LEFT JOIN (
                SELECT class_session_id, MAX(category_name) AS category_name
                FROM class_category
                GROUP BY class_session_id
             ) AS category ON category.class_session_id = cs.id
             ORDER BY cs.session_date, cs.start_time, cs.id"
        );

        $sessions = [];
        while ($row = $sessionResult->fetch_assoc()) {
            $sessions[] = [
                'id' => (string) $row['id'],
                'title' => (string) ($row['session_title'] ?? ''),
                'offeringId' => (int) $row['course_offerings_id'],
                'courseId' => (string) $row['courses_id'],
                'course' => (string) $row['courses_name'],
                'programme' => (string) $row['programme'],
                'lecturer' => trim((string) ($row['lecturer_first_name'] ?? '') . ' ' . (string) ($row['lecturer_last_name'] ?? '')),
                'date' => (string) $row['session_date'],
                'start' => substr((string) $row['start_time'], 0, 5),
                'end' => substr((string) $row['end_time'], 0, 5),
                'location' => (string) ($row['location'] ?? ''),
                'meetingLink' => (string) ($row['link'] ?? ''),
                'classType' => (string) $row['category_name'],
                'status' => (string) $row['session_status'],
            ];
        }

        respondClassSchedule('Class schedule loaded.', true, 200, [
            'offerings' => $offerings,
            'courses' => $options['courses'],
            'sessions' => $sessions,
        ]);
    } catch (Throwable $error) {
        error_log('Class schedule lookup failed: ' . $error->getMessage());
        respondClassSchedule('Class schedule could not be loaded. Please try again.', false, 500);
    }
}

$submittedToken = classScheduleValue('csrf_token');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    respondClassSchedule('Your session validation failed. Please refresh the page and try again.', false, 403);
}

$title = classScheduleValue('title');
$offeringId = filter_var(classScheduleValue('offering_id'), FILTER_VALIDATE_INT);
$date = classScheduleValue('date');
$startTime = classScheduleValue('start');
$endTime = classScheduleValue('end');
$location = classScheduleValue('location');
$category = classScheduleValue('classType');
$link = classScheduleValue('link');
$status = classScheduleValue('status');

if (
    $title === ''
    || $offeringId === false || $offeringId === null || $offeringId < 1
    || $date === ''
    || $startTime === ''
    || $endTime === ''
    || $location === ''
    || $category === ''
    || $status === ''
) {
    respondClassSchedule('Complete all required class fields and choose a course offering.', false, 422);
}

if (
    strlen($title) > 45
    || strlen($location) > 45
    || strlen($category) > 45
    || strlen($status) > 45
    || strlen($link) > 2048
) {
    respondClassSchedule('One or more fields exceed the allowed length.', false, 422);
}

if (
    preg_match('/[\x00-\x1F\x7F]/', $title)
    || preg_match('/[\x00-\x1F\x7F]/', $location)
) {
    respondClassSchedule('Class title and location contain unsupported control characters.', false, 422);
}

$validDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
$dateErrors = DateTimeImmutable::getLastErrors();
if (
    !$validDate
    || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
    || $validDate->format('Y-m-d') !== $date
) {
    respondClassSchedule('Choose a valid class date.', false, 422);
}

if (
    !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $startTime)
    || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $endTime)
) {
    respondClassSchedule('Enter valid start and end times.', false, 422);
}
if ($endTime <= $startTime) {
    respondClassSchedule('End time must be after the start time.', false, 422);
}

if (!in_array($category, ['Physical', 'Online', 'Hybrid'], true)) {
    respondClassSchedule('Choose a valid class category.', false, 422);
}
if (($category === 'Online' || $category === 'Hybrid') && $link === '') {
    respondClassSchedule('Enter a Zoom or meeting link for Online or Hybrid classes.', false, 422);
}
if ($link !== '') {
    $linkParts = parse_url($link);
    if (
        filter_var($link, FILTER_VALIDATE_URL) === false
        || !is_array($linkParts)
        || !isset($linkParts['scheme'])
        || !in_array(strtolower($linkParts['scheme']), ['http', 'https'], true)
    ) {
        respondClassSchedule('Enter a valid HTTP or HTTPS meeting link.', false, 422);
    }
}
if (!in_array($status, ['Scheduled', 'Completed', 'Cancelled'], true)) {
    respondClassSchedule('Choose a valid class status.', false, 422);
}

$connection = null;
$transactionStarted = false;

try {
    $connection = Database::getConnection();
    $connection->begin_transaction();
    $transactionStarted = true;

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
        respondClassSchedule('Choose a valid course offering. Create a course offering before scheduling a class.', false, 422);
    }

    $offeringStart = substr((string) $offering['start_date'], 0, 10);
    $offeringEnd = substr((string) $offering['end_date'], 0, 10);
    if ($date < $offeringStart || $date > $offeringEnd) {
        $connection->rollback();
        $transactionStarted = false;
        respondClassSchedule('Class date must fall within the selected course offering dates.', false, 422);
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
               AND LOWER(COALESCE(cs.session_status, 'Scheduled')) <> 'cancelled'
               AND cs.start_time < ?
               AND cs.end_time > ?
               AND (cs.location = ? OR existing_course.users_id = ?)
             LIMIT 1"
        );
        $lecturerUserId = (int) $offering['users_id'];
        $conflictStatement->bind_param('ssssi', $date, $endTime, $startTime, $location, $lecturerUserId);
        $conflictStatement->execute();
        $conflict = $conflictStatement->get_result()->fetch_assoc();
        $conflictStatement->close();
        if ($conflict) {
            $connection->rollback();
            $transactionStarted = false;
            respondClassSchedule('Schedule conflict: the lecturer or location is already booked during that time.', false, 409);
        }
    }

    $insertStatement = $connection->prepare(
        'INSERT INTO class_session
            (session_title, session_date, start_time, end_time, location, session_status, link, course_offerings_course_offerings_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insertStatement->bind_param('sssssssi', $title, $date, $startTime, $endTime, $location, $status, $link, $offeringId);
    $insertStatement->execute();
    $sessionId = (int) $connection->insert_id;
    $insertStatement->close();

    $categoryStatement = $connection->prepare(
        'INSERT INTO class_category (class_session_id, category_name) VALUES (?, ?)'
    );
    $categoryStatement->bind_param('is', $sessionId, $category);
    $categoryStatement->execute();
    $categoryStatement->close();

    $connection->commit();
    $transactionStarted = false;

    $lecturer = trim((string) ($offering['lecturer_first_name'] ?? '') . ' ' . (string) ($offering['lecturer_last_name'] ?? ''));
    respondClassSchedule('Class scheduled successfully.', true, 201, [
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
    error_log('Class session creation database error: ' . $error->getMessage());
    respondClassSchedule('The class could not be scheduled. Please try again later.', false, 500);
} catch (Throwable $error) {
    if ($transactionStarted && $connection) {
        $connection->rollback();
    }
    error_log('Class session creation error: ' . $error->getMessage());
    respondClassSchedule('The class could not be scheduled. Please try again later.', false, 500);
}
