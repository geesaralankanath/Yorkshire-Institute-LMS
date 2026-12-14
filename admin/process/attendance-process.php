<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function respondAttendance(string $message, bool $success, int $status, array $data = []): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message] + $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function attendanceValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function expireAttendanceRegisters(mysqli $connection): void
{
    $connection->query(
        'UPDATE attendance_registers
         SET closed_at = DATE_ADD(opened_at, INTERVAL 30 MINUTE)
         WHERE closed_at IS NULL
           AND opened_at <= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 30 MINUTE)'
    );
}

function loadAttendanceOffering(mysqli $connection, int $offeringId): ?array
{
    $statement = $connection->prepare(
        'SELECT co.course_offerings_id, co.programme_has_courses_programme_id AS programme_id,
                co.programme_has_courses_courses_id AS course_id, c.courses_name,
                p.programme, ap.academic_period_name
         FROM course_offerings AS co
         INNER JOIN programme_has_courses AS phc
            ON phc.programme_id = co.programme_has_courses_programme_id
            AND phc.courses_id = co.programme_has_courses_courses_id
         INNER JOIN courses AS c ON c.courses_id = phc.courses_id
         INNER JOIN programme AS p ON p.id = phc.programme_id
         INNER JOIN academic_periods AS ap ON ap.id = co.academic_periods_id
         WHERE co.course_offerings_id = ?
         LIMIT 1'
    );
    $statement->bind_param('i', $offeringId);
    $statement->execute();
    $offering = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();
    return $offering;
}

if (!isset($_SESSION['admin_id'])) {
    respondAttendance('Administrator sign-in is required.', false, 401);
}

$method = $_SERVER['REQUEST_METHOD'] ?? '';
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    respondAttendance('Method not allowed.', false, 405);
}

require_once __DIR__ . '/../../config/connection.php';

