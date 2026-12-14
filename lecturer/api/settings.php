<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../auth.php';
require_lecturer_auth(true);

function respondLecturerSettings(bool $success, string $message, array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message, 'data' => $data],
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function lecturerSettingsLength(string $value): int|false
{
    return preg_match_all('/./us', $value, $matches);
}

function deleteManagedLecturerPhoto(string $photoUrl): void
{
    $prefix = 'uploads/profile/';
    if (strncmp($photoUrl, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $filename = substr($photoUrl, strlen($prefix));
    if ($filename === '' || basename($filename) !== $filename) {
        return;
    }

    $path = __DIR__ . '/../uploads/profile/' . $filename;
    if (is_file($path) && !unlink($path)) {
        error_log('Unable to remove a replaced lecturer profile photo.');
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respondLecturerSettings(false, 'Method not allowed.', [], 405);
}

$csrfToken = $_POST['csrf_token'] ?? null;
if (
    !is_string($csrfToken)
    || !is_string($_SESSION['lecturer_csrf_token'] ?? null)
    || !hash_equals($_SESSION['lecturer_csrf_token'], $csrfToken)
) {
    respondLecturerSettings(false, 'Your session expired. Refresh the page and try again.', [], 403);
}

$lecturerId = (int) $_SESSION['lecturer_id'];
$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : 'save';

if ($action === 'password') {
    $currentPassword = $_POST['current_password'] ?? null;
    $newPassword = $_POST['new_password'] ?? null;
    if (
        !is_string($currentPassword)
        || $currentPassword === ''
        || !is_string($newPassword)
        || strlen($newPassword) < 8
        || strlen($newPassword) > 250
    ) {
        respondLecturerSettings(false, 'Enter your current password and a new password of at least 8 characters.', [], 422);
    }

    try {
        $credentialResult = Database::search(
            'SELECT password_hash FROM user_credential WHERE users_id = ? LIMIT 1',
            'i',
            [$lecturerId]
        );
        $credential = $credentialResult->fetch_assoc();
        if (!$credential || !password_verify($currentPassword, (string) $credential['password_hash'])) {
            respondLecturerSettings(false, 'The current password is incorrect.', [], 422);
        }

        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        if (!is_string($passwordHash)) {
            throw new RuntimeException('Unable to hash the new password.');
        }

        $connection = Database::getConnection();
        $statement = $connection->prepare(
            'UPDATE user_credential
             SET password_hash = ?, updated_at = CURRENT_TIMESTAMP
             WHERE users_id = ?'
        );
        $statement->bind_param('si', $passwordHash, $lecturerId);
        $statement->execute();
        $statement->close();

        session_regenerate_id(true);
        $_SESSION['lecturer_csrf_token'] = bin2hex(random_bytes(32));
    } catch (Throwable $error) {
        error_log('Lecturer password change failed: ' . $error->getMessage());
        respondLecturerSettings(false, 'The password could not be updated. Please try again later.', [], 500);
    }

    respondLecturerSettings(true, 'Your password has been updated.', [
        'csrf_token' => $_SESSION['lecturer_csrf_token'],
    ]);
}

if (!in_array($action, ['save', 'profile'], true)) {
    respondLecturerSettings(false, 'Invalid settings action.', [], 400);
}

if ($action === 'profile') {
    foreach (['name', 'email', 'phone', 'office_location', 'about'] as $field) {
        if (!is_string($_POST[$field] ?? null)) {
            respondLecturerSettings(false, 'Invalid or incomplete profile.', [], 422);
        }
    }
}

$name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
$email = trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
$phone = trim(is_string($_POST['phone'] ?? null) ? $_POST['phone'] : '');
$officeLocation = trim(is_string($_POST['office_location'] ?? null) ? $_POST['office_location'] : '');
$about = trim(is_string($_POST['about'] ?? null) ? $_POST['about'] : '');
$nameLength = lecturerSettingsLength($name);
$officeLength = lecturerSettingsLength($officeLocation);
$aboutLength = lecturerSettingsLength($about);
$nameParts = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY);

if (
    $nameLength === false
    || $nameLength < 3
    || $nameLength > 101
    || !is_array($nameParts)
    || count($nameParts) < 2
    || lecturerSettingsLength((string) $nameParts[0]) > 50
    || lecturerSettingsLength(implode(' ', array_slice($nameParts, 1))) > 50
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 150
    || strlen($phone) > 20
    || $officeLength === false
    || $officeLength > 80
    || $aboutLength === false
    || $aboutLength > 600
) {
    respondLecturerSettings(false, 'Check the name, email, phone, office location, and about fields and try again.', [], 422);
}

if ($action === 'save') {
    $attendanceDuration = is_string($_POST['attendance_duration'] ?? null)
        ? $_POST['attendance_duration']
        : '';
    $markingScale = is_string($_POST['marking_scale'] ?? null) ? $_POST['marking_scale'] : '';
    $calendarView = is_string($_POST['calendar_view'] ?? null) ? $_POST['calendar_view'] : '';
    $timezone = is_string($_POST['timezone'] ?? null) ? $_POST['timezone'] : '';
    if (
        !in_array($attendanceDuration, ['10', '15', '20', '30'], true)
        || !in_array($markingScale, ['100', '50', 'letter'], true)
        || !in_array($calendarView, ['weekly', 'daily', 'courses'], true)
        || !in_array($timezone, ['Asia/Colombo', 'UTC'], true)
    ) {
        respondLecturerSettings(false, 'Choose valid teaching preferences and try again.', [], 422);
    }

    $booleanFields = [
        'allow_late_submissions',
        'show_student_contacts',
        'notify_assignment_submissions',
        'notify_attendance_alerts',
        'notify_student_progress',
        'notify_faculty_announcements',
        'notify_weekly_summary',
    ];
    $preferences = [];
    foreach ($booleanFields as $field) {
        $value = $_POST[$field] ?? '0';
        if (!is_string($value) || !in_array($value, ['0', '1'], true)) {
            respondLecturerSettings(false, 'Invalid preference value.', [], 422);
        }
        $preferences[$field] = (int) $value;
    }
}

$removePhotoValue = $_POST['remove_photo'] ?? '0';
if (!is_string($removePhotoValue) || !in_array($removePhotoValue, ['0', '1'], true)) {
    respondLecturerSettings(false, 'Invalid profile photo action.', [], 422);
}
$removePhoto = $removePhotoValue === '1';
$uploadedPhoto = $_FILES['profile_photo'] ?? null;
if ($removePhoto && is_array($uploadedPhoto) && ($uploadedPhoto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    respondLecturerSettings(false, 'Choose a photo or remove the current photo, not both.', [], 422);
}

$newPhotoPath = '';
$oldPhotoPath = '';
$photoUrl = '';
$connection = null;
$transactionStarted = false;
try {
    $connection = Database::getConnection();
    $connection->begin_transaction();
    $transactionStarted = true;

    $accountStatement = $connection->prepare(
        'SELECT email, profile_photo_url FROM users WHERE id = ? LIMIT 1 FOR UPDATE'
    );
    $accountStatement->bind_param('i', $lecturerId);
    $accountStatement->execute();
    $currentAccount = $accountStatement->get_result()->fetch_assoc();
    $accountStatement->close();
    if (!$currentAccount) {
        throw new RuntimeException('Lecturer account was not found.');
    }

    $oldPhotoPath = (string) ($currentAccount['profile_photo_url'] ?? '');
    if (strcasecmp($email, (string) $currentAccount['email']) !== 0) {
        $duplicateStatement = $connection->prepare(
            'SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id <> ? LIMIT 1'
        );
        $duplicateStatement->bind_param('si', $email, $lecturerId);
        $duplicateStatement->execute();
        $duplicate = $duplicateStatement->get_result()->fetch_assoc();
        $duplicateStatement->close();
        if ($duplicate) {
            $connection->rollback();
            $transactionStarted = false;
            respondLecturerSettings(false, 'That email address is already in use.', [], 409);
        }
    }

    if (is_array($uploadedPhoto) && ($uploadedPhoto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($uploadedPhoto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $connection->rollback();
            $transactionStarted = false;
            respondLecturerSettings(false, 'The profile photo could not be uploaded. Choose a file smaller than 5 MB.', [], 422);
        }
        if (
            !is_uploaded_file((string) ($uploadedPhoto['tmp_name'] ?? ''))
            || (int) ($uploadedPhoto['size'] ?? 0) < 1
            || (int) $uploadedPhoto['size'] > 5 * 1024 * 1024
        ) {
            $connection->rollback();
            $transactionStarted = false;
            respondLecturerSettings(false, 'Choose a valid image smaller than 5 MB.', [], 422);
        }

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file((string) $uploadedPhoto['tmp_name']);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!is_string($mimeType) || !isset($extensions[$mimeType])) {
            $connection->rollback();
            $transactionStarted = false;
            respondLecturerSettings(false, 'Choose a JPG, PNG, or WebP image.', [], 422);
        }

        $uploadDirectory = __DIR__ . '/../uploads/profile';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
            throw new RuntimeException('Unable to create the profile photo directory.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
        $newPhotoPath = 'uploads/profile/' . $filename;
        if (!move_uploaded_file((string) $uploadedPhoto['tmp_name'], $uploadDirectory . '/' . $filename)) {
            throw new RuntimeException('Unable to store the profile photo.');
        }
        $photoUrl = $newPhotoPath;
    } elseif ($removePhoto) {
        $photoUrl = '';
    } else {
        $photoUrl = $oldPhotoPath;
    }

    $firstName = (string) array_shift($nameParts);
    $lastName = implode(' ', $nameParts);
    $storedPhotoUrl = $photoUrl !== '' ? $photoUrl : null;
    $userStatement = $connection->prepare(
        'UPDATE users
         SET email = ?, first_name = ?, last_name = ?, phone = ?,
             profile_photo_url = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ?'
    );
    $userStatement->bind_param('sssssi', $email, $firstName, $lastName, $phone, $storedPhotoUrl, $lecturerId);
    $userStatement->execute();
    $userStatement->close();

    $profileStatement = $connection->prepare(
        'UPDATE lecturer_profiles SET about = ?, updated_at = CURRENT_TIMESTAMP WHERE users_id = ?'
    );
    $profileStatement->bind_param('si', $about, $lecturerId);
    $profileStatement->execute();
    $profileStatement->close();

    if ($action === 'profile') {
        $office = $connection->prepare(
            'INSERT INTO lecturer_settings (users_id, office_location) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE office_location = VALUES(office_location)'
        );
        $office->bind_param('is', $lecturerId, $officeLocation);
        $office->execute();
        $office->close();
    } else {
        $durationValue = (int) $attendanceDuration;
        $userSettingsStatement = $connection->prepare(
            'INSERT INTO lecturer_settings (
                users_id, office_location, attendance_duration, marking_scale, calendar_view, timezone,
                allow_late_submissions, show_student_contacts, notify_assignment_submissions,
                notify_attendance_alerts, notify_student_progress, notify_faculty_announcements,
                notify_weekly_summary
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                office_location = VALUES(office_location),
                attendance_duration = VALUES(attendance_duration),
                marking_scale = VALUES(marking_scale),
                calendar_view = VALUES(calendar_view),
                timezone = VALUES(timezone),
                allow_late_submissions = VALUES(allow_late_submissions),
                show_student_contacts = VALUES(show_student_contacts),
                notify_assignment_submissions = VALUES(notify_assignment_submissions),
                notify_attendance_alerts = VALUES(notify_attendance_alerts),
                notify_student_progress = VALUES(notify_student_progress),
                notify_faculty_announcements = VALUES(notify_faculty_announcements),
                notify_weekly_summary = VALUES(notify_weekly_summary)'
        );
        $userSettingsStatement->bind_param(
            'isisssiiiiiii',
            $lecturerId,
            $officeLocation,
            $durationValue,
            $markingScale,
            $calendarView,
            $timezone,
            $preferences['allow_late_submissions'],
            $preferences['show_student_contacts'],
            $preferences['notify_assignment_submissions'],
            $preferences['notify_attendance_alerts'],
            $preferences['notify_student_progress'],
            $preferences['notify_faculty_announcements'],
            $preferences['notify_weekly_summary']
        );
        $userSettingsStatement->execute();
        $userSettingsStatement->close();
    }

    $connection->commit();
    $transactionStarted = false;
} catch (Throwable $error) {
    if ($transactionStarted && $connection instanceof mysqli) {
        $connection->rollback();
    }
    if ($newPhotoPath !== '') {
        deleteManagedLecturerPhoto($newPhotoPath);
    }
    error_log('Lecturer settings save failed: ' . $error->getMessage());
    respondLecturerSettings(false, 'Settings could not be saved. Please try again later.', [], 500);
}

if ($removePhoto || ($newPhotoPath !== '' && $oldPhotoPath !== $newPhotoPath)) {
    deleteManagedLecturerPhoto($oldPhotoPath);
}

$_SESSION['lecturer_name'] = trim($firstName . ' ' . $lastName);
$_SESSION['lecturer_email'] = $email;
respondLecturerSettings(true, 'Your settings have been saved.', ['profile_photo_url' => $photoUrl]);
