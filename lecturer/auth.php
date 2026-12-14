<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/connection.php';

function lecturer_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.gc_maxlifetime', (string) (60 * 60 * 24 * 30));
    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $remember = in_array((string) ($_POST['remember'] ?? '0'), ['1', 'on', 'true'], true);
    session_set_cookie_params([
        'lifetime' => $remember ? 60 * 60 * 24 * 30 : 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    if (empty($_SESSION['lecturer_csrf_token'])) {
        $_SESSION['lecturer_csrf_token'] = bin2hex(random_bytes(32));
    }
}

function lecturer_auth_failure(bool $jsonResponse, int $status, string $message): never
{
    if ($jsonResponse) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(
            ['success' => false, 'message' => $message],
            JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        exit;
    }

    if ($status === 503) {
        http_response_code($status);
        exit($message);
    }

    header('Location: index.php');
    exit;
}

function require_lecturer_auth(bool $jsonResponse = false): void
{
    lecturer_session_start();

    $lecturerId = filter_var($_SESSION['lecturer_id'] ?? null, FILTER_VALIDATE_INT);
    if (
        $lecturerId === false
        || $lecturerId === null
        || $lecturerId < 1
        || !is_string($_SESSION['lecturer_email'] ?? null)
        || !is_string($_SESSION['lecturer_name'] ?? null)
        || !is_array($_SESSION['lecturer_profile'] ?? null)
    ) {
        lecturer_auth_failure($jsonResponse, 401, 'Lecturer sign-in is required.');
    }

    try {
        $result = Database::search(
            'SELECT * FROM lecturer_profiles WHERE users_id = ? LIMIT 1',
            'i',
            [$lecturerId]
        );
        $profile = $result->fetch_assoc();

        $userResult = Database::search(
            'SELECT profile_photo_url FROM users WHERE id = ? LIMIT 1',
            'i',
            [$lecturerId]
        );
        $user = $userResult->fetch_assoc();
    } catch (Throwable $error) {
        error_log('Lecturer session validation database error: ' . $error->getMessage());
        lecturer_auth_failure($jsonResponse, 503, 'Unable to verify lecturer access right now. Please try again later.');
    }

    if (!$profile) {
        unset(
            $_SESSION['lecturer_id'],
            $_SESSION['lecturer_email'],
            $_SESSION['lecturer_name'],
            $_SESSION['lecturer_profile'],
            $_SESSION['lecturer_photo_url']
        );
        session_regenerate_id(true);
        lecturer_auth_failure($jsonResponse, 401, 'Lecturer sign-in is required.');
    }

    $_SESSION['lecturer_profile'] = $profile;
    $_SESSION['lecturer_photo_url'] = (string) ($user['profile_photo_url'] ?? '');
}

function lecturer_header_avatar(): void
{
    $name = trim((string) ($_SESSION['lecturer_name'] ?? 'Lecturer'));
    $nameParts = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initials = strtoupper(substr($nameParts[0] ?? 'L', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
    $photoUrl = trim((string) ($_SESSION['lecturer_photo_url'] ?? ''));
    $parsedPhotoUrl = parse_url($photoUrl);
    $isHttpsPhoto = is_array($parsedPhotoUrl)
        && strtolower((string) ($parsedPhotoUrl['scheme'] ?? '')) === 'https'
        && !empty($parsedPhotoUrl['host']);
    $isLocalPhoto = $photoUrl !== ''
        && is_array($parsedPhotoUrl)
        && !isset($parsedPhotoUrl['scheme'])
        && !isset($parsedPhotoUrl['host'])
        && !preg_match('~(^|/)\.\.?(/|$)~', $photoUrl);

    if (!$isHttpsPhoto && !$isLocalPhoto) {
        $photoUrl = '';
    }

    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeInitials = htmlspecialchars($initials !== '' ? $initials : 'L', ENT_QUOTES, 'UTF-8');
    $safePhotoUrl = htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8');
    $photoClass = $photoUrl === '' ? ' hidden' : '';
    $photoSource = $photoUrl === '' ? '' : ' src="' . $safePhotoUrl . '"';

    echo '<span id="lecturerHeaderAvatar" class="relative grid size-8 place-items-center overflow-hidden rounded-full bg-[#0a3d61] text-[10px] font-bold text-white">'
        . '<span id="lecturerHeaderInitials">' . $safeInitials . '</span>'
        . '<img id="lecturerHeaderPhoto"' . $photoSource . ' class="absolute inset-0' . $photoClass . ' size-full object-cover" alt="' . $safeName . '">'
        . '</span>';
}

function lecturer_logout_form(
    string $class = 'admin-menu-item admin-menu-signout',
    bool $menuItem = false,
    string $label = 'Sign Out'
): void {
    $csrfToken = htmlspecialchars(
        (string) ($_SESSION['lecturer_csrf_token'] ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
    $buttonClass = htmlspecialchars($class, ENT_QUOTES, 'UTF-8');
    $buttonLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    $role = $menuItem ? ' role="menuitem"' : '';

    echo '<form method="post" action="logout.php" class="inline">'
        . '<input type="hidden" name="csrf_token" value="' . $csrfToken . '">'
        . '<button type="submit" class="' . $buttonClass . '"' . $role . '>'
        . $buttonLabel
        . '</button></form>';
}
