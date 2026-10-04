<?php
$destination = match ($_GET['to'] ?? '') {
    'signin' => 'student/signin.php',
    'admin-signin' => 'admin/signin.php',
    'student-dashboard' => 'student/dashboard.php',
    default => 'student/signin.php',
};
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yorkshire Institute</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <link rel="stylesheet" href="styles.css">
</head>

<body class="transition-page">
    <main class="page-transition" aria-label="Loading page">
        <img src="icons/Yorkshire-logo.png" alt="Yorkshire Institute">
    </main>

    <script>
        const destination = <?= json_encode($destination, JSON_THROW_ON_ERROR) ?>;
        const delay = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 1500;

        window.setTimeout(function() {
            window.location.replace(destination);
        }, delay);
        
    </script>

</body>

</html>