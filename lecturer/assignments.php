<?php
date_default_timezone_set('Asia/Colombo');

$lecturerName = 'Dr. Alice Varrow';
$assignments = [
    ['title' => 'Case Study: Market Entry', 'code' => 'MGT401', 'course' => 'Management Theory & Organizational Behavior', 'type' => 'Case study', 'due' => 'Nov 20, 2026', 'submitted' => 28, 'pending' => 8, 'updated' => 'Last submission today, 9:14 AM'],
    ['title' => 'Macroeconomic Analysis HW4', 'code' => 'ECON202', 'course' => 'Macroeconomic Analysis', 'type' => 'Problem set', 'due' => 'Nov 24, 2026', 'submitted' => 24, 'pending' => 6, 'updated' => 'Last submission yesterday'],
    ['title' => 'Leadership Ethics Essay', 'code' => 'LEAD305', 'course' => 'Leadership Development', 'type' => 'Essay', 'due' => 'Nov 27, 2026', 'submitted' => 19, 'pending' => 4, 'updated' => 'Last submission Nov 19'],
    ['title' => 'Risk Model Project', 'code' => 'FIN201', 'course' => 'Corporate Finance & Risk', 'type' => 'Project', 'due' => 'Nov 30, 2026', 'submitted' => 12, 'pending' => 0, 'updated' => 'All submissions reviewed'],
];
$totalSubmissions = array_sum(array_column($assignments, 'submitted'));
$pendingReviews = array_sum(array_column($assignments, 'pending'));
$gradedSubmissions = $totalSubmissions - $pendingReviews;
$gradingProgress = (int) round(($gradedSubmissions / $totalSubmissions) * 100);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignments | Yorkshire Lecturer Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="lecturer.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/lecturer.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="admin-dashboard-page min-h-screen min-w-80 font-sans text-[#26323a] antialiased">
    <div id="lecturerSidebarBackdrop" class="fixed inset-0 z-40 hidden bg-[#071f32]/55 backdrop-blur-[2px] lg:hidden" aria-hidden="true"></div>

    <aside id="lecturerSidebar" class="fixed inset-y-0 left-0 z-50 flex w-[238px] -translate-x-full flex-col border-r border-[#dde5e9] bg-[#f8fafb] px-3 py-4 shadow-xl transition-transform duration-200 lg:translate-x-0 lg:shadow-none" aria-label="Lecturer navigation">
        <div class="flex items-center justify-between px-2">
            <a href="dashboard.php" class="flex items-center gap-2.5" aria-label="Yorkshire Institute lecturer portal">
                <img src="../icons/Yorkshire-logo.png" class="admin-sidebar-logo" alt="Yorkshire Institute">
            </a>
            <button id="closeLecturerSidebar" class="grid size-9 place-items-center rounded-lg text-[#63717c] hover:bg-[#eaf0f4] lg:hidden" type="button" aria-label="Close navigation">&times;</button>
        </div>

        <p class="px-3 pb-2 pt-5 text-[8px] font-bold tracking-[.7px] text-[#929ca3]">TEACHING WORKSPACE</p>
        <nav class="space-y-1 text-[12px]" aria-label="Main navigation">
            <a href="dashboard.php" class="admin-nav-link"><img src="../icons/dashboard.svg" alt="" aria-hidden="true">Dashboard</a>
            <a href="courses.php" class="admin-nav-link"><img src="../icons/book-outline.svg" alt="" aria-hidden="true">My Courses</a>
            <a href="schedule.php" class="admin-nav-link"><img src="../icons/schedule.svg" alt="" aria-hidden="true">Class Schedule</a>
            <a href="attendance.php" class="admin-nav-link"><img src="../icons/check-correct.svg" alt="" aria-hidden="true">Attendance</a>
            <a href="assignments.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true">Assignments <span class="ml-auto rounded-full bg-[#fff3cd] px-2 py-0.5 text-[8px] font-bold text-[#9a710b]">18</span></a>
            <a href="students.php" class="admin-nav-link"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">My Students</a>
            <a href="announcements.php" class="admin-nav-link"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true">Announcements</a>
            <a href="settings.php" class="admin-nav-link"><img src="../icons/dots-three-vertical-bold.svg" alt="" aria-hidden="true">Settings</a>
        </nav>

        <div class="mt-auto border-t border-[#dde5e9] px-2 pt-4 text-[8px] leading-[1.55] tracking-[.45px] text-[#8b959e]">
            <strong class="block font-semibold text-[#66737d]">YORKSHIRE INSTITUTE</strong>
            &copy; 2026 Lecturer Portal
        </div>
    </aside>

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
                        <span class="absolute right-1.5 top-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span>
                    </button>
                    <div id="lecturerNotificationPanel" class="admin-popover absolute right-0 top-full mt-2 hidden w-80" role="region" aria-label="Notifications">
                        <div class="flex items-center justify-between border-b border-[#dde5e9] px-4 py-3">
                            <h2 class="text-[12px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]">2 new</span>
                        </div>
                        <a href="#assignmentTable" class="admin-notification-item">
                            <span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]">8</span>
                            <span><strong>Submissions ready to grade</strong><small>8 students submitted the MGT401 case study.</small></span>
                        </a>
                        <a href="schedule.php" class="admin-notification-item">
                            <span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]">!</span>
                            <span><strong>Next class reminder</strong><small>Review your upcoming class schedule.</small></span>
                        </a>
                    </div>
                </div>

                <div class="relative">
                    <button id="lecturerProfileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="lecturerProfileMenu">
                        <span class="grid size-8 place-items-center rounded-full bg-[#0a3d61] text-[10px] font-bold text-white">AV</span>
                        <span class="hidden leading-tight sm:block">
                            <strong class="block text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <small class="text-[8px] text-[#7c8790]">Faculty Portal</small>
                        </span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="lecturerProfileMenu" class="admin-popover absolute right-0 top-full mt-2 hidden w-56 py-1.5" role="menu">
                        <div class="border-b border-[#dde5e9] px-3 py-2">
                            <p class="text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="mt-0.5 truncate text-[9px] text-[#89939b]">alice.varrow@yorkshire.edu</p>
                        </div>
                        <a href="settings.php" class="admin-menu-item" role="menuitem">Settings</a>
                        <a href="index.php" class="admin-menu-item admin-menu-signout" role="menuitem">Sign Out</a>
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

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Assignment summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ACTIVE ASSIGNMENTS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= count($assignments) ?></strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across 4 courses</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">NEEDS GRADING</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $pendingReviews ?></strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Student submissions pending</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">SUBMISSIONS RECEIVED</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $totalSubmissions ?></strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across your active assignments</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">GRADING PROGRESS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $gradingProgress ?>%</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 h-1.5 overflow-hidden rounded-full bg-[#e7ecef]"><div class="h-full rounded-full bg-[#397050]" style="width: <?= $gradingProgress ?>%"></div></div></article>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_300px]">
                <section id="assignmentTable" class="admin-panel min-w-0 overflow-hidden">
                    <div class="flex flex-col gap-3 border-b border-[#e2e8ec] p-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-[14px] font-semibold text-[#33444e]">Assignment list</h3>
                                <p class="mt-0.5 text-[9px] text-[#89949b]">Review submission status and grading progress.</p>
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
                                        <?php foreach (array_unique(array_column($assignments, 'code')) as $code): ?>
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
                                    <?php $status = $assignment['pending'] > 0 ? 'Needs grading' : 'Graded'; ?>
                                    <tr data-search="<?= htmlspecialchars(strtolower($assignment['title'] . ' ' . $assignment['course'] . ' ' . $assignment['code'] . ' ' . $assignment['type']), ENT_QUOTES, 'UTF-8') ?>" data-course="<?= htmlspecialchars($assignment['code'], ENT_QUOTES, 'UTF-8') ?>" data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                                        <td><div class="flex items-center gap-2.5"><span class="admin-course-icon"><?= htmlspecialchars(substr($assignment['code'], 0, 2), ENT_QUOTES, 'UTF-8') ?></span><span><strong><?= htmlspecialchars($assignment['title'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($assignment['type'], ENT_QUOTES, 'UTF-8') ?></small></span></div></td>
                                        <td><strong class="admin-id"><?= htmlspecialchars($assignment['code'], ENT_QUOTES, 'UTF-8') ?></strong><small class="mt-1 block max-w-36 truncate text-[8px] text-[#99a2a7]"><?= htmlspecialchars($assignment['course'], ENT_QUOTES, 'UTF-8') ?></small></td>
                                        <td><strong class="block text-[10px] text-[#59666f]"><?= htmlspecialchars($assignment['due'], ENT_QUOTES, 'UTF-8') ?></strong><small class="mt-1 block text-[8px] text-[#99a2a7]"><?= htmlspecialchars($assignment['updated'], ENT_QUOTES, 'UTF-8') ?></small></td>
                                        <td><?= (int) $assignment['submitted'] ?></td>
                                        <td><strong class="<?= $assignment['pending'] > 0 ? 'text-[#9a710b]' : 'text-[#397050]' ?>"><?= (int) $assignment['pending'] ?></strong></td>
                                        <td><span class="admin-status <?= $assignment['pending'] > 0 ? 'status-review' : 'status-completed' ?>"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td><button class="review-assignment-button text-[9px] font-semibold text-[#244f6b] hover:underline" type="button"
                                            data-title="<?= htmlspecialchars($assignment['title'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-course="<?= htmlspecialchars($assignment['course'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-code="<?= htmlspecialchars($assignment['code'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-type="<?= htmlspecialchars($assignment['type'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-due="<?= htmlspecialchars($assignment['due'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-submitted="<?= (int) $assignment['submitted'] ?>"
                                            data-pending="<?= (int) $assignment['pending'] ?>">Review</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p id="assignmentEmptyState" class="hidden border-t border-[#e2e8ec] p-8 text-center text-[10px] text-[#7b8790]">No assignments match your filters.</p>
                    <div class="flex items-center justify-between border-t border-[#e2e8ec] px-4 py-3 text-[9px] text-[#89949b]">
                        <span>Showing <strong id="assignmentVisibleCount"><?= count($assignments) ?></strong> of <?= count($assignments) ?> assignments</span>
                        <span>Academic year 2026/27</span>
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5">
                            <h3 class="text-[14px] font-semibold">Due soon</h3>
                            <p class="mt-0.5 text-[9px] text-[#89949b]">Upcoming student deadlines</p>
                        </header>
                        <div class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]">
                            <?php foreach (array_slice($assignments, 0, 3) as $assignment): ?>
                                <article class="flex items-start gap-3 px-4 py-3">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-[#fff4d8] text-[#9a710b]"><img src="../icons/time-line.svg" class="size-4" alt="" aria-hidden="true"></span>
                                    <div class="min-w-0"><h4 class="truncate text-[10px] font-semibold text-[#3d4d56]"><?= htmlspecialchars($assignment['title'], ENT_QUOTES, 'UTF-8') ?></h4><p class="mt-1 text-[8px] text-[#89949b]"><?= htmlspecialchars($assignment['code'], ENT_QUOTES, 'UTF-8') ?> &middot; Due <?= htmlspecialchars($assignment['due'], ENT_QUOTES, 'UTF-8') ?></p></div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section class="admin-panel p-4">
                        <div class="flex items-center justify-between">
                            <div><h3 class="text-[12px] font-semibold">Grading progress</h3><p class="mt-1 text-[9px] text-[#89949b]">Across all submissions</p></div>
                            <span class="rounded-full bg-[#edf7f1] px-2 py-1 text-[8px] font-bold text-[#397050]"><?= $gradingProgress ?>%</span>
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
                <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold text-[#89949b]">TYPE</small><strong id="reviewDialogType" class="mt-1 block text-[10px]"></strong></div>
                <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold text-[#89949b]">DUE</small><strong id="reviewDialogDue" class="mt-1 block text-[10px]"></strong></div>
                <div class="rounded-lg bg-[#f5f8fa] p-3"><small class="block text-[8px] font-bold text-[#89949b]">SUBMITTED</small><strong id="reviewDialogSubmitted" class="mt-1 block text-[10px]"></strong></div>
                <div class="rounded-lg bg-[#fff8e7] p-3"><small class="block text-[8px] font-bold text-[#9a710b]">TO REVIEW</small><strong id="reviewDialogPending" class="mt-1 block text-[10px] text-[#9a710b]"></strong></div>
            </div>
            <div class="mt-5 grid gap-4 lg:grid-cols-[minmax(220px,.8fr)_minmax(300px,1.2fr)]">
                <section>
                    <div class="flex items-center justify-between">
                        <h3 class="text-[11px] font-semibold">Student submissions</h3>
                        <span id="submissionCountLabel" class="text-[8px] text-[#89949b]">3 submissions</span>
                    </div>
                    <div id="assignmentSubmissionList" class="mt-2 divide-y divide-[#e8edf0] rounded-lg border border-[#e2e8ec]">
                        <button class="submission-row flex w-full items-center gap-3 px-3 py-3 text-left hover:bg-[#f7f9fa]" type="button" data-name="Amaya Mitchell" data-id="ST-2846" data-file="Amaya-Mitchell-Market-Entry.pdf" data-submitted="Nov 19, 9:14 AM" data-status="Needs review" data-mark="" aria-pressed="true">
                            <span class="admin-avatar">AM</span>
                            <span class="min-w-0 flex-1"><strong class="block truncate text-[9px]">Amaya Mitchell</strong><small class="mt-0.5 block text-[8px] text-[#89949b]">Nov 19, 9:14 AM</small></span>
                            <span class="submission-status admin-status status-review">Needs review</span>
                        </button>
                        <button class="submission-row flex w-full items-center gap-3 px-3 py-3 text-left hover:bg-[#f7f9fa]" type="button" data-name="Daniel Roberts" data-id="ST-2845" data-file="Daniel-Roberts-Market-Entry.docx" data-submitted="Nov 19, 10:42 AM" data-status="Needs review" data-mark="" aria-pressed="false">
                            <span class="admin-avatar">DR</span>
                            <span class="min-w-0 flex-1"><strong class="block truncate text-[9px]">Daniel Roberts</strong><small class="mt-0.5 block text-[8px] text-[#89949b]">Nov 19, 10:42 AM</small></span>
                            <span class="submission-status admin-status status-review">Needs review</span>
                        </button>
                        <button class="submission-row flex w-full items-center gap-3 px-3 py-3 text-left hover:bg-[#f7f9fa]" type="button" data-name="Sophie Nguyen" data-id="ST-2844" data-file="Sophie-Nguyen-Market-Entry.pdf" data-submitted="Nov 18, 3:21 PM" data-status="Graded" data-mark="86" aria-pressed="false">
                            <span class="admin-avatar">SN</span>
                            <span class="min-w-0 flex-1"><strong class="block truncate text-[9px]">Sophie Nguyen</strong><small class="mt-0.5 block text-[8px] text-[#89949b]">Nov 18, 3:21 PM</small></span>
                            <span class="submission-status admin-status status-completed">Graded · 86</span>
                        </button>
                    </div>
                </section>

                <section class="rounded-lg border border-[#e2e8ec] p-4">
                    <div class="flex items-start justify-between gap-3 border-b border-[#e8edf0] pb-3">
                        <div>
                            <p id="submissionStudentId" class="text-[8px] font-bold tracking-[.45px] text-[#89949b]">ST-2846</p>
                            <h3 id="submissionStudentName" class="mt-1 text-[12px] font-semibold">Amaya Mitchell</h3>
                        </div>
                        <span id="submissionStatusBadge" class="admin-status status-review">Needs review</span>
                    </div>
                    <div class="mt-3">
                        <p class="text-[8px] font-bold tracking-[.35px] text-[#89949b]">SUBMITTED FILE</p>
                        <div class="mt-1.5 flex items-center gap-2 rounded-lg bg-[#f5f8fa] px-3 py-2.5">
                            <img src="../icons/assignment-outline.svg" class="size-4 shrink-0" alt="" aria-hidden="true">
                            <span id="submissionFileName" class="min-w-0 flex-1 truncate text-[9px] font-semibold text-[#455861]">Amaya-Mitchell-Market-Entry.pdf</span>
                            <button id="downloadSubmissionButton" class="rounded border border-[#d6dee4] bg-white px-2.5 py-1.5 text-[8px] font-semibold text-[#315d78] hover:bg-[#edf3f7]" type="button">Download</button>
                        </div>
                    </div>
                    <form id="assignmentGradeForm" class="mt-4">
                        <div class="grid gap-3 sm:grid-cols-[120px_minmax(0,1fr)]">
                            <label class="block">
                                <span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Mark</span>
                                <div class="flex h-10 items-center rounded-lg border border-[#d6dee4] bg-white px-3 focus-within:border-[#7e9cb2] focus-within:ring-2 focus-within:ring-[#2f6e9a]/10">
                                    <input id="submissionMark" name="mark" type="number" min="0" max="100" required placeholder="0" class="min-w-0 flex-1 border-0 bg-transparent text-[11px] outline-none">
                                    <span class="text-[9px] text-[#89949b]">/100</span>
                                </div>
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Feedback</span>
                                <textarea id="submissionFeedback" name="feedback" rows="3" maxlength="500" placeholder="Write feedback for the student..." class="w-full resize-y rounded-lg border border-[#d6dee4] bg-white px-3 py-2 text-[9px] leading-[1.5] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10"></textarea>
                            </label>
                        </div>
                        <p id="assignmentGradeFeedback" class="mt-3 min-h-4 text-[9px] text-[#89949b]" role="status"></p>
                        <div class="mt-2 flex justify-end">
                            <button id="saveAssignmentGrade" class="quick-action-button h-9" type="submit">Save grade</button>
                        </div>
                    </form>
                </section>
            </div>
            <p class="mt-4 text-[8px] leading-[1.5] text-[#89949b]">Download and grading actions are sample UI preview data and are not saved.</p>
        </div>
        </div>
    </dialog>
</body>

</html>
