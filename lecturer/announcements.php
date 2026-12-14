<?php
require_once __DIR__ . '/auth.php';
require_lecturer_auth();

date_default_timezone_set('Asia/Colombo');

$lecturerName = (string) $_SESSION['lecturer_name'];
$lecturerNameParts = preg_split('/\s+/', trim($lecturerName), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$lecturerInitials = strtoupper(substr($lecturerNameParts[0] ?? '', 0, 1) . substr($lecturerNameParts[1] ?? '', 0, 1));
$lecturerId = (int) $_SESSION['lecturer_id'];
$today = date('Y-m-d');
$announcements = [];
$statusCounts = ['Published' => 0, 'Expired' => 0];
$announcementCategories = ['Course update', 'Academic', 'Faculty', 'Attendance', 'Other'];
$audienceGroups = [];
$pendingReviews = 0;
$dataLoadError = false;

try {
    $announcementResult = Database::search(
        'SELECT id, title, description, announcement_type, created_at, expiry
         FROM announcements
         WHERE users_id = ?
         ORDER BY created_at DESC, id DESC',
        'i',
        [$lecturerId]
    );

    while ($record = $announcementResult->fetch_assoc()) {
        $createdAt = trim((string) ($record['created_at'] ?? ''));
        $createdTimestamp = $createdAt !== '' ? strtotime($createdAt) : false;
        $expiry = trim((string) ($record['expiry'] ?? ''));
        $expiryTimestamp = $expiry !== '' ? strtotime($expiry) : false;
        $expiryLabel = $expiry === ''
            ? 'No expiry'
            : ($expiryTimestamp !== false ? 'Expires ' . date('M j, Y', $expiryTimestamp) : 'Expiry date unavailable');
        $status = $expiryTimestamp !== false && date('Y-m-d', $expiryTimestamp) < $today
            ? 'Expired'
            : 'Published';
        $category = trim((string) ($record['announcement_type'] ?? ''));
        if ($category !== '' && !in_array($category, $announcementCategories, true)) {
            $announcementCategories[] = $category;
        }

        $announcements[] = [
            'id' => (int) $record['id'],
            'title' => (string) ($record['title'] ?? ''),
            'body' => (string) ($record['description'] ?? ''),
            'category' => $category !== '' ? $category : 'Other',
            'date' => $createdTimestamp !== false ? date('M j, Y', $createdTimestamp) : 'Date unavailable',
            'expiry' => $expiry,
            'expiryLabel' => $expiryLabel,
            'views' => null,
            'status' => $status,
        ];
        $statusCounts[$status]++;
    }

    $courseResult = Database::search(
        "SELECT c.courses_id, COUNT(DISTINCT CASE
                    WHEN LOWER(academic.academic_status) IN ('active', 'enrolled') THEN sp.id
                END) AS enrolled_students
         FROM courses AS c
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         INNER JOIN course_offerings AS co
             ON co.programme_has_courses_courses_id = c.courses_id
             AND co.start_date <= ? AND co.end_date >= ?
         LEFT JOIN student_profiles AS sp
             ON sp.programme_id = co.programme_has_courses_programme_id
         LEFT JOIN academic_status AS academic
             ON academic.id = sp.academic_status_id
         WHERE c.users_id = ?
         GROUP BY c.courses_id
         ORDER BY c.courses_id",
        'ssi',
        [$today . ' 23:59:59', $today . ' 00:00:00', $lecturerId]
    );
    $courseColors = ['bg-[#315d78]', 'bg-[#d5a640]', 'bg-[#54836a]', 'bg-[#5793b7]'];
    while ($course = $courseResult->fetch_assoc()) {
        $audienceGroups[] = [
            'code' => (string) $course['courses_id'],
            'students' => (int) $course['enrolled_students'],
            'color' => $courseColors[count($audienceGroups) % count($courseColors)],
        ];
    }
    $maxAudience = max(array_column($audienceGroups, 'students') ?: [0]);
    foreach ($audienceGroups as &$group) {
        $group['width'] = $maxAudience > 0
            ? (int) round($group['students'] / $maxAudience * 100)
            : 0;
    }
    unset($group);

    $pendingResult = Database::search(
        "SELECT COUNT(*) AS pending_reviews
         FROM assignments AS a
         INNER JOIN course_offerings AS co
             ON co.course_offerings_id = a.course_offerings_course_offerings_id
         INNER JOIN courses AS c ON c.courses_id = co.programme_has_courses_courses_id
         INNER JOIN status AS course_status
             ON course_status.id = c.status_id AND course_status.status = 'active'
         INNER JOIN assignment_submissions AS submission ON submission.assignments_id = a.id
         WHERE c.users_id = ?
           AND NOT EXISTS (
               SELECT 1
               FROM grading_records AS grade
               WHERE grade.assignment_submissions_id = submission.id
                 AND grade.marks_awarded IS NOT NULL
           )",
        'i',
        [$lecturerId]
    );
    $pendingReviews = (int) ($pendingResult->fetch_assoc()['pending_reviews'] ?? 0);
} catch (Throwable $error) {
    error_log('Lecturer announcements page data query failed: ' . $error->getMessage());
    $announcements = [];
    $statusCounts = ['Published' => 0, 'Expired' => 0];
    $audienceGroups = [];
    $pendingReviews = 0;
    $dataLoadError = true;
}

