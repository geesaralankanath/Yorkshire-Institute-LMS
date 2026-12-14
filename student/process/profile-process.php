<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../auth.php';
$student = studentRequireAuth();

function respondStudentProfile(bool $success, string $message, int $status = 200, ?string $photoUrl = null): never
{
    studentRespondJson([
        'success' => $success,
        'message' => $message,
        'photo_url' => $photoUrl,
    ], $status, 'Student profile');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respondStudentProfile(false, 'Method not allowed.', 405);
}

if (!studentValidateCsrfToken($_POST['csrf_token'] ?? null)) {
    respondStudentProfile(false, 'Your session expired. Refresh the profile and try again.', 403);
}

$phone = trim((string) ($_POST['phone'] ?? ''));
$emergencyContact = trim((string) ($_POST['emergency_contact'] ?? ''));
$addressLine1 = trim((string) ($_POST['address_line1'] ?? ''));
$addressLine2 = trim((string) ($_POST['address_line2'] ?? ''));
$city = trim((string) ($_POST['city'] ?? ''));
$state = trim((string) ($_POST['state'] ?? ''));
$country = trim((string) ($_POST['country'] ?? ''));
$removePhoto = (string) ($_POST['remove_photo'] ?? '0') === '1';
$removeAddress = (string) ($_POST['remove_address'] ?? '0') === '1';

if (
    strlen($phone) > 20
    || !preg_match('/^[0-9+().\-\s]{7,20}$/', $phone)
    || strlen(preg_replace('/\D/', '', $phone) ?? '') < 7
) {
    respondStudentProfile(false, 'Enter a valid phone number between 7 and 20 characters.', 422);
}

if (
    strlen($emergencyContact) > 20
    || ($emergencyContact !== '' && (
        !preg_match('/^[0-9+().\-\s]{7,20}$/', $emergencyContact)
        || strlen(preg_replace('/\D/', '', $emergencyContact) ?? '') < 7
    ))
) {
    respondStudentProfile(false, 'Enter a valid emergency contact number or leave it blank.', 422);
}

if (strlen($addressLine1) > 150 || strlen($addressLine2) > 150 || strlen($city) > 100 || strlen($state) > 75 || strlen($country) > 50) {
    respondStudentProfile(false, 'One or more address fields exceed the allowed length.', 422);
}

$hasAddress = $addressLine1 !== '' || $addressLine2 !== '' || $city !== '' || $state !== '' || $country !== '';
if ($removeAddress && $hasAddress) {
    respondStudentProfile(false, 'Clear the address fields before selecting remove address.', 422);
}
$addressIds = null;
if ($hasAddress && !$removeAddress) {
    if ($addressLine1 === '' || $city === '' || $state === '' || $country === '') {
        respondStudentProfile(false, 'For an address, enter address line 1, city, state, and country.', 422);
    }

    try {
        $addressResult = Database::search(
            'SELECT ci.id AS city_id, st.id AS state_id, co.id AS country_id
             FROM city ci
             INNER JOIN state st ON st.id = ci.state_id
             INNER JOIN country co ON co.id = st.country_id
             WHERE LOWER(ci.city) = LOWER(?)
                AND LOWER(st.state) = LOWER(?)
                AND LOWER(co.country) = LOWER(?)
             LIMIT 1',
            [$city, $state, $country]
        );
        $addressIds = $addressResult->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $error) {
        error_log('Student profile address lookup failed: ' . $error->getMessage());
        respondStudentProfile(false, 'Address details could not be validated right now.', 503);
    }

    if (!$addressIds) {
        respondStudentProfile(false, 'Choose a city, state, and country that match the institute address records.', 422);
    }
}

$uploadedFile = $_FILES['profile_photo'] ?? null;
$newPhotoPath = null;
$uploadAbsolutePath = null;

