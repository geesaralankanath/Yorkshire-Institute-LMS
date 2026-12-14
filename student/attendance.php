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
    <title>Attendance | Yorkshire Student Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="attendance.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/attendance.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="attendance.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/attendance.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="announcements.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/announcements.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="dashboard-page student-attendance-page min-h-screen min-w-80 font-sans text-[#20262c] antialiased">
    <?php
    $studentSidebarActive = 'attendance';
    include __DIR__ . '/sidebar.php';
    ?>

    <div class="dashboard-shell min-h-screen md:pl-[218px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/90 px-4 backdrop-blur-xl md:px-6">
            <button id="openSidebar" type="button" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] md:hidden" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">Attendance</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <div class="relative">
                    <button id="notificationButton" class="relative grid size-9 place-items-center rounded-lg text-[#52606b] transition hover:bg-[#e7eef3]" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                    </button>
                    <div id="notificationPanel" class="notification-panel absolute top-full right-0 z-40 mt-2 hidden w-80 overflow-hidden rounded-lg border border-[#d9e1e6] bg-white text-[#334653] shadow-lg" role="region" aria-label="Notifications">
                        <div class="notification-panel-header flex items-center justify-between border-b border-[#d9e1e6] px-3 py-2.5">
                            <h2 class="text-[11px] font-semibold">Attendance updates</h2>
                            <span class="rounded-full bg-[#eaf2f8] px-2 py-0.5 text-[8px] font-semibold text-[#35617e]">Student</span>
                        </div>
                        <a href="#history" class="notification-item flex gap-2.5 px-3 py-3">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-[#fff4d8]"><img src="../icons/time-line.svg" class="size-3.5" alt="" aria-hidden="true"></span>
                            <span><strong class="block text-[10px] font-semibold">Review your attendance standing</strong><span class="mt-0.5 block text-[9px] text-[#7b8790]">Review your recorded marks below.</span></span>
                        </a>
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
            <h2 class="text-2xl font-semibold">My attendance</h2>
            <section class="admin-panel mt-5 p-5 text-sm">
                <h3 class="mb-3 font-semibold">Student check-in</h3>
                <?php if (!$active): ?>
                    <p><?= $id ? 'This class is closed or unavailable for your programme.' : 'No check-ins are open.' ?></p>
                <?php endif; ?>
                <?php foreach ($active as $row): ?>
                    <form class="border-t py-4 space-y-3" method="post" data-checkin>
                        <strong><?= classLabel($row) ?></strong>
                        <p>Closes <?= htmlspecialchars($row['expires_at']) ?></p>
                        <?php if (in_array($row['id'], array_column($history, 'id'))): ?>
                            <p>Attendance already recorded.</p>
                        <?php else: ?>
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['attendance_csrf'] ?>">
                            <input type="hidden" name="register" value="<?= (int) $row['id'] ?>">
                            <?php if ($row['checkin_method'] !== 'self'): ?>
                                <label class="block">Joining code <?= $row['checkin_method'] === 'both' ? '(optional)' : '' ?>
                                    <input name="code" maxlength="8" pattern="[A-Fa-f0-9]{8}" class="rounded border p-2" <?= $row['checkin_method'] === 'code' ? 'required' : '' ?>>
                                </label>
                            <?php endif; ?>
                            <button class="quick-action-button" type="submit">Check in</button>
                            <p role="status"></p>
                        <?php endif; ?>
                    </form>
                <?php endforeach; ?>
                <a class="underline" href="attendance.php">Refresh all classes</a>
            </section>

            <section id="attendanceAvailableNow" class="admin-panel student-attendance-availability" aria-labelledby="attendanceAvailableHeading">
                <header class="student-attendance-panel-heading">
                    <div><h3 id="attendanceAvailableHeading">Attendance Available Now</h3><p>Only sessions opened by your lecturer can be marked.</p></div>
                    <span class="attendance-demo-badge">Frontend simulation</span>
                </header>
                <div id="attendanceAvailabilityList" class="student-attendance-availability-list" aria-live="polite"></div>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Attendance summary">
                <article class="admin-summary-card student-attendance-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">OVERALL ATTENDANCE</p><strong id="overallAttendanceStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0%</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Present and late included</div>
                </article>
                <article class="admin-summary-card student-attendance-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">PRESENT</p><strong id="presentAttendanceStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/check-correct.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Classes attended on time</div>
                </article>
                <article class="admin-summary-card student-attendance-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ABSENT</p><strong id="absentAttendanceStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Classes not attended</div>
                </article>
                <article class="admin-summary-card student-attendance-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">LATE</p><strong id="lateAttendanceStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Arrived after class began</div>
                </article>
            </section>

            <div class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_320px]">
                <div class="min-w-0 space-y-5">
                    <section class="admin-panel student-attendance-target-panel">
                        <header class="student-attendance-section-header">
                            <div><h3>Attendance Target</h3><p>Your progress toward the required class attendance.</p></div>
                            <span class="attendance-target-label">Required target <strong>80%</strong></span>
                        </header>
                        <div class="student-attendance-target-content">
                            <div class="student-attendance-target-summary">
                                <span><strong id="attendanceTargetPercent">0%</strong><small>Current attendance</small></span>
                                <span id="attendanceStanding" class="attendance-standing">Calculating</span>
                            </div>
                            <div class="student-attendance-progress" role="progressbar" aria-label="Overall attendance target progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                                <span id="attendanceProgressFill"></span><i aria-hidden="true"></i>
                            </div>
                            <p id="attendanceTargetMessage" class="student-attendance-target-message"></p>
                        </div>
                    </section>

                    <section id="attendanceWarnings" class="student-attendance-warnings" aria-live="polite"></section>
                </div>

                <aside class="space-y-5">
                    <section class="admin-panel student-attendance-chart-panel overflow-hidden">
                        <header class="student-attendance-panel-heading"><div><h3>Attendance by Status</h3><p>Distribution across your recorded sessions.</p></div></header>
                        <div class="student-attendance-chart-content">
                            <div class="admin-donut student-attendance-donut" id="attendanceDonut" role="img" aria-label="Attendance status distribution">
                                <div><strong id="attendanceDonutPercent">0%</strong><small>Attendance</small></div>
                            </div>
                            <div class="student-attendance-chart-legend">
                                <div><span><i class="legend-present"></i>Present</span><strong id="attendancePresentLegend">0</strong></div>
                                <div><span><i class="legend-absent"></i>Absent</span><strong id="attendanceAbsentLegend">0</strong></div>
                                <div><span><i class="legend-late"></i>Late</span><strong id="attendanceLateLegend">0</strong></div>
                            </div>
                            <p class="student-attendance-chart-note">Excused sessions are excluded from the percentage.</p>
                        </div>
                    </section>

                    <section class="admin-panel student-attendance-month-panel overflow-hidden">
                        <header class="student-attendance-panel-heading student-attendance-month-heading">
                            <div><h3>Monthly Attendance</h3><p id="attendanceMonthCaption">Your session summary for the selected month.</p></div>
                            <label class="student-attendance-month-select"><span class="sr-only">Select month</span><select id="monthlyAttendanceMonth" aria-label="Select attendance month"></select></label>
                        </header>
                        <div class="student-attendance-month-body">
                            <div class="student-attendance-month-percent"><strong id="monthlyAttendancePercent">0%</strong><span>Attendance</span></div>
                            <div class="student-attendance-month-stats">
                                <div><span>Classes held</span><strong id="monthlyClassesHeld">0</strong></div>
                                <div><span>Present</span><strong id="monthlyPresent">0</strong></div>
                                <div><span>Absent</span><strong id="monthlyAbsent">0</strong></div>
                                <div><span>Late</span><strong id="monthlyLate">0</strong></div>
                            </div>
                            <div class="student-attendance-month-progress" role="progressbar" aria-label="Monthly attendance percentage" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span id="monthlyAttendanceFill"></span></div>
                        </div>
                    </section>

                    <section class="admin-attention-panel student-attendance-next-class">
                        <span class="admin-attention-icon"><img src="../icons/schedule.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Next Class</strong><p id="nextClassCourse">Loading your next class...</p><small id="nextClassDetails"></small><a href="schedule.php" class="student-attendance-schedule-link">View Schedule</a></div>
                    </section>
                </aside>
            </div>

            <section class="admin-panel student-attendance-course-panel mt-5 overflow-hidden">
                <header class="student-attendance-panel-heading">
                    <div><h3>Attendance by Course</h3><p>Review your attendance totals and course history.</p></div>
                    <span id="attendanceCourseCount" class="attendance-demo-badge" aria-live="polite"></span>
                </header>
                <div class="student-attendance-filters" aria-label="Attendance course filters">
                    <label class="student-attendance-search">
                        <img src="../icons/search-rounded.svg" alt="" aria-hidden="true">
                        <input id="attendanceCourseSearch" type="search" placeholder="Search course or lecturer" aria-label="Search by course or lecturer">
                    </label>
                    <select id="attendanceCourseFilter" aria-label="Filter by course"><option value="">All courses</option></select>
                    <select id="attendanceLecturerFilter" aria-label="Filter by lecturer"><option value="">All lecturers</option></select>
                    <select id="attendanceStatusFilter" aria-label="Filter by attendance status">
                        <option value="">All statuses</option>
                        <option>Present</option>
                        <option>Absent</option>
                        <option>Late</option>
                        <option>Excused</option>
                    </select>
                    <select id="courseMonthFilter" aria-label="Filter by month"><option value="">All months</option></select>
                    <button class="admin-filter-button" type="button" id="clearAttendanceFilters">Clear Filters</button>
                </div>
                <div id="attendanceCourseCards" class="student-attendance-course-grid" aria-live="polite"></div>
                <div id="attendanceCourseEmpty" class="student-attendance-empty hidden">
                    <strong>No course attendance found</strong>
                    <p>Try changing your search or filters.</p>
                </div>
            </section>

            <p class="student-attendance-prototype-note mt-4"><strong>Prototype notice:</strong> attendance entries and attendance marking are frontend simulations for this student profile only; nothing is stored on a server.</p>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="dashboard.php" class="hover:text-[#234b67]">Student Dashboard</a><a href="schedule.php" class="hover:text-[#234b67]">My Schedule</a></nav>
            <span>System Version: v1.0</span>
        </footer>
    </div>

    <div id="attendancePrintArea" class="student-attendance-print-area" aria-hidden="true"></div>

    <dialog class="add-student-modal student-attendance-modal" id="viewAttendanceModal" aria-labelledby="viewAttendanceModalTitle">
        <div class="add-student-modal-content">
            <button class="add-student-modal-close" id="viewAttendanceModalClose" type="button" aria-label="Close attendance details">&times;</button>
            <header class="add-student-modal-header">
                <span class="add-student-modal-icon" aria-hidden="true"><img src="../icons/check-correct.svg" alt="" width="22" height="22"></span>
                <div><h2 id="viewAttendanceModalTitle">Course Attendance History</h2><p>Read-only sample records for this course.</p></div>
            </header>
            <div id="attendanceDetails" class="student-details-grid"></div>
            <div id="attendanceHistory" class="student-attendance-history"></div>
            <div class="add-student-actions"><button id="closeViewAttendance" class="add-student-cancel" type="button">Close</button></div>
        </div>
    </dialog>

    <dialog class="add-student-modal student-attendance-modal" id="markAttendanceModal" aria-labelledby="markAttendanceModalTitle">
        <div class="add-student-modal-content">
            <button class="add-student-modal-close" id="markAttendanceModalClose" type="button" aria-label="Close mark attendance confirmation">&times;</button>
            <header class="add-student-modal-header">
                <span class="add-student-modal-icon" aria-hidden="true"><img src="../icons/check-correct.svg" alt="" width="22" height="22"></span>
                <div><h2 id="markAttendanceModalTitle">Confirm Attendance</h2><p>Confirm your presence for this open class session.</p></div>
            </header>
            <div id="markAttendanceDetails" class="student-details-grid"></div>
            <p class="student-attendance-simulation-note">This is a frontend-only simulation. Your selection is not sent to the lecturer or stored permanently.</p>
            <div class="add-student-actions">
                <button id="cancelMarkAttendance" class="add-student-cancel" type="button">Cancel</button>
                <button id="confirmAttendanceButton" class="add-student-save" type="button">Confirm Attendance</button>
            </div>
        </div>
    </dialog>
</body>
</html>
