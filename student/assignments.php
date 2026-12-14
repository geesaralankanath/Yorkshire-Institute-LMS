<?php
require_once __DIR__ . '/auth.php';
$student = studentRequireAuth();

$studentName = trim((string) $student['first_name'] . ' ' . (string) $student['last_name']);
$studentId = (string) $student['student_number'];
$studentProfileId = (int) $student['student_profile_id'];
$programmeId = filter_var($student['programme_id'] ?? null, FILTER_VALIDATE_INT);
$studentInitials = strtoupper(substr((string) $student['first_name'], 0, 1) . substr((string) $student['last_name'], 0, 1));
$assignments = [];
$assignmentLoadError = false;
$assignmentScopeUnavailable = $programmeId === false || $programmeId < 1;
$currentDate = date('Y-m-d');

if (!$assignmentScopeUnavailable) {
    try {
        $currentDate = (string) Database::search('SELECT CURDATE()')->fetchColumn();
        $assignmentRows = Database::search(
            'SELECT a.id AS assignment_id, a.title, a.description, a.due_date,
                    a.total_marks, a.created_at, c.courses_id AS course_code,
                    c.courses_name, ap.academic_period_name,
                    lecturer.first_name AS lecturer_first_name,
                    lecturer.last_name AS lecturer_last_name,
                    lecturer.email AS lecturer_email, des.designation
             FROM student_profiles sp
             INNER JOIN course_offerings co
                ON co.programme_has_courses_programme_id = sp.programme_id
             INNER JOIN programme_has_courses phc
                ON phc.programme_id = co.programme_has_courses_programme_id
                AND phc.courses_id = co.programme_has_courses_courses_id
             INNER JOIN assignments a
                ON a.course_offerings_course_offerings_id = co.course_offerings_id
             INNER JOIN courses c ON c.courses_id = phc.courses_id
             LEFT JOIN academic_periods ap ON ap.id = co.academic_periods_id
             LEFT JOIN users lecturer ON lecturer.id = c.users_id
             LEFT JOIN lecturer_profiles lp ON lp.users_id = lecturer.id
             LEFT JOIN designation des ON des.id = lp.designation_id
             WHERE sp.id = ? AND sp.programme_id = ?
             ORDER BY (a.due_date IS NULL), a.due_date, a.id DESC',
            [$studentProfileId, $programmeId]
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($assignmentRows as $row) {
            $assignmentId = (int) $row['assignment_id'];
            $lecturerName = trim((string) ($row['lecturer_first_name'] ?? '') . ' ' . (string) ($row['lecturer_last_name'] ?? ''));
            $assignments[$assignmentId] = [
                'id' => $assignmentId,
                'title' => trim((string) ($row['title'] ?? '')) ?: 'Untitled assignment',
                'description' => trim((string) ($row['description'] ?? '')),
                'course' => (string) $row['courses_name'],
                'courseCode' => (string) $row['course_code'],
                'period' => trim((string) ($row['academic_period_name'] ?? '')),
                'lecturer' => $lecturerName ?: 'Lecturer not assigned',
                'lecturerEmail' => trim((string) ($row['lecturer_email'] ?? '')),
                'designation' => trim((string) ($row['designation'] ?? '')),
                'assignedAt' => $row['created_at'],
                'dueAt' => $row['due_date'],
                'maxMarks' => $row['total_marks'] === null ? null : (float) $row['total_marks'],
                'history' => [],
            ];
        }

        if ($assignments) {
            $assignmentIds = array_keys($assignments);
            $placeholders = implode(',', array_fill(0, count($assignmentIds), '?'));
            $submissionRows = Database::search(
                "SELECT sub.id, sub.assignments_id, sub.submitted_at,
                        sub.submission_status, gr.id AS grading_record_id,
                        gr.marks_awarded, gr.feedback
                 FROM assignment_submissions sub
                 LEFT JOIN grading_records gr
                    ON gr.id = (
                        SELECT MAX(gr2.id)
                        FROM grading_records gr2
                        WHERE gr2.assignment_submissions_id = sub.id
                    )
                 WHERE sub.student_profiles_id = ?
                    AND sub.assignments_id IN ($placeholders)
                 ORDER BY sub.assignments_id, sub.submitted_at, sub.id",
                array_merge([$studentProfileId], $assignmentIds)
            )->fetchAll(PDO::FETCH_ASSOC);

            foreach ($submissionRows as $row) {
                $assignmentId = (int) $row['assignments_id'];
                if (!isset($assignments[$assignmentId])) {
                    continue;
                }

                $assignments[$assignmentId]['history'][] = [
                    'submittedAt' => $row['submitted_at'],
                    'submissionStatus' => trim((string) ($row['submission_status'] ?? '')),
                    'graded' => $row['grading_record_id'] !== null,
                    'marks' => $row['marks_awarded'] === null ? null : (float) $row['marks_awarded'],
                    'feedback' => trim((string) ($row['feedback'] ?? '')),
                ];
            }
        }
    } catch (Throwable $error) {
        error_log('Student assignment records lookup failed: ' . $error->getMessage());
        http_response_code(503);
        $assignmentLoadError = true;
        $assignments = [];
    }
}

foreach ($assignments as &$assignment) {
    $historyCount = count($assignment['history']);
    $latestSubmission = $historyCount > 0 ? $assignment['history'][$historyCount - 1] : null;
    $assignment['hasSubmission'] = $latestSubmission !== null;
    $assignment['grade'] = $latestSubmission !== null && $latestSubmission['graded']
        ? $latestSubmission['marks']
        : null;
    $assignment['feedback'] = $latestSubmission !== null && $latestSubmission['graded']
        ? $latestSubmission['feedback']
        : '';
    $recordedSubmissionStatus = trim((string) ($latestSubmission['submissionStatus'] ?? ''));
    $canonicalSubmissionStatuses = ['pending' => 'Pending', 'submitted' => 'Submitted', 'overdue' => 'Overdue', 'graded' => 'Graded'];
    $recordedSubmissionStatus = $canonicalSubmissionStatuses[strtolower($recordedSubmissionStatus)] ?? $recordedSubmissionStatus;
    $assignment['bucket'] = $latestSubmission !== null
        ? ($latestSubmission['graded'] ? 'Graded' : 'Submitted')
        : (($assignment['dueAt'] !== null && $assignment['dueAt'] < $currentDate) ? 'Overdue' : 'Pending');
    $assignment['status'] = $latestSubmission !== null
        ? ($latestSubmission['graded'] ? 'Graded' : ($recordedSubmissionStatus !== '' ? $recordedSubmissionStatus : 'Submitted'))
        : $assignment['bucket'];
    $assignment['isUpcoming'] = !$assignment['hasSubmission']
        && $assignment['dueAt'] !== null
        && $assignment['dueAt'] >= $currentDate;
}
unset($assignment);

$assignmentJson = json_encode(
    [
        'assignments' => array_values($assignments),
        'loadError' => $assignmentLoadError,
        'scopeUnavailable' => $assignmentScopeUnavailable,
    ],
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
);
if ($assignmentJson === false) {
    error_log('Student assignment records could not be encoded for the page.');
    http_response_code(503);
    $assignmentLoadError = true;
    $assignmentJson = '{"assignments":[],"loadError":true,"scopeUnavailable":false}';
}
$assignmentStatusCounts = array_count_values(array_column($assignments, 'bucket'));
$submittedAssignmentCount = count(array_filter($assignments, static function (array $assignment): bool {
    return $assignment['hasSubmission'];
}));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Assignments | Yorkshire Student Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="assignments.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/assignments.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="assignments.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/assignments.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="announcements.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/announcements.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="dashboard-page student-assignments-page min-h-screen min-w-80 font-sans text-[#20262c] antialiased">
    <?php
    $studentSidebarActive = 'assignments';
    include __DIR__ . '/sidebar.php';
    ?>

    <div class="dashboard-shell min-h-screen md:pl-[218px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/90 px-4 backdrop-blur-xl md:px-6">
            <button id="openSidebar" type="button" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] md:hidden" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">My Assignments</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block">
                    <span class="sr-only">Search assignments</span>
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 -translate-y-1/2 size-4" alt="" aria-hidden="true">
                    <input id="assignmentHeaderSearch" type="search" placeholder="Search assignments..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10 xl:w-72">
                </label>

                <div class="relative">
                    <button id="notificationButton" class="relative grid size-9 place-items-center rounded-lg text-[#52606b] transition hover:bg-[#e7eef3]" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                    </button>
                    <div id="notificationPanel" class="notification-panel absolute top-full right-0 z-40 mt-2 hidden w-80 overflow-hidden rounded-lg border border-[#d9e1e6] bg-white text-[#334653] shadow-lg" role="region" aria-label="Notifications">
                        <div class="notification-panel-header flex items-center justify-between border-b border-[#d9e1e6] px-3 py-2.5">
                            <h2 class="text-[11px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#eaf2f8] px-2 py-0.5 text-[8px] font-semibold text-[#35617e]">Unread status unavailable</span>
                        </div>
                        <div class="notification-list max-h-60 overflow-y-auto">
                            <p class="px-3 py-4 text-[10px] text-[#7b8790]">Notification records and student read state are not available.</p>
                        </div>
                    </div>
                </div>

                <div class="relative">
                    <button id="profileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="profileMenu">
                        <span class="grid size-8 place-items-center rounded-full bg-[#dfe8ee] text-[10px] font-bold text-[#23445c]"><?= studentEscape($studentInitials) ?></span>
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
                        <a href="profile.php#accountSettings" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">Settings</a>
                        <div class="profile-menu-divider my-1"></div>
                        <form action="process/sign-out-process.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?= studentEscape(studentCsrfToken()) ?>">
                            <button type="submit" class="profile-menu-signout block w-full px-3 py-2 text-left text-[10px]" role="menuitem">Sign Out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="dashboard-scrollbar px-4 py-5 sm:px-6 lg:px-7">
            <section class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">ASSESSMENTS</p>
                    <h2 class="mt-1 text-[25px] leading-tight font-semibold tracking-[-.7px] text-[#25313a]">My Assignments</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Track your assignments, submissions, and deadlines.</p>
                </div>
                <div class="rounded-lg border border-[#d9e1e6] bg-white/70 px-3 py-2 text-[9px] text-[#71808a] panel-shadow">
                    <span class="font-semibold text-[#405666]">Student</span>
                    <span class="mx-1.5 text-[#c5cdd2]">|</span>
                    <?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?>
                </div>
            </section>

            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Assignment summary">
                <article class="assignment-stat assignment-stat-primary">
                    <span class="assignment-stat-icon"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span>
                    <div><small>Total Assignments</small><strong id="totalAssignmentsStat"><?= count($assignments) ?></strong><span>From programme course offerings</span></div>
                </article>
                <article class="assignment-stat">
                    <span class="assignment-stat-icon assignment-stat-pending"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span>
                    <div><small>Pending Assignments</small><strong id="pendingAssignmentsStat"><?= (int) ($assignmentStatusCounts['Pending'] ?? 0) ?></strong><span>Still to be submitted</span></div>
                </article>
                <article class="assignment-stat">
                    <span class="assignment-stat-icon assignment-stat-submitted"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span>
                    <div><small>Submitted Assignments</small><strong id="submittedAssignmentsStat"><?= $submittedAssignmentCount ?></strong><span>Including graded work</span></div>
                </article>
                <article class="assignment-stat">
                    <span class="assignment-stat-icon assignment-stat-overdue"><img src="../icons/schedule.svg" alt="" aria-hidden="true"></span>
                    <div><small>Overdue Assignments</small><strong id="overdueAssignmentsStat"><?= (int) ($assignmentStatusCounts['Overdue'] ?? 0) ?></strong><span>Deadline has passed</span></div>
                </article>
            </section>

            <div class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_290px]">
                <section class="assignment-panel min-w-0 overflow-hidden">
                    <header class="flex flex-col gap-3 border-b border-[#dfe5e9] px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-[15px] font-semibold">Assignment Directory</h3>
                            <p class="mt-0.5 text-[10px] text-[#89939b]">Select an assignment to view available instructions and recorded submissions.</p>
                        </div>
                        <span class="assignment-demo-note"><span aria-hidden="true">i</span> Authenticated student records</span>
                    </header>

                    <div class="assignment-filter-bar">
                        <label class="assignment-search">
                            <span class="sr-only">Search by assignment, course, or lecturer</span>
                            <img src="../icons/search-rounded.svg" alt="" aria-hidden="true">
                            <input id="assignmentSearch" type="search" placeholder="Search title, course, or lecturer">
                        </label>
                        <label class="assignment-select-label">
                            <span class="sr-only">Filter by course</span>
                            <select id="assignmentCourseFilter" aria-label="Filter by course">
                                <option value="">All courses</option>
                            </select>
                        </label>
                        <button id="clearAssignmentFilters" class="assignment-clear-button" type="button">Clear filters</button>
                    </div>

                    <div id="assignmentStatusFilters" class="assignment-status-filters" role="group" aria-label="Filter assignments by status">
                        <button type="button" class="is-active" data-status-filter="All" aria-pressed="true">All <span id="filterCountAll">0</span></button>
                        <button type="button" data-status-filter="Pending" aria-pressed="false">Pending <span id="filterCountPending">0</span></button>
                        <button type="button" data-status-filter="Submitted" aria-pressed="false">Submitted <span id="filterCountSubmitted">0</span></button>
                        <button type="button" data-status-filter="Overdue" aria-pressed="false">Overdue <span id="filterCountOverdue">0</span></button>
                        <button type="button" data-status-filter="Graded" aria-pressed="false">Graded <span id="filterCountGraded">0</span></button>
                    </div>

                    <div class="assignment-table-wrap">
                        <table class="assignment-table">
                            <thead><tr><th scope="col">Assignment</th><th scope="col">Course / Module</th><th scope="col">Lecturer</th><th scope="col">Assigned</th><th scope="col">Due date</th><th scope="col">Status</th><th scope="col">Marks</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                            <tbody id="assignmentTableBody"></tbody>
                        </table>
                        <div id="assignmentEmptyState" class="assignment-empty<?= $assignments ? ' hidden' : '' ?>">
                            <span><img src="../icons/search-rounded.svg" alt="" aria-hidden="true"></span>
                        <strong><?= $assignmentLoadError ? 'Assignments unavailable' : ($assignmentScopeUnavailable ? 'Programme not assigned' : ($assignments ? 'No assignments found' : 'No assignments recorded')) ?></strong>
                        <p><?= $assignmentLoadError ? 'Course assignment records could not be loaded. Please try again later.' : ($assignmentScopeUnavailable ? 'Your student record has no programme linked to available course offerings.' : ($assignments ? 'Try changing your search or filters.' : 'No assignment records are currently available for your programme.')) ?></p>
                        </div>
                    </div>

                    <footer class="assignment-pagination">
                        <p id="assignmentResultCount" aria-live="polite">Showing 0 assignments</p>
                        <div>
                            <button id="assignmentPreviousPage" type="button" aria-label="Previous page" disabled>&larr;</button>
                            <span id="assignmentPageStatus">Page 1 of 1</span>
                            <button id="assignmentNextPage" type="button" aria-label="Next page" disabled>&rarr;</button>
                        </div>
                    </footer>
                </section>

                <aside id="upcomingDeadlines" class="assignment-panel overflow-hidden">
                    <header class="flex items-start justify-between px-4 py-4">
                        <div>
                            <p class="text-[9px] font-bold tracking-[.65px] text-[#7b8993]">STAY ON TRACK</p>
                            <h3 class="mt-1 text-[15px] font-semibold">Upcoming Deadlines</h3>
                            <p class="mt-0.5 text-[10px] text-[#89939b]">Your next open submissions</p>
                        </div>
                        <span class="grid size-9 place-items-center rounded-lg bg-[#edf2f5]"><img src="../icons/schedule.svg" class="size-4" alt="" aria-hidden="true"></span>
                    </header>
                    <div id="upcomingDeadlineList" class="upcoming-deadline-list border-t border-[#e2e8ec]"></div>
                    <p class="px-4 py-3 text-[9px] leading-relaxed text-[#8a959d]">Deadlines are shown in your browser’s local time.</p>
                </aside>
            </div>

            <p class="assignment-prototype-note mt-4"><strong>Submission workflow unavailable:</strong> the current schema has no submission file or notes fields, and does not record whether resubmission is permitted. Uploads and submission changes are disabled rather than simulated.</p>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="dashboard.php" class="hover:text-[#234b67]">Student Dashboard</a><a href="courses.php" class="hover:text-[#234b67]">My Courses</a></nav>
            <span>System Version: v1.0</span>
        </footer>
    </div>

    <dialog class="assignment-dialog" id="assignmentDetailsDialog" aria-labelledby="assignmentDetailsTitle">
        <div class="assignment-dialog-content">
            <button class="assignment-dialog-close" type="button" data-close-dialog="assignmentDetailsDialog" aria-label="Close assignment details">&times;</button>
            <header class="assignment-dialog-header">
                <span class="assignment-dialog-icon"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span>
                <div><p>ASSIGNMENT DETAILS</p><h2 id="assignmentDetailsTitle">Assignment</h2><span id="assignmentDetailsSubtitle"></span></div>
            </header>
            <div id="assignmentDetailsContent" class="assignment-details-content"></div>
            <div class="assignment-dialog-actions">
                <button class="assignment-button-secondary" type="button" data-history-for-current>Submission history</button>
                <button id="assignmentDetailsSubmit" class="assignment-button-primary" type="button">Submit assignment</button>
            </div>
        </div>
    </dialog>

    <script id="assignmentData" type="application/json"><?= $assignmentJson ?></script>

    <dialog class="assignment-dialog" id="assignmentSubmissionDialog" aria-labelledby="submissionDialogTitle">
        <div class="assignment-dialog-content">
            <button class="assignment-dialog-close" type="button" data-close-dialog="assignmentSubmissionDialog" aria-label="Close submission form">&times;</button>
            <header class="assignment-dialog-header">
                <span class="assignment-dialog-icon"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span>
                <div><p id="submissionModeLabel">SUBMIT ASSIGNMENT</p><h2 id="submissionDialogTitle">Assignment submission</h2><span id="submissionDialogSubtitle"></span></div>
            </header>
            <div class="assignment-details-content">
                <p id="submissionUnavailableMessage" class="assignment-history-empty" role="status">Submission storage is unavailable because the database has no file or notes fields. The schema also has no resubmission-permission field. No submission will be recorded from this page.</p>
                <div class="assignment-dialog-actions">
                    <button class="assignment-button-secondary" type="button" data-close-dialog="assignmentSubmissionDialog">Close</button>
                </div>
            </div>
        </div>
    </dialog>

    <dialog class="assignment-dialog" id="assignmentHistoryDialog" aria-labelledby="assignmentHistoryTitle">
        <div class="assignment-dialog-content">
            <button class="assignment-dialog-close" type="button" data-close-dialog="assignmentHistoryDialog" aria-label="Close submission history">&times;</button>
            <header class="assignment-dialog-header">
                <span class="assignment-dialog-icon"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span>
                <div><p>SUBMISSION RECORD</p><h2 id="assignmentHistoryTitle">Submission history</h2><span id="assignmentHistorySubtitle"></span></div>
            </header>
            <div id="assignmentHistoryContent" class="assignment-history-content"></div>
            <div class="assignment-dialog-actions"><button class="assignment-button-secondary" type="button" data-close-dialog="assignmentHistoryDialog">Close</button></div>
        </div>
    </dialog>

    <div id="assignmentToast" class="student-page-toast hidden" role="status" aria-live="polite"></div>
</body>
</html>
