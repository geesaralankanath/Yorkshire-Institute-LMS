<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['admin_reset_csrf'])) {
    $_SESSION['admin_reset_csrf'] = bin2hex(random_bytes(32));
}

$email = htmlspecialchars(trim((string) ($_POST['email'] ?? '')), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Sign In | Yorkshire Institute</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>

<body class="admin-signin-page m-0 min-w-80 bg-[#f6f7f9] font-sans text-[#24282d] antialiased">
    <main class="admin-login-shell grid min-h-screen grid-cols-1 overflow-hidden min-[760px]:grid-cols-2">
        <section class="visual-panel admin-visual" aria-label="Yorkshire Institute administration building">
            <div class="brand admin-brand">
                <img src="../icons/Yorkshire-logo.png" alt="Yorkshire Institute of Management" width="120" height="120">
            </div>

            <div class="welcome-copy admin-welcome-copy">
                <span class="admin-gateway-label">
                    <img src="../icons/shield-exclamation.png" alt="" aria-hidden="true" width="14" height="14">
                    SECURE ADMIN GATEWAY
                </span>
                <h1>Managing Institutional Excellence with Precision.</h1>
                <p>
                    Welcome to the centralized management system. Access faculty records, course scheduling, financial audits, and institutional analytics in a highly secure environment.
                </p>
            </div>

            <footer class="visual-footer">
                <span>&copy; 2026 Yorkshire Institute of Management</span>
                <a class="transition hover:text-white/80" href="#">Security Policy</a>
                <a class="transition hover:text-white/80" href="#">IT Support</a>
            </footer>

        </section>

        <section class="signin-panel admin-form-panel" aria-labelledby="adminSigninTitle">
            <div class="signin-card admin-form-content">

                <header class="signin-heading">
                    <span class="admin-form-eyebrow">YORKSHIRE INSTITUTE</span>
                    <h2 id="adminSigninTitle">Administrator Sign In</h2>

                    <p>Enter your professional credentials to access the management dashboard.</p>

                </header>

                <form id="adminSigninForm" method="POST" action="signin.php" aria-label="Administrator sign-in form" novalidate>
                    <div class="form-field">
                        <label for="adminEmail">Administrator Email</label>

                        <div class="input-wrap">
                            <img class="input-icon" src="../icons/email.png" alt="" aria-hidden="true" width="50" height="50">

                            <input id="adminEmail" name="email" type="email" autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= $email ?>" placeholder="admin.name@yorkshire.edu" required>
                        </div>
                    </div>

                    <div class="form-field password-field">
                        <div class="label-row">
                            <label for="adminPassword">Password</label>
                        </div>

                        <div class="input-wrap">
                            <img class="input-icon" src="../icons/password.png" alt="" aria-hidden="true" width="50" height="50">

                            <input id="adminPassword" name="password" type="password" autocomplete="current-password" placeholder="••••••••" required>
                            <button class="password-toggle" id="adminPasswordToggle" type="button" aria-label="Show password" aria-pressed="false">
                                <img class="eye-open" src="../icons/show.png" alt="" aria-hidden="true" width="20" height="20">

                                <img class="eye-closed" src="../icons/hide.png" alt="" aria-hidden="true" width="20" height="20">
                           

                            </button>
                        </div>
                    </div>

                    <div class="signin-options">
                        <label class="remember-option" for="adminRemember">
                            <input id="adminRemember" name="remember" type="checkbox">
                            <span>Remember this device for 30 days</span>
                        </label>
                        <div class="label-row forgot-password-row">
                            <a href="#adminForgotPasswordModal" id="adminForgotPasswordLink">Forgot Password?</a>
                        </div>
                    </div>

                    <button class="signin-button" type="submit">
                        <span>Access Management Dashboard</span>
                        <img class="button-icon" src="../icons/log-in.png" alt="" aria-hidden="true" width="20" height="20">
                    </button>
                    <p id="adminSigninFeedback" class="admin-signin-feedback" role="status" aria-live="polite"></p>
                </form>

                <div class="admin-support-divider mt-4 flex items-center gap-2 text-[7px] font-bold tracking-[.45px] text-[#7a8087] before:h-px before:flex-1 before:bg-[#d7dbe0] after:h-px after:flex-1 after:bg-[#d7dbe0]">
                    <span>ADMINISTRATIVE SUPPORT</span>
                </div>

                <div class="admin-support-actions mt-8 grid grid-cols-2 gap-3">
                    <a href="#" class="admin-support-link flex h-8 items-center justify-center gap-2 rounded-md border border-[#d6dae0] text-[9px] font-semibold text-[#40464d] transition hover:-translate-y-px hover:bg-white">
                        <img class="admin-support-icon" src="../icons/verified.png" alt="" aria-hidden="true" width="14" height="14">
                        IT Helpdesk
                    </a>
                    
                </div>

                <aside class="admin-security-notice mt-9 flex gap-2.5 rounded-md border border-[#ead6ac] bg-[#fff9ed] px-3 py-2.5 text-[8px] leading-[1.35] text-[#514939]">
                    <img class="admin-attention-icon" src="../icons/shield-exclamation.png" alt="" aria-hidden="true" width="17" height="17">
                    <p>
                        <strong>Authorized users only.</strong> Unauthorized access to this administrative portal is monitored and may be subject to institutional and legal action.
                    </p>
                </aside>

                <p class="admin-form-footer mt-3 text-center text-[7px] leading-[1.5] tracking-[.65px] text-[#a2a7ad]">YORKSHIRE INSTITUTE OF MANAGEMENT</p>
            </div>
        </section>
    </main>

    <dialog class="forgot-modal" id="adminForgotPasswordModal" aria-labelledby="adminForgotModalTitle">
        <div class="forgot-modal-content">
            <button class="forgot-modal-close" id="adminForgotModalClose" type="button" aria-label="Close password recovery">&times;</button>

            <header class="forgot-modal-header">
                <span class="forgot-modal-icon" aria-hidden="true">
                    <img src="../icons/email.png" alt="" width="22" height="22">
                </span>
                <div>
                    <h2 id="adminForgotModalTitle">Recover Password</h2>
                    <p>Enter the administrator email linked to your account to receive a secure password reset link.</p>
                </div>
            </header>

            <form class="forgot-modal-form" id="adminForgotPasswordForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['admin_reset_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                <label for="adminForgotEmail">Administrator Email</label>
                <div class="forgot-modal-input">
                    <img src="../icons/email.png" alt="" aria-hidden="true" width="17" height="17">
                    <input id="adminForgotEmail" name="email" type="email" autocomplete="email" placeholder="admin.name@yorkshire.edu" required>
                </div>

                <button class="forgot-modal-submit" type="submit">
                    <span>Send Reset Link</span>
                    <img src="../icons/right-arrow.png" alt="" aria-hidden="true" width="17" height="17">
                </button>

                <p class="forgot-modal-feedback" id="adminForgotModalFeedback" role="status" aria-live="polite"></p>
            </form>

            <button class="forgot-modal-return" id="adminForgotModalReturn" type="button">&larr;&nbsp; Return to Administrator Login</button>
        </div>
    </dialog>

    <script src="admin_signin.js?v=3"></script>
</body>

</html>