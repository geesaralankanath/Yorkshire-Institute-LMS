<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/connection.php';

function respondForgotPassword(bool $success, string $message, int $status = 200): never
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
    respondForgotPassword(false, 'Method not allowed.', 405);
}

$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = (string) ($_SESSION['admin_reset_csrf'] ?? '');
if (!is_string($submittedToken) || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    respondForgotPassword(false, 'Your session expired. Please reopen password recovery.', 403);
}

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
    respondForgotPassword(false, 'Enter a valid administrator email address.', 422);
}

$now = time();
$lastRequest = (int) ($_SESSION['admin_reset_last_request'] ?? 0);
if ($lastRequest > 0 && $now - $lastRequest < 60) {
    respondForgotPassword(false, 'Please wait a minute before requesting another reset email.', 429);
}
$_SESSION['admin_reset_last_request'] = $now;

$mailConfigPath = __DIR__ . '/../../config/mail.php';
if (!is_file($mailConfigPath)) {
    error_log('Administrator password reset mail configuration file is missing.');
    respondForgotPassword(false, 'Password reset email service is not configured. Please contact the system administrator.', 503);
}

try {
    $mailConfig = require $mailConfigPath;
} catch (Throwable $error) {
    error_log('Administrator password reset mail configuration could not be loaded: ' . $error->getMessage());
    respondForgotPassword(false, 'Password reset email service is not configured. Please contact the system administrator.', 503);
}

if (!is_array($mailConfig)) {
    error_log('Administrator password reset mail configuration must return an array.');
    respondForgotPassword(false, 'Password reset email service is not configured. Please contact the system administrator.', 503);
}

$smtpHost = trim((string) ($mailConfig['smtpHost'] ?? ''));
$smtpPort = filter_var($mailConfig['smtpPort'] ?? null, FILTER_VALIDATE_INT);
$smtpUsername = trim((string) ($mailConfig['smtpUsername'] ?? ''));
$smtpPassword = preg_replace('/\s+/', '', trim((string) ($mailConfig['smtpAppPassword'] ?? ''))) ?? '';
$fromName = trim((string) ($mailConfig['fromName'] ?? ''));
$resetSecret = (string) ($mailConfig['adminPasswordResetSecret'] ?? '');
$configuredBaseUrl = rtrim(trim((string) ($mailConfig['appBaseUrl'] ?? '')), '/');
$baseUrlParts = parse_url($configuredBaseUrl);
$isValidBaseUrl = is_array($baseUrlParts)
    && isset($baseUrlParts['scheme'], $baseUrlParts['host'])
    && in_array(strtolower($baseUrlParts['scheme']), ['http', 'https'], true)
    && !array_key_exists('user', $baseUrlParts)
    && !array_key_exists('pass', $baseUrlParts)
    && !array_key_exists('query', $baseUrlParts)
    && !array_key_exists('fragment', $baseUrlParts);
$isLocalHttp = $isValidBaseUrl
    && strtolower((string) $baseUrlParts['scheme']) === 'http'
    && in_array(strtolower((string) $baseUrlParts['host']), ['localhost', '127.0.0.1', '::1'], true);

if (
    !filter_var($smtpUsername, FILTER_VALIDATE_EMAIL)
    || $smtpPassword === ''
    || $smtpHost === ''
    || $smtpPort === false
    || $smtpPort < 1
    || $smtpPort > 65535
    || $fromName === ''
    || strlen($resetSecret) < 32
    || !$isValidBaseUrl
    || (strtolower((string) ($baseUrlParts['scheme'] ?? '')) !== 'https' && !$isLocalHttp)
) {
    error_log('Administrator password reset PHP mail settings are incomplete or invalid.');
    respondForgotPassword(false, 'Password reset email service is not configured. Please contact the system administrator.', 503);
}

try {
    $result = Database::search(
        "SELECT u.id AS user_id, u.email, c.id AS credential_id
         FROM users AS u
         INNER JOIN user_credential AS c ON c.users_id = u.id
         INNER JOIN admin_profiles AS ap ON ap.users_id = u.id
         INNER JOIN status AS s ON s.id = u.status_id
         WHERE LOWER(u.email) = ? AND s.status = 'active'
         LIMIT 1",
        's',
        [$email]
    );
    $admin = $result->fetch_assoc();
} catch (Throwable $error) {
    error_log('Administrator password reset account lookup failed: ' . $error->getMessage());
    respondForgotPassword(false, 'Unable to process the password reset request right now. Please try again later.', 500);
}

$genericMessage = 'If an active administrator account matches that email, a password reset email will be sent shortly.';
if (!$admin) {
    respondForgotPassword(true, $genericMessage);
}

