<?php
require_once __DIR__ . '/auth.php';
require_lecturer_auth();

date_default_timezone_set('Asia/Colombo');

$lecturerName = (string) $_SESSION['lecturer_name'];
$firstName = strtok($lecturerName, ' ') ?: $lecturerName;

$nameParts = preg_split('/\s+/', trim($lecturerName), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$lecturerInitials = '';
foreach (array_slice($nameParts, 0, 2) as $namePart) {
    $lecturerInitials .= strtoupper(substr($namePart, 0, 1));
}

$lecturerInitials = $lecturerInitials ?: 'L';

$summaryCards = [
    ['key' => 'myCourses', 'label' => 'MY COURSES', 'value' => '—', 'detail' => 'Loading lecturer data…', 'tone' => 'navy', 'icon' => '../icons/book-outline.svg'],
    ['key' => 'todayClasses', 'label' => "TODAY'S CLASSES", 'value' => '—', 'detail' => 'Loading lecturer data…', 'tone' => 'blue', 'icon' => '../icons/schedule.svg'],
    ['key' => 'toGrade', 'label' => 'TO GRADE', 'value' => '—', 'detail' => 'Loading lecturer data…', 'tone' => 'gold', 'icon' => '../icons/assignment-outline.svg'],
    ['key' => 'attendanceRate', 'label' => 'ATTENDANCE RATE', 'value' => '—', 'detail' => 'Loading lecturer data…', 'tone' => 'green', 'icon' => '../icons/check-correct.svg'],
];

?>

<!DOCTYPE html>
<html lang="en" class="lecturer-portal-html">   

<head>
    <meta charset="UTF-8">
    <script src="theme.js?v=<?= filemtime(__DIR__ . '/theme.js') ?>"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lecturer Dashboard | Yorkshire Institute</title>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">Lecturer Dashboard</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block">
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                    <input id="courseSearch" type="search" placeholder="Search your courses..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10 xl:w-72">
                </label>

                <div class="relative">
                    <button id="lecturerNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="lecturerNotificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                        <span class="absolute right-1.5 top-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span>
                    </button>
                    <div id="lecturerNotificationPanel" class="admin-popover absolute right-0 top-full mt-2 hidden w-80" role="region" aria-label="Notifications">
                        <div class="flex items-center justify-between border-b border-[#dde5e9] px-4 py-3">
                            <h2 class="text-[12px] font-semibold">Notifications</h2>
                            <span id="lecturerNotificationCount" class="rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]">—</span>
                        </div>
                        <p id="lecturerNotificationsState" class="px-4 py-5 text-[10px] text-[#89949b]">Loading notifications…</p>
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
                            <p id="lecturerProfileName" class="text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></p>
                            <p id="lecturerProfileEmail" class="mt-0.5 truncate text-[9px] text-[#89939b]"><?= htmlspecialchars((string) $_SESSION['lecturer_email'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p id="lecturerProfileDesignation" class="mt-1 text-[9px] text-[#64727a]">Loading profile…</p>
                            <p id="lecturerProfileDepartment" class="text-[9px] text-[#89939b]"></p>
                            <p id="lecturerProfileNumber" class="text-[8px] text-[#89939b]"></p>
                            <p id="lecturerProfilePhone" class="text-[8px] text-[#89939b]"></p>
                            <p id="lecturerProfileAppointed" class="text-[8px] text-[#89939b]"></p>
                            <p id="lecturerProfileAbout" class="mt-1 line-clamp-2 text-[8px] text-[#89939b]"></p>
                        </div>
                        <a href="settings.php" class="admin-menu-item" role="menuitem">Settings</a>
                        <?php lecturer_logout_form('admin-menu-item admin-menu-signout', true); ?>
                    </div>
                </div>
            </div>
        </header>

        <main id="dashboard" class="admin-dashboard-content px-4 py-5 sm:px-6 lg:px-7" data-dashboard-endpoint="api/dashboard-data.php">
            <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]"><?= htmlspecialchars(strtoupper(date('l, F j, Y')), ENT_QUOTES, 'UTF-8') ?></p>
                    <h2 id="lecturerDashboardGreeting" class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Good morning, <?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Here is your teaching overview for today.</p>
                </div>
                <a href="schedule.php" class="quick-action-button"><span class="text-[15px] leading-none" aria-hidden="true">+</span>View today&rsquo;s schedule</a>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Teaching summary">
                <?php foreach ($summaryCards as $card): ?>
                    <article class="admin-summary-card">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]"><?= htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8') ?></p>
                                <strong id="lecturerStat-<?= htmlspecialchars($card['key'], ENT_QUOTES, 'UTF-8') ?>" class="mt-2 block text-[24px] leading-none tracking-[-.7px] text-[#263842]"><?= htmlspecialchars($card['value'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <span class="admin-summary-icon tone-<?= htmlspecialchars($card['tone'], ENT_QUOTES, 'UTF-8') ?>">
                                <img src="<?= htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true">
                            </span>
                        </div>
                        <div id="lecturerStatDetail-<?= htmlspecialchars($card['key'], ENT_QUOTES, 'UTF-8') ?>" class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]"><?= htmlspecialchars($card['detail'], ENT_QUOTES, 'UTF-8') ?></div>
                    </article>
                <?php endforeach; ?>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_330px]">
                <div class="min-w-0 space-y-5">
                    <section id="schedule" class="admin-panel overflow-hidden">
                        <header class="flex items-center justify-between px-4 py-3.5">
                            <div>
                                <h3 class="text-[15px] font-semibold">Today&rsquo;s Class Schedule</h3>
                                <p class="mt-0.5 text-[10px] text-[#89949b]">Your classes and teaching sessions</p>
                            </div>
                            <span id="lecturerTodayClassCount" class="rounded-full bg-[#edf3f7] px-2.5 py-1 text-[8px] font-bold text-[#456778]">— CLASSES</span>
                        </header>
                        <div id="lecturerScheduleList" class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]">
                            <p id="lecturerScheduleState" class="px-4 py-5 text-[10px] text-[#89949b]">Loading schedule…</p>
                        </div>
                    </section>

                    <section id="courses">
                        <div class="mb-3 flex items-end justify-between gap-3">
                            <div>
                                <h3 class="text-[15px] font-semibold text-[#2c3941]">My Courses</h3>
                                <p class="mt-0.5 text-[10px] text-[#89949b]">An overview of your active teaching</p>
                            </div>
                            <span id="courseResultCount" class="text-[9px] text-[#89949b]">— courses</span>
                        </div>
                        <div id="courseList" class="grid gap-3 md:grid-cols-2">
                            <p id="lecturerCoursesState" class="admin-panel p-5 text-[10px] text-[#89949b]">Loading courses…</p>
                        </div>
                        <p id="courseEmptyState" class="admin-panel hidden p-5 text-center text-[10px] text-[#7b8790]">No courses match your search.</p>
                        <p id="courseAssignmentNotice" class="mt-2 text-[9px] text-[#89949b]"></p>
                        <p id="lecturerCourseModuleNotice" class="mt-1 text-[9px] text-[#89949b]"></p>
                    </section>

                    <section id="assignments" class="admin-panel overflow-hidden">
                        <header class="flex items-center justify-between px-4 py-3.5">
                            <div>
                                <h3 class="text-[15px] font-semibold">Assignments to Review</h3>
                                <p class="mt-0.5 text-[10px] text-[#89949b]">Submitted work waiting for your feedback</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <a href="assignments.php" class="text-[9px] font-semibold text-[#35536a] hover:underline">View all</a>
                                <span id="lecturerToGradeBadge" class="rounded-full bg-[#fff4d8] px-2.5 py-1 text-[8px] font-bold text-[#9a710b]">— TO GRADE</span>
                            </div>
                        </header>
                        <div class="overflow-x-auto border-t border-[#e2e8ec]">
                            <table class="admin-student-table min-w-[560px]">
                                <thead>
                                    <tr>
                                        <th>Assignment</th>
                                        <th>Course</th>
                                        <th>Submissions</th>
                                        <th>Due</th>
                                    </tr>
                                </thead>
                                <tbody id="lecturerAssignmentsBody">
                                    <tr>
                                        <td id="lecturerAssignmentsState" colspan="4" class="px-4 py-5 text-center text-[10px] text-[#89949b]">Loading assignments…</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <aside class="space-y-5">
                    <section id="students" class="admin-panel overflow-hidden">
                        <header class="flex items-center justify-between gap-3 px-4 py-3.5">
                            <div>
                                <h3 class="text-[15px] font-semibold">Student Engagement</h3>
                                <p class="mt-0.5 text-[10px] text-[#89949b]">Attendance across your courses</p>
                            </div>
                            <span id="lecturerEngagementCourseCount" class="shrink-0 rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]">— COURSES</span>
                        </header>
                        <div class="border-t border-[#e2e8ec] p-4">
                            <div class="flex items-end justify-between">
                                <div><small class="block text-[8px] font-bold tracking-[.45px] text-[#89949b]">AVERAGE ATTENDANCE</small><strong id="lecturerAttendanceRate" class="mt-1 block text-[24px]">—</strong></div>
                                <span class="text-right text-[8px] text-[#89949b]">Recorded sessions<br><strong id="lecturerAttendanceSummary" class="text-[#65737d]">Not available</strong></span>
                            </div>
                            <p id="lecturerAttendanceState" class="mt-4 text-[9px] leading-[1.5] text-[#89949b]">Loading attendance data…</p>
                            <div class="mt-5 border-t border-[#e7ecef] pt-4">
                                <h4 class="mb-3 text-[8px] font-bold tracking-[.45px] text-[#89949b]">ATTENDANCE BY COURSE</h4>
                                <p id="lecturerCourseAttendanceState" class="text-[9px] leading-[1.5] text-[#89949b]">Loading course attendance…</p>
                            </div>
                            <a href="attendance.php" class="admin-outline-button mt-4 flex w-full items-center justify-center">Start or review attendance</a>
                        </div>
                    </section>

                    <div class="admin-attention-panel">
                        <span class="admin-attention-icon"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Dashboard Status: Live</strong>
                            <p>Dashboard metrics use the relationships available in the current database.</p>
                        </div>
                    </div>
                </aside>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <span>Lecturer Workspace &middot; 2026</span>
            <?php lecturer_logout_form('hover:text-[#234b67]', false, 'Sign out'); ?>
        </footer>
    </div>
</body>

</html>