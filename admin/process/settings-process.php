<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function respondSettings(bool $success, string $message, array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message] + $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function settingsPostValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function settingsTextLength(string $value): int
{
    if (preg_match_all('/./us', $value, $matches) === false) {
        return PHP_INT_MAX;
    }

    return count($matches[0]);
}

function getAdminCredential(mysqli $connection, int $adminId): ?array
{
    $statement = $connection->prepare(
        'SELECT c.id, c.password_hash
         FROM user_credential AS c
         INNER JOIN admin_profiles AS ap ON ap.users_id = c.users_id
         WHERE c.users_id = ?
         LIMIT 1'
    );
    $statement->bind_param('i', $adminId);
    $statement->execute();
    $credential = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();

    return $credential;
}

function verifyAdminPassword(array $credential, string $password): bool
{
    $storedPassword = (string) $credential['password_hash'];
    $passwordInfo = password_get_info($storedPassword);
    $usesPasswordHash = ($passwordInfo['algoName'] ?? 'unknown') !== 'unknown';

    return $usesPasswordHash
        ? password_verify($password, $storedPassword)
        : hash_equals($storedPassword, $password);
}

if (!isset($_SESSION['admin_id'])) {
    respondSettings(false, 'Administrator sign-in is required.', [], 401);
}

require_once __DIR__ . '/../../config/connection.php';
$adminId = (int) $_SESSION['admin_id'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    try {
        $connection = Database::getConnection();
        $statement = $connection->prepare(
            'SELECT u.first_name, u.last_name, u.email, u.phone
             FROM users AS u
             INNER JOIN admin_profiles AS ap ON ap.users_id = u.id
             WHERE u.id = ?
             LIMIT 1'
        );
        $statement->bind_param('i', $adminId);
        $statement->execute();
        $profile = $statement->get_result()->fetch_assoc();
        $statement->close();

        if (!$profile) {
            respondSettings(false, 'Administrator account not found.', [], 401);
        }

        $csrfToken = (string) ($_SESSION['csrf_token'] ?? '');
        if ($csrfToken === '') {
            $csrfToken = bin2hex(random_bytes(32));
            $_SESSION['csrf_token'] = $csrfToken;
        }

        respondSettings(true, 'Settings loaded.', [
            'profile' => [
                'firstName' => (string) $profile['first_name'],
                'lastName' => (string) $profile['last_name'],
                'email' => (string) $profile['email'],
                'phone' => (string) ($profile['phone'] ?? ''),
            ],
            'databaseStatus' => 'Connected',
            'timezone' => date_default_timezone_get(),
            'csrfToken' => $csrfToken,
        ]);
    } catch (Throwable $error) {
        error_log('Administrator settings lookup failed: ' . $error->getMessage());
        respondSettings(false, 'Settings could not be loaded. Please try again.', [], 500);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: GET, POST');
    respondSettings(false, 'Method not allowed.', [], 405);
}

$submittedToken = settingsPostValue('csrf_token');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    respondSettings(false, 'Your session validation failed. Refresh the page and try again.', [], 403);
}

$action = settingsPostValue('action');
try {
    $connection = Database::getConnection();

    if ($action === 'profile') {
        $firstName = settingsPostValue('first_name');
        $lastName = settingsPostValue('last_name');
        $email = settingsPostValue('email');
        $phone = settingsPostValue('phone');
        $currentPassword = (string) ($_POST['current_password'] ?? '');

        if (
            $firstName === ''
            || $lastName === ''
            || $email === ''
            || settingsTextLength($firstName) > 50
            || settingsTextLength($lastName) > 50
            || strlen($email) > 150
            || strlen($phone) > 20
            || preg_match('//u', $firstName . $lastName . $email . $phone) !== 1
            || preg_match('/[\x00-\x1F\x7F]/u', $firstName . $lastName . $email . $phone) === 1
            || ($phone !== '' && preg_match('/^[0-9+().\- ]{1,20}$/D', $phone) !== 1)
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            respondSettings(false, 'Enter valid first name, last name, email, and phone details.', [], 422);
        }

        $currentStatement = $connection->prepare('SELECT email FROM users WHERE id = ? LIMIT 1');
        $currentStatement->bind_param('i', $adminId);
        $currentStatement->execute();
        $currentProfile = $currentStatement->get_result()->fetch_assoc();
        $currentStatement->close();
        if (!$currentProfile) {
            respondSettings(false, 'Administrator account not found.', [], 401);
        }

        $duplicateStatement = $connection->prepare(
            'SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id <> ? LIMIT 1'
        );
        $duplicateStatement->bind_param('si', $email, $adminId);
        $duplicateStatement->execute();
        $duplicateEmail = $duplicateStatement->get_result()->fetch_assoc();
        $duplicateStatement->close();
        if ($duplicateEmail) {
            respondSettings(false, 'That email address is already in use.', [], 409);
        }

        if (strcasecmp((string) $currentProfile['email'], $email) !== 0) {
            $credential = getAdminCredential($connection, $adminId);
            if (!$credential || $currentPassword === '' || !verifyAdminPassword($credential, $currentPassword)) {
                respondSettings(false, 'Enter your current password to change your email address.', [], 403);
            }
        }

        $statement = $connection->prepare(
            'UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ? WHERE id = ?'
        );
        $statement->bind_param('ssssi', $firstName, $lastName, $email, $phone, $adminId);
        $statement->execute();
        $statement->close();
        $_SESSION['admin_email'] = $email;

        respondSettings(true, 'Administrator profile updated.', [
            'profile' => [
                'firstName' => $firstName,
                'lastName' => $lastName,
                'email' => $email,
                'phone' => $phone,
            ],
        ]);
    }

    if ($action === 'password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmation = (string) ($_POST['confirm_password'] ?? '');

        if ($currentPassword === '') {
            respondSettings(false, 'Enter your current password.', [], 422);
        }
        if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
            respondSettings(false, 'The new password must contain between 8 and 72 bytes.', [], 422);
        }
        if (!preg_match('/[A-Z]/', $newPassword) || !preg_match('/[\d\p{P}\p{S}]/u', $newPassword)) {
            respondSettings(false, 'The new password must include an uppercase letter and a number or symbol.', [], 422);
        }
        if (!hash_equals($newPassword, $confirmation)) {
            respondSettings(false, 'The new passwords do not match.', [], 422);
        }

        $credential = getAdminCredential($connection, $adminId);
        if (!$credential || !verifyAdminPassword($credential, $currentPassword)) {
            respondSettings(false, 'The current password is incorrect.', [], 403);
        }

        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            error_log('Administrator settings password hashing failed.');
            respondSettings(false, 'The password could not be updated. Please try again.', [], 500);
        }

        $credentialId = (int) $credential['id'];
        $statement = $connection->prepare('UPDATE user_credential SET password_hash = ? WHERE id = ?');
        $statement->bind_param('si', $passwordHash, $credentialId);
        $statement->execute();
        $updated = $statement->affected_rows === 1;
        $statement->close();
        if (!$updated) {
            respondSettings(false, 'The password could not be updated. Please try again.', [], 500);
        }

        session_regenerate_id(true);
        respondSettings(true, 'Administrator password updated.');
    }

    respondSettings(false, 'Choose a valid settings action.', [], 422);
} catch (Throwable $error) {
    error_log('Administrator settings update failed: ' . $error->getMessage());
    respondSettings(false, 'Settings could not be saved. Please try again.', [], 500);
}
