<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/connection.php';

function forgotPasswordRespond(bool $success, string $message, int $status = 200): never
{
    http_response_code($status);
    echo json_encode([
        'success' => $success,
        'message' => $message,
    ], JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    forgotPasswordRespond(false, 'Method not allowed.', 405);
}

$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = (string) ($_SESSION['student_reset_csrf'] ?? '');
if (!is_string($submittedToken) || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    forgotPasswordRespond(false, 'Your session expired. Please reopen password recovery.', 403);
}

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    forgotPasswordRespond(false, 'Enter a valid university email address.', 422);
}

try {
    $result = Database::search(
        "SELECT u.id, u.email, c.id AS credential_id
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
    error_log('Forgot-password student lookup failed: ' . $error->getMessage());
    forgotPasswordRespond(false, 'Unable to send reset instructions right now. Please try again later.', 500);
}

$genericMessage = 'If this student account exists, reset instructions were sent to the university email.';

if ($student) {
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $randomBytes = random_bytes(8);
    $code = '';
    for ($index = 0; $index < 8; $index += 1) {
        $code .= $characters[ord($randomBytes[$index]) % strlen($characters)];
    }

    $expires = time() + (30 * 60);
    $payload = strtolower($email) . '|' . $expires;
    $secret = PASSWORD_RESET_SECRET;
    $token = rtrim(strtr(base64_encode(substr(hash_hmac('sha256', $payload, $secret, true), 0, 10)), '+/', '-_'), '=');

    try {
        $credentialId = (int) $student['credential_id'];
        Database::iud(
            'UPDATE user_credential SET verify_code = ? WHERE id = ?',
            'si',
            [$code, $credentialId]
        );
    } catch (Throwable $error) {
        error_log('Forgot-password code storage failed: ' . $error->getMessage());
        forgotPasswordRespond(false, 'Unable to send reset instructions right now. Please try again later.', 500);
    }

    $scheme = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    ) ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $studentDirectory = dirname($scriptDirectory);
    $resetUrl = $scheme . '://' . $host
        . $studentDirectory . '/resetPassword.php'
        . '?email=' . rawurlencode($email)
        . '&expires=' . $expires
        . '&token=' . rawurlencode($token);

    $subject = 'Yorkshire Institute student password reset';
    $body = "A password reset was requested for your Yorkshire Institute student account.\n\n"
        . "Open this secure reset link within 30 minutes:\n" . $resetUrl . "\n\n"
        . "After opening the link, enter the 8-character verification code from this email.\n"
        . "Verification code: " . $code . "\n\n"
        . "If you did not request this reset, ignore this email.";
    $headers = [
        'From: Yorkshire Institute <no-reply@yorkshire.edu>',
        'Reply-To: support@yorkshire-institute.example',
        'Content-Type: text/plain; charset=UTF-8',
    ];

    $sent = @mail($email, $subject, $body, implode("\r\n", $headers));
    if (!$sent) {
        error_log('Password reset email delivery failed for student email: ' . $email);
    }
}

forgotPasswordRespond(true, $genericMessage);