if ($method === 'GET') {
    try {
        $connection = Database::getConnection();
        expireAttendanceRegisters($connection);

        $offeringsResult = Database::search(
            'SELECT co.course_offerings_id, co.programme_has_courses_programme_id AS programme_id,
                    co.programme_has_courses_courses_id AS course_id, c.courses_name,
                    p.programme, ap.academic_period_name
             FROM course_offerings AS co
             INNER JOIN programme_has_courses AS phc
                ON phc.programme_id = co.programme_has_courses_programme_id
                AND phc.courses_id = co.programme_has_courses_courses_id
             INNER JOIN courses AS c ON c.courses_id = phc.courses_id
             INNER JOIN programme AS p ON p.id = phc.programme_id
             INNER JOIN academic_periods AS ap ON ap.id = co.academic_periods_id
             ORDER BY c.courses_name, p.programme, ap.academic_period_name'
        );
        $offerings = [];
        $offeringsById = [];
        while ($row = $offeringsResult->fetch_assoc()) {
            $offering = [
                'id' => (int) $row['course_offerings_id'],
                'courseId' => (string) $row['course_id'],
                'course' => (string) $row['courses_name'],
                'programmeId' => (int) $row['programme_id'],
                'programme' => (string) $row['programme'],
                'academicPeriod' => (string) $row['academic_period_name'],
                'label' => (string) $row['courses_name'] . ' — ' . (string) $row['programme']
                    . ' / ' . (string) $row['academic_period_name'],
            ];
            $offerings[] = $offering;
            $offeringsById[$offering['id']] = $offering;
        }

        $registerOfferingMap = $_SESSION['attendance_register_offerings'] ?? [];
        if (!is_array($registerOfferingMap)) {
            $registerOfferingMap = [];
        }
        $activeRegister = null;
        foreach ($registerOfferingMap as $mappedRegisterId => $mappedOfferingId) {
            $mappedRegisterId = filter_var((string) $mappedRegisterId, FILTER_VALIDATE_INT);
            $mappedOfferingId = filter_var((string) $mappedOfferingId, FILTER_VALIDATE_INT);
            if ($mappedRegisterId === false || $mappedOfferingId === false || !isset($offeringsById[$mappedOfferingId])) {
                continue;
            }

            $registerStatement = $connection->prepare(
                'SELECT id, opened_at, closed_at,
                        GREATEST(TIMESTAMPDIFF(SECOND, CURRENT_TIMESTAMP, DATE_ADD(opened_at, INTERVAL 30 MINUTE)), 0) AS remaining_seconds
                 FROM attendance_registers WHERE id = ? LIMIT 1'
            );
            $registerStatement->bind_param('i', $mappedRegisterId);
            $registerStatement->execute();
            $register = $registerStatement->get_result()->fetch_assoc();
            $registerStatement->close();
            if (!$register || $register['closed_at'] !== null || (int) $register['remaining_seconds'] < 1) {
                continue;
            }

            if (!$activeRegister || (int) $register['id'] > $activeRegister['id']) {
                $activeRegister = [
                    'id' => (int) $register['id'],
                    'offeringId' => (int) $mappedOfferingId,
                    'openedAt' => (string) ($register['opened_at'] ?? ''),
                    'remainingSeconds' => (int) $register['remaining_seconds'],
                ];
            }
        }

        $requestedOfferingValue = $_GET['offering_id'] ?? '';
        $requestedOfferingId = $requestedOfferingValue === ''
            ? 0
            : filter_var($requestedOfferingValue, FILTER_VALIDATE_INT);
        if ($requestedOfferingId === false || $requestedOfferingId === null) {
            respondAttendance('Choose a valid course offering.', false, 422);
        }
        $selectedOfferingId = $activeRegister
            ? $activeRegister['offeringId']
            : (($requestedOfferingId && isset($offeringsById[$requestedOfferingId]))
                ? $requestedOfferingId
                : (int) ($offerings[0]['id'] ?? 0));
        if ($requestedOfferingId && !isset($offeringsById[$requestedOfferingId])) {
            respondAttendance('Choose a valid course offering.', false, 422);
        }

        $students = [];
        if ($selectedOfferingId > 0) {
            $programmeId = $offeringsById[$selectedOfferingId]['programmeId'];
            $studentsResult = Database::search(
                "SELECT sp.id AS student_profile_id, sp.student_number, u.first_name, u.last_name
                 FROM student_profiles AS sp
                 INNER JOIN users AS u ON u.id = sp.users_id
                 INNER JOIN status AS account_status ON account_status.id = u.status_id
                 WHERE sp.programme_id = ? AND LOWER(account_status.status) = 'active'
                 ORDER BY u.first_name, u.last_name, sp.student_number",
                'i',
                [$programmeId]
            );
            while ($row = $studentsResult->fetch_assoc()) {
                $students[] = [
                    'id' => (int) $row['student_profile_id'],
                    'studentNumber' => (string) $row['student_number'],
                    'name' => trim((string) $row['first_name'] . ' ' . (string) $row['last_name']),
                ];
            }
        }

        $recordsResult = Database::search(
            "SELECT am.id, am.attendance_status, am.marked_at,
                    am.attendance_registers_id, am.student_profiles_id, sp.student_number,
                    u.first_name, u.last_name, ar.opened_at
             FROM attendance_marks AS am
             INNER JOIN attendance_registers AS ar ON ar.id = am.attendance_registers_id
             INNER JOIN student_profiles AS sp ON sp.id = am.student_profiles_id
             INNER JOIN users AS u ON u.id = sp.users_id
             ORDER BY ar.opened_at DESC, am.marked_at DESC, am.id DESC"
        );
        $records = [];
        while ($row = $recordsResult->fetch_assoc()) {
            $records[] = [
                'id' => (string) $row['id'],
                'studentProfileId' => (int) $row['student_profiles_id'],
                'student' => trim((string) $row['first_name'] . ' ' . (string) $row['last_name']),
                'studentId' => (string) $row['student_number'],
                'registerId' => (int) $row['attendance_registers_id'],
                'course' => isset($registerOfferingMap[$row['attendance_registers_id']])
                    ? (string) ($offeringsById[(int) $registerOfferingMap[$row['attendance_registers_id']]]['course'] ?? '')
                    : '',
                'openedAt' => (string) ($row['opened_at'] ?? ''),
                'date' => substr((string) ($row['opened_at'] ?? ''), 0, 10),
                'status' => (string) ($row['attendance_status'] ?? ''),
            ];
        }

        respondAttendance('Attendance data loaded.', true, 200, [
            'selectedOfferingId' => $selectedOfferingId,
            'students' => $students,
            'offerings' => $offerings,
            'records' => $records,
            'activeRegister' => $activeRegister,
        ]);
    } catch (Throwable $error) {
        error_log('Attendance lookup failed: ' . $error->getMessage());
        respondAttendance('Attendance data could not be loaded. Please try again.', false, 500);
    }
}

