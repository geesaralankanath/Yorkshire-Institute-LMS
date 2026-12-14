<?php
require_once __DIR__ . '/auth.php';
$student = studentRequireAuth();

$studentName = trim((string) $student['first_name'] . ' ' . (string) $student['last_name']);
$studentId = (string) $student['student_number'];
$programmeId = filter_var($student['programme_id'] ?? null, FILTER_VALIDATE_INT);
$courses = [];
$courseLoadError = false;

if ($programmeId !== false && $programmeId > 0) {
    try {
        $courseResult = Database::search(
            "SELECT co.course_offerings_id, co.start_date, co.end_date,
                    c.courses_id, c.courses_name, c.description, c.duration, c.credit,
                    d.department, ap.academic_period_name,
                    lecturer.first_name AS lecturer_first_name,
                    lecturer.last_name AS lecturer_last_name,
                    lecturer.email AS lecturer_email, lp.about AS lecturer_about,
                    des.designation,
                    handbook.id AS handbook_id, handbook.title AS handbook_title,
                    handbook.description AS handbook_description
             FROM student_profiles sp
             INNER JOIN programme_has_courses phc ON phc.programme_id = sp.programme_id
             INNER JOIN course_offerings co
                ON co.programme_has_courses_programme_id = phc.programme_id
                AND co.programme_has_courses_courses_id = phc.courses_id
             INNER JOIN courses c ON c.courses_id = phc.courses_id
             INNER JOIN status course_status
                ON course_status.id = c.status_id AND LOWER(course_status.status) = 'active'
             LEFT JOIN department d ON d.id = c.department_id
             LEFT JOIN academic_periods ap ON ap.id = co.academic_periods_id
             LEFT JOIN users lecturer ON lecturer.id = c.users_id
             LEFT JOIN lecturer_profiles lp ON lp.users_id = lecturer.id
             LEFT JOIN designation des ON des.id = lp.designation_id
             LEFT JOIN course_handbooks handbook ON handbook.courses_courses_id = c.courses_id
             WHERE sp.id = ? AND sp.programme_id = ?
                AND (co.end_date IS NULL OR co.end_date >= NOW())
             ORDER BY (co.start_date IS NOT NULL AND co.start_date > NOW()),
                co.start_date, c.courses_name, co.course_offerings_id, handbook.id",
            [(int) $student['student_profile_id'], $programmeId]
        );

        foreach ($courseResult->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $offeringId = (int) $row['course_offerings_id'];
            if (!isset($courses[$offeringId])) {
                $startTimestamp = !empty($row['start_date']) ? strtotime((string) $row['start_date']) : false;
                $lecturerName = trim((string) ($row['lecturer_first_name'] ?? '') . ' ' . (string) ($row['lecturer_last_name'] ?? ''));
                $courses[$offeringId] = [
                    'offering_id' => $offeringId,
                    'course_id' => (string) $row['courses_id'],
                    'title' => (string) $row['courses_name'],
                    'description' => trim((string) ($row['description'] ?? '')),
                    'category' => trim((string) ($row['department'] ?? '')) ?: 'Department not listed',
                    'credit' => (int) ($row['credit'] ?? 0),
                    'duration' => trim((string) ($row['duration'] ?? '')),
                    'period' => trim((string) ($row['academic_period_name'] ?? '')) ?: 'Academic period not listed',
                    'start_date' => $row['start_date'],
                    'end_date' => $row['end_date'],
                    'type' => $startTimestamp !== false && $startTimestamp > time() ? 'upcoming' : 'current',
                    'lecturer' => $lecturerName ?: 'Lecturer not assigned',
                    'lecturer_email' => trim((string) ($row['lecturer_email'] ?? '')),
                    'lecturer_about' => trim((string) ($row['lecturer_about'] ?? '')),
                    'designation' => trim((string) ($row['designation'] ?? '')),
                    'handbooks' => [],
                ];
            }

            if ($row['handbook_id'] !== null) {
                $handbookId = (int) $row['handbook_id'];
                $courses[$offeringId]['handbooks'][$handbookId] = [
                    'title' => (string) $row['handbook_title'],
                    'description' => trim((string) ($row['handbook_description'] ?? '')),
                ];
            }
        }
    } catch (Throwable $error) {
        error_log('Student course offerings lookup failed: ' . $error->getMessage());
        http_response_code(503);
        $courseLoadError = true;
    }
}

