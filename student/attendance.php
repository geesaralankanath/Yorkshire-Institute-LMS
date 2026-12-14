<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../config/connection.php';
session_start();
header('Cache-Control: no-store');

function checkinResult(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => $status === 200, 'message' => $message]);
    exit;
}

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$user = (int) ($_SESSION['student_id'] ?? 0);
$profile = (int) ($_SESSION['student_profile_id'] ?? 0);
if (!$user || !$profile) {
    if ($post) checkinResult(401, 'Student sign-in required.');
    http_response_code(401);
    exit('<p><a href="signin.php" target="_blank" rel="noopener">Sign in as a student</a>, then reload this class link.</p>');
}
if ($post && (empty($_SESSION['attendance_csrf']) || !is_string($_POST['csrf_token'] ?? null)
    || !hash_equals($_SESSION['attendance_csrf'], $_POST['csrf_token']))) {
    checkinResult(403, 'Reload this page before checking in.');
}
$_SESSION['attendance_csrf'] ??= bin2hex(random_bytes(32));
$id = filter_var(($post ? $_POST : $_GET)['register'] ?? ($post ? null : 0),
    FILTER_VALIDATE_INT, ['options' => ['min_range' => $post ? 1 : 0]]);
if ($id === false || ($post && !is_string($_POST['code'] ?? ''))) {
    checkinResult(422, 'Invalid check-in details.');
}

