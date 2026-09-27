<?php
$email = '';
$feedback = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $feedback = 'Please enter a valid institutional email address.';
    } else {
        $feedback = 'Password reset email delivery is not connected yet.';
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recover Password | Yorkshire Institute</title>
    <link rel="icon" type="image/png" href="icons/Yorkshire-favicon.png">
    <link rel="stylesheet" href="../styles.css">
</head>

<body class="recovery-page">
    <main class="recovery-layout">
        <section class="recovery-visual" aria-label="Yorkshire campus">
            <div class="brand">
                <img src="icons/Yorkshire-logo.png" alt="" width="120" height="120">

                <span class="brand-copy">
                    <strong>Yorkshire Institute</strong>
                    <small>Institute Of Management</small>
                </span>
            </div>


            <div class="recovery-visual-content">
                <h1>Secure Access to Your<br>Academic Portal.</h1>

                <div class="recovery-feature">
                    <span class="recovery-feature-icon" aria-hidden="true">

                        <img src="icons/verified.png" alt="" width="15" height="15">

                    </span>
                    <p><strong>Advanced Security</strong><span>We utilize multi-factor encryption to ensure your student<br class="recovery-wide-only"> records and institutional data remain private.</span></p>
                </div>

                <div class="recovery-feature">
                    <span class="recovery-feature-icon" aria-hidden="true">

                        <img src="icons/question.png" alt="" width="15" height="15">

                    </span>
                    <p><strong>IT Support</strong><span>Encountering issues? Contact the Registrar's Office or the IT<br class="recovery-wide-only"> Help Desk available 24/7 during the term.</span></p>
                </div>
            </div>

            <footer class="visual-footer">
                <span>&copy; 2026 Yorkshire Institute of Management</span>
                <a href="#">Privacy Policy</a>
                <a href="#">Support</a>
            </footer>
        </section>

        <section class="recovery-form-panel">
            <div class="recovery-form-content">
                <h2>Recover Password</h2>
                <p class="recovery-intro">Enter your university email address associated with your student or faculty account to receive reset instructions.</p>

                <form method="POST" action="forgotPassword.php">
                    <label for="recovery-email">University Email</label>
                    <span class="recovery-input-wrap">

                        <img class="input-icon" src="icons/email.png" alt="" aria-hidden="true" width="18" height="18">

                        <input id="recovery-email" name="email" type="email" autocomplete="email" placeholder="student.name@yorkshire.edu" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>

                    </span>
                    <button type="submit">Send Reset Instructions

                        <img src="icons/right-arrow.png" alt="" aria-hidden="true" width="18" height="18">

                    </button>

                    <?php if ($feedback !== ''): ?>
                        <p class="recovery-feedback" role="status"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </form>

                <div class="recovery-return">
                    <a href="transition.php?to=signin"><span aria-hidden="true">&larr;</span> Return to Yorkshire Student Login</a>
                </div>
            </div>

        </section>
    </main>
</body>

</html>