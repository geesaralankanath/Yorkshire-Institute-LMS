<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respondFacultyDeactivation(string $message, bool $success, int $status, array $data = []): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message] + $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function facultyDeactivationValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

if (!isset($_SESSION['admin_id'])) {
    respondFacultyDeactivation('Administrator sign-in is required.', false, 401);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respondFacultyDeactivation('Method not allowed.', false, 405);
}

$submittedToken = facultyDeactivationValue('csrf_token');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    respondFacultyDeactivation('Your session validation failed. Please refresh the page and try again.', false, 403);
}

$facultyId = facultyDeactivationValue('faculty_id');
if ($facultyId === '' || strlen($facultyId) > 10 || !preg_match('/^[A-Z0-9][A-Z0-9_-]{0,9}$/i', $facultyId)) {
    respondFacultyDeactivation('Select a valid faculty to mark inactive.', false, 422);
}

require_once __DIR__ . '/../../config/connection.php';

try {
    $connection = Database::getConnection();

    $facultyStatement = $connection->prepare(
        'SELECT faculty_id, status_id FROM faculty WHERE faculty_id = ? LIMIT 1'
    );
    $facultyStatement->bind_param('s', $facultyId);
    $facultyStatement->execute();
    $faculty = $facultyStatement->get_result()->fetch_assoc();
    $facultyStatement->close();
    if (!$faculty) {
        respondFacultyDeactivation('Faculty record not found.', false, 404);
    }

    $inactiveStatus = 'inactive';
    $statusStatement = $connection->prepare('SELECT id FROM status WHERE status = ? LIMIT 1');
    $statusStatement->bind_param('s', $inactiveStatus);
    $statusStatement->execute();
    $status = $statusStatement->get_result()->fetch_assoc();
    $statusStatement->close();
    if (!$status) {
        respondFacultyDeactivation('The inactive status is not available.', false, 422);
    }

    $inactiveStatusId = (int) $status['id'];
    if ((int) $faculty['status_id'] !== $inactiveStatusId) {
        $updateStatement = $connection->prepare(
            'UPDATE faculty SET status_id = ? WHERE faculty_id = ?'
        );
        $updateStatement->bind_param('is', $inactiveStatusId, $facultyId);
        $updateStatement->execute();
        $updated = $updateStatement->affected_rows === 1;
        $updateStatement->close();
        if (!$updated) {
            respondFacultyDeactivation('The faculty status was not changed. Please try again.', false, 409);
        }
    }

    respondFacultyDeactivation(
        (int) $faculty['status_id'] === $inactiveStatusId
            ? 'Faculty is already inactive.'
            : 'Faculty marked inactive successfully.',
        true,
        200,
        ['faculty' => ['id' => $facultyId, 'status' => 'Inactive']]
    );
} catch (Throwable $exception) {
    error_log('Faculty deactivation database error: ' . $exception->getMessage());
    respondFacultyDeactivation('The faculty could not be marked inactive. Please try again later.', false, 500);
}
