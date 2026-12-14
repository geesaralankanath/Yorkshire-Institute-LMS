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
$csrfToken = $_SESSION['student_reset_csrf'] ?? '';
if (!is_string($csrfToken) || strlen($csrfToken) < 32) {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['student_reset_csrf'] = $csrfToken;
}

try {
    $mailConfig = require __DIR__ . '/../config/mail.php';
    $resetSecret = is_array($mailConfig) ? (string) ($mailConfig['adminPasswordResetSecret'] ?? '') : '';
} catch (Throwable $error) {
    error_log('Student password reset configuration could not be loaded.');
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

function findResetStudent(string $email): ?array
{
    $result = Database::search(
        "SELECT u.id AS user_id, u.email, c.verify_code
         FROM users AS u
         INNER JOIN user_credential AS c ON c.users_id = u.id
         INNER JOIN student_profiles AS sp ON sp.users_id = u.id
         INNER JOIN status AS s ON s.id = u.status_id
         WHERE LOWER(u.email) = ? AND s.status = 'active'
         LIMIT 1",
        's',
        [$email]
    );
    return $result->fetch_assoc() ?: null;
}

if ($resetLinkValid) {
    $codeVerified = ($_SESSION['student_reset_verified'] ?? '') === $verificationKey
        && is_string($_SESSION['student_reset_code_hash'] ?? null);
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
            $attemptState = $_SESSION['student_reset_attempts'] ?? [];
            if (!is_array($attemptState) || ($attemptState['key'] ?? '') !== $verificationKey) {
                $attemptState = ['key' => $verificationKey, 'count' => 0];
            }

            if ((int) ($attemptState['count'] ?? 0) >= 5) {
                $feedback = 'Too many verification attempts. Request a new reset email and use its code.';
                $feedbackIsError = true;
            } elseif (!preg_match('/^(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{8}$/', $code)) {
                $attemptState['count'] = (int) $attemptState['count'] + 1;
                $_SESSION['student_reset_attempts'] = $attemptState;
                $feedback = 'Enter an 8-character code containing uppercase letters and numbers.';
                $feedbackIsError = true;
            } else {
                try {
                    $student = findResetStudent($resetEmail);
                    $attemptState['count'] = (int) $attemptState['count'] + 1;
                    $_SESSION['student_reset_attempts'] = $attemptState;
                    $storedCode = (string) ($student['verify_code'] ?? '');

                    if (!$student || $storedCode === '' || !hash_equals($storedCode, $code)) {
                        $feedback = 'The verification code is incorrect or expired.';
                        $feedbackIsError = true;
                    } else {
                        $_SESSION['student_reset_verified'] = $verificationKey;
                        $_SESSION['student_reset_code_hash'] = hash('sha256', $code);
                        $codeVerified = true;
                        $feedback = 'Email and code verified. You can now create a new password.';
                    }
                } catch (Throwable $error) {
                    error_log('Student password reset code lookup failed: ' . $error->getMessage());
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
                        $student = findResetStudent($resetEmail);
                        $storedCode = (string) ($student['verify_code'] ?? '');
                        $verifiedCodeHash = (string) ($_SESSION['student_reset_code_hash'] ?? '');
                        if (
                            !$student
                            || $storedCode === ''
                            || $verifiedCodeHash === ''
                            || !hash_equals($verifiedCodeHash, hash('sha256', $storedCode))
                        ) {
                            throw new RuntimeException('Student reset verification is no longer valid.');
                        }

                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                        if ($passwordHash === false) {
                            throw new RuntimeException('Password hashing failed.');
                        }

                        $connection = Database::getConnection();
                        $statement = $connection->prepare(
                            "UPDATE user_credential AS c
                             INNER JOIN users AS u ON u.id = c.users_id
                             INNER JOIN student_profiles AS sp ON sp.users_id = u.id
                             INNER JOIN status AS s ON s.id = u.status_id
                             SET c.password_hash = ?, c.verify_code = NULL
                             WHERE LOWER(u.email) = ? AND c.verify_code = ? AND s.status = 'active'"
                        );
                        $statement->bind_param('sss', $passwordHash, $resetEmail, $storedCode);
                        $statement->execute();
                        $updated = $statement->affected_rows === 1;
                        $statement->close();
                        if (!$updated) {
                            throw new RuntimeException('Student password update did not affect one account.');
                        }

                        unset(
                            $_SESSION['student_reset_verified'],
                            $_SESSION['student_reset_code_hash'],
                            $_SESSION['student_reset_attempts']
                        );
                        $codeVerified = false;
                        $passwordResetComplete = true;
                        $feedback = 'Password reset successfully. You can now sign in.';
                    } catch (Throwable $error) {
                        error_log('Student password reset failed: ' . $error->getMessage());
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
    <title>Password Reset | Yorkshire Institute</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <link rel="stylesheet" href="../styles.css">
    <script src="student.js" defer></script>
</head>

<body class="reset-page">
    <div class="reset-success-alert" id="resetSuccessAlert" role="alert" hidden>
        <span>Password Created Successfully</span>
        <button type="button" id="resetSuccessClose" aria-label="Close success message">&times;</button>
    </div>

    <main class="reset-layout">
        <section class="reset-visual" aria-label="Yorkshire Institute campus">

            <div class="brand">

                <img src="../icons/Yorkshire-logo.png" alt="Yorkshire Institute Logo" width="120" height="120">

            </div>

            <div class="reset-visual-copy">
                <h1>LEARNING WITH INTEGRITY, LEADING WITH VISION</h1>
                <p>Welcome to the portal for students and faculty. Access your courses, schedules, and academic records in a secure environment.</p>
            </div>

            <footer class="visual-footer">
                <span>&copy; 2026 Yorkshire Institute of Management</span>
                <a href="#">Privacy Policy</a>
                <a href="#">Support</a>
            </footer>

        </section>

        <section class="reset-panel">
            <div class="reset-card">
                <h2>Student Password Reset</h2>
                <?php if ($feedback !== ''): ?>
                    <p class="reset-feedback <?= $feedbackIsError ? 'reset-error' : '' ?>" role="<?= $feedbackIsError ? 'alert' : 'status' ?>"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if ($passwordResetComplete): ?>
                    <p class="reset-intro">Your password was changed successfully.</p>
                    <a class="reset-submit reset-complete-button" href="../transition.php?to=signin">Return to Student Sign-In</a>
                <?php elseif (!$resetLinkValid): ?>
                    <p class="reset-intro">This password reset link is invalid or has expired.</p>
                    <p class="reset-feedback reset-error" role="alert">Request a new reset link from the student sign-in page.</p>
                <?php elseif (!$codeVerified): ?>
                    <p class="reset-intro">Enter the 8-character verification code sent to your university email.</p>
                    <p class="reset-account-email">Reset account: <strong><?= htmlspecialchars($resetEmail, ENT_QUOTES, 'UTF-8') ?></strong></p>
                    <form id="resetCodeForm" method="POST" action="<?= htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="verify_code">
                        <label for="resetVerificationCode">Verification Code</label>
                        <input id="resetVerificationCode" name="verification_code" type="text" minlength="8" maxlength="8" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false" pattern="(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{8}" placeholder="A1B2C3D4" required>
                        <button class="reset-submit" type="submit">Verify Email &amp; Code</button>
                    </form>
                <?php else: ?>
                    <p class="reset-intro">Please enter a new, strong password for your student account.</p>
                    <p class="reset-account-email">Verified account: <strong><?= htmlspecialchars($resetEmail, ENT_QUOTES, 'UTF-8') ?></strong></p>
                    <form id="resetForm" method="POST" action="<?= htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="reset_password">
                    <label for="newPassword">New Password</label>

                    <span class="reset-input-wrap">
                        <img class="reset-lock" src="../icons/password.png" alt="" aria-hidden="true" width="20" height="20">
                        <input id="newPassword" name="new_password" type="password" maxlength="1024" autocomplete="new-password" placeholder="••••••••" required>

                        <button class="password-toggle" type="button" id="passwordToggle" aria-label="Show new password" aria-pressed="false">
                            <img class="eye-open" src="../icons/show.png" alt="" aria-hidden="true" width="20" height="20">
                            <img class="eye-closed" src="../icons/hide.png" alt="" aria-hidden="true" width="20" height="20">
                        </button>

                    </span>

                    <label class="reset-confirm-label" for="confirmPassword">Confirm New Password</label>

                    <span class="reset-input-wrap">
                        <img class="reset-lock" src="../icons/password.png" alt="" aria-hidden="true" width="20" height="20">
                        <input id="confirmPassword" name="confirm_password" type="password" maxlength="1024" autocomplete="new-password" placeholder="••••••••" required>
                    </span>

                    <div class="reset-requirements" aria-live="polite">
                        <h3>SECURITY REQUIREMENTS</h3>
                        <ul>
                            <li id="ruleLength">At least 8 characters long</li>
                            <li id="ruleCapital">Contains a capital letter</li>
                            <li id="ruleSymbol">Contains a number or symbol</li>
                            <li id="ruleMatch">Passwords match</li>
                        </ul>
                    </div>

                    <button class="reset-submit" id="resetSubmit" type="submit" disabled>Reset Password

                        <span aria-hidden="true">

                            <img src="../icons/right-arrow.png" alt="" aria-hidden="true" width="13" height="13">

                        </span>

                    </button>

                    </form>
                <?php endif; ?>

                <a class="reset-return" href="../transition.php?to=signin">&larr; &nbsp; Return to login</a>
            </div>

            <footer class="reset-footer">
                <nav aria-label="Support links"><a href="#">PRIVACY POLICY</a> | <a href="#">TERMS OF USE</a></nav>
                <p><span aria-hidden="true">

                    </span> AUTHORIZED ACCESS ONLY &bull; YORKSHIRE INSTITUTE OF MANAGEMENT</p>
            </footer>

        </section>
    </main>
</body>

</html>