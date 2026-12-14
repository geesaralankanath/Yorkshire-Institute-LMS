<?php

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/process/remember-me.php';

function studentRespondJson(array $payload, int $status = 200, string $context = 'Student response'): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');

    try {
        echo json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT
                | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES
        );
    } catch (JsonException $exception) {
        error_log($context . ' JSON encoding failed: ' . $exception->getMessage());
        http_response_code(500);
        echo '{"success":false,"message":"Student services are temporarily unavailable."}';
    }

    exit;
}

function studentCsrfToken(string $key = 'student_csrf'): string
{
    studentStartSession();

    if (!isset($_SESSION[$key]) || !is_string($_SESSION[$key])) {
        $_SESSION[$key] = bin2hex(random_bytes(32));
    }

    return $_SESSION[$key];
}

function studentValidateCsrfToken($token, string $key = 'student_csrf'): bool
{
    studentStartSession();

    return is_string($token)
        && isset($_SESSION[$key])
        && is_string($_SESSION[$key])
        && hash_equals($_SESSION[$key], $token);
}

function studentFindByEmail(string $email): ?array
{
    $result = Database::search(
        'SELECT u.id AS user_id, u.first_name, u.last_name, u.email, u.phone,
                u.profile_photo_url, sp.id AS student_profile_id,
                sp.student_number, sp.programme_id, sp.intake_id,
                c.id AS credential_id, c.password_hash,
                c.updated_at AS credential_updated_at
         FROM users u
         INNER JOIN user_credential c ON c.users_id = u.id
         INNER JOIN student_profiles sp ON sp.users_id = u.id
         INNER JOIN status s ON s.id = u.status_id
         WHERE LOWER(u.email) = LOWER(?) AND LOWER(s.status) = ? LIMIT 1',
        [$email, 'active']
    );

    $student = $result->fetch(PDO::FETCH_ASSOC);
    return $student ?: null;
}

function studentFindById(int $userId): ?array
{
    $result = Database::search(
        'SELECT u.id AS user_id, u.first_name, u.last_name, u.email, u.phone,
                u.profile_photo_url, sp.id AS student_profile_id,
                sp.student_number, sp.programme_id, sp.intake_id,
                c.password_hash, c.updated_at AS credential_updated_at, s.status AS account_status,
                p.programme, i.intake, a.academic_status
         FROM users u
         INNER JOIN user_credential c ON c.users_id = u.id
         INNER JOIN student_profiles sp ON sp.users_id = u.id
         INNER JOIN status s ON s.id = u.status_id
         LEFT JOIN programme p ON p.id = sp.programme_id
         LEFT JOIN intake i ON i.id = sp.intake_id
         LEFT JOIN academic_status a ON a.id = sp.academic_status_id
         WHERE u.id = ? AND LOWER(s.status) = ? LIMIT 1',
        [$userId, 'active']
    );

    $student = $result->fetch(PDO::FETCH_ASSOC);
    return $student ?: null;
}

function studentClearSession(): void
{
    studentStartSession();
    $_SESSION = [];
    studentSetRememberMeCookie(false);

    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $params['path'] ?: '/',
        'secure' => (bool) $params['secure'],
        'httponly' => (bool) $params['httponly'],
        'samesite' => 'Lax',
    ]);

    session_destroy();
}

function studentSignInUrl(): string
{
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $studentPathPosition = strpos($scriptName, '/student/');

    return $studentPathPosition === false
        ? 'signin.php'
        : substr($scriptName, 0, $studentPathPosition) . '/student/signin.php';
}

function studentRequireAuth(): array
{
    header('Cache-Control: no-store, private');
    studentStartSession();
    $userId = filter_var($_SESSION['student_id'] ?? null, FILTER_VALIDATE_INT);
    $wantsJson = strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;

    if (!$userId || empty($_SESSION['student_profile_id'])) {
        if ($wantsJson) {
            studentRespondJson(
                ['success' => false, 'message' => 'Sign in is required.'],
                401,
                'Student authentication'
            );
        }
        header('Location: ' . studentSignInUrl());
        exit;
    }

    try {
        $student = studentFindById((int) $userId);
    } catch (Throwable $exception) {
        error_log('Student authentication lookup failed: ' . $exception->getMessage());
        http_response_code(503);
        if ($wantsJson) {
            studentRespondJson(
                ['success' => false, 'message' => 'Student services are temporarily unavailable.'],
                503,
                'Student authentication'
            );
        }
        exit('Student services are temporarily unavailable. Please try again later.');
    }

    $sessionCredentialUpdatedAt = $_SESSION['credential_updated_at'] ?? null;
    $sessionCredentialHash = $_SESSION['credential_hash'] ?? null;
    if (
        !$student
        || (int) $student['student_profile_id'] !== (int) $_SESSION['student_profile_id']
        || !is_string($sessionCredentialUpdatedAt)
        || !hash_equals((string) $student['credential_updated_at'], $sessionCredentialUpdatedAt)
        || !is_string($sessionCredentialHash)
        || !hash_equals(hash('sha256', (string) $student['password_hash']), $sessionCredentialHash)
    ) {
        studentClearSession();
        if ($wantsJson) {
            studentRespondJson(
                ['success' => false, 'message' => 'Your session expired. Please sign in again.'],
                401,
                'Student authentication'
            );
        }
        header('Location: ' . studentSignInUrl());
        exit;
    }

    return $student;
}

function studentEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function studentSafeProfilePhotoUrl($value): ?string
{
    if (!is_string($value)) {
        return null;
    }

    $path = ltrim($value, '/');
    return preg_match('~^uploads/profile-photos/[a-f0-9]{40}\.(?:jpg|png|webp)$~i', $path)
        ? $path
        : null;
}

