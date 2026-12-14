<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function respondStudentRecord(bool $success, string $message, array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message] + $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

if (!isset($_SESSION['admin_id'])) {
    respondStudentRecord(false, 'Administrator sign-in is required.', [], 401);
}

require_once __DIR__ . '/../../config/connection.php';

function loadStudentRecord(int $studentProfileId): ?array
{
    $result = Database::search(
        "SELECT sp.id AS student_profile_id, u.id AS user_id, sp.student_number,
                u.first_name, u.last_name, u.email, u.phone, u.dob,
                sp.emergency_contact, sp.programme_id, p.programme,
                sp.intake_id, i.intake, sp.academic_status_id, a.academic_status,
                sp.expected_Completion_year, s.status AS account_status
         FROM student_profiles AS sp
         INNER JOIN users AS u ON u.id = sp.users_id
         INNER JOIN programme AS p ON p.id = sp.programme_id
         INNER JOIN intake AS i ON i.id = sp.intake_id
         INNER JOIN academic_status AS a ON a.id = sp.academic_status_id
         INNER JOIN status AS s ON s.id = u.status_id
         WHERE sp.id = ?
         LIMIT 1",
        'i',
        [$studentProfileId]
    );

    return $result->fetch_assoc() ?: null;
}

function optionExists(mysqli $connection, string $table, int $id): bool
{
    $statement = $connection->prepare('SELECT id FROM ' . $table . ' WHERE id = ? LIMIT 1');
    $statement->bind_param('i', $id);
    $statement->execute();
    $exists = (bool) $statement->get_result()->fetch_assoc();
    $statement->close();
    return $exists;
}

$method = $_SERVER['REQUEST_METHOD'] ?? '';
if ($method === 'GET') {
    $studentProfileId = filter_var($_GET['student_profile_id'] ?? null, FILTER_VALIDATE_INT);
    if ($studentProfileId === false || $studentProfileId === null || $studentProfileId < 1) {
        respondStudentRecord(false, 'Select a valid student record.', [], 422);
    }

    try {
        $student = loadStudentRecord($studentProfileId);
    } catch (Throwable $error) {
        error_log('Student detail lookup failed: ' . $error->getMessage());
        respondStudentRecord(false, 'Student details could not be loaded. Please try again.', [], 500);
    }

    if (!$student) {
        respondStudentRecord(false, 'Student record not found.', [], 404);
    }

    respondStudentRecord(true, 'Student details loaded.', ['student' => $student]);
}

if ($method !== 'POST') {
    header('Allow: GET, POST');
    respondStudentRecord(false, 'Method not allowed.', [], 405);
}

$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if (!is_string($submittedToken) || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    respondStudentRecord(false, 'Your session validation failed. Refresh the page and try again.', [], 403);
}

$studentProfileId = filter_var($_POST['student_profile_id'] ?? null, FILTER_VALIDATE_INT);
if ($studentProfileId === false || $studentProfileId === null || $studentProfileId < 1) {
    respondStudentRecord(false, 'Select a valid student record.', [], 422);
}

try {
    $student = loadStudentRecord($studentProfileId);
} catch (Throwable $error) {
    error_log('Student record lookup failed: ' . $error->getMessage());
    respondStudentRecord(false, 'Student record could not be loaded. Please try again.', [], 500);
}

if (!$student) {
    respondStudentRecord(false, 'Student record not found.', [], 404);
}

$action = $_POST['action'] ?? '';
if (!is_string($action)) {
    respondStudentRecord(false, 'Select a valid student action.', [], 422);
}

if ($action === 'reset_password') {
    try {
        $newPassword = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            throw new RuntimeException('Password hashing was unavailable.');
        }
    } catch (Throwable $error) {
        error_log('Student password generation failed: ' . $error->getMessage());
        respondStudentRecord(false, 'A new password could not be generated. Please try again.', [], 500);
    }

    try {
        $connection = Database::getConnection();
        $statement = $connection->prepare('UPDATE user_credential SET password_hash = ? WHERE users_id = ?');
        $userId = (int) $student['user_id'];
        $statement->bind_param('si', $passwordHash, $userId);
        $statement->execute();
        $updated = $statement->affected_rows === 1;
        $statement->close();
    } catch (Throwable $error) {
        error_log('Student password reset database error: ' . $error->getMessage());
        respondStudentRecord(false, 'The password could not be reset. Please try again.', [], 500);
    }

    if (!$updated) {
        respondStudentRecord(false, 'No student credential was updated.', [], 409);
    }

    respondStudentRecord(true, 'A new password was generated.', ['password' => $newPassword]);
}

