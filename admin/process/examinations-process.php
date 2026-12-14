<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function respondExaminations(bool $success, string $message, array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message] + $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function examinationRequestValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function examinationFieldLength(string $value): int
{
    if (preg_match_all('/./us', $value, $matches) === false) {
        return PHP_INT_MAX;
    }

    return count($matches[0]);
}

function releaseExaminationIdLock(mysqli $connection): void
{
    $connection->query("SELECT RELEASE_LOCK('ylms_examination_assignment_id')");
}

if (!isset($_SESSION['admin_id'])) {
    respondExaminations(false, 'Administrator sign-in is required.', [], 401);
}

require_once __DIR__ . '/../../config/connection.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    try {
        $connection = Database::getConnection();

        $offeringResult = $connection->query(
            'SELECT co.course_offerings_id, co.start_date, co.end_date,
                    c.courses_id, c.courses_name, p.programme, ap.academic_period_name
             FROM course_offerings AS co
             INNER JOIN programme_has_courses AS phc
                ON phc.programme_id = co.programme_has_courses_programme_id
               AND phc.courses_id = co.programme_has_courses_courses_id
             INNER JOIN courses AS c ON c.courses_id = phc.courses_id
             INNER JOIN programme AS p ON p.id = phc.programme_id
             INNER JOIN academic_periods AS ap ON ap.id = co.academic_periods_id
             ORDER BY c.courses_name, p.programme, ap.academic_period_name, co.course_offerings_id'
        );
        $offerings = [];
        while ($row = $offeringResult->fetch_assoc()) {
            $offerings[] = [
                'id' => (int) $row['course_offerings_id'],
                'courseId' => (string) $row['courses_id'],
                'course' => (string) $row['courses_name'],
                'programme' => (string) $row['programme'],
                'academicPeriod' => (string) $row['academic_period_name'],
                'startDate' => (string) $row['start_date'],
                'endDate' => (string) $row['end_date'],
            ];
        }

        $categoryResult = $connection->query(
            'SELECT assignment_category_id, assignment_category
             FROM assignment_category
             ORDER BY assignment_category'
        );
        $categories = [];
        while ($row = $categoryResult->fetch_assoc()) {
            $categories[] = [
                'id' => (int) $row['assignment_category_id'],
                'name' => (string) $row['assignment_category'],
            ];
        }

        $assessmentResult = $connection->query(
            'SELECT a.id, a.title, a.description, a.due_date, a.total_marks,
                    a.assignment_category AS category_id, ac.assignment_category AS category,
                    co.course_offerings_id, c.courses_id, c.courses_name,
                    p.programme, ap.academic_period_name
             FROM assignments AS a
             INNER JOIN assignment_category AS ac
                ON ac.assignment_category_id = a.assignment_category
             INNER JOIN course_offerings AS co
                ON co.course_offerings_id = a.course_offerings_course_offerings_id
             INNER JOIN programme_has_courses AS phc
                ON phc.programme_id = co.programme_has_courses_programme_id
               AND phc.courses_id = co.programme_has_courses_courses_id
             INNER JOIN courses AS c ON c.courses_id = phc.courses_id
             INNER JOIN programme AS p ON p.id = phc.programme_id
             INNER JOIN academic_periods AS ap ON ap.id = co.academic_periods_id
             ORDER BY a.due_date IS NULL, a.due_date, a.id DESC'
        );
        $assessments = [];
        while ($row = $assessmentResult->fetch_assoc()) {
            $assessments[] = [
                'id' => (int) $row['id'],
                'title' => (string) ($row['title'] ?? ''),
                'description' => (string) ($row['description'] ?? ''),
                'dueDate' => (string) ($row['due_date'] ?? ''),
                'totalMarks' => (int) ($row['total_marks'] ?? 0),
                'categoryId' => (int) $row['category_id'],
                'category' => (string) $row['category'],
                'offeringId' => (int) $row['course_offerings_id'],
                'courseId' => (string) $row['courses_id'],
                'course' => (string) $row['courses_name'],
                'programme' => (string) $row['programme'],
                'academicPeriod' => (string) $row['academic_period_name'],
            ];
        }

        $csrfToken = (string) ($_SESSION['csrf_token'] ?? '');
        if ($csrfToken === '') {
            $csrfToken = bin2hex(random_bytes(32));
            $_SESSION['csrf_token'] = $csrfToken;
        }

        respondExaminations(true, 'Examinations loaded.', [
            'assessments' => $assessments,
            'offerings' => $offerings,
            'categories' => $categories,
            'today' => date('Y-m-d'),
            'csrfToken' => $csrfToken,
        ]);
    } catch (Throwable $error) {
        error_log('Examination lookup failed: ' . $error->getMessage());
        respondExaminations(false, 'Examinations could not be loaded. Please try again.', [], 500);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: GET, POST');
    respondExaminations(false, 'Method not allowed.', [], 405);
}