$submittedToken = attendanceValue('csrf_token');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    respondAttendance('Your session validation failed. Refresh the page and try again.', false, 403);
}

$action = attendanceValue('action');
if ($action === 'start_register') {
    $offeringId = filter_var(attendanceValue('offering_id'), FILTER_VALIDATE_INT);
    if ($offeringId === false || $offeringId === null || $offeringId < 1) {
        respondAttendance('Select a course before starting attendance.', false, 422);
    }

    try {
        $connection = Database::getConnection();
        expireAttendanceRegisters($connection);

        $registerOfferingMap = $_SESSION['attendance_register_offerings'] ?? [];
        if (!is_array($registerOfferingMap)) {
            $registerOfferingMap = [];
        }
        foreach ($registerOfferingMap as $mappedRegisterId => $mappedOfferingId) {
            $mappedRegisterId = filter_var((string) $mappedRegisterId, FILTER_VALIDATE_INT);
            if ($mappedRegisterId === false) {
                continue;
            }
            $activeCheck = $connection->prepare(
                'SELECT id FROM attendance_registers
                 WHERE id = ? AND closed_at IS NULL
                   AND opened_at > DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 30 MINUTE)
                 LIMIT 1'
            );
            $activeCheck->bind_param('i', $mappedRegisterId);
            $activeCheck->execute();
            $hasActiveRegister = (bool) $activeCheck->get_result()->fetch_assoc();
            $activeCheck->close();
            if ($hasActiveRegister) {
                respondAttendance('End the active attendance session before starting another one.', false, 409);
            }
        }

        $offering = loadAttendanceOffering($connection, $offeringId);
        if (!$offering) {
            respondAttendance('Select a valid course offering.', false, 422);
        }

        $connection->query('INSERT INTO attendance_registers (opened_at) VALUES (CURRENT_TIMESTAMP)');
        $registerId = (int) $connection->insert_id;
        $statement = $connection->prepare('SELECT id, opened_at, closed_at FROM attendance_registers WHERE id = ? LIMIT 1');
        $statement->bind_param('i', $registerId);
        $statement->execute();
        $register = $statement->get_result()->fetch_assoc();
        $statement->close();
        if (!$register) {
            throw new RuntimeException('The new attendance register could not be reloaded.');
        }

        $registerOfferingMap[(string) $registerId] = (int) $offeringId;
        $_SESSION['attendance_register_offerings'] = $registerOfferingMap;
        respondAttendance('Attendance started. The session closes after 30 minutes.', true, 201, [
            'offering' => [
                'id' => (int) $offering['course_offerings_id'],
                'courseId' => (string) $offering['course_id'],
                'course' => (string) $offering['courses_name'],
                'programmeId' => (int) $offering['programme_id'],
                'programme' => (string) $offering['programme'],
                'academicPeriod' => (string) $offering['academic_period_name'],
            ],
            'activeRegister' => [
                'id' => (int) $register['id'],
                'offeringId' => (int) $offeringId,
                'openedAt' => (string) ($register['opened_at'] ?? ''),
                'remainingSeconds' => 1800,
            ],
        ]);
    } catch (Throwable $error) {
        error_log('Attendance session start failed: ' . $error->getMessage());
        respondAttendance('Attendance could not be started. Please try again.', false, 500);
    }
}