if ($action === 'deactivate') {
    if (strtolower((string) $student['account_status']) === 'inactive') {
        respondStudentRecord(true, 'Student account is already inactive.', ['student' => $student]);
    }

    $connection = null;
    $transactionStarted = false;

    try {
        $connection = Database::getConnection();
        $connection->begin_transaction();
        $transactionStarted = true;

        $statusStatement = $connection->prepare('SELECT id FROM status WHERE status = ? LIMIT 1');
        $inactiveStatus = 'inactive';
        $statusStatement->bind_param('s', $inactiveStatus);
        $statusStatement->execute();
        $inactiveStatusRow = $statusStatement->get_result()->fetch_assoc();
        $statusStatement->close();

        if (!$inactiveStatusRow) {
            $connection->rollback();
            $transactionStarted = false;
            respondStudentRecord(false, 'The inactive account status is unavailable.', [], 422);
        }

        $statusId = (int) $inactiveStatusRow['id'];
        $userId = (int) $student['user_id'];
        $statusUpdate = $connection->prepare('UPDATE users SET status_id = ? WHERE id = ?');
        $statusUpdate->bind_param('ii', $statusId, $userId);
        $statusUpdate->execute();
        $statusUpdate->close();

        $connection->commit();
        $transactionStarted = false;
    } catch (Throwable $error) {
        if ($transactionStarted && $connection) {
            $connection->rollback();
        }
        error_log('Student deactivation database error: ' . $error->getMessage());
        respondStudentRecord(false, 'The student account could not be marked inactive. Please try again.', [], 500);
    }

    try {
        $updatedStudent = loadStudentRecord($studentProfileId);
    } catch (Throwable $error) {
        error_log('Student deactivation reload error: ' . $error->getMessage());
        respondStudentRecord(false, 'The account was marked inactive, but its details could not be reloaded.', [], 500);
    }

    if (!$updatedStudent) {
        respondStudentRecord(false, 'The account was marked inactive, but its details could not be reloaded.', [], 500);
    }

    respondStudentRecord(true, 'Student account marked inactive. The student record has been retained.', ['student' => $updatedStudent]);
}

if ($action !== 'update') {
    respondStudentRecord(false, 'Select a valid student action.', [], 422);
}

$values = [];
foreach (['first_name', 'last_name', 'email', 'phone', 'dob', 'emergency_contact', 'programme_id', 'intake_id', 'academic_status_id', 'expected_completion_year', 'account_status'] as $field) {
    $value = $_POST[$field] ?? '';
    $values[$field] = is_string($value) ? trim($value) : '';
}
$values['email'] = strtolower($values['email']);

if (
    $values['first_name'] === ''
    || $values['last_name'] === ''
    || $values['email'] === ''
    || $values['phone'] === ''
    || $values['dob'] === ''
    || $values['emergency_contact'] === ''
    || $values['programme_id'] === ''
    || $values['intake_id'] === ''
    || $values['academic_status_id'] === ''
    || $values['expected_completion_year'] === ''
) {
    respondStudentRecord(false, 'Complete all required fields before saving.', [], 422);
}

if (
    strlen($values['first_name']) > 50
    || strlen($values['last_name']) > 50
    || strlen($values['email']) > 150
    || strlen($values['phone']) > 20
    || strlen($values['emergency_contact']) > 20
) {
    respondStudentRecord(false, 'One or more fields exceed the allowed length.', [], 422);
}

if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
    respondStudentRecord(false, 'Enter a valid university email address.', [], 422);
}

if (
    !preg_match('/^[0-9+().\-\s]{7,20}$/', $values['phone'])
    || !preg_match('/^[0-9+().\-\s]{7,20}$/', $values['emergency_contact'])
) {
    respondStudentRecord(false, 'Enter valid phone numbers using digits and common phone punctuation.', [], 422);
}

