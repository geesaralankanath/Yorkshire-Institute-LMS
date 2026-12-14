<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lecturer Portal Sign-In | Yorkshire Institute</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <link rel="stylesheet" href="../styles.css">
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
                    <div class="form-field">
                        <label for="lecturerEmail">University Email</label>
                        <div class="input-wrap">
                            <img class="input-icon" src="../icons/email.png" alt="" aria-hidden="true" width="50" height="50">
                            <input id="lecturerEmail" name="email" type="email" autocomplete="username" autocapitalize="none" spellcheck="false"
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
                                placeholder="Enter your password" required>
                            <button class="password-toggle" id="lecturerPasswordToggle" type="button" aria-label="Show password" aria-pressed="false">
                                <img class="eye-open" src="../icons/show.png" alt="" aria-hidden="true" width="20" height="20">
                                <img class="eye-closed" src="../icons/hide.png" alt="" aria-hidden="true" width="20" height="20">
                            </button>
                        </div>
                    </div>

                    <button class="signin-button" type="submit">
                        <span>Sign In to Lecturer Portal</span>
                        <img class="button-icon" src="../icons/log-in.png" alt="" aria-hidden="true" width="20" height="20">
                    </button>
                    <p class="signin-feedback" id="lecturerSigninFeedback" role="status" aria-live="polite"></p>
                </form>

                <p class="access-notice">Access to this system is restricted to authorized lecturers only.</p>
            </div>
        </section>
    </main>

</body>

</html>
