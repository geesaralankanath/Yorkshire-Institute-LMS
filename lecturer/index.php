<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
lecturer_session_start();

$loginFeedback = '';
$submittedEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $remember = in_array((string) ($_POST['remember'] ?? '0'), ['1', 'on', 'true'], true);
    $submittedEmail = $email;
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');
    $sessionToken = (string) ($_SESSION['lecturer_csrf_token'] ?? '');

    if ($email === '' || $password === '') {
        $loginFeedback = 'Please enter your email and password.';
    } elseif ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
        $loginFeedback = 'Your sign-in session expired. Refresh the page and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $loginFeedback = 'Please enter a valid email address.';
    } else {
        try {
            $result = Database::search(
                "SELECT u.id, u.email, u.first_name, u.last_name, c.password_hash
                 FROM users AS u
                 INNER JOIN user_credential AS c ON c.users_id = u.id
                 INNER JOIN status AS s ON s.id = u.status_id
                 WHERE LOWER(u.email) = LOWER(?) AND s.status = 'active'
                 LIMIT 1",
                's',
                [$email]
            );
            $user = $result->fetch_assoc();
        } catch (Throwable $error) {
            error_log('Lecturer sign-in database error: ' . $error->getMessage());
            $user = null;
            $loginFeedback = 'Unable to sign in right now. Please try again later.';
        }

        if ($loginFeedback === '' && (!$user || !password_verify($password, (string) $user['password_hash']))) {
            $loginFeedback = 'Incorrect email or password.';
        } elseif ($loginFeedback === '') {
            try {
                $profileResult = Database::search(
                    'SELECT * FROM lecturer_profiles WHERE users_id = ? LIMIT 1',
                    'i',
                    [(int) $user['id']]
                );
                $lecturerProfile = $profileResult->fetch_assoc();
            } catch (Throwable $error) {
                error_log('Lecturer profile lookup database error: ' . $error->getMessage());
                $lecturerProfile = null;
                $loginFeedback = 'Unable to sign in right now. Please try again later.';
            }

            if ($loginFeedback === '' && !$lecturerProfile) {
                $loginFeedback = 'This account does not have lecturer access.';
            } elseif ($loginFeedback === '') {
                session_regenerate_id(true);
                $lecturerName = trim((string) $user['first_name'] . ' ' . (string) $user['last_name']);

                $_SESSION['lecturer_id'] = (int) $user['id'];
                $_SESSION['lecturer_email'] = (string) $user['email'];
                $_SESSION['lecturer_name'] = $lecturerName !== ''
                    ? $lecturerName
                    : (string) $user['email'];
                $_SESSION['lecturer_profile'] = $lecturerProfile;
                $_SESSION['lecturer_csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['remember'] = $remember;

                header('Location: dashboard.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <script src="theme.js?v=<?= filemtime(__DIR__ . '/theme.js') ?>"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lecturer Portal Sign-In | Yorkshire Institute</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="theme.css?v=<?= filemtime(__DIR__ . '/theme.css') ?>">
    <script src="lecturer.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/lecturer.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body>
    <main class="login-shell">
        <section class="visual-panel" aria-label="Yorkshire Institute campus">
            <div class="brand">
                <img src="../icons/Yorkshire-logo.png" alt="Yorkshire Institute Logo" width="120" height="120">
            </div>

            <div class="welcome-copy">
                <h1>INSPIRE LEARNING,<br>SHAPE WHAT'S NEXT</h1>
                <p>Welcome to the lecturer portal. Sign in to manage your teaching and connect with your students.</p>
            </div>

            <footer class="visual-footer">
                <span>&copy; 2026 Yorkshire Institute of Management</span>
                <a href="#">Privacy Policy</a>
                <a href="#">Support</a>
            </footer>
        </section>

        <section class="signin-panel" aria-labelledby="lecturerSigninTitle">
            <div class="signin-card">
                <header class="signin-heading">
                    <h2 id="lecturerSigninTitle">Lecturer Portal Sign-In</h2>
                    <p>Enter your university credentials to continue to your teaching portal.</p>
                </header>

                <form id="lecturerSigninForm" method="post" action="index.php" aria-label="Lecturer sign-in form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['lecturer_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="form-field">
                        <label for="lecturerEmail">University Email</label>
                        <div class="input-wrap">
                            <img class="input-icon" src="../icons/email.png" alt="" aria-hidden="true" width="50" height="50">
                            <input id="lecturerEmail" name="email" type="email" value="<?= htmlspecialchars($submittedEmail, ENT_QUOTES, 'UTF-8') ?>" autocomplete="username" autocapitalize="none" spellcheck="false"
                                placeholder="lecturer.name@yorkshire.edu" required>
                        </div>
                    </div>

                    <div class="form-field password-field">
                        <div class="label-row">
                            <label for="lecturerPassword">Password</label>
                        </div>
                        <div class="input-wrap">
                            <img class="input-icon" src="../icons/password.png" alt="" aria-hidden="true" width="50" height="50">
                            <input id="lecturerPassword" name="password" type="password" autocomplete="current-password"
                                placeholder="••••••••" required>
                            <button class="password-toggle" id="lecturerPasswordToggle" type="button" aria-label="Show password" aria-pressed="false">
                                <img class="eye-open" src="../icons/show.png" alt="" aria-hidden="true" width="20" height="20">
                                <img class="eye-closed" src="../icons/hide.png" alt="" aria-hidden="true" width="20" height="20">
                            </button>
                        </div>
                    </div>

                    <div class="signin-options">
                        <label class="remember-option" for="lecturerRemember">
                            <input id="lecturerRemember" name="remember" type="checkbox" value="1">
                            <span>Remember this device for 30 days</span>
                        </label>
                    </div>

                    <button class="signin-button" type="submit">
                        <span>Sign In to Lecturer Portal</span>
                        <img class="button-icon" src="../icons/log-in.png" alt="" aria-hidden="true" width="20" height="20">
                    </button>
                    <p class="signin-feedback" id="lecturerSigninFeedback" role="status" aria-live="polite"><?= htmlspecialchars($loginFeedback, ENT_QUOTES, 'UTF-8') ?></p>
                </form>

                <div class="lecturer-support-divider"><span>LECTURER SUPPORT</span></div>
                <div class="lecturer-support-actions">
                    <a href="mailto:support@yorkshire-institute.example" class="admin-support-link">
                        <img class="admin-support-icon" src="../icons/verified.png" alt="" aria-hidden="true" width="14" height="14">
                        IT Helpdesk
                    </a>
                </div>

                <p class="access-notice">Access to this system is restricted to authorized lecturers only.<br>Unauthorized access is strictly prohibited.</p>
            </div>
        </section>
    </main>

</body>

</html>