if (is_array($uploadedFile) && (int) ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $uploadError = (int) ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError !== UPLOAD_ERR_OK) {
        $status = in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 413 : 422;
        respondStudentProfile(false, 'The profile photo could not be uploaded. Choose an image no larger than 1 MB.', $status);
    }

    if (
        !isset($uploadedFile['tmp_name'], $uploadedFile['size'])
        || !is_uploaded_file((string) $uploadedFile['tmp_name'])
        || (int) $uploadedFile['size'] < 1
        || (int) $uploadedFile['size'] > 1048576
    ) {
        respondStudentProfile(false, 'Choose a valid profile photo no larger than 1 MB.', 422);
    }

    $imageInfo = @getimagesize((string) $uploadedFile['tmp_name']);
    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file((string) $uploadedFile['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (
        !is_array($imageInfo)
        || !isset($extensions[$mimeType])
        || (int) ($imageInfo[0] ?? 0) < 1
        || (int) ($imageInfo[1] ?? 0) < 1
        || (int) $imageInfo[0] * (int) $imageInfo[1] > 25000000
    ) {
        respondStudentProfile(false, 'Upload a valid JPG, PNG, or WEBP image.', 415);
    }

    $uploadDirectory = __DIR__ . '/../uploads/profile-photos';
    if (!is_dir($uploadDirectory) && !@mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
        error_log('Student profile photo directory could not be created.');
        respondStudentProfile(false, 'Profile photo storage is unavailable right now.', 503);
    }

    $fileName = bin2hex(random_bytes(20)) . '.' . $extensions[$mimeType];
    $uploadAbsolutePath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
    if (!move_uploaded_file((string) $uploadedFile['tmp_name'], $uploadAbsolutePath)) {
        error_log('Student profile photo could not be moved into private upload storage.');
        respondStudentProfile(false, 'The profile photo could not be saved.', 500);
    }
    $newPhotoPath = 'uploads/profile-photos/' . $fileName;
}

$connection = null;
$oldPhotoPath = studentSafeProfilePhotoUrl($student['profile_photo_url'] ?? null);
$photoPath = $newPhotoPath ?? ($removePhoto ? null : ($student['profile_photo_url'] ?? null));

try {
    $connection = Database::getConnection();
    $connection->beginTransaction();
    Database::iud('UPDATE users SET phone = ?, profile_photo_url = ? WHERE id = ?', [
        $phone,
        $photoPath,
        (int) $student['user_id'],
    ]);
    Database::iud('UPDATE student_profiles SET emergency_contact = ? WHERE id = ?', [
        $emergencyContact,
        (int) $student['student_profile_id'],
    ]);

    if ($removeAddress) {
        $addressId = Database::search(
            'SELECT id FROM user_address WHERE users_id = ? ORDER BY id DESC LIMIT 1',
            [(int) $student['user_id']]
        )->fetchColumn();
        if ($addressId !== false) {
            Database::iud(
                'DELETE FROM user_address WHERE id = ? AND users_id = ?',
                [(int) $addressId, (int) $student['user_id']]
            );
        }
    } elseif ($hasAddress) {
        $addressRow = Database::search(
            'SELECT id FROM user_address WHERE users_id = ? ORDER BY id DESC LIMIT 1',
            [(int) $student['user_id']]
        )->fetchColumn();

        if ($addressRow) {
            Database::iud(
                'UPDATE user_address
                 SET address_line1 = ?, address_line2 = ?, city_id = ?, state_id = ?, country_id = ?
                 WHERE id = ? AND users_id = ?',
                [
                    $addressLine1,
                    $addressLine2,
                    (int) $addressIds['city_id'],
                    (int) $addressIds['state_id'],
                    (int) $addressIds['country_id'],
                    (int) $addressRow,
                    (int) $student['user_id'],
                ]
            );
        } else {
            Database::iud(
                'INSERT INTO user_address (users_id, address_line1, address_line2, city_id, state_id, country_id)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [
                    (int) $student['user_id'],
                    $addressLine1,
                    $addressLine2,
                    (int) $addressIds['city_id'],
                    (int) $addressIds['state_id'],
                    (int) $addressIds['country_id'],
                ]
            );
        }
    }

    $connection->commit();
} catch (Throwable $error) {
    if ($connection instanceof PDO && $connection->inTransaction()) {
        $connection->rollBack();
    }
    if ($uploadAbsolutePath && is_file($uploadAbsolutePath) && !unlink($uploadAbsolutePath)) {
        error_log('Failed to remove a profile photo after profile update rollback.');
    }
    error_log('Student profile update failed: ' . $error->getMessage());
    respondStudentProfile(false, 'Your profile could not be saved right now. Please try again later.', 500);
}

if (($removePhoto || $newPhotoPath !== null) && $oldPhotoPath && $oldPhotoPath !== $newPhotoPath) {
    $oldPhotoAbsolutePath = __DIR__ . '/../' . $oldPhotoPath;
    if (is_file($oldPhotoAbsolutePath) && !unlink($oldPhotoAbsolutePath)) {
        error_log('Old student profile photo could not be removed after replacement.');
    }
}

respondStudentProfile(true, 'Your profile has been saved.', 200, studentSafeProfilePhotoUrl($photoPath));
