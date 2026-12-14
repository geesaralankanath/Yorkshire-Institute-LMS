<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function formValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function returnToStudentForm(
    string $message,
    bool $isError,
    array $values = [],
    ?int $status = null,
    array $data = []
): never
{
    if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        http_response_code($status ?? ($isError ? 422 : 200));
        echo json_encode(
            ['success' => !$isError, 'message' => $message] + $data,
            JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        exit;
    }

    $_SESSION['add_student_feedback'] = [
        'message' => $message,
        'is_error' => $isError,
    ];
    $_SESSION['add_student_form_values'] = $values;
    $_SESSION['open_add_student_dialog'] = $isError;
    header('Location: ../students.php');
    exit;
}

if (!isset($_SESSION['admin_id'])) {
    if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
        returnToStudentForm('Administrator sign-in is required.', true, [], 401);
    }

    header('Location: ../signin.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    returnToStudentForm('Method not allowed.', true, [], 405);
}

require_once __DIR__ . '/../../config/connection.php';

$formValues = [
    'first_name' => formValue('first_name'),
    'last_name' => formValue('last_name'),
    'email' => strtolower(formValue('email')),
    'phone' => formValue('phone'),
    'dob' => formValue('dob'),
    'emergency_contact' => formValue('emergency_contact'),
    'programme_id' => formValue('programme_id'),
    'intake_id' => formValue('intake_id'),
    'academic_status_id' => formValue('academic_status_id'),
    'expected_completion_year' => formValue('expected_completion_year'),
    'account_status' => formValue('account_status'),
];
$password = $_POST['password'] ?? '';
$password = is_string($password) ? $password : '';

$submittedToken = formValue('csrf_token');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    returnToStudentForm('Your session validation failed. Please try again.', true, $formValues, 403);
}

if (
    $formValues['first_name'] === ''
    || $formValues['last_name'] === ''
    || $formValues['email'] === ''
    || $formValues['phone'] === ''
    || $formValues['dob'] === ''
    || $formValues['emergency_contact'] === ''
    || $formValues['programme_id'] === ''
    || $formValues['intake_id'] === ''
    || $formValues['academic_status_id'] === ''
    || $formValues['expected_completion_year'] === ''
    || $password === ''
) {
    returnToStudentForm('Complete all required fields before creating the student account.', true, $formValues, 422);
}

if (
    strlen($formValues['first_name']) > 50
    || strlen($formValues['last_name']) > 50
    || strlen($formValues['email']) > 150
    || strlen($formValues['phone']) > 20
    || strlen($formValues['emergency_contact']) > 20
) {
    returnToStudentForm('One or more fields exceed the allowed length.', true, $formValues, 422);
}

if (!filter_var($formValues['email'], FILTER_VALIDATE_EMAIL)) {
    returnToStudentForm('Enter a valid university email address.', true, $formValues, 422);
}

if (
    !preg_match('/^[0-9+().\-\s]{7,20}$/', $formValues['phone'])
    || !preg_match('/^[0-9+().\-\s]{7,20}$/', $formValues['emergency_contact'])
) {
    returnToStudentForm('Enter valid phone numbers using digits and common phone punctuation.', true, $formValues, 422);
}

$dateOfBirth = DateTimeImmutable::createFromFormat('!Y-m-d', $formValues['dob']);
$dateErrors = DateTimeImmutable::getLastErrors();
if (
    !$dateOfBirth
    || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
    || $dateOfBirth->format('Y-m-d') !== $formValues['dob']
    || $dateOfBirth >= new DateTimeImmutable('today')
) {
    returnToStudentForm('Enter a valid date of birth in the past.', true, $formValues, 422);
}

$minimumYear = (int) date('Y');
$completionYear = filter_var($formValues['expected_completion_year'], FILTER_VALIDATE_INT);
if ($completionYear === false || $completionYear < $minimumYear || $completionYear > $minimumYear + 10) {
    returnToStudentForm('Choose a valid expected completion year.', true, $formValues, 422);
}

foreach (['programme_id', 'intake_id', 'academic_status_id'] as $field) {
    if (filter_var($formValues[$field], FILTER_VALIDATE_INT) === false || (int) $formValues[$field] < 1) {
        returnToStudentForm('Choose valid programme, intake, and academic status options.', true, $formValues, 422);
    }
}

if (!in_array($formValues['account_status'], ['active', 'inactive'], true)) {
    returnToStudentForm('Choose a valid portal account status.', true, $formValues, 422);
}