$registerId = filter_var(attendanceValue('register_id'), FILTER_VALIDATE_INT);
if ($registerId === false || $registerId === null || $registerId < 1) {
    respondAttendance('Choose a valid attendance session.', false, 422);
}

if ($action === 'close_register') {
    $registerOfferingMap = $_SESSION['attendance_register_offerings'] ?? [];
    if (!is_array($registerOfferingMap) || !isset($registerOfferingMap[(string) $registerId])) {
        respondAttendance('This attendance session does not belong to your current sign-in.', false, 403);
    }

    try {
        $connection = Database::getConnection();
        expireAttendanceRegisters($connection);
        $statement = $connection->prepare(
            'UPDATE attendance_registers
             SET closed_at = CURRENT_TIMESTAMP
             WHERE id = ? AND closed_at IS NULL'
        );
        $statement->bind_param('i', $registerId);
        $statement->execute();
        $closed = $statement->affected_rows === 1;
        $statement->close();
        if (!$closed) {
            $check = $connection->prepare('SELECT closed_at FROM attendance_registers WHERE id = ? LIMIT 1');
            $check->bind_param('i', $registerId);
            $check->execute();
            $existing = $check->get_result()->fetch_assoc();
            $check->close();
            if (!$existing) {
                respondAttendance('Attendance session not found.', false, 404);
            }
            if ($existing['closed_at'] === null) {
                respondAttendance('The attendance session could not be closed.', false, 500);
            }
        }

        respondAttendance('Attendance session ended.', true, 200);
    } catch (Throwable $error) {
        error_log('Attendance session close failed: ' . $error->getMessage());
        respondAttendance('The attendance session could not be ended. Please try again.', false, 500);
    }
}

if ($action !== 'mark') {
    respondAttendance('Choose a valid attendance action.', false, 422);
}

$offeringId = filter_var(attendanceValue('offering_id'), FILTER_VALIDATE_INT);
$studentProfileId = filter_var(attendanceValue('student_profile_id'), FILTER_VALIDATE_INT);
$status = attendanceValue('status');
if ($offeringId === false || $offeringId === null || $offeringId < 1) {
    respondAttendance('Choose the course for this attendance session.', false, 422);
}
$registerOfferingMap = $_SESSION['attendance_register_offerings'] ?? [];
if (!is_array($registerOfferingMap) || !isset($registerOfferingMap[(string) $registerId])) {
    respondAttendance('This attendance session does not belong to your current sign-in.', false, 403);
}
$mappedOfferingId = filter_var((string) $registerOfferingMap[(string) $registerId], FILTER_VALIDATE_INT);
if ($mappedOfferingId === false || $offeringId !== $mappedOfferingId) {
    respondAttendance('The selected course does not match the active attendance session.', false, 409);
}
if ($studentProfileId === false || $studentProfileId === null || $studentProfileId < 1) {
    respondAttendance('Choose a valid student.', false, 422);
}
if (!in_array($status, ['Present', 'Absent', 'Late'], true)) {
    respondAttendance('Choose a valid attendance status.', false, 422);
}

