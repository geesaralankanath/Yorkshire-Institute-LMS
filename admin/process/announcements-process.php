<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function respondAnnouncements(bool $success, string $message, array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message] + $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function announcementRequestValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function announcementLength(string $value): int
{
    if (preg_match_all('/./us', $value, $matches) === false) {
        return PHP_INT_MAX;
    }

    return count($matches[0]);
}

function announcementDateTime(string $value): ?DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if (
        !$date
        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d\TH:i') !== $value
    ) {
        return null;
    }

    return $date;
}

function announcementDate(string $value): ?DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if (
        !$date
        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d') !== $value
    ) {
        return null;
    }

    return $date;
}

function announcementPublishInput(string $value): string
{
    if ($value === '') {
        return '';
    }

    $timestamp = strtotime($value);
    return $timestamp === false ? '' : date('Y-m-d\TH:i', $timestamp);
}

function announcementExpiryInput(string $value): string
{
    if ($value === '') {
        return '';
    }

    $timestamp = strtotime($value);
    return $timestamp === false ? '' : date('Y-m-d', $timestamp);
}

function announcementStatus(string $publishAt, string $expiryAt, DateTimeImmutable $now): string
{
    $expiry = $expiryAt === '' ? null : announcementDate($expiryAt);
    if ($expiry && $expiry->format('Y-m-d') < $now->format('Y-m-d')) {
        return 'Expired';
    }

    $publish = announcementDateTime($publishAt);
    if (!$publish) {
        return 'Unscheduled';
    }

    return $publish > $now ? 'Scheduled' : 'Published';
}

if (!isset($_SESSION['admin_id'])) {
    respondAnnouncements(false, 'Administrator sign-in is required.', [], 401);
}

require_once __DIR__ . '/../../config/connection.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    try {
        $connection = Database::getConnection();
        $statement = $connection->prepare(
            'SELECT a.id, a.title, a.description, a.announcement_type, a.created_at, a.expiry,
                    u.email
             FROM announcements AS a
             INNER JOIN users AS u ON u.id = a.users_id
             ORDER BY a.id DESC'
        );
        $statement->execute();
        $result = $statement->get_result();

        $now = new DateTimeImmutable('now');
        $announcements = [];
        $categories = ['Academic', 'Event', 'Finance', 'Campus', 'Administration', 'General'];
        while ($row = $result->fetch_assoc()) {
            $title = (string) ($row['title'] ?? '');
            $category = trim((string) ($row['announcement_type'] ?? ''));
            if ($category !== '' && !in_array($category, $categories, true)) {
                $categories[] = $category;
            }

            $createdAt = announcementPublishInput((string) ($row['created_at'] ?? ''));
            $expiryAt = announcementExpiryInput((string) ($row['expiry'] ?? ''));
            $announcements[] = [
                'id' => (int) $row['id'],
                'title' => $title,
                'category' => $category,
                'author' => (string) $row['email'],
                'content' => (string) ($row['description'] ?? ''),
                'publishAt' => $createdAt,
                'expiryAt' => $expiryAt,
                'status' => announcementStatus($createdAt, $expiryAt, $now),
            ];
        }
        $statement->close();

        $csrfToken = (string) ($_SESSION['csrf_token'] ?? '');
        if ($csrfToken === '') {
            $csrfToken = bin2hex(random_bytes(32));
            $_SESSION['csrf_token'] = $csrfToken;
        }

        respondAnnouncements(true, 'Announcements loaded.', [
            'announcements' => $announcements,
            'categories' => $categories,
            'today' => $now->format('Y-m-d'),
            'now' => $now->format('Y-m-d\TH:i'),
            'csrfToken' => $csrfToken,
        ]);
    } catch (Throwable $error) {
        error_log('Announcement lookup failed: ' . $error->getMessage());
        respondAnnouncements(false, 'Announcements could not be loaded. Please try again.', [], 500);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: GET, POST');
    respondAnnouncements(false, 'Method not allowed.', [], 405);
}

$submittedToken = announcementRequestValue('csrf_token');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    respondAnnouncements(false, 'Your session validation failed. Refresh the page and try again.', [], 403);
}

$action = announcementRequestValue('action');
$rawId = announcementRequestValue('announcement_id');
$id = $rawId === '' ? null : filter_var($rawId, FILTER_VALIDATE_INT);
if ($rawId !== '' && ($id === false || $id === null || $id < 1)) {
    respondAnnouncements(false, 'Choose a valid announcement.', [], 422);
}

if ($action === 'delete') {
    if ($id === null) {
        respondAnnouncements(false, 'Choose an announcement to delete.', [], 422);
    }

    try {
        $connection = Database::getConnection();
        $statement = $connection->prepare('DELETE FROM announcements WHERE id = ?');
        $statement->bind_param('i', $id);
        $statement->execute();
        $deleted = $statement->affected_rows === 1;
        $statement->close();
        if (!$deleted) {
            respondAnnouncements(false, 'Announcement not found.', [], 404);
        }

        respondAnnouncements(true, 'Announcement deleted.');
    } catch (Throwable $error) {
        error_log('Announcement deletion failed: ' . $error->getMessage());
        respondAnnouncements(false, 'Announcement could not be deleted. Please try again.', [], 500);
    }
}

