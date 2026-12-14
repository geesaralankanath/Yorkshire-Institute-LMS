<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../auth.php';
date_default_timezone_set('Asia/Colombo');
require_lecturer_auth(true);

function respondAssignmentReview(bool $success, string $message, array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message, 'data' => $data],
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

$method = (string) ($_SERVER['REQUEST_METHOD'] ?? '');
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    respondAssignmentReview(false, 'Method not allowed.', [], 405);
}

$lecturerId = (int) $_SESSION['lecturer_id'];

if ($method === 'GET') {
    $assignmentId = filter_var($_GET['assignment_id'] ?? null, FILTER_VALIDATE_INT);
    if ($assignmentId === false || $assignmentId === null || $assignmentId < 1) {
        respondAssignmentReview(false, 'A valid assignment is required.', [], 422);
    }

    try {
        $assignmentResult = Database::search(
            "SELECT a.id, a.title, a.description, a.due_date, a.total_marks,
                    c.courses_id, c.courses_name
             FROM assignments AS a
             INNER JOIN course_offerings AS co
                 ON co.course_offerings_id = a.course_offerings_course_offerings_id
             INNER JOIN courses AS c ON c.courses_id = co.programme_has_courses_courses_id
             INNER JOIN status AS course_status
                 ON course_status.id = c.status_id AND course_status.status = 'active'
             WHERE a.id = ? AND c.users_id = ?
             LIMIT 1",
            'ii',
            [$assignmentId, $lecturerId]
        );
        $assignment = $assignmentResult->fetch_assoc();

        if (!$assignment) {
            respondAssignmentReview(false, 'Assignment was not found.', [], 404);
        }

        $submissionResult = Database::search(
            "SELECT submission.id, submission.submitted_at, submission.submission_status,
                    student.student_number, user.first_name, user.last_name,
                    (
                        SELECT grade.marks_awarded
                        FROM grading_records AS grade
                        WHERE grade.assignment_submissions_id = submission.id
                        ORDER BY grade.id DESC
                        LIMIT 1
                    ) AS marks_awarded,
                    (
                        SELECT grade.feedback
                        FROM grading_records AS grade
                        WHERE grade.assignment_submissions_id = submission.id
                        ORDER BY grade.id DESC
                        LIMIT 1
                    ) AS feedback
             FROM assignment_submissions AS submission
             INNER JOIN student_profiles AS student
                 ON student.id = submission.student_profiles_id
             INNER JOIN users AS user ON user.id = student.users_id
             WHERE submission.assignments_id = ?
             ORDER BY submission.submitted_at DESC, submission.id DESC",
            'i',
            [$assignmentId]
        );

        $submissions = [];
        $pending = 0;
        while ($submission = $submissionResult->fetch_assoc()) {
            $marksAwarded = $submission['marks_awarded'] !== null
                ? (float) $submission['marks_awarded']
                : null;
            if ($marksAwarded === null) {
                $pending++;
            }

            $studentName = trim((string) $submission['first_name'] . ' ' . (string) $submission['last_name']);
            $submittedAt = (string) ($submission['submitted_at'] ?? '');
            $submissions[] = [
                'id' => (int) $submission['id'],
                'studentName' => $studentName !== '' ? $studentName : 'Student',
                'studentNumber' => (string) ($submission['student_number'] ?? ''),
                'submittedAt' => $submittedAt !== ''
                    ? (new DateTimeImmutable($submittedAt))->format('M j, Y')
                    : 'Date not recorded',
                'submissionStatus' => (string) ($submission['submission_status'] ?? ''),
                'marksAwarded' => $marksAwarded,
                'feedback' => (string) ($submission['feedback'] ?? ''),
                'hasAttachment' => false,
            ];
        }

        $dueDate = (string) ($assignment['due_date'] ?? '');
        respondAssignmentReview(
            true,
            'Assignment submissions loaded.',
            [
                'assignment' => [
                    'id' => (int) $assignment['id'],
                    'title' => (string) ($assignment['title'] ?? 'Untitled assignment'),
                    'description' => (string) ($assignment['description'] ?? ''),
                    'courseCode' => (string) $assignment['courses_id'],
                    'courseTitle' => (string) $assignment['courses_name'],
                    'dueDate' => $dueDate !== ''
                        ? (new DateTimeImmutable($dueDate))->format('M j, Y')
                        : 'No due date',
                    'totalMarks' => (float) ($assignment['total_marks'] ?? 0),
                ],
                'submissions' => $submissions,
                'summary' => [
                    'submitted' => count($submissions),
                    'pending' => $pending,
                ],
            ]
        );
    } catch (Throwable $error) {
        error_log('Lecturer assignment review query failed: ' . $error->getMessage());
        respondAssignmentReview(false, 'Assignment submissions could not be loaded. Please try again later.', [], 500);
    }
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    respondAssignmentReview(false, 'Invalid request data.', [], 400);
}