$connection = null;
$transactionStarted = false;
try {
    $connection = Database::getConnection();
    $connection->begin_transaction();
    $transactionStarted = true;

    expireAttendanceRegisters($connection);
    $offering = loadAttendanceOffering($connection, $offeringId);
    if (!$offering) {
        $connection->rollback();
        $transactionStarted = false;
        respondAttendance('The selected course offering no longer exists.', false, 422);
    }

    $registerStatement = $connection->prepare(
        'SELECT id, closed_at,
                GREATEST(TIMESTAMPDIFF(SECOND, CURRENT_TIMESTAMP, DATE_ADD(opened_at, INTERVAL 30 MINUTE)), 0) AS remaining_seconds
         FROM attendance_registers WHERE id = ? LIMIT 1 FOR UPDATE'
    );
    $registerStatement->bind_param('i', $registerId);
    $registerStatement->execute();
    $register = $registerStatement->get_result()->fetch_assoc();
    $registerStatement->close();
    if (!$register) {
        $connection->rollback();
        $transactionStarted = false;
        respondAttendance('Attendance register not found.', false, 404);
    }
    if ($register['closed_at'] !== null || (int) $register['remaining_seconds'] < 1) {
        if ($register['closed_at'] === null) {
            $expireStatement = $connection->prepare(
                'UPDATE attendance_registers SET closed_at = DATE_ADD(opened_at, INTERVAL 30 MINUTE) WHERE id = ?'
            );
            $expireStatement->bind_param('i', $registerId);
            $expireStatement->execute();
            $expireStatement->close();
            $connection->commit();
        } else {
            $connection->rollback();
        }
        $transactionStarted = false;
        respondAttendance('The 30-minute attendance session has ended.', false, 409);
    }

    $studentStatement = $connection->prepare(
        "SELECT sp.id
         FROM student_profiles AS sp
         INNER JOIN users AS u ON u.id = sp.users_id
         INNER JOIN status AS account_status ON account_status.id = u.status_id
         WHERE sp.id = ? AND sp.programme_id = ?
           AND LOWER(account_status.status) = 'active'
         LIMIT 1"
    );
    $programmeId = (int) $offering['programme_id'];
    $studentStatement->bind_param('ii', $studentProfileId, $programmeId);
    $studentStatement->execute();
    $student = $studentStatement->get_result()->fetch_assoc();
    $studentStatement->close();
    if (!$student) {
        $connection->rollback();
        $transactionStarted = false;
        respondAttendance('Choose an active student.', false, 422);
    }

    $duplicateStatement = $connection->prepare(
        'SELECT id FROM attendance_marks
         WHERE attendance_registers_id = ? AND student_profiles_id = ?
         LIMIT 1 FOR UPDATE'
    );
    $duplicateStatement->bind_param('ii', $registerId, $studentProfileId);
    $duplicateStatement->execute();
    $duplicate = $duplicateStatement->get_result()->fetch_assoc();
    $duplicateStatement->close();
    if ($duplicate) {
        $markId = (int) $duplicate['id'];
        $markStatement = $connection->prepare(
            'UPDATE attendance_marks
             SET attendance_status = ?, marked_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $markStatement->bind_param('si', $status, $markId);
    } else {
        $markStatement = $connection->prepare(
            'INSERT INTO attendance_marks
                (attendance_status, marked_at, attendance_registers_id, student_profiles_id)
             VALUES (?, CURRENT_TIMESTAMP, ?, ?)'
        );
        $markStatement->bind_param('sii', $status, $registerId, $studentProfileId);
    }
    $markStatement->execute();
    if (!$duplicate) {
        $markId = (int) $connection->insert_id;
    }
    $markStatement->close();
    $connection->commit();
    $transactionStarted = false;

    respondAttendance(
        $duplicate ? 'Attendance status updated.' : 'Attendance marked successfully.',
        true,
        $duplicate ? 200 : 201,
        ['markId' => (string) $markId]
    );
} catch (mysqli_sql_exception $error) {
    if ($transactionStarted && $connection) {
        $connection->rollback();
    }
    error_log('Attendance marking database error: ' . $error->getMessage());
    respondAttendance('Attendance could not be marked. Please try again.', false, 500);
} catch (Throwable $error) {
    if ($transactionStarted && $connection) {
        $connection->rollback();
    }
    error_log('Attendance marking failed: ' . $error->getMessage());
    respondAttendance('Attendance could not be marked. Please try again.', false, 500);
}