$submittedToken = examinationRequestValue('csrf_token');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    respondExaminations(false, 'Your session validation failed. Refresh the page and try again.', [], 403);
}

$action = examinationRequestValue('action');
$rawId = examinationRequestValue('id');
$id = $rawId === '' ? null : filter_var($rawId, FILTER_VALIDATE_INT);
if ($rawId !== '' && ($id === false || $id === null || $id < 1)) {
    respondExaminations(false, 'Choose a valid examination record.', [], 422);
}

if ($action === 'delete') {
    if ($id === null) {
        respondExaminations(false, 'Choose an examination to delete.', [], 422);
    }

    $connection = null;
    $transactionStarted = false;
    try {
        $connection = Database::getConnection();
        $connection->begin_transaction();
        $transactionStarted = true;

        $assignmentStatement = $connection->prepare('SELECT id FROM assignments WHERE id = ? LIMIT 1 FOR UPDATE');
        $assignmentStatement->bind_param('i', $id);
        $assignmentStatement->execute();
        $assignment = $assignmentStatement->get_result()->fetch_assoc();
        $assignmentStatement->close();
        if (!$assignment) {
            $connection->rollback();
            $transactionStarted = false;
            respondExaminations(false, 'Examination not found.', [], 404);
        }

        $submissionStatement = $connection->prepare(
            'SELECT COUNT(*) AS submission_count FROM assignment_submissions WHERE assignments_id = ?'
        );
        $submissionStatement->bind_param('i', $id);
        $submissionStatement->execute();
        $submissionRow = $submissionStatement->get_result()->fetch_assoc();
        $submissionStatement->close();
        if ((int) ($submissionRow['submission_count'] ?? 0) > 0) {
            $connection->rollback();
            $transactionStarted = false;
            respondExaminations(
                false,
                'This examination has submissions and cannot be deleted without removing student records.',
                [],
                409
            );
        }

        $deleteStatement = $connection->prepare('DELETE FROM assignments WHERE id = ?');
        $deleteStatement->bind_param('i', $id);
        $deleteStatement->execute();
        $deleted = $deleteStatement->affected_rows === 1;
        $deleteStatement->close();
        if (!$deleted) {
            $connection->rollback();
            $transactionStarted = false;
            respondExaminations(false, 'Examination could not be deleted.', [], 409);
        }

        $connection->commit();
        $transactionStarted = false;
        respondExaminations(true, 'Examination deleted.');
    } catch (Throwable $error) {
        if ($connection instanceof mysqli && $transactionStarted) {
            $connection->rollback();
        }
        error_log('Examination deletion failed: ' . $error->getMessage());
        respondExaminations(false, 'Examination could not be deleted. Please try again.', [], 500);
    }
}

if (!in_array($action, ['create', 'update'], true)) {
    respondExaminations(false, 'Choose a valid examination action.', [], 422);
}
if (($action === 'create' && $id !== null) || ($action === 'update' && $id === null)) {
    respondExaminations(false, 'The examination request is incomplete.', [], 422);
}

$title = examinationRequestValue('title');
$description = examinationRequestValue('description');
$dueDate = examinationRequestValue('due_date');
$rawTotalMarks = examinationRequestValue('total_marks');
$rawOfferingId = examinationRequestValue('offering_id');
$rawCategoryId = examinationRequestValue('category_id');
$offeringId = filter_var($rawOfferingId, FILTER_VALIDATE_INT);
$categoryId = filter_var($rawCategoryId, FILTER_VALIDATE_INT);

if (
    $title === ''
    || $dueDate === ''
    || $rawTotalMarks === ''
    || $offeringId === false
    || $offeringId === null
    || $offeringId < 1
    || $categoryId === false
    || $categoryId === null
    || $categoryId < 1
) {
    respondExaminations(false, 'Complete all required examination fields.', [], 422);
}
if (
    examinationFieldLength($title) > 45
    || examinationFieldLength($description) > 150
    || preg_match('/[\x00-\x1F\x7F]/u', $title) === 1
    || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $description) === 1
    || preg_match('/[\x{10000}-\x{10FFFF}]/u', $title . $description) === 1
) {
    respondExaminations(false, 'One or more fields exceed the allowed length or contain unsupported characters.', [], 422);
}

