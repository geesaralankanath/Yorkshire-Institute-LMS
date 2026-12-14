<?php
require_once __DIR__ . '/auth.php';
$student = studentRequireAuth();

$studentName = trim($student['first_name'] . ' ' . $student['last_name']);
$studentId = (string) $student['student_number'];
$studentInitials = strtoupper(substr((string) $student['first_name'], 0, 1) . substr((string) $student['last_name'], 0, 1));
$programmeId = filter_var($student['programme_id'] ?? null, FILTER_VALIDATE_INT);
$scheduleSessions = [];
$incompleteSessionIds = [];
$scheduleLoadError = false;
$programmeUnavailable = $programmeId === false || $programmeId < 1;

if (!$programmeUnavailable) {
    try {
        $scheduleResult = Database::search(
            "SELECT cs.id AS session_id, cs.session_title, cs.session_date,
                    cs.start_time, cs.end_time, cs.location, cs.session_status,
                    c.courses_id, c.courses_name, ap.academic_period_name,
                    lecturer.first_name AS lecturer_first_name,
                    lecturer.last_name AS lecturer_last_name,
                    lecturer.email AS lecturer_email, des.designation,
                    cc.category_name,
                    recording.id AS recording_id, recording.title AS recording_title,
                    recording.recording_url, recording.published_at
             FROM student_profiles sp
             INNER JOIN course_offerings co
                ON co.programme_has_courses_programme_id = sp.programme_id
             INNER JOIN programme_has_courses phc
                ON phc.programme_id = co.programme_has_courses_programme_id
                AND phc.courses_id = co.programme_has_courses_courses_id
             INNER JOIN class_session cs
                ON cs.course_offerings_course_offerings_id = co.course_offerings_id
             INNER JOIN courses c
                ON c.courses_id = phc.courses_id
             LEFT JOIN academic_periods ap ON ap.id = co.academic_periods_id
             LEFT JOIN users lecturer ON lecturer.id = c.users_id
             LEFT JOIN lecturer_profiles lp ON lp.users_id = lecturer.id
             LEFT JOIN designation des ON des.id = lp.designation_id
             LEFT JOIN class_category cc ON cc.class_session_id = cs.id
             LEFT JOIN recordings recording
                ON recording.class_session_id = cs.id
                AND recording.published_at IS NOT NULL
                AND recording.published_at <= CURRENT_TIMESTAMP
             WHERE sp.id = ? AND sp.programme_id = ?
             ORDER BY cs.session_date, cs.start_time, cs.id,
                cc.category_name, recording.published_at, recording.id",
            [(int) $student['student_profile_id'], $programmeId]
        );

        foreach ($scheduleResult->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $sessionId = (string) $row['session_id'];
            if (empty($row['session_date']) || empty($row['start_time']) || empty($row['end_time'])) {
                $incompleteSessionIds[$sessionId] = true;
                continue;
            }

            if (!isset($scheduleSessions[$sessionId])) {
                $lecturerName = trim((string) ($row['lecturer_first_name'] ?? '') . ' ' . (string) ($row['lecturer_last_name'] ?? ''));
                $lecturerEmail = filter_var((string) ($row['lecturer_email'] ?? ''), FILTER_VALIDATE_EMAIL);
                $scheduleSessions[$sessionId] = [
                    'id' => $sessionId,
                    'title' => trim((string) ($row['session_title'] ?? '')) ?: 'Class session',
                    'course' => (string) $row['courses_name'],
                    'courseCode' => (string) $row['courses_id'],
                    'period' => trim((string) ($row['academic_period_name'] ?? '')) ?: 'Academic period not listed',
                    'lecturer' => $lecturerName !== '' ? $lecturerName : 'Lecturer not listed',
                    'lecturerEmail' => $lecturerEmail !== false ? $lecturerEmail : '',
                    'designation' => trim((string) ($row['designation'] ?? '')),
                    'date' => (string) $row['session_date'],
                    'start' => (string) $row['start_time'],
                    'end' => (string) $row['end_time'],
                    'location' => trim((string) ($row['location'] ?? '')) ?: 'Location not listed',
                    'status' => trim((string) ($row['session_status'] ?? '')),
                    'categories' => [],
                    'recordings' => [],
                ];
            }

            $category = trim((string) ($row['category_name'] ?? ''));
            if ($category !== '') {
                $categoryKey = strtolower($category);
                $scheduleSessions[$sessionId]['categories'][$categoryKey] = $category;
            }

            if (!empty($row['recording_id'])) {
                $recordingUrl = trim((string) ($row['recording_url'] ?? ''));
                $recordingParts = $recordingUrl !== '' ? parse_url($recordingUrl) : false;
                $safeRecordingUrl = filter_var($recordingUrl, FILTER_VALIDATE_URL)
                    && is_array($recordingParts)
                    && strtolower((string) ($recordingParts['scheme'] ?? '')) === 'https'
                    && !empty($recordingParts['host'])
                    && !isset($recordingParts['user'])
                    && !isset($recordingParts['pass']);
                if ($safeRecordingUrl) {
                    $recordingId = (string) $row['recording_id'];
                    $scheduleSessions[$sessionId]['recordings'][$recordingId] = [
                        'title' => trim((string) ($row['recording_title'] ?? '')) ?: 'Class recording',
                        'url' => $recordingUrl,
                        'publishedAt' => (string) $row['published_at'],
                    ];
                }
            }
        }

        foreach ($scheduleSessions as &$session) {
            $session['categories'] = array_values($session['categories']);
            $session['recordings'] = array_values($session['recordings']);
        }
        unset($session);
    } catch (Throwable $exception) {
        error_log('Student schedule data lookup failed: ' . $exception->getMessage());
        $scheduleSessions = [];
        $incompleteSessionIds = [];
        $scheduleLoadError = true;
    }
}

