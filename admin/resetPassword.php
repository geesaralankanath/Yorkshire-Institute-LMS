<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/connection.php';

$feedback = '';
$feedbackIsError = false;
$resetEmail = strtolower(trim((string) ($_GET['email'] ?? '')));
$resetEmail = filter_var($resetEmail, FILTER_VALIDATE_EMAIL) ? $resetEmail : '';
$expiresValue = filter_var($_GET['expires'] ?? null, FILTER_VALIDATE_INT);
$expires = $expiresValue === false || $expiresValue === null ? 0 : (int) $expiresValue;
$submittedToken = trim((string) ($_GET['token'] ?? ''));
$resetSecret = '';
$resetLinkValid = false;
$codeVerified = false;
$passwordResetComplete = false;

$csrfToken = $_SESSION['admin_reset_csrf'] ?? '';
if (!is_string($csrfToken) || strlen($csrfToken) < 32) {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['admin_reset_csrf'] = $csrfToken;
}

try {
    $mailConfig = require __DIR__ . '/../config/mail.php';
    $resetSecret = is_array($mailConfig) ? (string) ($mailConfig['adminPasswordResetSecret'] ?? '') : '';
} catch (Throwable $error) {
    error_log('Administrator password reset configuration could not be loaded.');
}

$now = time();
if (
    $resetEmail !== ''
    && $expires > $now
    && $expires <= $now + (30 * 60)
    && $submittedToken !== ''
    && strlen($resetSecret) >= 32
) {
    $payload = $resetEmail . '|' . $expires;
    $expectedToken = hash_hmac('sha256', $payload, $resetSecret);
    $resetLinkValid = hash_equals($expectedToken, $submittedToken);
}

$verificationKey = hash('sha256', $resetEmail . '|' . $expires . '|' . $submittedToken);

function findResetAdmin(string $email): ?array
{
    $result = Database::search(
        "SELECT u.id AS user_id, u.email, c.verify_code
         FROM users AS u
         INNER JOIN user_credential AS c ON c.users_id = u.id
         INNER JOIN admin_profiles AS ap ON ap.users_id = u.id
         INNER JOIN status AS s ON s.id = u.status_id
         WHERE LOWER(u.email) = ? AND s.status = 'active'
         LIMIT 1",
        's',
        [$email]
    );
    return $result->fetch_assoc() ?: null;
}

