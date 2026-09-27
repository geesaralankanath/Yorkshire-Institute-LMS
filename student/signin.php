<?php
session_start();
$email = isset($_POST['email']) ? htmlspecialchars(trim($_POST['email']), ENT_QUOTES, 'UTF-8') : '';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal Sign-In | Yorkshire Institute</title>
    <link rel="icon" type="image/png" href="icons/Yorkshire-favicon.png">
    <link rel="stylesheet" href="../styles.css">
</head>

<body>
    <main class="login-shell">
        <section class="visual-panel" aria-label="Yorkshire Institute campus">
            <div class="brand">

                <img src="icons/Yorkshire-logo.png" alt="" width="120" height="120">

            </div>

            <div class="welcome-copy">
                <h1>LEARNING WITH INTEGRITY,<br> LEADING WITH VISION</h1>
                <p>Welcome to the portal for students and<br> faculty. Access your courses, schedules, and<br> academic records in a secure environment.</p>
            </div>

            <footer class="visual-footer">
                <span>&copy; 2026 Yorkshire Institute of Management</span>
                <a href="#">Privacy Policy</a>
                <a href="#">Support</a>
            </footer>
        </section>

        <section class="signin-panel">
            <div class="signin-card">
                <header class="signin-heading" style="margin-bottom: 20px;">
                    <h2>Student Portal Sign-In</h2>
                    <p>Enter your university credentials to access your dashboard.</p>
                </header>

                <div id="signinContainer" role="group" aria-label="Student sign-in form">
                    <div class="form-field">
                        <label for="email">University Email</label>
                        <div class="input-wrap">
                            <img class="input-icon" src="icons/email.png" alt="" aria-hidden="true" width="50" height="50">
                            <input type="email" name="email" id="email" value="<?= $email ?>" placeholder="student.name@yorkshire.edu"
                                autocomplete="username"
                                required>
                        </div>
                    </div>

                    <div class="form-field password-field">
                        <div class="label-row">
                            <label for="password">Password</label>
                        </div>
                        <div class="input-wrap">
                            <img class="input-icon" src="icons/password.png" alt="" aria-hidden="true" width="50" height="50">
                            <input type="password"
                                name="password"
                                id="password"
                                placeholder="••••••••"
                                autocomplete="current-password"
                                required>
                            <button class="password-toggle" type="button" id="passwordToggle" aria-label="Show password" aria-pressed="false">
                                <img class="eye-open" src="icons/show.png" alt="" aria-hidden="true" width="20" height="20">

                                <img class="eye-closed" src="icons/hide.png" alt="" aria-hidden="true" width="20" height="20">
                            </button>
                        </div>
                    </div>

                    <div class="signin-options">
                        <label class="remember-option" for="remember">
                            <input type="checkbox" name="remember" id="remember">
                            <span>Remember this device for 30 days</span>
                        </label>
                        <div class="label-row forgot-password-row">
                            <a href="forgotPassword.php" id="forgotPasswordLink">Forgot Password?</a>
                        </div>
                    </div>

                    <button class="signin-button" type="button" id="signinButton">
                        <span>Sign In to Dashboard</span>
                        <img class="button-icon" src="icons/log-in.png" alt="" aria-hidden="true" width="20" height="20">
                    </button>
                </div>

                <p class="access-notice">Access to this system is restricted to authorized users only.<br>Unauthorized access is strictly prohibited.</p>
            </div>
        </section>
    </main>

    // password recovery

    <dialog class="forgot-modal" id="forgotPasswordModal" aria-labelledby="forgotModalTitle">
        <div class="forgot-modal-content">
            <button class="forgot-modal-close" id="forgotModalClose" type="button" aria-label="Close password recovery">&times;</button>

            <header class="forgot-modal-header">
                <span class="forgot-modal-icon" aria-hidden="true">
                    <img src="icons/email.png" alt="" width="22" height="22">
                </span>
                <div>
                    <h2 id="forgotModalTitle">Recover Password</h2>
                    <p>Enter the university email linked to your student account to receive reset instructions.</p>
                </div>
            </header>

            <form class="forgot-modal-form" id="forgotPasswordForm" novalidate>
                <label for="forgotEmail">University Email</label>
                <div class="forgot-modal-input">
                    <img src="icons/email.png" alt="" aria-hidden="true" width="17" height="17">
                    <input id="forgotEmail" name="email" type="email" autocomplete="email" placeholder="student.name@yorkshire.edu" required>
                </div>

                <button class="forgot-modal-submit" type="submit">
                    <span>Send Reset Instructions</span>
                    <img src="icons/right-arrow.png" alt="" aria-hidden="true" width="17" height="17">
                </button>

                <p class="forgot-modal-feedback" id="forgotModalFeedback" role="status" aria-live="polite"></p>
            </form>

            <button class="forgot-modal-return" id="forgotModalReturn" type="button">&larr;&nbsp; Return to Yorkshire Student Login</button>
        </div>
    </dialog>

    <script src="student.js"></script>
</body>

</html>