$date = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
$dateErrors = DateTimeImmutable::getLastErrors();
if (
    !$date
    || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
    || $date->format('Y-m-d') !== $dueDate
) {
    respondExaminations(false, 'Enter a valid examination due date.', [], 422);
}
if (preg_match('/^\d{1,10}$/', $rawTotalMarks) !== 1) {
    respondExaminations(false, 'Maximum marks must be a whole number between 1 and 9,999,999,999.', [], 422);
}
$totalMarks = (int) $rawTotalMarks;
if ($totalMarks < 1 || $totalMarks > 9999999999) {
    respondExaminations(false, 'Maximum marks must be a whole number between 1 and 9,999,999,999.', [], 422);
}

$connection = null;
$transactionStarted = false;
$idLockAcquired = false;
try {
    $connection = Database::getConnection();
    $offeringStatement = $connection->prepare(
        'SELECT course_offerings_id FROM course_offerings WHERE course_offerings_id = ? LIMIT 1'
    );
    $offeringStatement->bind_param('i', $offeringId);
    $offeringStatement->execute();
    $offering = $offeringStatement->get_result()->fetch_assoc();
    $offeringStatement->close();
    if (!$offering) {
        respondExaminations(false, 'Choose a valid course offering.', [], 422);
    }

    $categoryStatement = $connection->prepare(
        'SELECT assignment_category_id FROM assignment_category WHERE assignment_category_id = ? LIMIT 1'
    );
    $categoryStatement->bind_param('i', $categoryId);
    $categoryStatement->execute();
    $category = $categoryStatement->get_result()->fetch_assoc();
    $categoryStatement->close();
    if (!$category) {
        respondExaminations(false, 'Choose a valid examination type.', [], 422);
    }

    if ($action === 'create') {
        $lockResult = $connection->query(
            "SELECT GET_LOCK('ylms_examination_assignment_id', 5) AS lock_acquired"
        )->fetch_assoc();
        $idLockAcquired = (int) ($lockResult['lock_acquired'] ?? 0) === 1;
        if (!$idLockAcquired) {
            respondExaminations(false, 'Another examination is being saved. Please try again.', [], 503);
        }

        $connection->begin_transaction();
        $transactionStarted = true;
        $nextIdResult = $connection->query('SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM assignments');
        $nextIdRow = $nextIdResult->fetch_assoc();
        $newId = (int) ($nextIdRow['next_id'] ?? 0);
        if ($newId < 1 || $newId > 2147483647) {
            throw new RuntimeException('The assignment ID sequence has reached its limit.');
        }

        $insertStatement = $connection->prepare(
            'INSERT INTO assignments
                (id, title, description, due_date, total_marks, created_at,
                 course_offerings_course_offerings_id, assignment_category)
             VALUES (?, ?, ?, ?, ?, CURRENT_DATE, ?, ?)'
        );
        $insertStatement->bind_param(
            'issssii',
            $newId,
            $title,
            $description,
            $dueDate,
            $rawTotalMarks,
            $offeringId,
            $categoryId
        );
        $insertStatement->execute();
        $insertStatement->close();
        $connection->commit();
        $transactionStarted = false;
        releaseExaminationIdLock($connection);
        $idLockAcquired = false;
        respondExaminations(true, 'Examination created.', ['id' => $newId], 201);
    }

    $connection->begin_transaction();
    $transactionStarted = true;
    $updateStatement = $connection->prepare(
        'UPDATE assignments
         SET title = ?, description = ?, due_date = ?, total_marks = ?,
             course_offerings_course_offerings_id = ?, assignment_category = ?
         WHERE id = ?'
    );
    $updateStatement->bind_param(
        'ssssiii',
        $title,
        $description,
        $dueDate,
        $rawTotalMarks,
        $offeringId,
        $categoryId,
        $id
    );
    $updateStatement->execute();
    $updated = $updateStatement->affected_rows;
    $updateStatement->close();

    if ($updated === 0) {
        $existsStatement = $connection->prepare('SELECT id FROM assignments WHERE id = ? LIMIT 1');
        $existsStatement->bind_param('i', $id);
        $existsStatement->execute();
        $exists = $existsStatement->get_result()->fetch_assoc();
        $existsStatement->close();
        if (!$exists) {
            $connection->rollback();
            $transactionStarted = false;
            respondExaminations(false, 'Examination not found.', [], 404);
        }
    }

    $connection->commit();
    $transactionStarted = false;
    respondExaminations(true, 'Examination updated.', ['id' => $id]);
} catch (Throwable $error) {
    if ($connection instanceof mysqli && $transactionStarted) {
        $connection->rollback();
    }
    if ($connection instanceof mysqli && $idLockAcquired) {
        releaseExaminationIdLock($connection);
    }
    error_log('Examination save failed: ' . $error->getMessage());
    respondExaminations(false, 'Examination could not be saved. Please try again.', [], 500);
}