$courses = array_values(array_map(static function (array $course): array {
    $course['handbooks'] = array_values($course['handbooks']);
    return $course;
}, $courses));
$currentCourses = array_values(array_filter($courses, static function (array $course): bool {
    return $course['type'] === 'current';
}));
$upcomingCourses = array_values(array_filter($courses, static function (array $course): bool {
    return $course['type'] === 'upcoming';
}));
$initials = strtoupper(substr((string) ($student['first_name'] ?? ''), 0, 1) . substr((string) ($student['last_name'] ?? ''), 0, 1));

$formatCourseDate = static function ($value): string {
    if (!is_string($value) || $value === '') {
        return 'Not scheduled';
    }

    $timestamp = strtotime($value);
    return $timestamp === false ? 'Not scheduled' : date('M j, Y', $timestamp);
};

$selectedCourse = null;
if (isset($_GET['offering'])) {
    $requestedOfferingId = filter_var($_GET['offering'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($requestedOfferingId === false) {
        http_response_code(404);
    } else {
        foreach ($courses as $course) {
            if ($course['offering_id'] === $requestedOfferingId) {
                $selectedCourse = $course;
                break;
            }
        }

        if ($selectedCourse === null) {
            http_response_code(404);
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses | Yorkshire Student Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">

    <script src="dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="courses.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/courses.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="announcements.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/announcements.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>

</head>

<body class="dashboard-page min-h-screen min-w-80 font-sans text-[#20262c] antialiased<?= $selectedCourse !== null ? ' modal-open' : '' ?>">

    <?php
    $studentSidebarActive = 'courses';
    include __DIR__ . '/sidebar.php';
    ?>

    <div class="dashboard-shell min-h-screen md:pl-[218px]">

        <!--header-->
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/90 px-4 backdrop-blur-xl md:px-6">

            <button id="openSidebar" type="button" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] md:hidden" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>

            <h1 class="text-[14px] font-semibold text-[#273139]">My Courses</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">

                <label class="relative hidden lg:block">

                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-[#8b959d]" alt="Search Icon" aria-hidden="true">

                    <input id="headerCourseSearch" type="search" placeholder="Search courses..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">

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
                            <p class="px-3 py-4 text-[10px] text-[#7b8790]">Notification records and student read state are not available.</p>
                        </div>
                        <a href="#announcements" class="notification-panel-footer block border-t border-[#d9e1e6] px-3 py-2.5 text-center text-[9px] font-semibold text-[#35536a] transition hover:bg-[#f4f7f9]">
                            View all notifications
                        </a>
                    </div>
                </div>

                <div class="relative">
                    <button id="profileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="profileMenu">
                        <span class="grid size-8 place-items-center rounded-full bg-[#dfe8ee] text-[10px] font-bold text-[#23445c]"><?= studentEscape($initials) ?></span>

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

            <!--end header-->
        </header>

        <main class="dashboard-scrollbar px-4 py-5 sm:px-6 lg:px-7">
            <section class="grid gap-4 sm:grid-cols-3">
                <article class="flex min-h-24 items-center gap-4 rounded-xl bg-[#062d50] px-5 text-white shadow-[0_10px_28px_rgba(6,45,80,.16)]">
                    <span class="grid size-10 place-items-center rounded-lg bg-white/12">
                        <img src="../icons/book-outline.svg" class="size-5 brightness-0 invert" alt="" aria-hidden="true">
                    </span>
                    <div><small class="text-[10px] font-bold tracking-[.5px] text-white/60">AVAILABLE OFFERINGS</small>
                        <strong class="mt-0.5 block text-[25px] leading-none"><?= count($courses) ?></strong>
                    </div>
                </article>

                <article class="flex min-h-24 items-center gap-4 rounded-xl border border-[#d9e1e6] bg-white/60 px-5 panel-shadow">
                    <span class="grid size-10 place-items-center rounded-lg bg-[#edf2f4]">
                        <img src="../icons/check-correct.svg" class="size-5" alt="" aria-hidden="true"></span>
                    <div><small class="text-[10px] font-bold tracking-[.5px] text-[#84909a]">OFFERED NOW</small>
                        <strong class="mt-0.5 block text-[25px] leading-none"><?= count($currentCourses) ?></strong>
                    </div>
                </article>

                <article class="flex min-h-24 items-center gap-4 rounded-xl border border-[#d9e1e6] bg-white/60 px-5 panel-shadow">
                    <span class="grid size-10 place-items-center rounded-lg bg-[#fff4d2]">
                        <img src="../icons/schedule.svg" class="size-5" alt="" aria-hidden="true">
                    </span>
                    <div>
                        <small class="text-[10px] font-bold tracking-[.5px] text-[#84909a]">UPCOMING</small>
                        <strong class="mt-0.5 block text-[25px] leading-none"><?= count($upcomingCourses) ?></strong>
                    </div>
                </article>
            </section>

            <section class="mt-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="inline-flex w-fit rounded-lg bg-[#e9eef2]/80 p-1 text-[9px]" role="tablist" aria-label="Course filters">
                    <button class="course-tab rounded-md bg-white px-4 py-2 font-semibold text-[#1e425c] shadow-sm" type="button" data-course-tab="all" aria-selected="true">All Offerings</button>
                    <button class="course-tab rounded-md px-4 py-2 text-[#68747d]" type="button" data-course-tab="current" aria-selected="false">Offered Now</button>
                    <button class="course-tab rounded-md px-4 py-2 text-[#68747d]" type="button" data-course-tab="upcoming" aria-selected="false">Upcoming</button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <label class="relative min-w-0 flex-1 sm:w-64 sm:flex-none"><span class="sr-only">Search courses</span>
                        <img src="../icons/search-rounded.svg" class="absolute top-1/2 left-3 size-4 -translate-y-1/2" alt="">
                        <input id="courseSearch" type="search" placeholder="Search my courses..." class="h-9 w-full rounded-lg border border-[#d5dde3] bg-white/70 pr-3 pl-9 text-[10px] outline-none focus:border-[#7898ad] focus:ring-2 focus:ring-[#326f98]/10">
                    </label>

                    <div class="flex rounded-lg border border-[#d5dde3] bg-white/70 p-0.5">
                        <button id="gridViewButton" class="course-view-button grid size-8 place-items-center rounded-md" type="button" aria-label="Grid view" aria-pressed="true">
                            <img src="../icons/dashboard.svg" class="size-4" alt="">
                        </button>

                        <button id="listViewButton" class="course-view-button grid size-8 place-items-center rounded-md" type="button" aria-label="List view" aria-pressed="false">
                            <img src="../icons/list-outline.svg" class="size-4" alt="">
                        </button>

                    </div>
                </div>
            </section>

            <p class="mt-3 text-[10px] text-[#7b8790]">
                Programme: <?= studentEscape($student['programme'] ?? 'Not assigned') ?>
                <span aria-hidden="true">·</span>
                Intake: <?= studentEscape($student['intake'] ?? 'Not recorded') ?>
                <span class="ml-1">Offerings are matched by programme and availability dates; individual enrollment and intake-specific allocation are not stored.</span>
            </p>

            <?php if ($courseLoadError): ?>
                <p class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-5 text-[11px] text-amber-900" role="alert">
                    Course offerings could not be loaded right now. Please try again later.
                </p>
            <?php elseif ($programmeId === false || $programmeId < 1): ?>
                <p class="mt-5 rounded-xl border border-dashed border-[#cbd7df] bg-white/55 p-10 text-center text-[12px] text-[#6d7b85]">
                    No programme is linked to your student record, so course offerings cannot be listed.
                </p>
            <?php else: ?>
                <section id="courseGrid" class="mt-5 grid gap-5 sm:grid-cols-2 xl:grid-cols-3" aria-live="polite">
                    <?php foreach ($courses as $index => $course): ?>
                        <?php
                        $searchParts = [
                            $course['course_id'],
                            $course['title'],
                            $course['description'],
                            $course['category'],
                            $course['lecturer'],
                            $course['lecturer_email'],
                            $course['designation'],
                            $course['period'],
                            $course['duration'],
                            (string) $course['credit'],
                        ];
                        foreach ($course['handbooks'] as $handbook) {
                            $searchParts[] = $handbook['title'];
                        }
                        $searchData = strtolower(implode(' ', $searchParts));
                        ?>
                        <article class="course-card overflow-hidden rounded-xl border border-[#d7dfe5] bg-white/72 panel-shadow transition duration-200 hover:-translate-y-1 hover:shadow-lg"
                            data-course-type="<?= studentEscape($course['type']) ?>"
                            data-course-name="<?= studentEscape($searchData) ?>">
                            <div class="course-card-cover course-cover-<?= ['one', 'two', 'three', 'four', 'five', 'six'][$index % 6] ?> relative h-44 bg-cover">
                                <span class="absolute top-3 left-3 rounded bg-white/90 px-2 py-1 text-[8px] font-semibold text-[#4d5a63] shadow-sm">
                                    <?= $course['type'] === 'upcoming' ? 'Upcoming' : 'Available Now' ?>
                                </span>
                                <span class="absolute right-3 bottom-3 rounded bg-[#062d50]/90 px-2 py-1 text-[7px] font-bold tracking-[.45px] text-white">
                                    <?= studentEscape($course['category']) ?>
                                </span>
                            </div>

                            <div class="course-card-body">
                                <div class="p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-[8px] font-bold tracking-[.55px] text-[#45627a]"><?= studentEscape($course['course_id']) ?></p>
                                            <h2 class="mt-1 min-h-12 text-[17px] leading-[1.25] font-semibold tracking-[-.25px]"><?= studentEscape($course['title']) ?></h2>
                                        </div>
                                        <span class="mt-1 shrink-0 text-[10px] font-semibold text-[#45627a]"><?= (int) $course['credit'] ?> cr</span>
                                    </div>

                                    <div class="course-meta mt-3 text-[10px] text-[#77838c]">
                                        <span>
                                            <img src="../icons/book-outline.svg" class="size-3" alt="" aria-hidden="true">
                                            <span><?= studentEscape($course['period']) ?></span>
                                        </span>
                                        <span>
                                            <img src="../icons/time-line.svg" class="size-3" alt="" aria-hidden="true">
                                            <span><?= studentEscape($course['duration'] ?: 'Duration not listed') ?></span>
                                        </span>
                                    </div>

                                    <div class="mt-4 flex items-center justify-between text-[10px] text-[#7b8790]">
                                        <span>Starts <?= studentEscape($formatCourseDate($course['start_date'])) ?></span>
                                        <span>Ends <?= studentEscape($formatCourseDate($course['end_date'])) ?></span>
                                    </div>
                                </div>

                                <footer class="flex items-center border-t border-[#dce3e8] px-4 py-3">
                                    <span class="grid size-7 place-items-center rounded-full bg-[#e8eef2] text-[#234b64]">
                                        <img src="../icons/lecture.svg" class="size-3" alt="" aria-hidden="true">
                                    </span>
                                    <span class="ml-2 min-w-0 flex-1 truncate text-[10px] text-[#707c85]">
                                        <?= studentEscape(trim($course['designation'] . ' ' . $course['lecturer'])) ?>
                                    </span>
                                    <a href="courses.php?offering=<?= (int) $course['offering_id'] ?>" class="text-[10px] font-semibold text-[#244f6b] hover:underline">
                                        Course details <img src="../icons/arrow-right-2.svg" class="size-3.5 inline-block" alt="" aria-hidden="true">
                                    </a>
                                </footer>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>

                <p id="courseEmptyState" class="mt-8 rounded-xl border border-dashed border-[#cbd7df] bg-white/55 p-10 text-center text-[12px] text-[#6d7b85]<?= $courses ? ' hidden' : '' ?>" role="status">
                    <?= $courses ? '' : 'No current or upcoming course offerings are available for this programme.' ?>
                </p>
            <?php endif; ?>

            <section class="relative mt-8 overflow-hidden rounded-xl border border-[#d5e1e9] bg-[linear-gradient(120deg,#eaf5fb,#f6fbfd)] px-6 py-8 panel-shadow sm:px-8 sm:py-10">
                <div class="relative z-10 max-w-xl">
                    <h2 class="text-[20px] font-semibold text-[#214761]">Discover New Learning Paths</h2>
                    <p class="mt-2 text-[10px] leading-[1.55] text-[#617581]">Browse the Yorkshire Institute course catalog to find your next academic challenge. From executive management to specialized finance modules.</p>
                    
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="courses.php#courseGrid" class="course-action course-action-primary rounded-md px-4 py-2.5 text-[9px] font-semibold">
                            View Available Offerings
                        </a>
                        <button class="course-action course-action-secondary rounded-md px-4 py-2.5 text-[9px] font-semibold" type="button" disabled aria-describedby="courseRequestUnavailable">Course request unavailable</button>
                    </div>
                    <p id="courseRequestUnavailable" class="mt-2 text-[9px] text-[#617581]">Course request records are not supported by the current database.</p>

                </div>
                <div class="catalog-image mt-6 h-40 overflow-hidden rounded-xl border-4 border-white bg-cover bg-center shadow-xl sm:absolute sm:top-7 sm:right-8 sm:mt-0 sm:w-64"></div>
            </section>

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

    <div id="siteModal" class="site-modal<?= $selectedCourse !== null ? '' : ' hidden' ?>" role="presentation">
        <div class="site-modal-backdrop" data-modal-close></div>
        <section class="site-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="siteModalTitle" aria-describedby="siteModalContent">
            <button class="site-modal-close" type="button" aria-label="Close dialog" data-modal-close>&times;</button>
            <p class="site-modal-label">Yorkshire Student Portal</p>
            <h2 id="siteModalTitle"><?= $selectedCourse !== null ? studentEscape($selectedCourse['title']) : '' ?></h2>
            <div id="siteModalContent">
                <?php if ($selectedCourse !== null): ?>
                    <p class="mt-2 text-[10px] text-[#7b8790]">
                        <?= studentEscape($selectedCourse['course_id']) ?> · <?= studentEscape($selectedCourse['category']) ?>
                    </p>
                    <p class="mt-4 text-[12px] leading-relaxed text-[#52616b]">
                        <?= studentEscape($selectedCourse['description'] ?: 'No course description is available.') ?>
                    </p>
                    <div class="site-modal-contact mt-4">
                        <strong>Credits</strong><span><?= (int) $selectedCourse['credit'] ?></span>
                        <strong>Duration</strong><span><?= studentEscape($selectedCourse['duration'] ?: 'Not listed') ?></span>
                        <strong>Academic period</strong><span><?= studentEscape($selectedCourse['period']) ?></span>
                        <strong>Offering dates</strong>
                        <span><?= studentEscape($formatCourseDate($selectedCourse['start_date'])) ?> – <?= studentEscape($formatCourseDate($selectedCourse['end_date'])) ?></span>
                        <strong>Lecturer</strong>
                        <span><?= studentEscape(trim($selectedCourse['designation'] . ' ' . $selectedCourse['lecturer'])) ?></span>
                        <?php if (filter_var($selectedCourse['lecturer_email'], FILTER_VALIDATE_EMAIL)): ?>
                            <strong>Email</strong><a href="mailto:<?= studentEscape($selectedCourse['lecturer_email']) ?>"><?= studentEscape($selectedCourse['lecturer_email']) ?></a>
                        <?php endif; ?>
                    </div>
                    <?php if ($selectedCourse['lecturer_about'] !== ''): ?>
                        <p class="mt-4 text-[10px] leading-relaxed text-[#667681]"><?= studentEscape($selectedCourse['lecturer_about']) ?></p>
                    <?php endif; ?>
                    <section class="mt-5">
                        <h3 class="text-[12px] font-semibold text-[#23445c]">Handbooks</h3>
                        <?php if ($selectedCourse['handbooks']): ?>
                            <ul class="mt-2 space-y-3">
                                <?php foreach ($selectedCourse['handbooks'] as $handbook): ?>
                                    <li class="rounded-lg border border-[#d9e1e6] p-3">
                                        <strong class="block text-[10px]"><?= studentEscape($handbook['title']) ?></strong>
                                        <?php if ($handbook['description'] !== ''): ?>
                                            <p class="mt-1 text-[9px] leading-relaxed text-[#667681]"><?= studentEscape($handbook['description']) ?></p>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="mt-2 text-[9px] text-[#7b8790]">The database stores handbook details but has no file or download field.</p>
                        <?php else: ?>
                            <p class="mt-2 text-[10px] text-[#7b8790]">No handbook details are recorded for this course.</p>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
            </div>
        </section>
    </div>
    
</body>

</html>