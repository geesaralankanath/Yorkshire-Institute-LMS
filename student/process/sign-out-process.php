<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth.php';
studentStartSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

if (!studentValidateCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Your session expired. Refresh the page and try again.');
}

studentClearSession();
header('Location: ../signin.php');
exit;
