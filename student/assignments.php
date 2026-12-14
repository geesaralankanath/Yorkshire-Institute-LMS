<?php
session_start();

$studentName = !empty($_SESSION['student_name']) ? trim((string) $_SESSION['student_name']) : 'Student Name';
$studentId = 'B-12345';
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
                        <span class="absolute top-1.5 right-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span>
                    </button>
                    <div id="notificationPanel" class="notification-panel absolute top-full right-0 z-40 mt-2 hidden w-80 overflow-hidden rounded-lg border border-[#d9e1e6] bg-white text-[#334653] shadow-lg" role="region" aria-label="Notifications">
                        <div class="notification-panel-header flex items-center justify-between border-b border-[#d9e1e6] px-3 py-2.5">
                            <h2 class="text-[11px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#eaf2f8] px-2 py-0.5 text-[8px] font-semibold text-[#35617e]">3 new</span>
                        </div>
                        <div class="notification-list max-h-60 overflow-y-auto">
                            <a href="#upcomingDeadlines" class="notification-item flex gap-2.5 px-3 py-3">
                                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-[#fff1d2]">
                                    <img src="../icons/assignment-outline.svg" class="size-3.5" alt="" aria-hidden="true">
                                </span>
                                <span><strong class="block text-[10px] font-semibold">Keep an eye on your deadlines</strong><span class="mt-0.5 block text-[9px] text-[#7b8790]">Your nearest due dates are listed on this page.</span></span>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="relative">
                    <button id="profileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="profileMenu">
                        <span class="grid size-8 place-items-center rounded-full bg-[#dfe8ee] text-[10px] font-bold text-[#23445c]">JD</span>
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
                    <div><small>Total Assignments</small><strong id="totalAssignmentsStat">0</strong><span>Across your current courses</span></div>
                </article>
                <article class="assignment-stat">
                    <span class="assignment-stat-icon assignment-stat-pending"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span>
                    <div><small>Pending Assignments</small><strong id="pendingAssignmentsStat">0</strong><span>Still to be submitted</span></div>
                </article>
                <article class="assignment-stat">
                    <span class="assignment-stat-icon assignment-stat-submitted"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span>
                    <div><small>Submitted Assignments</small><strong id="submittedAssignmentsStat">0</strong><span>Including graded work</span></div>
                </article>
                <article class="assignment-stat">
                    <span class="assignment-stat-icon assignment-stat-overdue"><img src="../icons/schedule.svg" alt="" aria-hidden="true"></span>
                    <div><small>Overdue Assignments</small><strong id="overdueAssignmentsStat">0</strong><span>Deadline has passed</span></div>
                </article>
            </section>

            <div class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_290px]">
                <section class="assignment-panel min-w-0 overflow-hidden">
                    <header class="flex flex-col gap-3 border-b border-[#dfe5e9] px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-[15px] font-semibold">Assignment Directory</h3>
                            <p class="mt-0.5 text-[10px] text-[#89939b]">Select an assignment to view instructions or manage your submission.</p>
                        </div>
                        <span class="assignment-demo-note"><span aria-hidden="true">i</span> Demo data only</span>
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

                    <div class="assignment-status-filters" role="group" aria-label="Filter assignments by status">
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
                        <div id="assignmentEmptyState" class="assignment-empty hidden">
                            <span><img src="../icons/search-rounded.svg" alt="" aria-hidden="true"></span>
                            <strong>No assignments found</strong>
                            <p>Try changing your search or filters.</p>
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

            <p class="assignment-prototype-note mt-4"><strong>Prototype notice:</strong> submissions are simulated in this browser session. Selected files are not uploaded or permanently stored.</p>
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

    <dialog class="assignment-dialog" id="assignmentSubmissionDialog" aria-labelledby="submissionDialogTitle">
        <div class="assignment-dialog-content">
            <button class="assignment-dialog-close" type="button" data-close-dialog="assignmentSubmissionDialog" aria-label="Close submission form">&times;</button>
            <header class="assignment-dialog-header">
                <span class="assignment-dialog-icon"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span>
                <div><p id="submissionModeLabel">SUBMIT ASSIGNMENT</p><h2 id="submissionDialogTitle">Assignment submission</h2><span id="submissionDialogSubtitle"></span></div>
            </header>
            <form id="assignmentSubmissionForm" novalidate>
                <div class="assignment-form-grid">
                    <label class="assignment-form-full"><span>Assignment title</span><input id="submissionAssignmentTitle" type="text" readonly></label>
                    <label><span>Student name</span><input id="submissionStudentName" type="text" value="<?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?>" readonly></label>
                    <label><span>Student ID</span><input id="submissionStudentId" type="text" value="<?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?>" readonly></label>
                    <label class="assignment-form-full"><span>Submission notes <b>*</b></span><textarea id="submissionNotes" rows="4" maxlength="1200" required placeholder="Add a short note for your lecturer (required)"></textarea><small>Required. Maximum 1,200 characters.</small></label>
                    <label class="assignment-form-full"><span>Assignment file <b id="submissionFileRequired">*</b></span><input id="submissionFile" type="file" accept=".pdf,.docx,.zip,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/zip,application/x-zip-compressed"><small>PDF, DOCX, or ZIP. Maximum file size: 20 MB. File selection stays in this browser and is not uploaded.</small></label>
                    <div id="submissionFileSummary" class="assignment-file-summary assignment-form-full" aria-live="polite">No file selected.</div>
                    <label class="assignment-form-full"><span>Submission date and time</span><input id="submissionDateTime" type="text" readonly></label>
                </div>
                <p id="submissionFormFeedback" class="assignment-form-feedback" role="alert" aria-live="polite"></p>
                <div class="assignment-dialog-actions">
                    <button class="assignment-button-secondary" type="button" data-close-dialog="assignmentSubmissionDialog">Cancel</button>
                    <button id="confirmAssignmentSubmission" class="assignment-button-primary" type="submit">Submit assignment</button>
                </div>
            </form>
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
