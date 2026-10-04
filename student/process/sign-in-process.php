<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/connection.php';

function response($success, $message, $redirect = '')
{
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'redirect' => $redirect
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    response(false, 'Invalid request.');
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember = ($_POST['remember'] ?? '0') === '1';

if ($email === '' || $password === '') {
    response(false, 'Please enter your email and password.');
}

$result = Database::search(
    'SELECT `users`.`id`,`password_hash` FROM `users` JOIN `user_credential` ON `users`.`id` = `user_credential`.`users_id` WHERE `email` = ?',
    's',
    [$email]
);
$student = $result->fetch_assoc();

if (!$student || $password != $student['password_hash']) {
    response(false, 'Incorrect email or password.');
}

$sessionLifetime = $remember ? 60 * 60 * 24 * 30 : 0;
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

ini_set('session.gc_maxlifetime', (string) (60 * 60 * 24 * 30));
session_set_cookie_params([
    'lifetime' => $sessionLifetime,
    'path' => '/',
    'httponly' => true,
    'secure' => $isHttps,
    'samesite' => 'Lax'
]);
session_start();
session_regenerate_id(true);
$_SESSION['student_id'] = $student['id'];
$_SESSION['student_email'] = $email;
$_SESSION['remember'] = $remember;

response(true, 'Sign-in successful.', '../transition.php?to=student-dashboard');
