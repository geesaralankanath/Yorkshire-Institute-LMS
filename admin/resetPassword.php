<?php
$feedback = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? 'Password reset is not connected to an account service yet.'
    : '';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset | Yorkshire Institute</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <link rel="stylesheet" href="../styles.css">
    <script src="../student/student.js" defer></script>
</head>

<body class="reset-page">
    <div class="reset-success-alert" id="resetSuccessAlert" role="alert" hidden>
        <span>Password Created Successfully</span>
        <button type="button" id="resetSuccessClose" aria-label="Close success message">&times;</button>
    </div>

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
                <p>Welcome to the centralized management system. Access faculty records, course scheduling, financial audits, and institutional analytics in a highly secure environment.</p>
            </div>

            <footer class="visual-footer">
                <span>&copy; 2026 Yorkshire Institute of Management</span>
                <a href="#">Privacy Policy</a>
                <a href="#">Support</a>
            </footer>

        </section>

        <section class="reset-panel admin-form-panel">
            <div class="reset-card">
                <h2>Admin Password Reset</h2>
                <p class="reset-intro">Please enter a new, strong password for your admin account.</p>

                <form id="resetForm" method="POST" action="resetPassword.php">
                    <label for="newPassword">New Password</label>

                    <span class="reset-input-wrap">
                        <img class="reset-lock" src="../icons/password.png" alt="" aria-hidden="true" width="20" height="20">
                        <input id="newPassword" name="new_password" type="password" autocomplete="new-password" placeholder="••••••••" required>

                        <button class="password-toggle" type="button" id="passwordToggle" aria-label="Show new password" aria-pressed="false">
                            <img class="eye-open" src="../icons/show.png" alt="" aria-hidden="true" width="20" height="20">
                            <img class="eye-closed" src="../icons/hide.png" alt="" aria-hidden="true" width="20" height="20">
                        </button>

                    </span>

                    <label class="reset-confirm-label" for="confirmPassword">Confirm New Password</label>

                    <span class="reset-input-wrap">
                        <img class="reset-lock" src="../icons/password.png" alt="" aria-hidden="true" width="20" height="20">
                        <input id="confirmPassword" name="confirm_password" type="password" autocomplete="new-password" placeholder="••••••••" required>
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

                    <?php if ($feedback !== ''): ?>
                        <p class="reset-feedback" role="status"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    
                </form>

                <a class="reset-return" href="../transition.php?to=admin-signin">&larr; &nbsp; Return to admin login</a>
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