if ($resetLinkValid) {
    $codeVerified = ($_SESSION['admin_reset_verified'] ?? '') === $verificationKey
        && is_string($_SESSION['admin_reset_code_hash'] ?? null);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $resetLinkValid) {
    $postedCsrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($postedCsrfToken) || !hash_equals($csrfToken, $postedCsrfToken)) {
        $feedback = 'Your session expired. Reload this reset link and try again.';
        $feedbackIsError = true;
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'verify_code') {
            $code = strtoupper(trim((string) ($_POST['verification_code'] ?? '')));
            $attemptState = $_SESSION['admin_reset_attempts'] ?? [];
            if (!is_array($attemptState) || ($attemptState['key'] ?? '') !== $verificationKey) {
                $attemptState = ['key' => $verificationKey, 'count' => 0];
            }

            if ((int) ($attemptState['count'] ?? 0) >= 5) {
                $feedback = 'Too many verification attempts. Request a new reset email and use its code.';
                $feedbackIsError = true;
            } elseif (!preg_match('/^(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{8}$/', $code)) {
                $attemptState['count'] = (int) $attemptState['count'] + 1;
                $_SESSION['admin_reset_attempts'] = $attemptState;
                $feedback = 'Enter an 8-character code containing uppercase letters and numbers.';
                $feedbackIsError = true;
            } else {
                try {
                    $admin = findResetAdmin($resetEmail);
                    $attemptState['count'] = (int) $attemptState['count'] + 1;
                    $_SESSION['admin_reset_attempts'] = $attemptState;
                    $storedCode = (string) ($admin['verify_code'] ?? '');

                    if (!$admin || $storedCode === '' || !hash_equals($storedCode, $code)) {
                        $feedback = 'The verification code is incorrect or expired.';
                        $feedbackIsError = true;
                    } else {
                        $_SESSION['admin_reset_verified'] = $verificationKey;
                        $_SESSION['admin_reset_code_hash'] = hash('sha256', $code);
                        $codeVerified = true;
                        $feedback = 'Email and code verified. You can now create a new password.';
                    }
                } catch (Throwable $error) {
                    error_log('Administrator password reset code lookup failed: ' . $error->getMessage());
                    $feedback = 'The code could not be checked right now. Please try again.';
                    $feedbackIsError = true;
                }
            }
        } elseif ($action === 'reset_password') {
            if (!$codeVerified) {
                $feedback = 'Verify your email and code again before resetting the password.';
                $feedbackIsError = true;
            } else {
                $password = (string) ($_POST['new_password'] ?? '');
                $confirmation = (string) ($_POST['confirm_password'] ?? '');

                if (strlen($password) < 8 || strlen($password) > 1024) {
                    $feedback = 'The new password must contain between 8 and 1024 characters.';
                    $feedbackIsError = true;
                } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[\d\p{P}\p{S}]/u', $password)) {
                    $feedback = 'The new password must contain a capital letter and a number or symbol.';
                    $feedbackIsError = true;
                } elseif (!hash_equals($password, $confirmation)) {
                    $feedback = 'The passwords do not match.';
                    $feedbackIsError = true;
                } else {
                    try {
                        $admin = findResetAdmin($resetEmail);
                        $storedCode = (string) ($admin['verify_code'] ?? '');
                        $verifiedCodeHash = (string) ($_SESSION['admin_reset_code_hash'] ?? '');
                        if (
                            !$admin
                            || $storedCode === ''
                            || $verifiedCodeHash === ''
                            || !hash_equals($verifiedCodeHash, hash('sha256', $storedCode))
                        ) {
                            throw new RuntimeException('Administrator reset verification is no longer valid.');
                        }

                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                        if ($passwordHash === false) {
                            throw new RuntimeException('Password hashing failed.');
                        }

                        $connection = Database::getConnection();
                        $statement = $connection->prepare(
                            "UPDATE user_credential AS c
                             INNER JOIN users AS u ON u.id = c.users_id
                             INNER JOIN admin_profiles AS ap ON ap.users_id = u.id
                             INNER JOIN status AS s ON s.id = u.status_id
                             SET c.password_hash = ?, c.verify_code = NULL
                             WHERE LOWER(u.email) = ? AND c.verify_code = ? AND s.status = 'active'"
                        );
                        $statement->bind_param('sss', $passwordHash, $resetEmail, $storedCode);
                        $statement->execute();
                        $updated = $statement->affected_rows === 1;
                        $statement->close();
                        if (!$updated) {
                            throw new RuntimeException('Administrator password update did not affect one account.');
                        }

                        unset(
                            $_SESSION['admin_reset_verified'],
                            $_SESSION['admin_reset_code_hash'],
                            $_SESSION['admin_reset_attempts']
                        );
                        $codeVerified = false;
                        $passwordResetComplete = true;
                        $feedback = 'Password reset successfully. You can now sign in.';
                    } catch (Throwable $error) {
                        error_log('Administrator password reset failed: ' . $error->getMessage());
                        $feedback = 'The password could not be changed right now. Please try again.';
                        $feedbackIsError = true;
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Password Reset | Yorkshire Institute</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <link rel="stylesheet" href="../styles.css">
    <script src="reset-password.js" defer></script>
</head>

<body class="reset-page">
    <main class="reset-layout admin-login-shell">
        <section class="reset-visual admin-visual" aria-label="Yorkshire Institute administration building">
            <div class="brand">
                <img src="../icons/Yorkshire-logo.png" alt="Yorkshire Institute Logo" width="120" height="120">
            </div>

            <div class="reset-visual-copy welcome-copy">
                <span class="admin-gateway-label">
                    <img src="../icons/shield-exclamation.png" alt="" aria-hidden="true" width="14" height="14">
                    SECURE ADMIN GATEWAY
                </span>
                <br><br>
                <h1>Managing Institutional<br>Excellence with Precision.</h1>
                <p>Verify your administrator email before creating a new password.</p>
            </div>

            <footer class="visual-footer">
                <span>&copy; 2026 Yorkshire Institute of Management</span>
                <a href="#">Privacy Policy</a>
                <a href="#">Support</a>
            </footer>
        </section>

        <section class="reset-panel admin-form-panel">
            <div class="reset-card">
                <span class="admin-form-eyebrow">ACCOUNT RECOVERY</span>
                <h2 class="mt-2">Admin Password Reset</h2>
                <p class="reset-intro">Complete both steps to regain access to your administrator account.</p>

                <?php if (!$passwordResetComplete): ?>
                <div class="admin-reset-steps" aria-label="Password reset steps">
                    <span class="<?= $codeVerified ? '' : 'is-active' ?>" data-reset-step-indicator="verify"><strong>1</strong> Verify email</span>
                    <span class="<?= $codeVerified ? 'is-active' : '' ?>" data-reset-step-indicator="password"><strong>2</strong> New password</span>
                </div>
                <?php endif; ?>

                <?php if ($feedback !== ''): ?>
                    <p id="adminResetFeedback" class="reset-feedback <?= $feedbackIsError ? 'reset-error' : '' ?>" role="<?= $feedbackIsError ? 'alert' : 'status' ?>" aria-live="polite"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></p>
                <?php else: ?>
                    <p id="adminResetFeedback" class="reset-feedback" role="status" aria-live="polite"></p>
                <?php endif; ?>

                <?php if ($passwordResetComplete): ?>
                    <p class="reset-intro">Your administrator password has been updated successfully.</p>
                    <a class="reset-submit reset-complete-button" href="signin.php">Return to Admin Sign-In</a>
                <?php elseif (!$resetLinkValid): ?>
                    <p class="reset-intro">This administrator password reset link is invalid or has expired.</p>
                    <p class="reset-feedback reset-error" role="alert">Request a new reset link from the administrator sign-in page.</p>
                <?php else: ?>
                <p class="reset-account-email">Reset account: <strong><?= htmlspecialchars($resetEmail, ENT_QUOTES, 'UTF-8') ?></strong></p>
                <section id="adminVerifyStep" data-reset-step="verify" <?= $codeVerified ? 'hidden' : '' ?>>
                    <p class="reset-intro">Enter the 8-character code sent to your administrator email. The code uses uppercase letters and numbers.</p>
                    <form id="adminResetCodeForm" method="POST" action="<?= htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8') ?>" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="verify_code">
                        <label for="adminResetCode">Verification Code</label>
                        <input id="adminResetCode" name="verification_code" type="text" minlength="8" maxlength="8" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false" pattern="(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{8}" placeholder="A1B2C3D4" required>
                        <button class="reset-submit" type="submit">Verify Email &amp; Code</button>
                    </form>
                </section>

                <section id="adminPasswordStep" data-reset-step="password" <?= !$codeVerified ? 'hidden' : '' ?>>
                    <p class="reset-intro">Create a new password for your administrator account.</p>
                    <form id="adminResetPasswordForm" method="POST" action="<?= htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8') ?>" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="reset_password">
                        <label for="adminNewPassword">New Password</label>
                        <span class="reset-input-wrap">
                            <img class="reset-lock" src="../icons/password.png" alt="" aria-hidden="true" width="20" height="20">
                            <input id="adminNewPassword" name="new_password" type="password" maxlength="1024" autocomplete="new-password" placeholder="••••••••" required>
                            <button class="password-toggle" type="button" id="adminNewPasswordToggle" aria-label="Show new password" aria-pressed="false">
                                <img class="eye-open" src="../icons/show.png" alt="" aria-hidden="true" width="20" height="20">
                                <img class="eye-closed" src="../icons/hide.png" alt="" aria-hidden="true" width="20" height="20">
                            </button>
                        </span>

                        <label class="reset-confirm-label" for="adminConfirmPassword">Confirm New Password</label>
                        <span class="reset-input-wrap">
                            <img class="reset-lock" src="../icons/password.png" alt="" aria-hidden="true" width="20" height="20">
                            <input id="adminConfirmPassword" name="confirm_password" type="password" maxlength="1024" autocomplete="new-password" placeholder="••••••••" required>
                        </span>

                        <div class="reset-requirements" aria-live="polite">
                            <h3>SECURITY REQUIREMENTS</h3>
                            <ul>
                                <li id="adminRuleLength">At least 8 characters long</li>
                                <li id="adminRuleCapital">Contains a capital letter</li>
                                <li id="adminRuleSymbol">Contains a number or symbol</li>
                                <li id="adminRuleMatch">Passwords match</li>
                            </ul>
                        </div>

                        <button class="reset-submit" id="adminResetSubmit" type="submit" disabled>Reset Password
                            <span aria-hidden="true"><img src="../icons/right-arrow.png" alt="" aria-hidden="true" width="13" height="13"></span>
                        </button>
                    </form>
                    <button class="admin-reset-back" id="adminResetBack" type="button">&larr; Back to email verification</button>
                </section>
                <?php endif; ?>

                <a class="reset-return" href="signin.php">&larr; &nbsp; Return to admin login</a>
            </div>

            <footer class="reset-footer">
                <nav aria-label="Support links"><a href="#">PRIVACY POLICY</a> | <a href="#">TERMS OF USE</a></nav>
                <p>AUTHORIZED ACCESS ONLY &bull; YORKSHIRE INSTITUTE OF MANAGEMENT</p>
            </footer>
        </section>
    </main>
</body>

</html>
