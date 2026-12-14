<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respondFacultyCreation(string $message, bool $success, int $status, array $data = []): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message] + $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function facultyRequestValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

if (!isset($_SESSION['admin_id'])) {
    respondFacultyCreation('Administrator sign-in is required.', false, 401);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respondFacultyCreation('Method not allowed.', false, 405);
}

$submittedToken = facultyRequestValue('csrf_token');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    respondFacultyCreation('Your session validation failed. Please refresh the page and try again.', false, 403);
}

$facultyId = strtoupper(facultyRequestValue('faculty_code'));
$facultyName = facultyRequestValue('faculty_name');
$contactEmail = strtolower(facultyRequestValue('email'));
$phone = facultyRequestValue('phone');
$description = facultyRequestValue('description');
$status = strtolower(facultyRequestValue('status'));
$rawDeanId = facultyRequestValue('dean');
$deanId = null;

if ($facultyId === '' || $facultyName === '' || $status === '' || $rawDeanId === '') {
    respondFacultyCreation('Enter a Faculty Code and Faculty Name, choose a status, and assign a Dean / Head.', false, 422);
}

if (
    strlen($facultyId) > 10
    || strlen($facultyName) > 45
    || strlen($contactEmail) > 250
    || strlen($phone) > 10
    || strlen($description) > 2000
) {
    respondFacultyCreation('One or more fields exceed the allowed length.', false, 422);
}

if (!preg_match('/^[A-Z0-9][A-Z0-9_-]{0,9}$/', $facultyId)) {
    respondFacultyCreation('Use up to 10 letters, numbers, hyphens, or underscores for the Faculty Code.', false, 422);
}

if (
    preg_match('/[\x00-\x1F\x7F]/', $facultyName)
    || ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL))
    || ($phone !== '' && !preg_match('/^[0-9]{7,10}$/', $phone))
) {
    respondFacultyCreation('Check the Faculty Name, contact email, and phone number.', false, 422);
}

if (!in_array($status, ['active', 'inactive'], true)) {
    respondFacultyCreation('Choose a valid faculty status.', false, 422);
}

$validatedDeanId = filter_var($rawDeanId, FILTER_VALIDATE_INT);
if ($validatedDeanId === false || $validatedDeanId < 1) {
    respondFacultyCreation('Choose a valid lecturer for Dean / Head.', false, 422);
}
$deanId = (int) $validatedDeanId;

require_once __DIR__ . '/../../config/connection.php';

try {
    $connection = Database::getConnection();

    $duplicateStatement = $connection->prepare('SELECT faculty_id FROM faculty WHERE faculty_id = ? LIMIT 1');
    $duplicateStatement->bind_param('s', $facultyId);
    $duplicateStatement->execute();
    $duplicate = $duplicateStatement->get_result()->fetch_assoc();
    $duplicateStatement->close();
    if ($duplicate) {
        respondFacultyCreation('That Faculty Code is already in use.', false, 409);
    }

    $statusStatement = $connection->prepare('SELECT id FROM status WHERE status = ? LIMIT 1');
    $statusStatement->bind_param('s', $status);
    $statusStatement->execute();
    $statusRow = $statusStatement->get_result()->fetch_assoc();
    $statusStatement->close();
    if (!$statusRow) {
        respondFacultyCreation('The selected faculty status is not available.', false, 422);
    }
    $statusId = (int) $statusRow['id'];

    $deanStatement = $connection->prepare(
        'SELECT u.first_name, u.last_name, lp.lecturer_number
         FROM lecturer_profiles AS lp
         INNER JOIN users AS u ON u.id = lp.users_id
         WHERE lp.id = ?
         LIMIT 1'
    );
    $deanStatement->bind_param('i', $deanId);
    $deanStatement->execute();
    $dean = $deanStatement->get_result()->fetch_assoc();
    $deanStatement->close();
    if (!$dean) {
        respondFacultyCreation('The selected Dean / Head is not a valid lecturer.', false, 422);
    }

    $deanName = trim((string) $dean['first_name'] . ' ' . (string) $dean['last_name']);
    $lecturerNumber = trim((string) $dean['lecturer_number']);
    if ($lecturerNumber !== '') {
        $deanName .= ' (' . $lecturerNumber . ')';
    }

    $insertStatement = $connection->prepare(
        'INSERT INTO faculty
            (faculty_id, faculty_name, contact_email, phone, description, status_id, dean_id)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $insertStatement->bind_param(
        'sssssii',
        $facultyId,
        $facultyName,
        $contactEmail,
        $phone,
        $description,
        $statusId,
        $deanId
    );
    $insertStatement->execute();
    $insertStatement->close();

    $nameParts = preg_split('/\s+/u', $facultyName) ?: [];
    respondFacultyCreation('Faculty added successfully.', true, 201, [
        'faculty' => [
            'id' => $facultyId,
            'code' => $facultyId,
            'name' => $facultyName,
            'initials' => strtoupper(substr((string) ($nameParts[0] ?? ''), 0, 1) . substr((string) ($nameParts[1] ?? ''), 0, 1)),
            'deanId' => (string) $deanId,
            'dean' => $deanName,
            'email' => $contactEmail,
            'phone' => $phone,
            'description' => $description,
            'status' => ucfirst($status),
        ],
    ]);
} catch (mysqli_sql_exception $exception) {
    if ($exception->getCode() === 1062) {
        respondFacultyCreation('That Faculty Code is already in use.', false, 409);
    }
    error_log('Faculty creation database error: ' . $exception->getMessage());
    respondFacultyCreation('The faculty could not be added. Please try again later.', false, 500);
} catch (Throwable $exception) {
    error_log('Faculty creation error: ' . $exception->getMessage());
    respondFacultyCreation('The faculty could not be added. Please try again later.', false, 500);
}
