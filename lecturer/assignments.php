<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_lecturer_auth();

date_default_timezone_set('Asia/Colombo');

$lecturerName = (string) $_SESSION['lecturer_name'];
$lecturerId = (int) $_SESSION['lecturer_id'];
$today = date('Y-m-d');
$assignments = [];
$dueSoonAssignments = [];
$totalSubmissions = 0;
$pendingReviews = 0;
$dataLoadError = false;

try {
    $assignmentResult = Database::search(
        "SELECT a.id, a.title, a.description, a.due_date, a.total_marks,
                c.courses_id, c.courses_name,
                (
                    SELECT COUNT(*)
                    FROM assignment_submissions AS submission
                    WHERE submission.assignments_id = a.id
                ) AS submitted_count,
                (
                    SELECT COUNT(*)
                    FROM assignment_submissions AS submission
                    WHERE submission.assignments_id = a.id
                      AND NOT EXISTS (
                          SELECT 1
                          FROM grading_records AS grade
                          WHERE grade.assignment_submissions_id = submission.id
                            AND grade.marks_awarded IS NOT NULL
                      )
                ) AS pending_count,
                (
                    SELECT MAX(submission.submitted_at)
                    FROM assignment_submissions AS submission
                    WHERE submission.assignments_id = a.id
                ) AS last_submitted
         FROM assignments AS a
         INNER JOIN course_offerings AS co
             ON co.course_offerings_id = a.course_offerings_course_offerings_id
         INNER JOIN courses AS c ON c.courses_id = co.programme_has_courses_courses_id
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         WHERE c.users_id = ?
         ORDER BY a.due_date IS NULL, a.due_date, a.id",
        'i',
        [$lecturerId]
    );

    while ($assignment = $assignmentResult->fetch_assoc()) {
        $dueDate = (string) ($assignment['due_date'] ?? '');
        if ($dueDate === '') {
            $dueLabel = 'No due date';
        } elseif ($dueDate < $today) {
            $dueLabel = 'Overdue · ' . (new DateTimeImmutable($dueDate))->format('M j, Y');
        } elseif ($dueDate === $today) {
            $dueLabel = 'Due today · ' . (new DateTimeImmutable($dueDate))->format('M j, Y');
        } else {
            $dueLabel = (new DateTimeImmutable($dueDate))->format('M j, Y');
        }

        $submitted = (int) $assignment['submitted_count'];
        $pending = (int) $assignment['pending_count'];
        $lastSubmitted = (string) ($assignment['last_submitted'] ?? '');
        $assignments[] = [
            'id' => (int) $assignment['id'],
            'title' => (string) ($assignment['title'] ?? 'Untitled assignment'),
            'code' => (string) $assignment['courses_id'],
            'course' => (string) $assignment['courses_name'],
            'description' => trim((string) ($assignment['description'] ?? '')),
            'dueDate' => $dueDate,
            'due' => $dueLabel,
            'totalMarks' => (float) ($assignment['total_marks'] ?? 0),
            'submitted' => $submitted,
            'pending' => $pending,
            'updated' => $lastSubmitted !== ''
                ? 'Last submission ' . (new DateTimeImmutable($lastSubmitted))->format('M j, Y')
                : 'No submissions yet',
            'status' => $pending > 0 ? 'Needs grading' : ($submitted > 0 ? 'Graded' : 'No submissions'),
        ];
        $totalSubmissions += $submitted;
        $pendingReviews += $pending;

        if ($dueDate !== '' && $dueDate >= $today) {
            $dueSoonAssignments[] = end($assignments);
        }
    }

    $dueSoonAssignments = array_slice($dueSoonAssignments, 0, 3);
} catch (Throwable $error) {
    error_log('Lecturer assignments page data query failed: ' . $error->getMessage());
    $assignments = [];
    $dueSoonAssignments = [];
    $totalSubmissions = 0;
    $pendingReviews = 0;
    $dataLoadError = true;
}

$gradedSubmissions = max($totalSubmissions - $pendingReviews, 0);
$gradingProgress = $totalSubmissions > 0
    ? (int) round($gradedSubmissions / $totalSubmissions * 100)
    : 0;
$gradingProgressLabel = $totalSubmissions > 0 ? $gradingProgress . '%' : '—';
$courseCodes = array_values(array_unique(array_column($assignments, 'code')));
?>
<!DOCTYPE html>
<html lang="en" class="lecturer-portal-html">