$dateOfBirth = DateTimeImmutable::createFromFormat('!Y-m-d', $values['dob']);
$dateErrors = DateTimeImmutable::getLastErrors();
if (
    !$dateOfBirth
    || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
    || $dateOfBirth->format('Y-m-d') !== $values['dob']
    || $dateOfBirth >= new DateTimeImmutable('today')
) {
    respondStudentRecord(false, 'Enter a valid date of birth in the past.', [], 422);
}

$minimumYear = (int) date('Y');
$completionYear = filter_var($values['expected_completion_year'], FILTER_VALIDATE_INT);
if ($completionYear === false || $completionYear < $minimumYear || $completionYear > $minimumYear + 10) {
    respondStudentRecord(false, 'Choose a valid expected completion year.', [], 422);
}

foreach (['programme_id', 'intake_id', 'academic_status_id'] as $field) {
    if (filter_var($values[$field], FILTER_VALIDATE_INT) === false || (int) $values[$field] < 1) {
        respondStudentRecord(false, 'Choose valid programme, intake, and academic status options.', [], 422);
    }
}

if (!in_array($values['account_status'], ['active', 'inactive'], true)) {
    respondStudentRecord(false, 'Choose a valid portal account status.', [], 422);
}

try {
    $connection = Database::getConnection();
    $connection->begin_transaction();
    $transactionStarted = true;

    $emailStatement = $connection->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
    $userId = (int) $student['user_id'];
    $emailStatement->bind_param('si', $values['email'], $userId);
    $emailStatement->execute();
    $emailExists = (bool) $emailStatement->get_result()->fetch_assoc();
    $emailStatement->close();
    if ($emailExists) {
        $connection->rollback();
        $transactionStarted = false;
        respondStudentRecord(false, 'An account already uses that email address.', [], 409);
    }

    foreach (['programme' => 'programme_id', 'intake' => 'intake_id', 'academic_status' => 'academic_status_id'] as $table => $field) {
        if (!optionExists($connection, $table, (int) $values[$field])) {
            $connection->rollback();
            $transactionStarted = false;
            respondStudentRecord(false, 'One of the selected academic options is no longer available.', [], 422);
        }
    }

    $statusStatement = $connection->prepare('SELECT id FROM status WHERE status = ? LIMIT 1');
    $statusStatement->bind_param('s', $values['account_status']);
    $statusStatement->execute();
    $accountStatus = $statusStatement->get_result()->fetch_assoc();
    $statusStatement->close();
    if (!$accountStatus) {
        $connection->rollback();
        $transactionStarted = false;
        respondStudentRecord(false, 'The selected portal status is unavailable.', [], 422);
    }

    $userStatement = $connection->prepare(
        'UPDATE users SET email = ?, first_name = ?, last_name = ?, phone = ?, dob = ?, status_id = ? WHERE id = ?'
    );
    $accountStatusId = (int) $accountStatus['id'];
    $userStatement->bind_param(
        'sssssii',
        $values['email'],
        $values['first_name'],
        $values['last_name'],
        $values['phone'],
        $values['dob'],
        $accountStatusId,
        $userId
    );
    $userStatement->execute();
    $userStatement->close();

    $profileStatement = $connection->prepare(
        'UPDATE student_profiles
         SET programme_id = ?, intake_id = ?, academic_status_id = ?, expected_Completion_year = ?, emergency_contact = ?
         WHERE id = ?'
    );
    $programmeId = (int) $values['programme_id'];
    $intakeId = (int) $values['intake_id'];
    $academicStatusId = (int) $values['academic_status_id'];
    $profileStatement->bind_param(
        'iiiisi',
        $programmeId,
        $intakeId,
        $academicStatusId,
        $completionYear,
        $values['emergency_contact'],
        $studentProfileId
    );
    $profileStatement->execute();
    $profileStatement->close();

    $connection->commit();
    $transactionStarted = false;
    $updatedStudent = loadStudentRecord($studentProfileId);
} catch (Throwable $error) {
    if (!empty($transactionStarted) && isset($connection)) {
        $connection->rollback();
    }
    error_log('Student profile update database error: ' . $error->getMessage());
    respondStudentRecord(false, 'Student details could not be saved. Please try again.', [], 500);
}

if (!$updatedStudent) {
    respondStudentRecord(false, 'Student details were saved, but could not be reloaded.', [], 500);
}

respondStudentRecord(true, 'Student details updated successfully.', ['student' => $updatedStudent]);
