<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../auth.php';
studentRequireAuth();

function respondStudentAnnouncements(bool $success, array $data = [], int $status = 200): never
{
    studentRespondJson(['success' => $success] + $data, $status, 'Student announcements');
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    respondStudentAnnouncements(false, ['message' => 'Method not allowed.'], 405);
}

try {
    $announcementColumns = Database::search(
        'SELECT COLUMN_NAME
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
        ['announcements']
    )->fetchAll(PDO::FETCH_COLUMN);
    $schemaColumns = array_map('strtolower', $announcementColumns);

    $audienceColumnCount = (int) Database::search(
        "SELECT COUNT(*)
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
            AND (TABLE_NAME LIKE '%announc%' OR TABLE_NAME LIKE '%recipient%')
            AND COLUMN_NAME IN (
                'audience', 'target_audience', 'recipient_id', 'recipient_user_id',
                'student_id', 'student_profiles_id', 'programme_id', 'intake_id'
            )"
    )->fetchColumn();
    $notificationTableCount = (int) Database::search(
        "SELECT COUNT(*)
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE '%notif%'"
    )->fetchColumn();
    $readColumnCount = (int) Database::search(
        "SELECT COUNT(*)
         FROM information_schema.COLUMNS c
         INNER JOIN information_schema.TABLES t
            ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME
         WHERE c.TABLE_SCHEMA = DATABASE()
            AND (t.TABLE_NAME LIKE '%notif%' OR t.TABLE_NAME LIKE '%announc%')
            AND c.COLUMN_NAME IN ('is_read', 'read_at', 'read_status')"
    )->fetchColumn();

    $audienceSupported = $audienceColumnCount > 0;
    $readStateSupported = $notificationTableCount > 0 && $readColumnCount > 0;
    $message = 'Announcements are hidden because the database does not define a student audience or visibility rule.';

    respondStudentAnnouncements(true, [
        'announcements' => [],
        'unread_count' => null,
        'message' => $message,
        'capabilities' => [
            'audience_supported' => $audienceSupported,
            'visibility_supported' => in_array('status', $schemaColumns, true)
                || in_array('is_published', $schemaColumns, true)
                || in_array('visible', $schemaColumns, true),
            'read_state_supported' => $readStateSupported,
            'notification_records_supported' => $notificationTableCount > 0,
            'categories_supported' => in_array('announcement_type', $schemaColumns, true),
            'event_dates_supported' => in_array('event_date', $schemaColumns, true)
                || in_array('event_at', $schemaColumns, true),
            'priority_supported' => in_array('is_important', $schemaColumns, true)
                || in_array('is_pinned', $schemaColumns, true),
            'attachments_supported' => in_array('attachment', $schemaColumns, true)
                || in_array('attachment_url', $schemaColumns, true),
        ],
        'limitations' => [
            'audience' => 'The announcements table has no student audience field or audience relationship.',
            'visibility' => 'The schema has no publication/visibility status to distinguish active notices from drafts.',
            'read_state' => 'There is no student notification/read-state table or read marker.',
            'event_dates' => 'The announcements table has no event date field.',
            'priority' => 'The schema has no important or pinned flag.',
            'attachments' => 'The schema has no announcement attachment field or file relationship.',
        ],
    ]);
} catch (Throwable $exception) {
    error_log('Student announcements schema lookup failed: ' . $exception->getMessage());
    respondStudentAnnouncements(false, ['message' => 'Announcements are temporarily unavailable. Please try again later.'], 500);
}
