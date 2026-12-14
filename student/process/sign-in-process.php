<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../auth.php';

function respondStudentSignIn(bool $success, string $message, string $redirect = '', int $status = 200): never
{
    studentRespondJson([
        'success' => $success,
        'message' => $message,
        'redirect' => $redirect,
    ], $status, 'Student sign-in');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respondStudentSignIn(false, 'Method not allowed.', '', 405);
}

$remember = in_array((string) ($_POST['remember'] ?? '0'), ['1', 'on', 'true'], true);
if (!$remember) {
    studentSetRememberMeCookie(false);
    unset($_COOKIE['student_remember']);
}
studentStartSession($remember);

if (!studentValidateCsrfToken($_POST['csrf_token'] ?? null, 'student_login_csrf')) {
    respondStudentSignIn(false, 'Your sign-in page expired. Refresh and try again.', '', 403);
}

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    respondStudentSignIn(false, 'Please enter your email and password.', '', 422);
}

if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) > 1024) {
    respondStudentSignIn(false, 'Please enter a valid email address and password.', '', 422);
}

try {
    $student = studentFindByEmail($email);
} catch (Throwable $error) {
    error_log('Student sign-in database error: ' . $error->getMessage());
    respondStudentSignIn(false, 'Unable to sign in right now. Please try again later.', '', 503);
}

if (!$student) {
    respondStudentSignIn(false, 'Incorrect email or password.', '', 401);
}

$storedPassword = (string) $student['password_hash'];
$passwordInfo = password_get_info($storedPassword);
$usesPasswordHash = ($passwordInfo['algoName'] ?? 'unknown') !== 'unknown';
$passwordIsValid = $usesPasswordHash
    ? password_verify($password, $storedPassword)
    : hash_equals($storedPassword, $password);

if (!$passwordIsValid) {
    respondStudentSignIn(false, 'Incorrect email or password.', '', 401);
}

if (!$usesPasswordHash || password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
    $newHash = password_hash($password, PASSWORD_DEFAULT);

    if ($newHash !== false) {
        try {
            $passwordUpdated = Database::iud(
                'UPDATE user_credential SET password_hash = ? WHERE id = ?',
                [$newHash, (int) $student['credential_id']]
            );
            if ($passwordUpdated) {
                $student['password_hash'] = $newHash;
                $updatedCredential = Database::search(
                    'SELECT updated_at FROM user_credential WHERE id = ?',
                    [(int) $student['credential_id']]
                )->fetchColumn();
                if (is_string($updatedCredential)) {
                    $student['credential_updated_at'] = $updatedCredential;
                }
            }
        } catch (Throwable $error) {
            error_log('Student password rehash failed: ' . $error->getMessage());
        }
    }
}

$_SESSION = [];
session_regenerate_id(true);
studentSetRememberMeCookie($remember);
$_SESSION['student_id'] = (int) $student['user_id'];
$_SESSION['student_profile_id'] = (int) $student['student_profile_id'];
$_SESSION['credential_updated_at'] = (string) $student['credential_updated_at'];
$_SESSION['credential_hash'] = hash('sha256', (string) $student['password_hash']);
$_SESSION['student_csrf'] = bin2hex(random_bytes(32));

respondStudentSignIn(true, 'Sign-in successful.', '../transition.php?to=student-dashboard');