if (strlen($password) < 10 || strlen($password) > 72) {
    returnToStudentForm('The temporary password must be between 10 and 72 characters.', true, $formValues, 422);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
if ($passwordHash === false) {
    error_log('Student account creation failed: password hashing was unavailable.');
    returnToStudentForm('The student account could not be created. Please try again later.', true, $formValues, 500);
}

$connection = null;
$transactionStarted = false;

try {
    $connection = Database::getConnection();
    $connection->begin_transaction();
    $transactionStarted = true;

    $emailStatement = $connection->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $emailStatement->bind_param('s', $formValues['email']);
    $emailStatement->execute();
    $existingEmail = $emailStatement->get_result()->fetch_assoc();
    $emailStatement->close();

    if ($existingEmail) {
        $connection->rollback();
        $transactionStarted = false;
        returnToStudentForm('An account already uses that email address.', true, $formValues, 409);
    }

    $programmeName = '';
    foreach (['programme' => 'programme_id', 'intake' => 'intake_id', 'academic_status' => 'academic_status_id'] as $table => $field) {
        $optionId = (int) $formValues[$field];
        $optionQuery = $table === 'programme'
            ? 'SELECT id, programme FROM programme WHERE id = ? LIMIT 1'
            : 'SELECT id FROM ' . $table . ' WHERE id = ? LIMIT 1';
        $optionStatement = $connection->prepare($optionQuery);
        $optionStatement->bind_param('i', $optionId);
        $optionStatement->execute();
        $option = $optionStatement->get_result()->fetch_assoc();
        $optionStatement->close();

        if (!$option) {
            $connection->rollback();
            $transactionStarted = false;
            returnToStudentForm('One of the selected academic options is no longer available. Please choose again.', true, $formValues, 422);
        }

        if ($table === 'programme') {
            $programmeName = (string) $option['programme'];
        }
    }

    $statusStatement = $connection->prepare('SELECT id FROM status WHERE status = ? LIMIT 1');
    $statusStatement->bind_param('s', $formValues['account_status']);
    $statusStatement->execute();
    $accountStatus = $statusStatement->get_result()->fetch_assoc();
    $statusStatement->close();

    if (!$accountStatus) {
        $connection->rollback();
        $transactionStarted = false;
        returnToStudentForm('The selected portal account status is unavailable.', true, $formValues, 422);
    }

    $userStatement = $connection->prepare(
        'INSERT INTO users (email, first_name, last_name, dob, phone, status_id) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $accountStatusId = (int) $accountStatus['id'];
    $userStatement->bind_param(
        'sssssi',
        $formValues['email'],
        $formValues['first_name'],
        $formValues['last_name'],
        $formValues['dob'],
        $formValues['phone'],
        $accountStatusId
    );
    $userStatement->execute();
    $userId = (int) $connection->insert_id;
    $userStatement->close();

    $credentialStatement = $connection->prepare('INSERT INTO user_credential (users_id, password_hash) VALUES (?, ?)');
    $credentialStatement->bind_param('is', $userId, $passwordHash);
    $credentialStatement->execute();
    $credentialStatement->close();

    $studentNumberPrefix = 'STU-' . date('ym');
    $numberStatement = $connection->prepare(
        "SELECT MAX(CAST(SUBSTRING(student_number, 9) AS UNSIGNED)) AS last_sequence
         FROM student_profiles
         WHERE student_number LIKE CONCAT(?, '%')"
    );
    $numberStatement->bind_param('s', $studentNumberPrefix);
    $numberStatement->execute();
    $numberResult = $numberStatement->get_result()->fetch_assoc();
    $numberStatement->close();
    $nextSequence = (int) ($numberResult['last_sequence'] ?? 0) + 1;
    $studentNumber = $studentNumberPrefix . str_pad((string) $nextSequence, 2, '0', STR_PAD_LEFT);

    $studentStatement = $connection->prepare(
        'INSERT INTO student_profiles
            (users_id, programme_id, intake_id, academic_status_id, student_number, expected_Completion_year, emergency_contact)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $programmeId = (int) $formValues['programme_id'];
    $intakeId = (int) $formValues['intake_id'];
    $academicStatusId = (int) $formValues['academic_status_id'];
    $studentStatement->bind_param(
        'iiiisis',
        $userId,
        $programmeId,
        $intakeId,
        $academicStatusId,
        $studentNumber,
        $completionYear,
        $formValues['emergency_contact']
    );
    $studentStatement->execute();
    $studentProfileId = (int) $connection->insert_id;
    $studentStatement->close();

    $connection->commit();
    $transactionStarted = false;
    $studentName = trim($formValues['first_name'] . ' ' . $formValues['last_name']);
    returnToStudentForm(
        'Student account created successfully. Student ID: ' . $studentNumber,
        false,
        [],
        201,
        [
            'student_number' => $studentNumber,
            'student' => [
                'student_profile_id' => $studentProfileId,
                'initials' => strtoupper(substr($formValues['first_name'], 0, 1) . substr($formValues['last_name'], 0, 1)),
                'name' => $studentName,
                'id' => $studentNumber,
                'email' => $formValues['email'],
                'program' => $programmeName,
                'year' => 'Expected ' . $completionYear,
                'date' => date('M j, Y'),
                'status' => ucfirst($formValues['account_status']),
            ],
        ]
    );
} catch (Throwable $error) {
    if ($transactionStarted && $connection) {
        $connection->rollback();
    }
    error_log('Student account creation database error: ' . $error->getMessage());
    returnToStudentForm('The student account could not be created. Please check the details and try again.', true, $formValues, 500);
}