try {
    $db = Database::getConnection();
    if ($post) $db->begin_transaction();
    $student = Database::search(
        "SELECT sp.programme_id, sp.student_number, u.first_name, u.last_name FROM student_profiles sp
         JOIN users u ON u.id = sp.users_id
         JOIN status s ON s.id = u.status_id AND s.status = 'active'
         JOIN academic_status a ON a.id = sp.academic_status_id
         WHERE sp.id = ? AND sp.users_id = ? AND LOWER(a.academic_status) IN ('active','enrolled')",
        'ii', [$profile, $user]
    )->fetch_assoc();
    if (!$student) checkinResult(403, 'An active student enrolment is required.');
    $studentName = trim($student['first_name'] . ' ' . $student['last_name']);
    $studentId = (string) $student['student_number'];
    $programme = (int) $student['programme_id'];
    $classes = " FROM attendance_registers r
        JOIN class_session cs ON cs.id = r.class_session_id
        JOIN course_offerings co ON co.course_offerings_id = cs.course_offerings_course_offerings_id
        JOIN courses c ON c.courses_id = co.programme_has_courses_courses_id ";
    $eligible = $classes . "JOIN status s ON s.id = c.status_id AND s.status = 'active'
        WHERE co.programme_has_courses_programme_id = ?
        AND r.closed_at IS NULL AND r.opened_at <= NOW() AND r.expires_at > NOW()
        AND r.checkin_method IS NOT NULL";
    if ($post) {
        // Lock before checking for duplicates so concurrent submissions cannot both insert.
        $register = Database::search("SELECT r.checkin_method, r.joining_code " . $eligible .
            " AND r.id = ? FOR UPDATE", 'ii', [$programme, $id])->fetch_assoc();
        if (!$register) checkinResult(409, 'This class is closed or unavailable for your programme.');
        $code = strtoupper(trim($_POST['code'] ?? ''));
        if (($register['checkin_method'] === 'code' || $code !== '')
            && (empty($register['joining_code']) || !hash_equals($register['joining_code'], $code))) {
            checkinResult(422, 'Check the joining code with your lecturer.');
        }
        if (Database::search('SELECT id FROM attendance_marks WHERE attendance_registers_id = ?
            AND student_profiles_id = ? FOR UPDATE', 'ii', [$id, $profile])->num_rows) {
            checkinResult(409, 'You already have an attendance record for this class.');
        }
        $insert = $db->prepare("INSERT INTO attendance_marks
            (attendance_registers_id, student_profiles_id, attendance_status, marked_at)
            SELECT id, ?, 'Present', NOW() FROM attendance_registers
            WHERE id = ? AND closed_at IS NULL AND expires_at > NOW()");
        $insert->bind_param('ii', $profile, $id);
        $insert->execute();
        if ($insert->affected_rows !== 1) checkinResult(409, 'Check-in has ended.');
        $db->commit();
        checkinResult(200, 'Attendance recorded.');
    }
    $columns = "SELECT r.id, c.courses_id, c.courses_name, cs.session_title, cs.session_date, ";
    $active = Database::search($columns . "r.expires_at, r.checkin_method " . $eligible .
        " AND (? = 0 OR r.id = ?) ORDER BY r.opened_at DESC", 'iii', [$programme, $id, $id])->fetch_all(MYSQLI_ASSOC);
    $history = Database::search($columns . "m.marked_at, m.attendance_status " . $classes .
        "JOIN attendance_marks m ON m.attendance_registers_id = r.id
         WHERE m.student_profiles_id = ? ORDER BY m.marked_at DESC, m.id DESC",
        'i', [$profile])->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $error) {
    if ($post && isset($db)) $db->rollback();
    error_log('Student attendance: ' . $error->getMessage());
    if ($post) checkinResult(503, 'Unable to verify attendance. Refresh and try again.');
    http_response_code(503);
    exit('Attendance is unavailable. Please try again later.');
}

function classLabel(array $row): string
{
    return htmlspecialchars(implode(' · ', array_filter([$row['courses_id'], $row['courses_name'],
        $row['session_title'], $row['session_date']])), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance | Yorkshire Student Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="attendance.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/attendance.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="attendance.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/attendance.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="announcements.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/announcements.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="dashboard-page student-attendance-page min-h-screen min-w-80 font-sans text-[#20262c] antialiased">
    <?php
    $studentSidebarActive = 'attendance';
    include __DIR__ . '/sidebar.php';
    ?>

    <div class="dashboard-shell min-h-screen md:pl-[218px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/90 px-4 backdrop-blur-xl md:px-6">
            <button id="openSidebar" type="button" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] md:hidden" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">Attendance</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <div class="relative">
                    <button id="notificationButton" class="relative grid size-9 place-items-center rounded-lg text-[#52606b] transition hover:bg-[#e7eef3]" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                    </button>
                    <div id="notificationPanel" class="notification-panel absolute top-full right-0 z-40 mt-2 hidden w-80 overflow-hidden rounded-lg border border-[#d9e1e6] bg-white text-[#334653] shadow-lg" role="region" aria-label="Notifications">
                        <div class="notification-panel-header flex items-center justify-between border-b border-[#d9e1e6] px-3 py-2.5">
                            <h2 class="text-[11px] font-semibold">Attendance updates</h2>
                            <span class="rounded-full bg-[#eaf2f8] px-2 py-0.5 text-[8px] font-semibold text-[#35617e]">Student</span>
                        </div>
                        <a href="#history" class="notification-item flex gap-2.5 px-3 py-3">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-[#fff4d8]"><img src="../icons/time-line.svg" class="size-3.5" alt="" aria-hidden="true"></span>
                            <span><strong class="block text-[10px] font-semibold">Review your attendance standing</strong><span class="mt-0.5 block text-[9px] text-[#7b8790]">Review your recorded marks below.</span></span>
                        </a>
                    </div>
                </div>
                <div class="relative">
                    <button id="profileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="profileMenu">
                        <span class="grid size-8 place-items-center rounded-full bg-[#dfe8ee] text-[10px] font-bold text-[#23445c]"><?= htmlspecialchars(substr($studentName, 0, 1)) ?></span>
                        <span class="hidden leading-tight sm:block">
                            <strong class="block text-[10px] font-semibold"><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <small class="text-[8px] text-[#7c8790]">Student ID: <?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></small>
                        </span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="profileMenu" class="notification-panel profile-menu absolute top-full right-0 z-40 mt-2 hidden w-64 overflow-hidden rounded-lg py-1.5 shadow-lg" role="menu" aria-labelledby="profileButton">
                        <div class="profile-menu-header px-3 py-2">
                            <p class="text-[10px] font-semibold">Account</p>
                            <p class="profile-menu-student-id mt-0.5 truncate text-[9px]"><?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <a href="profile.php" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">My Profile</a>
                        <a href="dashboard.php#settings" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">Settings</a>
                        <div class="profile-menu-divider my-1"></div>
                        <a href="../transition.php?to=signin" class="profile-menu-signout block px-3 py-2 text-[10px]" role="menuitem">Sign Out</a>
                    </div>
                </div>
            </div>
        </header>

        <main class="dashboard-scrollbar px-4 py-5 sm:px-6 lg:px-7">
            <h2 class="text-2xl font-semibold">My attendance</h2>
            <section class="admin-panel mt-5 p-5 text-sm">
                <h3 class="mb-3 font-semibold">Student check-in</h3>
                <?php if (!$active): ?>
                    <p><?= $id ? 'This class is closed or unavailable for your programme.' : 'No check-ins are open.' ?></p>
                <?php endif; ?>
                <?php foreach ($active as $row): ?>
                    <form class="border-t py-4 space-y-3" method="post" data-checkin>
                        <strong><?= classLabel($row) ?></strong>
                        <p>Closes <?= htmlspecialchars($row['expires_at']) ?></p>
                        <?php if (in_array($row['id'], array_column($history, 'id'))): ?>
                            <p>Attendance already recorded.</p>
                        <?php else: ?>
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['attendance_csrf'] ?>">
                            <input type="hidden" name="register" value="<?= (int) $row['id'] ?>">
                            <?php if ($row['checkin_method'] !== 'self'): ?>
                                <label class="block">Joining code <?= $row['checkin_method'] === 'both' ? '(optional)' : '' ?>
                                    <input name="code" maxlength="8" pattern="[A-Fa-f0-9]{8}" class="rounded border p-2" <?= $row['checkin_method'] === 'code' ? 'required' : '' ?>>
                                </label>
                            <?php endif; ?>
                            <button class="quick-action-button" type="submit">Check in</button>
                            <p role="status"></p>
                        <?php endif; ?>
                    </form>
                <?php endforeach; ?>
                <a class="underline" href="attendance.php">Refresh all classes</a>
            </section>
            <section id="history" class="admin-panel mt-5 p-5 text-sm">
                <h3 class="mb-3 font-semibold">My recorded marks</h3>
                <?php if (!$history): ?><p>No recorded marks yet.</p><?php endif; ?>
                <?php foreach ($history as $row): ?>
                    <p class="border-t py-3"><?= classLabel($row) ?> · <strong><?= htmlspecialchars($row['attendance_status'] ?? 'Unspecified') ?></strong> <?= htmlspecialchars($row['marked_at'] ?? '') ?></p>
                <?php endforeach; ?>
            </section>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="dashboard.php" class="hover:text-[#234b67]">Student Dashboard</a><a href="schedule.php" class="hover:text-[#234b67]">My Schedule</a></nav>
            <span>System Version: v1.0</span>
        </footer>
    </div>

</body>
</html>
