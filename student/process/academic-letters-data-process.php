<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../auth.php';
$student = studentRequireAuth();

function respondStudentAcademicLetters(bool $success, array $data = [], int $status = 200): never
{
    studentRespondJson(['success' => $success] + $data, $status, 'Student academic letters');
}

function studentAcademicLetterCapabilities(): array
{
    return [
        'catalogue' => false,
        'request_history' => false,
        'request_submission' => false,
        'duplicate_prevention' => false,
        'approval_status' => false,
        'rejection_reason' => false,
        'approved_downloads' => false,
    ];
}

function studentAcademicLetterLimitations(bool $hasRelatedSchema): array
{
    $schemaDescription = $hasRelatedSchema
        ? 'Related table or column names exist, but the schema does not establish a complete supported student-letter workflow.'
        : 'No academic-letter, document, or certificate tables or fields exist in the active database.';

    return [
        $schemaDescription,
        'A persisted catalogue is required to identify Internship, Course Transcript, Module Completion, and Student Confirmation letters.',
        'Request submission and history require a request table linked to the authenticated student profile.',
        'Approval status and rejection reasons require persisted decision fields linked to each request.',
        'Approved downloads require a stored file reference linked to an approved request and its student owner.',
        'Duplicate request prevention is unavailable without persistent request records.',
    ];
}

function studentAcademicLetterSchemaRows(): array
{
    return Database::search(
        "SELECT TABLE_NAME, COLUMN_NAME
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
            AND (
                TABLE_NAME LIKE '%letter%'
                OR TABLE_NAME LIKE '%document%'
                OR TABLE_NAME LIKE '%certificate%'
                OR COLUMN_NAME LIKE '%letter%'
                OR COLUMN_NAME LIKE '%document%'
                OR COLUMN_NAME LIKE '%certificate%'
            )
         ORDER BY TABLE_NAME, ORDINAL_POSITION"
    )->fetchAll(PDO::FETCH_ASSOC);
}

function studentAcademicLetterRequestUnavailable(bool $hasRelatedSchema): never
{
    respondStudentAcademicLetters(false, [
        'code' => 'academic_letter_schema_unavailable',
        'message' => 'The academic letter request was not submitted because the database has no supporting letter catalogue or request records.',
        'capabilities' => studentAcademicLetterCapabilities(),
        'limitations' => studentAcademicLetterLimitations($hasRelatedSchema),
    ], 503);
}

$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    respondStudentAcademicLetters(false, ['message' => 'Method not allowed.'], 405);
}

try {
    $schemaRows = studentAcademicLetterSchemaRows();
    $message = $schemaRows === []
        ? 'Academic letters are unavailable because the database has no academic letter catalogue or student request records.'
        : 'Academic letters are unavailable because related database fields do not define a supported student request and approval workflow.';

    if ($method === 'GET') {
        if (isset($_GET['download_id'])) {
            respondStudentAcademicLetters(false, [
                'code' => 'approved_letter_unavailable',
                'message' => 'No approved student letter files are available for download.',
            ], 404);
        }

        respondStudentAcademicLetters(true, [
            'letter_types' => [],
            'requests' => [],
            'capabilities' => studentAcademicLetterCapabilities(),
            'message' => $message,
            'limitations' => studentAcademicLetterLimitations($schemaRows !== []),
        ]);
    }
} catch (Throwable $exception) {
    error_log('Student academic letter schema lookup failed: ' . $exception->getMessage());
    respondStudentAcademicLetters(false, ['message' => 'Academic letter data is temporarily unavailable. Please try again later.'], 503);
}

$contentType = strtolower(trim(explode(';', (string) ($_SERVER['CONTENT_TYPE'] ?? ''))[0]));
if ($contentType !== 'application/json') {
    respondStudentAcademicLetters(false, ['message' => 'Requests must use application/json.'], 415);
}

$rawBody = file_get_contents('php://input');
if (!is_string($rawBody) || strlen($rawBody) > 8192) {
    respondStudentAcademicLetters(false, ['message' => 'The request body is invalid or too large.'], 413);
}

try {
    $input = json_decode($rawBody, true, 16, JSON_THROW_ON_ERROR);
} catch (JsonException $exception) {
    respondStudentAcademicLetters(false, ['message' => 'The request body must contain valid JSON.'], 400);
}

if (!is_array($input) || array_is_list($input)) {
    respondStudentAcademicLetters(false, ['message' => 'The request body must be a JSON object.'], 422);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? null);
if (!studentValidateCsrfToken($csrfToken)) {
    respondStudentAcademicLetters(false, ['message' => 'Your session token is invalid. Refresh the page and try again.'], 403);
}

$letterTypeId = filter_var($input['letter_type_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$purpose = isset($input['purpose']) && is_string($input['purpose'])
    ? trim($input['purpose'])
    : '';
$recipient = $input['recipient'] ?? '';
$notes = $input['notes'] ?? '';

if ($letterTypeId === false) {
    respondStudentAcademicLetters(false, ['message' => 'Select a valid academic letter type.'], 422);
}
if ($purpose === '' || mb_strlen($purpose, 'UTF-8') > 1000) {
    respondStudentAcademicLetters(false, ['message' => 'Purpose is required and must be 1,000 characters or fewer.'], 422);
}
if (!is_string($recipient) || mb_strlen(trim($recipient), 'UTF-8') > 200) {
    respondStudentAcademicLetters(false, ['message' => 'Recipient must be 200 characters or fewer.'], 422);
}
if (!is_string($notes) || mb_strlen(trim($notes), 'UTF-8') > 1000) {
    respondStudentAcademicLetters(false, ['message' => 'Notes must be 1,000 characters or fewer.'], 422);
}

studentAcademicLetterRequestUnavailable($schemaRows !== []);
