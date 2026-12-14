<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['student_id']) || empty($_COOKIE['student_remember'])) {
    return;
}

$parts = explode(':', $_COOKIE['student_remember'], 2);

if (count($parts) !== 2) {
    return;
}

[$selector, $token] = $parts;

require_once __DIR__ . '/../../config/connection.php';

$result = Database::search(
    'SELECT user_id, token_hash FROM user_remember_tokens WHERE selector = ? AND expires_at > NOW() LIMIT 1',
    's',
    [$selector]
);
$rememberToken = $result->fetch_assoc();

if (!$rememberToken || !hash_equals($rememberToken['token_hash'], hash('sha256', $token))) {
    setcookie('student_remember', '', time() - 3600, '/');
    return;
}

$studentResult = Database::search(
    'SELECT id, email FROM users WHERE id = ? LIMIT 1',
    'i',
    [(int) $rememberToken['user_id']]
);
$student = $studentResult->fetch_assoc();

if (!$student) {
    return;
}

session_regenerate_id(true);
$_SESSION['student_id'] = $student['id'];
$_SESSION['student_email'] = $student['email'];