try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $code = '';
        for ($index = 0; $index < 8; $index += 1) {
            $code .= $characters[random_int(0, strlen($characters) - 1)];
        }
    } while (!preg_match('/^(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{8}$/', $code));

    $expires = $now + (30 * 60);
    $payload = strtolower($email) . '|' . $expires;
    $token = hash_hmac('sha256', $payload, $resetSecret);
    $resetUrl = $configuredBaseUrl . '/admin/resetPassword.php'
        . '?email=' . rawurlencode($email)
        . '&expires=' . $expires
        . '&token=' . rawurlencode($token);

    $saved = Database::iud(
        'UPDATE user_credential SET verify_code = ? WHERE id = ?',
        'si',
        [$code, (int) $admin['credential_id']]
    );
    if (!$saved) {
        throw new RuntimeException('Unable to save administrator verification code.');
    }

    $escapedResetUrl = htmlspecialchars($resetUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $escapedCode = htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $year = date('Y');
    $htmlBody = '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Administrator password reset</title></head>'
        . '<body style="margin:0;padding:0;background:#f2f5f8;font-family:Arial,Helvetica,sans-serif;color:#243746;">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f2f5f8;padding:32px 12px;">'
        . '<tr><td align="center"><table role="presentation" width="600" cellspacing="0" cellpadding="0" style="width:100%;max-width:600px;background:#ffffff;border:1px solid #e1e8ed;border-radius:14px;overflow:hidden;">'
        . '<tr><td style="padding:26px 32px;background:#0a3554;color:#ffffff;">'
        . '<p style="margin:0 0 8px;color:#e7bd58;font-size:11px;font-weight:bold;letter-spacing:2px;">YORKSHIRE INSTITUTE</p>'
        . '<h1 style="margin:0;font-size:24px;line-height:1.3;">Administrator account recovery</h1>'
        . '</td></tr><tr><td style="padding:32px;">'
        . '<p style="margin:0 0 14px;font-size:15px;line-height:1.6;">We received a request to reset the password for your administrator account.</p>'
        . '<p style="margin:0 0 22px;color:#647583;font-size:13px;line-height:1.6;">First open the secure link below. Then enter this one-time verification code to continue.</p>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 24px;background:#f4f7f9;border:1px solid #e2e9ee;border-radius:10px;">'
        . '<tr><td align="center" style="padding:20px 12px;"><p style="margin:0 0 10px;color:#6b7c88;font-size:10px;font-weight:bold;letter-spacing:1.5px;">YOUR VERIFICATION CODE</p>'
        . '<p style="margin:0;color:#0a3554;font-family:Consolas,\'Courier New\',monospace;font-size:28px;font-weight:bold;letter-spacing:7px;">'
        . $escapedCode . '</p></td></tr></table>'
        . '<table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 auto 22px;"><tr><td align="center" style="border-radius:7px;background:#0a5b84;">'
        . '<a href="' . $escapedResetUrl . '" style="display:inline-block;padding:14px 24px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:bold;">Open secure password reset</a>'
        . '</td></tr></table>'
        . '<p style="margin:0 0 12px;color:#647583;font-size:12px;line-height:1.6;">This link and code expire in 30 minutes. For your security, do not share the code with anyone.</p>'
        . '<p style="margin:0;color:#647583;font-size:12px;line-height:1.6;">If you did not request this change, you can ignore this email. Your password will remain unchanged.</p>'
        . '<hr style="margin:26px 0 18px;border:0;border-top:1px solid #e7edf1;">'
        . '<p style="margin:0;color:#8795a0;font-size:11px;line-height:1.6;">If the button does not work, copy this link into your browser:<br>'
        . '<a href="' . $escapedResetUrl . '" style="color:#0a5b84;word-break:break-all;">' . $escapedResetUrl . '</a></p>'
        . '</td></tr><tr><td align="center" style="padding:18px 24px;background:#f8fafb;color:#8795a0;font-size:10px;">'
        . 'YORKSHIRE INSTITUTE OF MANAGEMENT &nbsp;&bull;&nbsp; ' . $year . '<br>Automated security message — please do not reply.'
        . '</td></tr></table></td></tr></table></body></html>';

    $textBody = "Yorkshire Institute administrator password reset\n\n"
        . "Open this secure link within 30 minutes:\n" . $resetUrl . "\n\n"
        . "Verification code: " . $code . "\n\n"
        . "If you did not request this change, ignore this email.";

    $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = $smtpHost;
    $mailer->SMTPAuth = true;
    $mailer->Username = $smtpUsername;
    $mailer->Password = $smtpPassword;
    $mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mailer->Port = $smtpPort;
    $mailer->Timeout = 15;
    $mailer->CharSet = PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
    $mailer->setFrom($smtpUsername, $fromName . ' No Reply');
    $mailer->addAddress((string) $admin['email']);
    $mailer->isHTML(true);
    $mailer->Subject = 'Your administrator password reset link';
    $mailer->Body = $htmlBody;
    $mailer->AltBody = $textBody;
    $mailer->send();
} catch (Throwable $error) {
    if (isset($code, $admin['user_id'])) {
        try {
            Database::iud(
                'UPDATE user_credential SET verify_code = NULL WHERE users_id = ? AND verify_code = ?',
                'is',
                [(int) $admin['user_id'], $code]
            );
        } catch (Throwable $cleanupError) {
            error_log('Administrator password reset code cleanup failed: ' . $cleanupError->getMessage());
        }
    }

    error_log('Administrator password reset email dispatch failed: ' . $error->getMessage());
    respondForgotPassword(false, 'Unable to send the reset email right now. Please try again later.', 503);
}

respondForgotPassword(true, $genericMessage);
