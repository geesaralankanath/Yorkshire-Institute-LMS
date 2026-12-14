<?php
require_once __DIR__ . '/student-data.php';
$student = studentRequireAuth();

try {
    $dashboard = studentLoadDashboardData((int) $student['student_profile_id']);
} catch (Throwable $error) {
    error_log('Student dashboard data lookup failed: ' . $error->getMessage());
    http_response_code(503);
    exit('Dashboard data is temporarily unavailable. Please try again later.');
}

$studentName = trim($student['first_name'] . ' ' . $student['last_name']);
$studentId = (string) ($student['student_number'] ?? '');
$firstName = preg_split('/\s+/', $studentName, 2)[0] ?? 'Student';
$nameParts = preg_split('/\s+/', $studentName, -1, PREG_SPLIT_NO_EMPTY);
$studentInitials = '';
foreach (array_slice($nameParts ?: [], 0, 2) as $namePart) {
    $studentInitials .= strtoupper(substr($namePart, 0, 1));
}
$studentInitials = $studentInitials !== '' ? $studentInitials : 'ST';
$assignments = $dashboard['assignments'];
$courses = $dashboard['offerings'];
$upcomingClass = $dashboard['upcoming_classes'][0] ?? null;
$attendance = $dashboard['attendance'];
$studentPhotoUrl = studentSafeProfilePhotoUrl($student['profile_photo_url'] ?? null);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | Yorkshire Student Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="announcements.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/announcements.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="dashboard-page min-h-screen min-w-80 font-sans text-[#20262c] antialiased"
    data-student-name="<?= studentEscape($studentName) ?>"
    data-student-id="<?= studentEscape($studentId) ?>"
    data-student-initials="<?= studentEscape($studentInitials) ?>"
    data-student-photo-url="<?= studentEscape($studentPhotoUrl) ?>">

    <?php
    $studentSidebarActive = 'dashboard';
    include __DIR__ . '/sidebar.php';
    ?>

    <div class="dashboard-shell min-h-screen md:pl-[218px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/90 px-4 backdrop-blur-xl md:px-6">
            <button id="openSidebar" type="button" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] md:hidden" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="Menu Icon" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">Student Dashboard</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">

                <label class="relative hidden lg:block">

                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-[#8b959d]" alt="Search Icon" aria-hidden="true">

                    <input id="dashboardSearch" type="search" aria-label="Search current course offerings and recent assignments" placeholder="Search courses, assignments..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10 xl:w-72">

                </label>

                <div class="relative">
                    <button id="notificationButton" class="relative grid size-9 place-items-center rounded-lg text-[#52606b] transition hover:bg-[#e7eef3]" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="Notification Bell Icon" aria-hidden="true">
                    </button>

                    <div id="notificationPanel" class="notification-panel absolute top-full right-0 z-40 mt-2 hidden w-80 overflow-hidden rounded-lg border border-[#d9e1e6] bg-white text-[#334653] shadow-lg" role="region" aria-label="Notifications">
                        <div class="notification-panel-header flex items-center justify-between border-b border-[#d9e1e6] px-3 py-2.5">
                            <h2 class="text-[11px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#eaf2f8] px-2 py-0.5 text-[8px] font-semibold text-[#35617e]">Unread status unavailable</span>
                        </div>
                        <div class="notification-list max-h-60 overflow-y-auto">
                            <p class="px-3 py-4 text-[10px] text-[#7b8790]">Notification records and student read state are unavailable.</p>
                        </div>
                        <a href="#announcements" class="notification-panel-footer block border-t border-[#d9e1e6] px-3 py-2.5 text-center text-[9px] font-semibold text-[#35536a] transition hover:bg-[#f4f7f9]">
                            View all notifications
                        </a>
                    </div>
                </div>

                <div class="relative">
                    <button id="profileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="profileMenu">
                        <span class="student-dashboard-avatar grid size-8 place-items-center rounded-full bg-[#dfe8ee] text-[10px] font-bold text-[#23445c]"><?= studentEscape($studentInitials) ?></span>

                        <span class="hidden leading-tight sm:block">
                            <strong class="block text-[10px] font-semibold"><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <small class="text-[8px] text-[#7c8790]">Student ID: <?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></small>
                        </span>

                        <span class="hidden text-xs text-[#86919a] transition sm:inline" aria-hidden="true">
                            <img src="../icons/arrow-head.svg" class="size-3" alt="Drop Down Icon">
                        </span>
                    </button>

                    <div id="profileMenu" class=" notification-panel profile-menu absolute top-full right-0 z-40 mt-2 hidden w-64 overflow-hidden rounded-lg py-1.5 shadow-lg" role="menu" aria-labelledby="profileButton">
                        <div class="profile-menu-header px-3 py-2">
                            <p class="text-[10px] font-semibold">Account</p>
                            <p class="profile-menu-student-id mt-0.5 truncate text-[9px]">
                                <?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                        <a href="profile.php" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">My Profile</a>
                        <a href="profile.php#accountSettings" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">Settings</a>
                        <a href="profile.php#supportHeading" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">Help &amp; Support</a>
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
            <section class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>

                    <h2 class="text-[25px] leading-tight font-semibold tracking-[-.7px] text-[#25313a]">
                        Welcome back, <?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>
                    </h2>

                    <p class="mt-1 text-[11px] text-[#75818a]">You have
                        <strong class="font-semibold text-[#405666]"><?= (int) $dashboard['assignments_due_this_week'] ?> assignment<?= $dashboard['assignments_due_this_week'] === 1 ? '' : 's' ?></strong> due this week.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <div class="flex min-w-[145px] items-center gap-2 rounded-lg border border-[#d9e1e6] bg-white/70 px-3 py-2 panel-shadow">

                        <span class="grid size-10 place-items-center rounded-full bg-[#e5eef4] text-[#173e5b]">
                            <img src="../icons/grad-cap-filled.svg" class="size-5" alt="Graduate Icon" aria-hidden="true">
                        </span>

                        <span>
                            <small class="block text-[7px] font-bold tracking-[.4px] text-[#84909a]">
                                ACADEMIC STATUS
                            </small>
                            <strong class="text-[10px]">
                                <?= studentEscape($student['academic_status'] ?: 'Not recorded') ?>
                            </strong>
                            <small class="block text-[8px] text-[#7c8790]">GPA not calculated (grading scale unavailable)</small>
                        </span>
                    </div>

                    <div class="flex min-w-[145px] items-center gap-2 rounded-lg border border-[#d9e1e6] bg-white/70 px-3 py-2 panel-shadow">

                        <span class="grid size-10 place-items-center rounded-full bg-[#e5eef4] text-[#173e5b]">
                            <img src="../icons/tick-circle.svg" class="size-5" alt="Tick Icon" aria-hidden="true">
                        </span>

                        <span>
                            <small class="block text-[7px] font-bold tracking-[.4px] text-[#84909a]">
                                COURSE OFFERING PERIOD
                            </small>
                            <strong class="text-[10px]">
                                <?= studentEscape($dashboard['current_period'] ?: 'No current programme offerings') ?>
                            </strong>
                        </span>

                    </div>
                </div>
            </section>
            <p id="dashboardSearchStatus" class="mt-3 text-[10px] text-[#7b8790]" role="status" aria-live="polite" hidden></p>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_330px]">
                <div class="min-w-0 space-y-5">
                    <section id="schedule" class="grid gap-4 md:grid-cols-2">
                        <?php if ($upcomingClass): ?>
                        <article class="rounded-xl border border-[#d9e1e6] bg-white/65 p-4 panel-shadow">
                            <div class="flex items-start justify-between">
                                <div>
                                    <p class="text-[12px] font-bold tracking-[.6px] text-[#6d7780]">UPCOMING CLASSES</p>
                                    <h3 class="mt-1 text-[11px] font-semibold">Next sessions in programme offerings</h3>
                                </div>
                                <img src="../icons/time-line.svg" class="size-4 text-[#6d7780]" alt="Clock Icon" aria-hidden="true">
                            </div>
                            <div class="mt-3 space-y-3 text-[10px] text-[#65717a]">
                                <?php foreach ($dashboard['upcoming_classes'] as $class): ?>
                                    <div class="border-t border-[#e2e8ec] pt-2">
                                        <strong class="block text-[10px] text-[#364c5c]"><?= studentEscape($class['session_title'] ?: $class['courses_name']) ?></strong>
                                        <span class="mt-1 block"><?= studentEscape(date('D, j M', strtotime($class['session_date']))) ?> · <?= studentEscape(date('g:i A', strtotime($class['start_time']))) ?></span>
                                        <span class="mt-1 block"><?= studentEscape($class['location'] ?: 'Location not recorded') ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <a href="schedule.php" class="session-materials-button mt-4 flex h-8 w-full items-center justify-between rounded-md border border-[#d8e0e5] bg-white/70 px-3 text-[9px] font-semibold text-[#344b5a] transition hover:bg-white">
                                <span>View Schedule</span>
                                <span><img src="../icons/arrow-right-2.svg" alt="Next"></span>
                            </a>

                        </article>
                        <?php else: ?>
                        <article class="rounded-xl border border-[#d9e1e6] bg-white/65 p-4 panel-shadow">
                            <p class="text-[12px] font-bold tracking-[.6px] text-[#6d7780]">UP NEXT</p>
                            <h3 class="mt-2 text-[11px] font-semibold">No upcoming classes are scheduled.</h3>
                            <a href="schedule.php" class="session-materials-button mt-4 flex h-8 w-full items-center justify-center rounded-md border border-[#d8e0e5] bg-white/70 px-3 text-[9px] font-semibold text-[#344b5a] transition hover:bg-white">View Schedule</a>
                        </article>
                        <?php endif; ?>

                        <article id="attendance" class="relative overflow-hidden rounded-xl bg-[#062d50] p-4 text-white panel-shadow">
                            <div class="absolute -top-8 -right-8 size-28 rounded-full border border-white/10"></div>
                            <div class="flex items-start justify-between">
                                <div>
                                    <p class="text-[13px] font-bold tracking-[1px]">ATTENDANCE</p>
                                    <p class="mt-1 text-[11px] text-white/70"><?= $attendance['percentage'] === null ? 'No attendance records' : (int) $attendance['percentage'] . '% attendance' ?></p>
                                </div>

                                <img src="../icons/progress-check.svg" class="size-5 text-white/70" alt="Check Icon" aria-hidden="true">

                            </div>

                            <div class="mt-5 flex items-center justify-between text-[8px]">
                                <span>
                                    <p class="text-[10px]">Recorded attendance</p>
                                </span>
                                <p class="text-[10px] font-bold"><?= $attendance['percentage'] === null ? 'No data' : (int) $attendance['attended_classes'] . ' / ' . (int) $attendance['recorded_classes'] ?></p>
                            </div>

                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/15">
                                <div class="h-full rounded-full bg-[#e5b847]" style="width: <?= $attendance['percentage'] === null ? 0 : (int) $attendance['percentage'] ?>%"></div>
                            </div>

                            <p class="mt-5 text-[9px] leading-[1.45] text-white/72"><?= $attendance['percentage'] === null ? 'Attendance will appear when records are available.' : (int) $attendance['attended_classes'] . ' of ' . (int) $attendance['recorded_classes'] . ' recorded classes attended.' ?></p>
                            <a href="attendance.php" class="smooth-underline mt-5 block text-center text-[9px] font-semibold">
                                <span class="smooth-underline-label">View Detailed Records</span>
                            </a>
                        </article>
                    </section>

                    <section id="assignments" class="overflow-hidden rounded-xl border border-[#d9e1e6] bg-white/65 panel-shadow">
                        <header class="flex items-center justify-between px-4 py-3.5">
                            <div>
                                <h3 class="text-[15px] font-semibold">Recent Assignments</h3>
                                <p class="mt-0.5 text-[11px] text-[#89939b]">Track your upcoming deadlines and submissions</p>
                            </div>
                            <a href="assignments.php" class="inline-flex shrink-0 items-center whitespace-nowrap text-[9px] font-semibold text-[#35536a] hover:underline">
                                <span class="inline-flex items-center gap-1 whitespace-nowrap">
                                    View All Assignments
                                </span>
                            </a>
                        </header>

                        <div class="divide-y divide-[#dfe5e9] border-t border-[#dfe5e9]">
                            <?php if (!$assignments): ?>
                                <p class="px-4 py-5 text-[10px] text-[#7d8891]">No assignment records are available for your programme course offerings.</p>
                            <?php else: ?>
                            <?php foreach ($assignments as $assignment):
                                $dueTimestamp = !empty($assignment['due_date']) ? strtotime((string) $assignment['due_date']) : false;
                                $assignmentStatus = trim((string) ($assignment['submission_status'] ?? '')) ?: 'Not submitted';
                                $isUrgent = $dueTimestamp !== false && $dueTimestamp >= time() && $dueTimestamp <= time() + 86400 && strtolower($assignmentStatus) === 'not submitted';
                            ?>
                                <article data-dashboard-searchable="assignment" class="flex items-center gap-3 px-4 py-3 transition hover:bg-white/65">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-[#edf1f3] text-[#566570]">
                                        <img src="../icons/assignment-outline.svg" class="size-4" alt="Assignment Icon" aria-hidden="true">
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <h4 class="truncate text-[12px] font-semibold"><?= studentEscape($assignment['title']) ?></h4>
                                        <p class="mt-1 truncate text-[10px] text-[#7d8891]"><?= studentEscape($assignment['courses_name']) ?></p>
                                    </div>

                                    <div class="shrink-0 text-right">
                                        <strong class="block text-[10px] <?= $isUrgent ? 'text-[#d8444e]' : 'text-[#4f5a63]' ?>"><?= $dueTimestamp === false ? 'No due date' : studentEscape(date('j M Y', $dueTimestamp)) ?></strong>
                                        <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-[9px] <?= $isUrgent ? 'bg-[#fee8e9] text-[#d13c47]' : 'bg-[#edf1f3] text-[#69747d]' ?>"><?= studentEscape($assignmentStatus) ?></span>
                                    </div>

                                </article>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section id="courses">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-[16px] font-semibold">Current Course Offerings</h3>
                            <a href="courses.php" class="text-[11px] font-semibold text-[#35536a] hover:underline">Browse Offerings</a>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <?php if (!$courses): ?>
                                <p class="col-span-full rounded-xl border border-dashed border-[#d9e1e6] bg-white/50 p-5 text-[10px] text-[#7d8891]">No current programme course offerings are available.</p>
                            <?php else: ?>
                            <?php foreach ($courses as $course): ?>
                                <article data-dashboard-searchable="course" class="overflow-hidden rounded-xl border border-[#d9e1e6] bg-white/75 panel-shadow transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                                    <div class="course-management relative h-28 bg-cover">
                                        <span class="absolute top-2 right-2 rounded bg-white/90 px-2 py-1 text-[7px] font-bold tracking-[.45px] text-[#334653] shadow-sm">Programme offering</span>
                                    </div>
                                    <div class="p-3">
                                        <h4 class="text-[14px] font-semibold"><?= studentEscape($course['courses_name']) ?></h4>
                                        <p class="mt-2 text-[10px] text-[#7d8790]"><?= studentEscape($course['academic_period_name'] ?: 'Academic period not recorded') ?></p>
                                        <p class="mt-2 text-[10px] text-[#66727b]">Credits: <?= studentEscape($course['credit']) ?></p>
                                    </div>
                                </article>

                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section class="flex flex-col gap-3 rounded-xl border border-[#d7dfe5] bg-white/55 p-4 panel-shadow sm:flex-row sm:items-center">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-[#fff2c9] text-[#b27a00]">
                            <img src="../icons/star-line.svg" class="size-5" alt="Support Icon" aria-hidden="true">
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-[12px] font-semibold">Need Academic Support?</h3>
                            <p class="mt-1 text-[10px] text-[#77838c]">Advisor appointments are unavailable because appointment records are not supported by the current database.</p>
                        </div>
                        <button class="advisor-book-button h-8 shrink-0 rounded-md border border-[#6f8fa7] bg-white/80 px-4 text-[8px] font-semibold text-[#244b66] transition" type="button" disabled>
                            <span>Booking unavailable</span>
                        </button>
                    </section>
                </div>

                <aside class="space-y-5">
                    <section id="announcements" class="overflow-hidden rounded-xl border border-[#d9e1e6] bg-white/65 panel-shadow">

                        <div class="relative h-36 overflow-hidden">
                            <img src="../icons/announcement.jpg" class="announcement-photo" alt="Campus news" aria-hidden="true">
                            <span class="announcement-label absolute top-3 left-3 rounded bg-[#16689d] px-2 py-1 text-[8px] font-bold tracking-[.5px] text-white">
                                CAMPUS NEWS
                            </span>
                        </div>

                        <div class="p-4">
                            <h3 class="text-[17px] font-semibold">Campus Updates</h3>

                            <div id="dashboardAnnouncementList">
                                <p class="mt-3 text-[10px] leading-[1.5] text-[#7b868f]">Student-targeted announcements cannot be confirmed from the current database schema.</p>
                            </div>
                            <a class="smooth-underline mt-5 block text-center text-[10px] font-semibold text-[#496071]" href="announcements.php">
                                <span class="smooth-underline-label">View All Announcements</span>
                            </a>

                        </div>
                    </section>

                    <section id="payments" class="overflow-hidden rounded-xl border border-[#d9e1e6] bg-white/65 panel-shadow">
                        <div class="relative h-28 overflow-hidden">
                            <img src="../icons/finance.jpg?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../icons/finance.jpg'), ENT_QUOTES, 'UTF-8') ?>" class="payment-illustration" alt="Finance Icon" aria-hidden="true">
                            <span class="absolute top-3 left-3 rounded bg-[#16689d] px-2 py-1 text-[8px] font-bold text-white">FINANCE</span>
                        </div>

                        <div class="p-4">
                            <p class="text-[10px] font-bold tracking-[.55px] text-[#af7a00]">STUDENT FINANCE</p>
                            <h3 class="mt-3 text-[16px] font-semibold">Tuition Balance</h3>
                            <p class="mt-4 text-[10px] leading-[1.5] text-[#68747d]">
                                <?= $dashboard['payment_record_count'] === 0
                                    ? 'No finance records are available.'
                                    : 'A tuition balance cannot be calculated from payment transactions alone.' ?>
                            </p>
                            <p class="mt-2 text-[9px] text-[#9099a1]">The current database does not record tuition charges and currency together.</p>
                            <a href="payments.php" class="pay-now-button mt-4 flex h-9 w-full items-center justify-center rounded-md text-[9px] font-semibold">
                                View Finance Records
                            </a>
                        </div>
                    </section>
                </aside>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap">
                <img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="Logo">
                Yorkshire Institute of Management
            </p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2">
                <a href="#portal-help" class="footer-modal-link hover:text-[#234b67]" data-modal="portal-help">Portal Help</a>
                <a href="#academic-regulations" class="footer-modal-link hover:text-[#234b67]" data-modal="academic-regulations">Academic Regulations</a>
                <a href="#privacy-policy" class="footer-modal-link hover:text-[#234b67]" data-modal="privacy-policy">Privacy Policy</a>
            </nav>
            <span>System Version: v1.0</span>

        </footer>
    </div>

    <div id="siteModal" class="site-modal hidden" role="presentation">
        <div class="site-modal-backdrop" data-modal-close></div>
        <section class="site-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="siteModalTitle" aria-describedby="siteModalContent">
            <button class="site-modal-close" type="button" aria-label="Close dialog" data-modal-close>&times;</button>
            <p class="site-modal-label">Yorkshire Student Portal</p>
            <h2 id="siteModalTitle"></h2>
            <div id="siteModalContent"></div>
        </section>
    </div>
</body>

</html>