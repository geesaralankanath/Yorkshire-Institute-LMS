<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respondFacultyUpdate(string $message, bool $success, int $status, array $data = []): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message] + $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function facultyUpdateValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function facultyUpdateRecord(mysqli $connection, string $facultyId): ?array
{
    $statement = $connection->prepare(
        'SELECT f.faculty_id, f.faculty_name, f.contact_email, f.phone, f.description,
                f.status_id, f.dean_id, s.status,
                u.first_name AS dean_first_name, u.last_name AS dean_last_name,
                lp.lecturer_number AS dean_lecturer_number
         FROM faculty AS f
         INNER JOIN status AS s ON s.id = f.status_id
         LEFT JOIN lecturer_profiles AS lp ON lp.id = f.dean_id
         LEFT JOIN users AS u ON u.id = lp.users_id
         WHERE f.faculty_id = ?
         LIMIT 1'
    );
    $statement->bind_param('s', $facultyId);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    $statement->close();

    if (!$row) {
        return null;
    }

    $name = (string) $row['faculty_name'];
    $nameParts = array_values(array_filter(
        preg_split('/\s+/u', $name) ?: [],
        static fn (string $part): bool => !in_array(strtolower($part), ['of', 'the', 'and'], true)
    ));
    $deanName = trim((string) ($row['dean_first_name'] ?? '') . ' ' . (string) ($row['dean_last_name'] ?? ''));
    $lecturerNumber = trim((string) ($row['dean_lecturer_number'] ?? ''));
    if ($deanName !== '' && $lecturerNumber !== '') {
        $deanName .= ' (' . $lecturerNumber . ')';
    }

    return [
        'id' => (string) $row['faculty_id'],
        'code' => (string) $row['faculty_id'],
        'name' => $name,
        'initials' => strtoupper(substr((string) ($nameParts[0] ?? ''), 0, 1) . substr((string) ($nameParts[1] ?? ''), 0, 1)),
        'deanId' => $row['dean_id'] === null ? '' : (string) $row['dean_id'],
        'dean' => $deanName,
        'email' => (string) ($row['contact_email'] ?? ''),
        'phone' => (string) ($row['phone'] ?? ''),
        'description' => (string) ($row['description'] ?? ''),
        'status' => ucfirst((string) $row['status']),
    ];
}

if (!isset($_SESSION['admin_id'])) {
    respondFacultyUpdate('Administrator sign-in is required.', false, 401);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respondFacultyUpdate('Method not allowed.', false, 405);
}

$submittedToken = facultyUpdateValue('csrf_token');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    respondFacultyUpdate('Your session validation failed. Please refresh the page and try again.', false, 403);
}

$facultyId = facultyUpdateValue('faculty_id');
$facultyName = facultyUpdateValue('faculty_name');
$contactEmail = strtolower(facultyUpdateValue('email'));
$phone = facultyUpdateValue('phone');
$description = facultyUpdateValue('description');
$status = strtolower(facultyUpdateValue('status'));
$rawDeanId = facultyUpdateValue('dean');
$deanId = null;

if ($facultyId === '' || $facultyName === '' || $status === '' || $rawDeanId === '') {
    respondFacultyUpdate('Select a faculty, complete the required fields, and assign a Dean / Head.', false, 422);
}

if (
    strlen($facultyId) > 10
    || strlen($facultyName) > 45
    || strlen($contactEmail) > 250
    || strlen($phone) > 10
    || strlen($description) > 2000
) {
    respondFacultyUpdate('One or more fields exceed the allowed length.', false, 422);
}

if (
    !preg_match('/^[A-Z0-9][A-Z0-9_-]{0,9}$/i', $facultyId)
    || preg_match('/[\x00-\x1F\x7F]/', $facultyName)
    || ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL))
    || ($phone !== '' && !preg_match('/^[0-9]{7,10}$/', $phone))
) {
    respondFacultyUpdate('Check the Faculty Code, name, contact email, and phone number.', false, 422);
}

if (!in_array($status, ['active', 'inactive'], true)) {
    respondFacultyUpdate('Choose a valid faculty status.', false, 422);
}

$validatedDeanId = filter_var($rawDeanId, FILTER_VALIDATE_INT);
if ($validatedDeanId === false || $validatedDeanId < 1) {
    respondFacultyUpdate('Choose a valid lecturer for Dean / Head.', false, 422);
}
$deanId = (int) $validatedDeanId;

require_once __DIR__ . '/../../config/connection.php';

try {
    $connection = Database::getConnection();
    $existingFaculty = facultyUpdateRecord($connection, $facultyId);
    if (!$existingFaculty) {
        respondFacultyUpdate('Faculty record not found.', false, 404);
    }

    $statusStatement = $connection->prepare('SELECT id FROM status WHERE status = ? LIMIT 1');
    $statusStatement->bind_param('s', $status);
    $statusStatement->execute();
    $statusRow = $statusStatement->get_result()->fetch_assoc();
    $statusStatement->close();
    if (!$statusRow) {
        respondFacultyUpdate('The selected faculty status is not available.', false, 422);
    }
    $statusId = (int) $statusRow['id'];

    $deanStatement = $connection->prepare(
        'SELECT id FROM lecturer_profiles WHERE id = ? LIMIT 1'
    );
    $deanStatement->bind_param('i', $deanId);
    $deanStatement->execute();
    $validDean = (bool) $deanStatement->get_result()->fetch_assoc();
    $deanStatement->close();
    if (!$validDean) {
        respondFacultyUpdate('The selected Dean / Head is not a valid lecturer.', false, 422);
    }

    $updateStatement = $connection->prepare(
        'UPDATE faculty
         SET faculty_name = ?, contact_email = ?, phone = ?, description = ?, status_id = ?, dean_id = ?
         WHERE faculty_id = ?'
    );
    $updateStatement->bind_param(
        'ssssiis',
        $facultyName,
        $contactEmail,
        $phone,
        $description,
        $statusId,
        $deanId,
        $facultyId
    );
    $updateStatement->execute();
    $updateStatement->close();

    $faculty = facultyUpdateRecord($connection, $facultyId);
    if (!$faculty) {
        respondFacultyUpdate('Faculty was updated but could not be reloaded.', false, 500);
    }

    respondFacultyUpdate('Faculty updated successfully.', true, 200, ['faculty' => $faculty]);
} catch (Throwable $exception) {
    error_log('Faculty update database error: ' . $exception->getMessage());
    respondFacultyUpdate('The faculty could not be updated. Please try again later.', false, 500);
}