<head>
    <meta charset="UTF-8">
    <script src="theme.js?v=<?= filemtime(__DIR__ . '/theme.js') ?>"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignments | Yorkshire Lecturer Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="theme.css?v=<?= filemtime(__DIR__ . '/theme.css') ?>">
    <script src="lecturer.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/lecturer.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="admin-dashboard-page min-h-screen min-w-80 font-sans text-[#26323a] antialiased">
    <?php include __DIR__ . '/sidebar.php'; ?>


    <div class="admin-dashboard-shell min-h-screen lg:pl-[238px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/92 px-4 backdrop-blur-xl md:px-6">
            <button id="openLecturerSidebar" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] lg:hidden" type="button" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">Assignments</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <div class="relative">
                    <button id="lecturerNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="lecturerNotificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                        <?php if ($pendingReviews > 0): ?><span class="absolute right-1.5 top-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span><?php endif; ?>
                    </button>
                    <div id="lecturerNotificationPanel" class="admin-popover absolute right-0 top-full mt-2 hidden w-80" role="region" aria-label="Notifications">
                        <div class="flex items-center justify-between border-b border-[#dde5e9] px-4 py-3">
                            <h2 class="text-[12px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]"><?= $pendingReviews ?> to review</span>
                        </div>
                        <?php if ($dataLoadError): ?>
                            <p class="px-4 py-4 text-[10px] text-[#89949b]" role="status">Notifications could not be loaded.</p>
                        <?php elseif ($pendingReviews > 0): ?>
                            <a href="#assignmentTable" class="admin-notification-item">
                                <span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]"><?= $pendingReviews ?></span>
                                <span><strong>Submissions ready to grade</strong><small><?= $pendingReviews ?> submission<?= $pendingReviews === 1 ? '' : 's' ?> are waiting for review.</small></span>
                            </a>
                        <?php else: ?>
                            <p class="px-4 py-4 text-[10px] text-[#89949b]">No submissions are waiting for review.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="relative">
                    <button id="lecturerProfileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="lecturerProfileMenu">
                        <?php lecturer_header_avatar(); ?>
                        <span class="hidden leading-tight sm:block">
                            <strong class="block text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <small class="text-[8px] text-[#7c8790]">Faculty Portal</small>
                        </span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="lecturerProfileMenu" class="admin-popover absolute right-0 top-full mt-2 hidden w-56 py-1.5" role="menu">
                        <div class="border-b border-[#dde5e9] px-3 py-2">
                            <p class="text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="mt-0.5 truncate text-[9px] text-[#89939b]"><?= htmlspecialchars((string) $_SESSION['lecturer_email'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <a href="settings.php" class="admin-menu-item" role="menuitem">Settings</a>
                        <?php lecturer_logout_form('admin-menu-item admin-menu-signout', true); ?>
                    </div>
                </div>
            </div>
        </header>

        <main class="admin-dashboard-content px-4 py-5 sm:px-6 lg:px-7">
            <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">TEACHING WORKSPACE</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Assignments &amp; Grading</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Track submissions and review student work across your courses.</p>
                </div>
                <a href="courses.php" class="admin-outline-button inline-flex items-center gap-2 px-4"><img src="../icons/book-outline.svg" class="size-3.5" alt="" aria-hidden="true">View courses</a>
            </section>

            <?php if ($dataLoadError): ?>
                <p class="mt-4 rounded-lg border border-[#f0c9c9] bg-[#fff7f7] px-4 py-3 text-[10px] text-[#8b3c3c]" role="alert">Assignment data could not be loaded. Please try again later.</p>
            <?php endif; ?>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Assignment summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ASSIGNMENTS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= count($assignments) ?></strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across <?= count($courseCodes) ?> active courses</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">NEEDS GRADING</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $pendingReviews ?></strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Student submissions pending</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">SUBMISSIONS RECEIVED</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $totalSubmissions ?></strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across your active assignments</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">GRADING PROGRESS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $gradingProgressLabel ?></strong></div><span class="admin-summary-icon tone-green"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 h-1.5 overflow-hidden rounded-full bg-[#e7ecef]"><div class="h-full rounded-full bg-[#397050]" style="width: <?= $gradingProgress ?>%"></div></div></article>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_300px]">
                <section id="assignmentTable" class="admin-panel min-w-0 overflow-hidden">
                    <div class="flex flex-col gap-3 border-b border-[#e2e8ec] p-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-[14px] font-semibold text-[#33444e]">Assignment list</h3>
                                <p class="mt-0.5 text-[9px] text-[#89949b]">Review submitted work and saved grades.</p>
                            </div>
                            <span id="assignmentResultCount" class="text-[9px] text-[#89949b]">Showing <?= count($assignments) ?> assignments</span>
                        </div>
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div class="inline-flex w-fit rounded-lg bg-[#e9eef2]/80 p-1 text-[9px]" role="tablist" aria-label="Filter assignments">
                                <button class="assignment-tab rounded-md bg-white px-3 py-2 font-semibold text-[#1e425c] shadow-sm" type="button" data-assignment-tab="all" aria-pressed="true">All</button>
                                <button class="assignment-tab rounded-md px-3 py-2 text-[#68747d]" type="button" data-assignment-tab="needs-grading" aria-pressed="false">Needs grading</button>
                                <button class="assignment-tab rounded-md px-3 py-2 text-[#68747d]" type="button" data-assignment-tab="graded" aria-pressed="false">Graded</button>
                            </div>
                            <div class="flex flex-col gap-2 sm:flex-row">
                                <label class="relative">
                                    <span class="sr-only">Search assignments</span>
                                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                                    <input id="assignmentSearch" type="search" placeholder="Search assignments..." class="h-9 w-full rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[10px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10 sm:w-48">
                                </label>
                                <label>
                                    <span class="sr-only">Filter by course</span>
                                    <select id="assignmentCourseFilter" class="admin-select h-9 w-full sm:w-36">
                                        <option value="">All courses</option>
                                        <?php foreach ($courseCodes as $code): ?>
                                            <option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <button id="clearAssignmentFilters" class="admin-filter-button" type="button">Clear</button>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="admin-student-table min-w-[760px]">
                            <thead><tr><th>Assignment</th><th>Course</th><th>Due date</th><th>Submissions</th><th>Needs grading</th><th>Status</th><th><span class="sr-only">Review</span></th></tr></thead>
                            <tbody id="assignmentTableBody">
                                <?php foreach ($assignments as $assignment): ?>
                                    <?php
                                    $status = $assignment['status'];
                                    $statusClass = $status === 'Needs grading' ? 'status-review' : ($status === 'Graded' ? 'status-completed' : 'status-scheduled');
                                    ?>
                                    <tr data-assignment-id="<?= (int) $assignment['id'] ?>" data-search="<?= htmlspecialchars(strtolower($assignment['title'] . ' ' . $assignment['course'] . ' ' . $assignment['code'] . ' ' . $assignment['description']), ENT_QUOTES, 'UTF-8') ?>" data-course="<?= htmlspecialchars($assignment['code'], ENT_QUOTES, 'UTF-8') ?>" data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                                        <td><div class="flex items-center gap-2.5"><span class="admin-course-icon"><?= htmlspecialchars(substr($assignment['code'], 0, 2), ENT_QUOTES, 'UTF-8') ?></span><span><strong><?= htmlspecialchars($assignment['title'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($assignment['description'] !== '' ? $assignment['description'] : 'Assignment', ENT_QUOTES, 'UTF-8') ?></small></span></div></td>
                                        <td><strong class="admin-id"><?= htmlspecialchars($assignment['code'], ENT_QUOTES, 'UTF-8') ?></strong><small class="mt-1 block max-w-36 truncate text-[8px] text-[#99a2a7]"><?= htmlspecialchars($assignment['course'], ENT_QUOTES, 'UTF-8') ?></small></td>
                                        <td><strong class="block text-[10px] text-[#59666f]"><?= htmlspecialchars($assignment['due'], ENT_QUOTES, 'UTF-8') ?></strong><small class="mt-1 block text-[8px] text-[#99a2a7]"><?= htmlspecialchars($assignment['updated'], ENT_QUOTES, 'UTF-8') ?></small></td>
                                        <td><?= (int) $assignment['submitted'] ?></td>
                                        <td><strong class="<?= $assignment['pending'] > 0 ? 'text-[#9a710b]' : 'text-[#397050]' ?>"><?= (int) $assignment['pending'] ?></strong></td>
                                        <td><span class="admin-status <?= $statusClass ?>"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td><button class="review-assignment-button text-[9px] font-semibold text-[#244f6b] hover:underline" type="button"
                                            data-title="<?= htmlspecialchars($assignment['title'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-assignment-id="<?= (int) $assignment['id'] ?>"
                                            data-course="<?= htmlspecialchars($assignment['course'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-code="<?= htmlspecialchars($assignment['code'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-type="<?= htmlspecialchars($assignment['description'] !== '' ? $assignment['description'] : 'Assignment', ENT_QUOTES, 'UTF-8') ?>"
                                            data-due="<?= htmlspecialchars($assignment['due'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-submitted="<?= (int) $assignment['submitted'] ?>"
                                            data-pending="<?= (int) $assignment['pending'] ?>"
                                            data-total-marks="<?= htmlspecialchars((string) $assignment['totalMarks'], ENT_QUOTES, 'UTF-8') ?>">Review</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p id="assignmentEmptyState" class="<?= $assignments ? 'hidden' : 'border-t border-[#e2e8ec] p-8 text-center text-[10px] text-[#7b8790]' ?>"><?= $dataLoadError ? 'Assignment data is temporarily unavailable.' : 'No assignments are available for your courses.' ?></p>
                    <div class="flex items-center justify-between border-t border-[#e2e8ec] px-4 py-3 text-[9px] text-[#89949b]">
                        <span>Showing <strong id="assignmentVisibleCount"><?= count($assignments) ?></strong> of <?= count($assignments) ?> assignments</span>
                        <span>Current lecturer courses</span>
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5">
                            <h3 class="text-[14px] font-semibold">Due soon</h3>
                            <p class="mt-0.5 text-[9px] text-[#89949b]">Upcoming student deadlines</p>
                        </header>
                        <div class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]">
                            <?php foreach ($dueSoonAssignments as $assignment): ?>
                                <article class="flex items-start gap-3 px-4 py-3">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-[#fff4d8] text-[#9a710b]"><img src="../icons/time-line.svg" class="size-4" alt="" aria-hidden="true"></span>
                                    <div class="min-w-0"><h4 class="truncate text-[10px] font-semibold text-[#3d4d56]"><?= htmlspecialchars($assignment['title'], ENT_QUOTES, 'UTF-8') ?></h4><p class="mt-1 text-[8px] text-[#89949b]"><?= htmlspecialchars($assignment['code'], ENT_QUOTES, 'UTF-8') ?> &middot; Due <?= htmlspecialchars($assignment['due'], ENT_QUOTES, 'UTF-8') ?></p></div>
                                </article>
                            <?php endforeach; ?>
                            <?php if (!$dueSoonAssignments): ?>
                                <p class="px-4 py-4 text-[9px] text-[#89949b]"><?= $dataLoadError ? 'Upcoming deadlines could not be loaded.' : 'No upcoming assignment deadlines.' ?></p>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section class="admin-panel p-4">
                        <div class="flex items-center justify-between">
                            <div><h3 class="text-[12px] font-semibold">Grading progress</h3><p class="mt-1 text-[9px] text-[#89949b]">Across all submissions</p></div>
                            <span class="rounded-full bg-[#edf7f1] px-2 py-1 text-[8px] font-bold text-[#397050]"><?= $gradingProgressLabel ?></span>
                        </div>
                        <div class="mt-4 h-2 overflow-hidden rounded-full bg-[#e7ecef]"><div class="h-full rounded-full bg-[#397050]" style="width: <?= $gradingProgress ?>%"></div></div>
                        <div class="mt-3 flex justify-between text-[8px] text-[#89949b]"><span><?= $gradedSubmissions ?> graded</span><strong class="text-[#65737d]"><?= $pendingReviews ?> remaining</strong></div>
                    </section>

                    <div class="admin-attention-panel">
                        <span class="admin-attention-icon"><img src="../icons/verified.png" alt="" aria-hidden="true"></span>
                        <div><strong>Keep feedback timely</strong><p>Prompt grading helps students stay on track.</p></div>
                    </div>
                </aside>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <span>Lecturer Workspace &middot; 2026</span>
            <a href="dashboard.php" class="hover:text-[#234b67]">Back to dashboard</a>
        </footer>
    </div>

    <dialog id="assignmentReviewDialog" class="m-auto max-h-[92vh] w-[min(94vw,760px)] max-w-none overflow-y-auto rounded-2xl border border-[#d9e1e6] bg-white p-0 text-[#26323a] shadow-2xl backdrop:bg-[#071f32]/55" aria-labelledby="reviewDialogTitle">
        <div class="flex items-start justify-between gap-4 border-b border-[#e2e8ec] px-5 py-4">
            <div>
                <p id="reviewDialogCode" class="text-[8px] font-bold tracking-[.7px] text-[#718694]"></p>
                <h2 id="reviewDialogTitle" class="mt-1 text-[18px] font-semibold"></h2>
                <p id="reviewDialogCourse" class="mt-1 text-[10px] text-[#7b8790]"></p>
            </div>
            <button id="closeReviewDialog" class="grid size-8 shrink-0 place-items-center rounded-lg text-[20px] text-[#697780] hover:bg-[#edf2f5]" type="button" aria-label="Close assignment review">&times;</button>
        </div>
        <div class="p-5">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold text-[#89949b]">DESCRIPTION</small><strong id="reviewDialogType" class="mt-1 block text-[10px]"></strong></div>
                <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold text-[#89949b]">DUE</small><strong id="reviewDialogDue" class="mt-1 block text-[10px]"></strong></div>
                <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold text-[#89949b]">SUBMITTED</small><strong id="reviewDialogSubmitted" class="mt-1 block text-[10px]"></strong></div>
                <div class="rounded-lg bg-[#fff8e7] p-3"><small class="block text-[8px] font-bold text-[#9a710b]">TO REVIEW</small><strong id="reviewDialogPending" class="mt-1 block text-[10px] text-[#9a710b]"></strong></div>
            </div>
            <div class="mt-5 grid gap-4 lg:grid-cols-[minmax(220px,.8fr)_minmax(300px,1.2fr)]">
                <section>
                    <div class="flex items-center justify-between">
                        <h3 class="text-[11px] font-semibold">Student submissions</h3>
                        <span id="submissionCountLabel" class="text-[8px] text-[#89949b]">0 submissions</span>
                    </div>
                    <div id="assignmentSubmissionList" class="mt-2 divide-y divide-[#e8edf0] rounded-lg border border-[#e2e8ec]" aria-live="polite">
                        <p class="px-3 py-3 text-[9px] text-[#89949b]">Choose an assignment to load submissions.</p>
                    </div>
                </section>

                <section class="rounded-lg border border-[#e2e8ec] p-4">
                    <div class="flex items-start justify-between gap-3 border-b border-[#e8edf0] pb-3">
                        <div>
                            <p id="submissionStudentId" class="text-[8px] font-bold tracking-[.45px] text-[#89949b]"></p>
                            <h3 id="submissionStudentName" class="mt-1 text-[12px] font-semibold">Choose a submission</h3>
                        </div>
                        <span id="submissionStatusBadge" class="admin-status status-scheduled">No submission selected</span>
                    </div>
                    <div class="mt-3">
                        <p class="text-[8px] font-bold tracking-[.35px] text-[#89949b]">SUBMISSION ATTACHMENT</p>
                        <div class="mt-1.5 flex items-center gap-2 rounded-lg bg-[#f5f8fa] px-3 py-2.5">
                            <img src="../icons/assignment-outline.svg" class="size-4 shrink-0" alt="" aria-hidden="true">
                            <span id="submissionFileName" class="min-w-0 flex-1 truncate text-[9px] font-semibold text-[#455861]">No uploaded file is linked to this submission.</span>
                        </div>
                    </div>
                    <form id="assignmentGradeForm" class="mt-4" data-endpoint="api/assignment-review.php">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['lecturer_csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="grid gap-3 sm:grid-cols-[120px_minmax(0,1fr)]">
                            <label class="block">
                                <span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Mark</span>
                                <div class="flex h-10 items-center rounded-lg border border-[#d6dee4] bg-white px-3 focus-within:border-[#7e9cb2] focus-within:ring-2 focus-within:ring-[#2f6e9a]/10">
                                    <input id="submissionMark" name="mark" type="number" min="0" max="100" step="0.01" required placeholder="0" class="min-w-0 flex-1 border-0 bg-transparent text-[11px] outline-none" disabled>
                                    <span id="submissionMarkMaximum" class="text-[9px] text-[#89949b]">/—</span>
                                </div>
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Feedback</span>
                                <textarea id="submissionFeedback" name="feedback" rows="3" maxlength="500" placeholder="Write feedback for the student..." class="w-full resize-y rounded-lg border border-[#d6dee4] bg-white px-3 py-2 text-[9px] leading-[1.5] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10" disabled></textarea>
                            </label>
                        </div>
                        <p id="assignmentGradeFeedback" class="mt-3 min-h-4 text-[9px] text-[#89949b]" role="status"></p>
                        <div class="mt-2 flex justify-end">
                            <button id="saveAssignmentGrade" class="quick-action-button h-9" type="submit" disabled>Save grade</button>
                        </div>
                    </form>
                </section>
            </div>
            <p class="mt-4 text-[8px] leading-[1.5] text-[#89949b]">Grades and feedback are saved to the database. Uploaded files cannot be downloaded because the current submission schema has no file reference.</p>
        </div>
        </div>
    </dialog>
</body>

</html>
