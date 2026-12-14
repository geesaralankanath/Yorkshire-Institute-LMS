<?php

const STUDENT_REMEMBER_SECONDS = 2592000;

function studentStartSession(bool $remember = false): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $remember = $remember || (($_COOKIE['student_remember'] ?? '') === '1');
    if (isset($_COOKIE['student_remember']) && $_COOKIE['student_remember'] !== '1') {
        studentSetRememberMeCookie(false);
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string) STUDENT_REMEMBER_SECONDS);

    if (session_name() !== 'YORKSHIRE_STUDENT') {
        session_name('YORKSHIRE_STUDENT');
    }

    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params([
        'lifetime' => $remember ? STUDENT_REMEMBER_SECONDS : 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    if ($remember) {
        studentSetRememberMeCookie(true);
    }
}

function studentSetRememberMeCookie(bool $remember): void
{
    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    $options = [
        'expires' => $remember ? time() + STUDENT_REMEMBER_SECONDS : time() - 3600,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ];

    setcookie('student_remember', $remember ? '1' : '', $options);
}
