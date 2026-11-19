<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../../config/connection.php';

function respond(bool $success, string $message, string $redirect = '', int $status = 200): never
{
    http_response_code($status);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'redirect' => $redirect,
    ], JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(false, 'Method not allowed.', '', 405);
}

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$remember = in_array((string) ($_POST['remember'] ?? '0'), ['1', 'on', 'true'], true);

if ($email === '' || $password === '') {
    respond(false, 'Please enter your email and password.', '', 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Please enter a valid email address.', '', 422);
}

try {
    $result = Database::search(
        "SELECT u.id, u.email, c.id AS credential_id, c.password_hash,
                sp.id AS student_profile_id, sp.student_number
         FROM users AS u
         INNER JOIN user_credential AS c ON c.users_id = u.id
         INNER JOIN student_profiles AS sp ON sp.users_id = u.id
         INNER JOIN status AS s ON s.id = u.status_id
         WHERE u.email = ? AND s.status = 'active'
         LIMIT 1",
        's',
        [$email]
    );
    $student = $result->fetch_assoc();
} catch (Throwable $error) {
    error_log('Student sign-in database error: ' . $error->getMessage());
    respond(false, 'Unable to sign in right now. Please try again later.', '', 500);
}

if (!$student) {
    respond(false, 'Incorrect email or password.', '', 401);
}

$storedPassword = (string) $student['password_hash'];
$passwordInfo = password_get_info($storedPassword);
$usesPasswordHash = ($passwordInfo['algoName'] ?? 'unknown') !== 'unknown';
$passwordIsValid = $usesPasswordHash
    ? password_verify($password, $storedPassword)
    : hash_equals($storedPassword, $password);

if (!$passwordIsValid) {
    respond(false, 'Incorrect email or password.', '', 401);
}

// Upgrade legacy plaintext credentials and outdated password hashes after login.
if (!$usesPasswordHash || password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
    $newHash = password_hash($password, PASSWORD_DEFAULT);

    if ($newHash !== false) {
        try {
            Database::iud(
                'UPDATE user_credential SET password_hash = ? WHERE id = ?',
                'si',
                [$newHash, (int) $student['credential_id']]
            );
        } catch (Throwable $error) {
            error_log('Student password rehash failed: ' . $error->getMessage());
        }
    }
}

$thirtyDays = 60 * 60 * 24 * 30;
$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

ini_set('session.gc_maxlifetime', (string) $thirtyDays);
session_set_cookie_params([
    'lifetime' => $remember ? $thirtyDays : 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
session_regenerate_id(true);

$_SESSION['student_id'] = (int) $student['id'];
$_SESSION['student_profile_id'] = (int) $student['student_profile_id'];
$_SESSION['student_number'] = (string) $student['student_number'];
$_SESSION['student_email'] = (string) $student['email'];
$_SESSION['remember'] = $remember;

respond(true, 'Sign-in successful.', '../transition.php?to=student-dashboard');
