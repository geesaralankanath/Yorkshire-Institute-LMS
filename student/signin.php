<?php
session_start();
if (empty($_SESSION['student_reset_csrf'])) {
    $_SESSION['student_reset_csrf'] = bin2hex(random_bytes(32));
}
$email = isset($_POST['email']) ? htmlspecialchars(trim($_POST['email']), ENT_QUOTES, 'UTF-8') : '';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal Sign-In | Yorkshire Institute</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <link rel="stylesheet" href="../dist/tailwind.css">
    <link rel="stylesheet" href="../styles.css?v=6">
</head>

<body>
    <main class="login-shell">
        <section class="visual-panel" aria-label="Yorkshire Institute campus">
            <div class="brand">

                <img src="../icons/Yorkshire-logo.png" alt="Yorkshire Institute Logo" width="120" height="120">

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

                <form id="signinForm" action="signin.php" method="post" aria-label="Student sign-in form">
                    <div class="form-field">
                        <label for="email">University Email</label>
                        <div class="input-wrap">
                            <img class="input-icon" src="../icons/email.png" alt="" aria-hidden="true" width="50" height="50">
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
                            <img class="input-icon" src="../icons/password.png" alt="" aria-hidden="true" width="50" height="50">
                            <input type="password" name="password" id="password" placeholder="••••••••" autocomplete="current-password"
                                required>
                            <button class="password-toggle" type="button" id="passwordToggle" aria-label="Show password" aria-pressed="false">
                                <img class="eye-open" src="../icons/show.png" alt="" aria-hidden="true" width="20" height="20">

                                <img class="eye-closed" src="../icons/hide.png" alt="" aria-hidden="true" width="20" height="20">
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

                    <button class="signin-button" type="submit" id="signinButton">
                        <span>Sign In to Dashboard</span>
                        <img class="button-icon" src="../icons/log-in.png" alt="" aria-hidden="true" width="20" height="20">
                    </button>
                    <p class="signin-feedback" id="signinFeedback" role="status" aria-live="polite"></p>
                </form>
                <br>
                <div class="mt-4 flex items-center gap-2 text-[7px] font-bold tracking-[.45px] text-[#7a8087] before:h-px before:flex-1 before:bg-[#d7dbe0] after:h-px after:flex-1 after:bg-[#d7dbe0]">
                    <span>STUDENT SUPPORT</span>
                </div>

                <div class="mt-8 grid grid-cols-2 gap-3">
                    <a href="#portal-help" id="itHelpdeskLink" class="admin-support-link flex h-8 items-center justify-center gap-2 rounded-md border border-[#d6dae0] text-[9px] font-semibold text-[#40464d] transition hover:-translate-y-px hover:bg-white">
                        <img class="admin-support-icon" src="../icons/verified.png" alt="" aria-hidden="true" width="14" height="14">
                        IT Helpdesk
                    </a>

                </div>

                <p class="access-notice">Access to this system is restricted to authorized users only.<br>Unauthorized access is strictly prohibited.</p>
            </div>
        </section>
    </main>


    <dialog class="forgot-modal" id="forgotPasswordModal" aria-labelledby="forgotModalTitle">
        <div class="forgot-modal-content">
            <button class="forgot-modal-close" id="forgotModalClose" type="button" aria-label="Close password recovery">&times;</button>

            <header class="forgot-modal-header">
                <span class="forgot-modal-icon" aria-hidden="true">
                    <img src="../icons/email.png" alt="" width="22" height="22">
                </span>
                <div>
                    <h2 id="forgotModalTitle">Recover Password</h2>
                    <p id="forgotModalDescription">Enter the university email linked to your student account.</p>
                </div>
            </header>

            <section class="forgot-modal-step" data-forgot-step="email">
                <form class="forgot-modal-form" id="forgotPasswordForm" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['student_reset_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                    <label for="forgotEmail">University Email</label>
                    <div class="forgot-modal-input">
                        <img src="../icons/email.png" alt="" aria-hidden="true" width="17" height="17">
                        <input id="forgotEmail" name="email" type="email" autocomplete="email" placeholder="student.name@yorkshire.edu" required>
                    </div>

                    <button class="forgot-modal-submit" type="submit">
                        <span data-reset-link-label>Send Reset Link</span>
                        <span class="forgot-modal-loader" data-reset-link-loader aria-hidden="true" hidden></span>
                        <img data-reset-link-icon src="../icons/right-arrow.png" alt="" aria-hidden="true" width="17" height="17">
                    </button>
                </form>
            </section>

            <p class="forgot-modal-feedback" id="forgotModalFeedback" role="status" aria-live="polite"></p>

            <button class="forgot-modal-return" id="forgotModalReturn" type="button">&larr;&nbsp; Return to Yorkshire Student Login</button>
        </div>
    </dialog>

    <div id="helpdeskModal" class="site-modal hidden" role="presentation">
        <div class="site-modal-backdrop" data-helpdesk-close></div>
        <section class="site-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="helpdeskModalTitle" aria-describedby="helpdeskModalContent">
            <button class="site-modal-close" id="helpdeskModalClose" type="button" aria-label="Close helpdesk dialog">&times;</button>
            <p class="site-modal-label">Yorkshire Student Portal</p>
            <h2 id="helpdeskModalTitle">IT Helpdesk</h2>

            <div id="helpdeskModalContent">
                <p>Need help with your student account or portal access? Contact the IT Helpdesk for assistance with sign-in, passwords, and technical issues.</p>
                <div class="site-modal-contact">
                    <strong>Email</strong>
                    <a href="mailto:support@yorkshire-institute.example">support@yorkshire-institute.example</a>
                    <strong>Phone</strong>
                    <a href="tel:+94721234567">+94 72 123 4567</a>
                    <small>Monday to Friday, 9:00 AM - 5:00 PM.</small>
                </div>
                
            </div>
        </section>
    </div>

    <script src="student.js?v=2"></script>
</body>

</html>