$schedulePayload = [
    'sessions' => array_values($scheduleSessions),
    'incompleteCount' => count($incompleteSessionIds),
    'loadError' => $scheduleLoadError,
    'programmeUnavailable' => $programmeUnavailable,
];
$scheduleJson = json_encode(
    $schedulePayload,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE
);
if (!is_string($scheduleJson)) {
    error_log('Student schedule data could not be encoded as JSON.');
    $scheduleJson = '{"sessions":[],"incompleteCount":0,"loadError":true,"programmeUnavailable":false}';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Schedule | Yorkshire Student Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="schedule.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/schedule.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="schedule.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/schedule.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="announcements.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/announcements.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="dashboard-page student-schedule-page min-h-screen min-w-80 font-sans text-[#20262c] antialiased">
    <?php
    $studentSidebarActive = 'schedule';
    include __DIR__ . '/sidebar.php';
    ?>

    <div class="dashboard-shell min-h-screen md:pl-[218px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/90 px-4 backdrop-blur-xl md:px-6">
            <button id="openSidebar" type="button" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] md:hidden" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">My Schedule</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block">
                    <span class="sr-only">Search classes</span>
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 -translate-y-1/2 size-4" alt="" aria-hidden="true">
                    <input id="scheduleHeaderSearch" type="search" placeholder="Search classes..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10 xl:w-72">
                </label>

                <div class="relative">
                    <button id="notificationButton" class="relative grid size-9 place-items-center rounded-lg text-[#52606b] transition hover:bg-[#e7eef3]" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                    </button>
                    <div id="notificationPanel" class="notification-panel absolute top-full right-0 z-40 mt-2 hidden w-80 overflow-hidden rounded-lg border border-[#d9e1e6] bg-white text-[#334653] shadow-lg" role="region" aria-label="Notifications">
                        <div class="notification-panel-header flex items-center justify-between border-b border-[#d9e1e6] px-3 py-2.5">
                            <h2 class="text-[11px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#eaf2f8] px-2 py-0.5 text-[8px] font-semibold text-[#35617e]">Schedule</span>
                        </div>
                        <a href="#upcomingClasses" class="notification-item flex gap-2.5 px-3 py-3">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-[#eaf2f8]"><img src="../icons/schedule.svg" class="size-3.5" alt="" aria-hidden="true"></span>
                            <span><strong class="block text-[10px] font-semibold">Your upcoming classes</strong><span class="mt-0.5 block text-[9px] text-[#7b8790]">See the next sessions on your timetable.</span></span>
                        </a>
                    </div>
                </div>

                <div class="relative">
                    <button id="profileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="profileMenu">
                        <span class="grid size-8 place-items-center rounded-full bg-[#dfe8ee] text-[10px] font-bold text-[#23445c]"><?= htmlspecialchars($studentInitials, ENT_QUOTES, 'UTF-8') ?></span>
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
            <span id="studentSchedulePrintName" class="hidden"><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?></span>
            <section class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">ACADEMIC CALENDAR</p>
                    <h2 class="mt-1 text-[25px] leading-tight font-semibold tracking-[-.7px] text-[#25313a]">My Schedule</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">View your classes, upcoming sessions, and timetable.</p>
                </div>
                <button id="printScheduleButton" class="student-schedule-print" type="button">
                    Print Timetable
                </button>
            </section>

            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Schedule summary">
                <article class="student-schedule-stat student-schedule-stat-primary">
                    <span><img src="../icons/schedule.svg" alt="" aria-hidden="true"></span>
                    <div><small>Classes Today</small><strong id="classesTodayStat">0</strong><p>Based on session dates</p></div>
                </article>
                <article class="student-schedule-stat">
                    <span class="stat-week"><img src="../icons/schedule.svg" alt="" aria-hidden="true"></span>
                    <div><small>Classes This Week</small><strong id="classesWeekStat">0</strong><p>Sunday through Saturday</p></div>
                </article>
                <article class="student-schedule-stat">
                    <span class="stat-online"><img src="../icons/lecture.svg" alt="" aria-hidden="true"></span>
                    <div><small>Session Categories</small><strong id="sessionCategoriesStat">0</strong><p>Categories in your timetable</p></div>
                </article>
                <article class="student-schedule-stat">
                    <span class="stat-upcoming"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span>
                    <div><small>Upcoming Sessions</small><strong id="upcomingSessionsStat">0</strong><p>Not yet started</p></div>
                </article>
            </section>

            <div class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_300px]">
                <section class="admin-panel student-schedule-panel min-w-0 overflow-hidden">
                    <div class="schedule-toolbar student-schedule-toolbar">
                        <div class="schedule-nav">
                            <button id="schedulePrev" type="button" aria-label="Previous period">&larr;</button>
                            <button id="scheduleToday" type="button">Today</button>
                            <button id="scheduleNext" type="button" aria-label="Next period">&rarr;</button>
                            <strong id="scheduleTitle" aria-live="polite"></strong>
                        </div>
                        <div class="schedule-view-tabs" role="tablist" aria-label="Schedule view">
                            <button type="button" data-schedule-view="month" role="tab" aria-selected="false">Month</button>
                            <button type="button" data-schedule-view="week" class="is-active" role="tab" aria-selected="true">Week</button>
                            <button type="button" data-schedule-view="day" role="tab" aria-selected="false">Day</button>
                            <button type="button" data-schedule-view="list" role="tab" aria-selected="false">Timetable</button>
                        </div>
                    </div>

                    <div class="schedule-filter-row student-schedule-filter-row">
                        <label class="admin-table-search student-schedule-search">
                            <span class="sr-only">Search course, class title, or lecturer</span>
                            <img src="../icons/search-rounded.svg" alt="" aria-hidden="true">
                            <input id="scheduleSearch" type="search" placeholder="Search course, class, or lecturer">
                        </label>
                        <div class="schedule-filters student-schedule-filters">
                            <select id="scheduleCourseFilter" aria-label="Filter by course"><option value="">All courses</option></select>
                            <select id="scheduleLecturerFilter" aria-label="Filter by lecturer"><option value="">All lecturers</option></select>
                            <select id="scheduleCategoryFilter" aria-label="Filter by category"><option value="">All categories</option></select>
                            <select id="scheduleStatusFilter" aria-label="Filter by status"><option value="">All statuses</option></select>
                            <button id="clearScheduleFilters" type="button">Clear filters</button>
                        </div>
                    </div>

                    <div id="studentScheduleCalendar" class="schedule-calendar" aria-live="polite" aria-label="Class schedule calendar"></div>
                </section>

                <aside id="upcomingClasses" class="admin-panel student-upcoming-panel overflow-hidden">
                    <header class="student-upcoming-header">
                        <span class="student-upcoming-icon"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span>
                        <div><p>COMING UP</p><h3>Upcoming Classes</h3><small id="upcomingRangeText">Your nearest scheduled sessions</small></div>
                    </header>
                    <div id="upcomingClassList" class="student-upcoming-list"></div>
                    <p class="student-upcoming-footnote">Times are shown as stored; the database does not record a time zone.</p>
                </aside>
            </div>

            <p class="student-schedule-note mt-4"><strong>Schedule details:</strong> sessions are matched to programme course offerings; individual enrollment and intake mapping are not stored. Categories and published recordings are shown where available. The database does not store class format, online meeting links, or time zones.</p>
            <p id="scheduleDataNotice" class="student-schedule-note mt-2" role="status" hidden></p>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="dashboard.php" class="hover:text-[#234b67]">Student Dashboard</a><a href="courses.php" class="hover:text-[#234b67]">My Courses</a></nav>
            <span>System Version: v1.0</span>
        </footer>
    </div>

    <div id="schedulePrintArea" class="student-schedule-print-area" aria-hidden="true"></div>

    <dialog class="schedule-modal student-class-details-modal" id="classDetailsModal" aria-labelledby="classDetailsTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" id="classDetailsClose" type="button" aria-label="Close class details">&times;</button>
            <header>
                <span class="schedule-modal-icon"><img src="../icons/schedule.svg" alt="" width="22" height="22"></span>
                <div><h2 id="classDetailsTitle">Class Details</h2><p id="classDetailsSubtitle">Read-only class information.</p></div>
            </header>
            <div id="classDetails" class="schedule-details-grid student-class-details"></div>
            <div id="classJoinAction" class="student-class-join"></div>
            <div class="schedule-actions"><button id="closeClassDetails" class="schedule-cancel" type="button">Close</button></div>
        </div>
    </dialog>
    <script type="application/json" id="studentScheduleData"><?= $scheduleJson ?></script>
</body>
</html>