$csrfToken = $payload['csrf_token'] ?? null;
if (
    !is_string($csrfToken)
    || !is_string($_SESSION['lecturer_csrf_token'] ?? null)
    || !hash_equals($_SESSION['lecturer_csrf_token'], $csrfToken)
) {
    respondAssignmentReview(false, 'Your session expired. Refresh the page and try again.', [], 403);
}

$submissionId = filter_var($payload['submission_id'] ?? null, FILTER_VALIDATE_INT);
$marksAwardedInput = $payload['marks_awarded'] ?? null;
$feedback = $payload['feedback'] ?? '';
$marksAwardedText = is_int($marksAwardedInput) || is_float($marksAwardedInput) || is_string($marksAwardedInput)
    ? (string) $marksAwardedInput
    : '';
if (
    $submissionId === false
    || $submissionId === null
    || $submissionId < 1
    || !preg_match('/^\d+(?:\.\d{1,2})?$/D', $marksAwardedText)
    || !is_string($feedback)
    || strlen($feedback) > 2000
) {
    respondAssignmentReview(false, 'Enter a valid mark and feedback.', [], 422);
}

$marksAwarded = (float) $marksAwardedInput;
if (!is_finite($marksAwarded) || $marksAwarded < 0) {
    respondAssignmentReview(false, 'The mark must be a non-negative number.', [], 422);
}

$connection = null;
$transactionOpen = false;
try {
    $connection = Database::getConnection();
    $connection->begin_transaction();
    $transactionOpen = true;

    $submissionStatement = $connection->prepare(
        "SELECT submission.id, assignment.total_marks
         FROM assignment_submissions AS submission
         INNER JOIN assignments AS assignment ON assignment.id = submission.assignments_id
         INNER JOIN course_offerings AS offering
             ON offering.course_offerings_id = assignment.course_offerings_course_offerings_id
         INNER JOIN courses AS course ON course.courses_id = offering.programme_has_courses_courses_id
         INNER JOIN status AS course_status
             ON course_status.id = course.status_id AND course_status.status = 'active'
         WHERE submission.id = ? AND course.users_id = ?
         LIMIT 1
         FOR UPDATE"
    );
    $submissionStatement->bind_param('ii', $submissionId, $lecturerId);
    $submissionStatement->execute();
    $ownedSubmission = $submissionStatement->get_result()->fetch_assoc();
    $submissionStatement->close();

    if (!$ownedSubmission) {
        $connection->rollback();
        $transactionOpen = false;
        respondAssignmentReview(false, 'Submission was not found.', [], 404);
    }

    $maximumMarks = (float) ($ownedSubmission['total_marks'] ?? 0);
    if ($maximumMarks <= 0 || $marksAwarded > $maximumMarks) {
        $connection->rollback();
        $transactionOpen = false;
        respondAssignmentReview(false, 'The mark must be between 0 and the assignment maximum.', [], 422);
    }

    $gradeStatement = $connection->prepare(
        'SELECT id FROM grading_records WHERE assignment_submissions_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE'
    );
    $gradeStatement->bind_param('i', $submissionId);
    $gradeStatement->execute();
    $existingGrade = $gradeStatement->get_result()->fetch_assoc();
    $gradeStatement->close();

    if ($existingGrade) {
        $gradeStatement = $connection->prepare(
            'UPDATE grading_records SET marks_awarded = ?, feedback = ? WHERE id = ?'
        );
        $gradeId = (int) $existingGrade['id'];
        $gradeStatement->bind_param('dsi', $marksAwarded, $feedback, $gradeId);
    } else {
        $gradeStatement = $connection->prepare(
            'INSERT INTO grading_records (assignment_submissions_id, marks_awarded, feedback) VALUES (?, ?, ?)'
        );
        $gradeStatement->bind_param('ids', $submissionId, $marksAwarded, $feedback);
    }
    $gradeStatement->execute();
    $gradeStatement->close();

    $connection->commit();
    $transactionOpen = false;
    respondAssignmentReview(true, 'Grade saved.', [
        'submissionId' => (int) $submissionId,
        'marksAwarded' => $marksAwarded,
        'feedback' => $feedback,
        'maximumMarks' => $maximumMarks,
    ]);
} catch (Throwable $error) {
    if ($transactionOpen && $connection instanceof mysqli) {
        $connection->rollback();
    }
    error_log('Lecturer assignment grade save failed: ' . $error->getMessage());
    respondAssignmentReview(false, 'Grade could not be saved. Please try again later.', [], 500);
}