if ($action === 'publish_now') {
    if ($id === null) {
        respondAnnouncements(false, 'Choose a scheduled announcement to publish.', [], 422);
    }

    try {
        $connection = Database::getConnection();
        $publishedAt = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $statement = $connection->prepare('UPDATE announcements SET created_at = ? WHERE id = ?');
        $statement->bind_param('si', $publishedAt, $id);
        $statement->execute();
        $updated = $statement->affected_rows;
        $statement->close();
        if ($updated === 0) {
            $check = $connection->prepare('SELECT id FROM announcements WHERE id = ? LIMIT 1');
            $check->bind_param('i', $id);
            $check->execute();
            $exists = $check->get_result()->fetch_assoc();
            $check->close();
            if (!$exists) {
                respondAnnouncements(false, 'Announcement not found.', [], 404);
            }
        }

        respondAnnouncements(true, 'Announcement published.');
    } catch (Throwable $error) {
        error_log('Announcement publication failed: ' . $error->getMessage());
        respondAnnouncements(false, 'Announcement could not be published. Please try again.', [], 500);
    }
}

if (!in_array($action, ['create', 'update'], true)) {
    respondAnnouncements(false, 'Choose a valid announcement action.', [], 422);
}
if (($action === 'create' && $id !== null) || ($action === 'update' && $id === null)) {
    respondAnnouncements(false, 'The announcement request is incomplete.', [], 422);
}

$title = announcementRequestValue('title');
$category = announcementRequestValue('category');
$content = announcementRequestValue('content');
$publishMode = announcementRequestValue('publish_mode');
$publishInput = announcementRequestValue('publish_at');
$expiryInput = announcementRequestValue('expiry_at');

if (
    $title === ''
    || $category === ''
    || $content === ''
    || !in_array($publishMode, ['schedule', 'publish'], true)
) {
    respondAnnouncements(false, 'Complete all required announcement fields.', [], 422);
}
if (
    announcementLength($title) > 45
    || announcementLength($category) > 45
    || announcementLength($content) > 2000
    || preg_match('//u', $title . $category . $content) !== 1
    || preg_match('/[\x00-\x1F\x7F]/u', $title . $category) === 1
    || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $content) === 1
) {
    respondAnnouncements(false, 'One or more fields exceed the allowed length or contain unsupported characters.', [], 422);
}

$now = new DateTimeImmutable('now');
if ($publishMode === 'publish') {
    $publishAt = $now;
} else {
    $publishAt = announcementDateTime($publishInput);
    if (!$publishAt || $publishAt <= $now) {
        respondAnnouncements(false, 'A scheduled announcement must use a future date and time.', [], 422);
    }
}

$expiryDate = null;
if ($expiryInput !== '') {
    $expiryDate = announcementDate($expiryInput);
    if (!$expiryDate || $expiryDate->format('Y-m-d') < $publishAt->format('Y-m-d')) {
        respondAnnouncements(false, 'Expiry date must be on or after the publication date.', [], 422);
    }
}

$publishAtValue = $publishAt->format('Y-m-d H:i:s');
$expiryAtValue = $expiryDate ? $expiryDate->format('Y-m-d') : '';
$adminId = (int) $_SESSION['admin_id'];

try {
    $connection = Database::getConnection();
    if ($action === 'create') {
        $statement = $connection->prepare(
            'INSERT INTO announcements
                (title, description, announcement_type, created_at, expiry, users_id)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->bind_param('sssssi', $title, $content, $category, $publishAtValue, $expiryAtValue, $adminId);
        $statement->execute();
        $newId = (int) $connection->insert_id;
        $statement->close();
        respondAnnouncements(
            true,
            $publishMode === 'schedule' ? 'Announcement scheduled.' : 'Announcement published.',
            ['announcementId' => $newId],
            201
        );
    }

    $statement = $connection->prepare(
        'UPDATE announcements
         SET title = ?, description = ?, announcement_type = ?, created_at = ?, expiry = ?
         WHERE id = ?'
    );
    $statement->bind_param('sssssi', $title, $content, $category, $publishAtValue, $expiryAtValue, $id);
    $statement->execute();
    $updated = $statement->affected_rows;
    $statement->close();
    if ($updated === 0) {
        $check = $connection->prepare('SELECT id FROM announcements WHERE id = ? LIMIT 1');
        $check->bind_param('i', $id);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();
        $check->close();
        if (!$exists) {
            respondAnnouncements(false, 'Announcement not found.', [], 404);
        }
    }

    respondAnnouncements(
        true,
        $publishMode === 'schedule' ? 'Announcement updated and scheduled.' : 'Announcement updated and published.',
        ['announcementId' => $id]
    );
} catch (Throwable $error) {
    error_log('Announcement save failed: ' . $error->getMessage());
    respondAnnouncements(false, 'Announcement could not be saved. Please try again.', [], 500);
}
