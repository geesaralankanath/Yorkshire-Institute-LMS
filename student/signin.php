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
                
                    <img src="icons/Yorkshire-logo.png" alt="" width="70" height="70">
                
                <span class="brand-copy">
                    <strong>Yorkshire Institute</strong>
                    <small>Institute Of Management</small>
                </span>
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
                <header class="signin-heading">
                    <h2>Student Portal Sign-In</h2>
                    <p>Enter your university credentials to access your<br> dashboard.</p>
                </header>

                <form method="POST" id="signinForm" novalidate>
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
                            <a href="transition.php?to=forgot">Forgot Password?</a>
                        </div>
                        <div class="input-wrap">
                            <img class="input-icon" src="icons/password.png" alt="" aria-hidden="true" width="50" height="50">
                            <input  type="password"
                                name="password"
                                id="password"
                                placeholder="*************"
                                autocomplete="current-password"
                                required>
                            <button class="password-toggle" type="button" id="passwordToggle" aria-label="Show password" aria-pressed="false">
                                <img class="eye-open" src="icons/show.png" alt="" aria-hidden="true" width="20" height="20">
                                
                                <img class="eye-closed" src="icons/hide.png" alt="" aria-hidden="true" width="20" height="20">
                            </button>
                        </div>
                    </div>

                    <label class="remember-option" for="remember">
                        <input type="checkbox" name="remember" id="remember">
                        <span>Remember this device for 30 days</span>
                    </label>

                    <button class="signin-button" type="submit">
                        <span>Sign In to Dashboard</span>
                        <img class="button-icon" src="icons/log-in.png" alt="" aria-hidden="true" width="20" height="20">
                    </button>
                </form>

                <div class="assistance-divider"><span>NEED ASSISTANCE?</span></div>

                <div class="assistance-actions">
                    <a href="#">IT Helpdesk</a>
                    <a href="#">Student Hub</a>
                </div>

                <p class="access-notice">Access to this system is restricted to authorized users only.<br>Unauthorized access is strictly prohibited.</p>
            </div>
        </section>
    </main>

    <script src="../script.js"></script>
</body>

</html>
