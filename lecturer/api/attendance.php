<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../auth.php';
require_lecturer_auth(true);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function attendanceReply(int $status, string $message, array $data = []): never
{
    http_response_code($status);
    echo json_encode(['success' => $status === 200, 'message' => $message, 'data' => $data],
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if (!$post && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    attendanceReply(405, 'Use GET or POST.');
}
$input = $post ? $_POST : $_GET;
$action = $input['action'] ?? 'load';
if ($post && (!is_string($input['csrf_token'] ?? null)
    || !hash_equals($_SESSION['lecturer_csrf_token'], $input['csrf_token']))) {
    attendanceReply(403, 'Reload attendance and try again.');
}
if (!in_array($action, $post ? ['start', 'end'] : ['load'], true)) {
    attendanceReply(400, 'Invalid attendance action.');
}
$positive = ['options' => ['min_range' => 1]];
$class = filter_var($input['class_id'] ?? null, FILTER_VALIDATE_INT, $positive);
$register = filter_var($input['register'] ?? null, FILTER_VALIDATE_INT, $positive);
if (!$class || (($action === 'end' || isset($input['register'])) && !$register)) {
    attendanceReply(422, 'Choose a valid class and register.');
}
$duration = $input['duration'] ?? '';
$method = $input['method'] ?? '';
if ($action === 'start' && (!in_array($duration, ['10','15','20','30'], true)
    || !in_array($method, ['code','self','both'], true) || isset($input['register']))) {
    attendanceReply(422, 'Choose a valid duration and check-in method.');
}

try {
    $db = Database::getConnection();
    $db->begin_transaction();
    // Serialize starts for a class, including when no register exists yet.
    $owner = Database::search(
        "SELECT co.programme_has_courses_programme_id AS programme, cs.session_status
         FROM class_session cs
         JOIN course_offerings co ON co.course_offerings_id = cs.course_offerings_course_offerings_id
         JOIN courses c ON c.courses_id = co.programme_has_courses_courses_id
         JOIN status s ON s.id = c.status_id AND s.status = 'active'
         WHERE cs.id = ? AND c.users_id = ?" . ($post ? ' FOR UPDATE' : ''),
        'ii', [$class, (int) $_SESSION['lecturer_id']]
    )->fetch_assoc();
    if (!$owner) attendanceReply(404, 'Class unavailable.');
    if ($action === 'start') {
        if (strtolower((string) $owner['session_status']) !== 'scheduled') {
            attendanceReply(409, 'Only scheduled classes can open check-in.');
        }
        if (Database::search('SELECT id FROM attendance_registers WHERE class_session_id = ?
            AND closed_at IS NULL AND expires_at > NOW() FOR UPDATE', 'i', [$class])->num_rows) {
            attendanceReply(409, 'Check-in is already open. Refresh to see the live register.');
        }
        $code = $method === 'self' ? null : strtoupper(bin2hex(random_bytes(4)));
        Database::iud('INSERT INTO attendance_registers
            (class_session_id, opened_at, expires_at, checkin_method, joining_code)
            VALUES (?, NOW(), DATE_ADD(NOW(), INTERVAL ? MINUTE), ?, ?)',
            'iiss', [$class, (int) $duration, $method, $code]);
        $register = $db->insert_id;
        if (!$register) throw new RuntimeException('No register created.');
    } elseif ($action === 'end') {
        $close = $db->prepare('UPDATE attendance_registers SET closed_at = NOW(), joining_code = NULL
            WHERE id = ? AND class_session_id = ? AND closed_at IS NULL AND expires_at > NOW()');
        $close->bind_param('ii', $register, $class);
        $close->execute();
        if ($close->affected_rows !== 1) attendanceReply(409, 'Register unavailable or already closed. Refresh to check.');
    }

    $sessions = Database::search(
        'SELECT id, opened_at, closed_at, expires_at, checkin_method, joining_code,
                IF(closed_at IS NULL AND opened_at <= NOW() AND expires_at > NOW(),
                   TIMESTAMPDIFF(SECOND, NOW(), expires_at), 0) AS remaining
         FROM attendance_registers WHERE class_session_id = ?
         ORDER BY remaining > 0 DESC, opened_at DESC, id DESC',
        'i', [$class]
    )->fetch_all(MYSQLI_ASSOC);
    $current = null;
    $history = [];
    foreach ($sessions as $row) {
        $code = $row['joining_code'];
        unset($row['joining_code']);
        $history[] = $row;
        if (!$current && (!$register || $register === (int) $row['id'])) {
            $current = $row;
            if ($row['remaining'] > 0) {
                if (!is_file(__DIR__ . '/../../student/attendance.php')) {
                    throw new RuntimeException('Missing student attendance page.');
                }
                $base = rtrim(dirname($_SERVER['SCRIPT_NAME'], 3), '/\\');
                $current['link'] = $base . '/student/attendance.php?register=' . (int) $row['id'];
                $current['code'] = $code;
            }
        }
    }
    if ($register && !$current) attendanceReply(404, 'Register unavailable.');
    $marks = $current ? Database::search(
        "SELECT sp.student_number, CONCAT_WS(' ', u.first_name, u.last_name) AS name,
                m.marked_at, m.attendance_status
         FROM attendance_marks m JOIN student_profiles sp ON sp.id = m.student_profiles_id
         JOIN users u ON u.id = sp.users_id
         WHERE m.attendance_registers_id = ? ORDER BY m.marked_at DESC, m.id DESC",
        'i', [$current['id']]
    )->fetch_all(MYSQLI_ASSOC) : [];
    $enrolled = (int) Database::search(
        "SELECT COUNT(*) FROM student_profiles sp
         JOIN academic_status a ON a.id = sp.academic_status_id
         JOIN users u ON u.id = sp.users_id JOIN status s ON s.id = u.status_id
         WHERE sp.programme_id = ? AND LOWER(a.academic_status) IN ('active','enrolled') AND s.status = 'active'",
        'i', [$owner['programme']]
    )->fetch_row()[0];
    $db->commit();
    attendanceReply(200, ['start' => 'Check-in started.', 'end' => 'Check-in ended.', 'load' => 'Attendance refreshed.'][$action],
        compact('current', 'marks', 'history', 'enrolled'));
} catch (Throwable $error) {
    if (isset($db)) $db->rollback();
    error_log('Lecturer attendance: ' . $error->getMessage());
    attendanceReply(503, 'Unable to confirm attendance. Refresh and try again.');
}
