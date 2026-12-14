<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../auth.php';
date_default_timezone_set('Asia/Colombo');
require_lecturer_auth(true);

function respondLecturerAnnouncement(bool $success, string $message, array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message, 'data' => $data],
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respondLecturerAnnouncement(false, 'Method not allowed.', [], 405);
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    respondLecturerAnnouncement(false, 'Invalid request data.', [], 400);
}

$csrfToken = $payload['csrf_token'] ?? null;
if (
    !is_string($csrfToken)
    || !is_string($_SESSION['lecturer_csrf_token'] ?? null)
    || !hash_equals($_SESSION['lecturer_csrf_token'], $csrfToken)
) {
    respondLecturerAnnouncement(false, 'Your session expired. Refresh the page and try again.', [], 403);
}

$title = trim(is_string($payload['title'] ?? null) ? $payload['title'] : '');
$message = trim(is_string($payload['message'] ?? null) ? $payload['message'] : '');
$category = trim(is_string($payload['category'] ?? null) ? $payload['category'] : '');
$expiryInput = $payload['expiry'] ?? '';
if (!is_string($expiryInput) && $expiryInput !== null) {
    respondLecturerAnnouncement(false, 'Choose a valid expiry date.', [], 422);
}
$expiry = is_string($expiryInput) ? trim($expiryInput) : '';
$allowedCategories = ['Course update', 'Academic', 'Faculty', 'Attendance', 'Other'];

$titleLength = preg_match_all('/./us', $title, $titleCharacters);
$messageLength = preg_match_all('/./us', $message, $messageCharacters);
if (
    $title === ''
    || $titleLength === false
    || $titleLength > 45
    || $message === ''
    || $messageLength === false
    || $messageLength > 1200
    || !in_array($category, $allowedCategories, true)
) {
    respondLecturerAnnouncement(false, 'Enter a title of up to 45 characters, a message of up to 1,200 characters, and a valid category.', [], 422);
}

if ($expiry !== '') {
    $expiryDate = DateTimeImmutable::createFromFormat('!Y-m-d', $expiry);
    $dateErrors = DateTimeImmutable::getLastErrors();
    if (
        !$expiryDate
        || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
        || $expiryDate->format('Y-m-d') !== $expiry
        || $expiry < date('Y-m-d')
    ) {
        respondLecturerAnnouncement(false, 'Choose a valid expiry date that is today or later.', [], 422);
    }
}

$lecturerId = (int) $_SESSION['lecturer_id'];
$createdAt = date('Y-m-d H:i:s');
$expiryValue = $expiry !== '' ? $expiry : null;

try {
    $connection = Database::getConnection();
    $statement = $connection->prepare(
        'INSERT INTO announcements (title, description, announcement_type, created_at, expiry, users_id)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $statement->bind_param('sssssi', $title, $message, $category, $createdAt, $expiryValue, $lecturerId);
    $statement->execute();
    $announcementId = (int) $statement->insert_id;
    $statement->close();
} catch (Throwable $error) {
    error_log('Lecturer announcement save failed: ' . $error->getMessage());
    respondLecturerAnnouncement(false, 'The announcement could not be saved. Please try again later.', [], 500);
}

respondLecturerAnnouncement(
    true,
    'Announcement published.',
    [
        'announcement' => [
            'id' => $announcementId,
            'title' => $title,
            'body' => $message,
            'category' => $category,
            'date' => (new DateTimeImmutable($createdAt))->format('M j, Y'),
            'expiry' => $expiry,
            'expiryLabel' => $expiry !== '' ? 'Expires ' . (new DateTimeImmutable($expiry))->format('M j, Y') : 'No expiry',
            'status' => 'Published',
            'views' => null,
        ],
    ],
    201
);