?>

<!DOCTYPE html>
<html lang="en" class="lecturer-portal-html">

<head>
    <meta charset="UTF-8">
    <script src="theme.js?v=<?= filemtime(__DIR__ . '/theme.js') ?>"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements | Yorkshire Lecturer Portal</title>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">Announcements</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <div class="relative">
                    <button id="lecturerNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="lecturerNotificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                        <?php if ($pendingReviews > 0): ?><span class="absolute right-1.5 top-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span><?php endif; ?>
                    </button>
                    <div id="lecturerNotificationPanel" class="admin-popover absolute right-0 top-full mt-2 hidden w-80" role="region" aria-label="Notifications">
                        <div class="flex items-center justify-between border-b border-[#dde5e9] px-4 py-3">
                            <h2 class="text-[12px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]"><?= $pendingReviews ?> updates</span>
                        </div>
                        <a href="assignments.php" class="admin-notification-item">
                            <span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]"><?= $pendingReviews ?></span>
                            <span><strong><?= $pendingReviews > 0 ? 'Submissions ready to grade' : 'Grading up to date' ?></strong><small><?= $pendingReviews > 0 ? $pendingReviews . ' submissions are waiting for your feedback.' : 'No submissions are waiting for grading.' ?></small></span>
                        </a>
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
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">COURSE COMMUNICATIONS</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Announcements</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Create and manage announcements saved to your lecturer account.</p>
                </div>
                <button id="openAnnouncementComposer" class="quick-action-button" type="button"><span class="text-[16px] leading-none" aria-hidden="true">+</span>New announcement</button>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Announcement summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">PUBLISHED</p><strong id="publishedAnnouncementCount" class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $statusCounts['Published'] ?></strong></div><span class="admin-summary-icon tone-green"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Saved published announcements</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">SCHEDULED</p><strong id="scheduledAnnouncementCount" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">—</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/schedule.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Not supported by current schema</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">DRAFTS</p><strong id="draftAnnouncementCount" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">—</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Not supported by current schema</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TOTAL VIEWS</p><strong id="announcementViewsCount" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">—</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">View tracking unavailable</div></article>
            </section>

            <?php if ($dataLoadError): ?>
                <p class="mt-4 rounded-lg border border-[#efc5c5] bg-[#fff5f5] px-4 py-3 text-[10px] text-[#9b3d43]" role="alert">Announcement data could not be loaded. Please try again later.</p>
            <?php endif; ?>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_300px]">
                <section class="admin-panel min-w-0 overflow-hidden">
                    <header class="flex flex-wrap items-end justify-between gap-3 px-4 py-3.5">
                        <div><h3 class="text-[14px] font-semibold">Your announcements</h3><p class="mt-0.5 text-[9px] text-[#89949b]">Published posts saved to your lecturer account.</p></div>
                        <p id="announcementResultCount" class="text-[9px] text-[#89949b]">Showing <?= count($announcements) ?> announcements</p>
                    </header>

                    <div class="admin-student-toolbar border-t border-[#e2e8ec]">
                        <label class="admin-table-search">
                            <img src="../icons/search-rounded.svg" alt="" aria-hidden="true">
                            <input id="announcementSearch" type="search" placeholder="Search title or message">
                        </label>
                        <div class="admin-table-filters">
                            <select id="announcementStatusFilter" aria-label="Filter by status">
                                <option value="">All statuses</option>
                                <option value="Published">Published</option>
                                <option value="Expired">Expired</option>
                            </select>
                            <select id="announcementCategoryFilter" aria-label="Filter by category">
                                <option value="">All categories</option>
                                <?php foreach ($announcementCategories as $category): ?>
                                    <option value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button id="clearAnnouncementFilters" class="admin-filter-button" type="button">Clear</button>
                        </div>
                    </div>

                    <div class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]" id="announcementList">
                        <?php foreach ($announcements as $announcement): ?>
                            <?php
                            $searchText = strtolower($announcement['title'] . ' ' . $announcement['body'] . ' ' . $announcement['category']);
                            $statusClass = $announcement['status'] === 'Published' ? 'status-published' : 'status-review';
                            $expiryLabel = $announcement['expiryLabel'];
                            ?>
                            <article class="admin-announcement-row" data-search="<?= htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8') ?>" data-status="<?= htmlspecialchars($announcement['status'], ENT_QUOTES, 'UTF-8') ?>" data-category="<?= htmlspecialchars($announcement['category'], ENT_QUOTES, 'UTF-8') ?>">
                                <span class="admin-announcement-icon"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h4 class="truncate text-[12px] font-semibold"><?= htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8') ?></h4>
                                        <span class="admin-status <?= $statusClass ?>"><?= htmlspecialchars($announcement['status'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="mt-1 line-clamp-2 text-[9px] leading-[1.45] text-[#89949b]"><?= htmlspecialchars($announcement['body'], ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="admin-announcement-meta">
                                    <span><?= htmlspecialchars($announcement['category'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span><?= htmlspecialchars($expiryLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span><?= htmlspecialchars($announcement['date'], ENT_QUOTES, 'UTF-8') ?> &middot; Views not tracked</span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <p id="announcementEmptyState" class="<?= $announcements ? 'hidden ' : '' ?>border-t border-[#e2e8ec] p-8 text-center text-[10px] text-[#7b8790]"><?= $dataLoadError ? 'Announcements are temporarily unavailable.' : 'You have not published any announcements yet.' ?></p>
                    <div class="flex items-center justify-between border-t border-[#e2e8ec] px-4 py-3 text-[9px] text-[#89949b]">
                        <span>Showing <strong id="announcementVisibleCount"><?= count($announcements) ?></strong> of <span id="announcementTotalCount"><?= count($announcements) ?></span> announcements</span>
                        <span>Audience targeting is not stored by the current schema</span>
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5"><h3 class="text-[14px] font-semibold">Course groups</h3><p class="mt-0.5 text-[9px] text-[#89949b]">Current enrolments available to your courses</p></header>
                        <div class="space-y-4 border-t border-[#e2e8ec] p-4">
                            <?php foreach ($audienceGroups as $group): ?>
                                <div><div class="flex justify-between text-[9px]"><strong class="text-[#4c5c65]"><?= htmlspecialchars($group['code'], ENT_QUOTES, 'UTF-8') ?></strong><span class="text-[#7b8790]"><?= (int) $group['students'] ?> students</span></div><div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[#e8edf0]"><div class="h-full rounded-full <?= htmlspecialchars($group['color'], ENT_QUOTES, 'UTF-8') ?>" style="width: <?= (int) $group['width'] ?>%"></div></div></div>
                            <?php endforeach; ?>
                            <?php if (!$audienceGroups): ?><p class="text-[9px] text-[#89949b]">No current course offerings were found.</p><?php endif; ?>
                        </div>
                    </section>

                    <section class="admin-panel p-4">
                        <div class="flex items-start gap-3">
                            <span class="admin-summary-icon tone-blue"><img src="../icons/question.png" alt="" aria-hidden="true"></span>
                            <div><h3 class="text-[11px] font-semibold text-[#394b55]">Announcement limits</h3><p class="mt-1 text-[9px] leading-[1.5] text-[#7b8790]">The current database stores published posts only. Audience targeting, drafts, scheduled delivery, and view counts are not supported.</p></div>
                        </div>
                    </section>

                    <a href="assignments.php" class="admin-quick-card">
                        <span class="admin-quick-icon"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Assignments</strong><p><?= $pendingReviews > 0 ? 'Review ' . $pendingReviews . ' pending submission' . ($pendingReviews === 1 ? '' : 's') : 'No pending submissions' ?></p></div>
                    </a>
                </aside>
            </div>
            <p id="announcementFeedback" class="mt-3 min-h-4 text-center text-[9px] text-[#526675]" role="status" aria-live="polite"></p>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <span>Lecturer Workspace &middot; 2026</span>
            <a href="dashboard.php" class="hover:text-[#234b67]">Back to dashboard</a>
        </footer>
    </div>

    <dialog id="announcementComposer" class="w-[min(90vw,600px)] max-w-none rounded-2xl border border-[#d9e1e6] bg-white p-0 text-[#26323a] shadow-2xl backdrop:bg-[#071f32]/55" aria-labelledby="composerTitle">
        <form id="announcementForm" data-endpoint="api/announcements.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['lecturer_csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <div class="flex items-start justify-between gap-4 border-b border-[#e2e8ec] px-5 py-4">
                <div><p class="text-[8px] font-bold tracking-[.7px] text-[#718694]">COURSE COMMUNICATIONS</p><h2 id="composerTitle" class="mt-1 text-[18px] font-semibold">New announcement</h2></div>
                <button id="closeAnnouncementComposer" class="grid size-8 shrink-0 place-items-center rounded-lg text-[20px] text-[#697780] hover:bg-[#edf2f5]" type="button" aria-label="Close announcement form">&times;</button>
            </div>
            <div class="space-y-4 p-5">
                <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Announcement title</span><input id="announcementTitle" name="title" type="text" maxlength="45" required placeholder="Add a clear title (up to 45 characters)" class="h-10 w-full rounded-lg border border-[#d6dee4] px-3 text-[10px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10"></label>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Category</span><select id="announcementCategory" name="category" required class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2]"><option>Course update</option><option>Academic</option><option>Faculty</option><option>Attendance</option><option>Other</option></select></label>
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Expiry date (optional)</span><input id="announcementExpiry" name="expiry" type="date" class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2]"></label>
                </div>
                <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Message</span><textarea id="announcementMessage" name="message" rows="5" maxlength="1200" required placeholder="Write the announcement for your audience..." class="w-full resize-y rounded-lg border border-[#d6dee4] px-3 py-2.5 text-[10px] leading-[1.5] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10"></textarea></label>
                <p class="text-[8px] leading-[1.5] text-[#89949b]">Publishing is immediate. The current schema does not store audience targeting, drafts, scheduled delivery, or views; the student announcement page remains separate sample content.</p>
            </div>
            <div class="flex justify-end border-t border-[#e2e8ec] px-5 py-4">
                <button id="publishAnnouncementButton" class="quick-action-button justify-center px-4" type="submit">Publish announcement</button>
            </div>
        </form>
    </dialog>
</body>

</html>
