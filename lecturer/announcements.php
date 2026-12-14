<?php
date_default_timezone_set('Asia/Colombo');

$lecturerName = 'Dr. Alice Varrow';
$announcements = [
    ['title' => 'Faculty meeting tomorrow: agenda and venue', 'category' => 'Faculty', 'audience' => 'All faculty', 'course' => '', 'date' => 'Nov 20, 2026', 'views' => 86, 'status' => 'Published', 'body' => 'The semester planning meeting will take place tomorrow at 10:00 AM in Conference Hall A. Please review the agenda before attending.'],
    ['title' => 'Week 8 case brief is ready', 'category' => 'Course update', 'audience' => 'MGT401 students', 'course' => 'MGT401', 'date' => 'Nov 20, 2026', 'views' => 42, 'status' => 'Published', 'body' => 'The Week 8 case brief is now available in the course materials. Please read the submission instructions before starting your work.'],
    ['title' => 'Mid-semester assessment reminder', 'category' => 'Academic', 'audience' => 'All my students', 'course' => '', 'date' => 'Nov 19, 2026', 'views' => 0, 'status' => 'Scheduled', 'body' => 'A reminder that mid-semester assessment submissions close at the end of the month. Contact your lecturer if you need support.'],
    ['title' => 'ECON202 office hours update', 'category' => 'Course update', 'audience' => 'ECON202 students', 'course' => 'ECON202', 'date' => 'Nov 18, 2026', 'views' => 0, 'status' => 'Draft', 'body' => 'Office hours for this week have moved to Room 204. Please bring your questions about the latest problem set.'],
];
$statusCounts = ['Published' => 0, 'Scheduled' => 0, 'Draft' => 0];
$totalViews = 0;
foreach ($announcements as $announcement) {
    $statusCounts[$announcement['status']]++;
    $totalViews += $announcement['views'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements | Yorkshire Lecturer Portal</title>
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
            <a href="assignments.php" class="admin-nav-link"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true">Assignments <span class="ml-auto rounded-full bg-[#fff3cd] px-2 py-0.5 text-[8px] font-bold text-[#9a710b]">18</span></a>
            <a href="students.php" class="admin-nav-link"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">My Students</a>
            <a href="announcements.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true">Announcements</a>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">Announcements</h1>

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
                        <a href="assignments.php" class="admin-notification-item">
                            <span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]">18</span>
                            <span><strong>Submissions ready to grade</strong><small>Student work is waiting for your feedback.</small></span>
                        </a>
                        <a href="schedule.php" class="admin-notification-item">
                            <span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]">!</span>
                            <span><strong>Faculty meeting reminder</strong><small>Tomorrow at 10:00 AM in Conference Hall A.</small></span>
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
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">COURSE COMMUNICATIONS</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Announcements</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Share updates and important information with your students.</p>
                </div>
                <button id="openAnnouncementComposer" class="quick-action-button" type="button"><span class="text-[16px] leading-none" aria-hidden="true">+</span>New announcement</button>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Announcement summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">PUBLISHED</p><strong id="publishedAnnouncementCount" class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $statusCounts['Published'] ?></strong></div><span class="admin-summary-icon tone-green"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Visible to your students</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">SCHEDULED</p><strong id="scheduledAnnouncementCount" class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $statusCounts['Scheduled'] ?></strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/schedule.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Ready for publication</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">DRAFTS</p><strong id="draftAnnouncementCount" class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= $statusCounts['Draft'] ?></strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Not shared with students</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TOTAL VIEWS</p><strong id="announcementViewsCount" class="mt-2 block text-[24px] leading-none tracking-[-.7px]"><?= number_format($totalViews) ?></strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across published posts</div></article>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_300px]">
                <section class="admin-panel min-w-0 overflow-hidden">
                    <header class="flex flex-wrap items-end justify-between gap-3 px-4 py-3.5">
                        <div><h3 class="text-[14px] font-semibold">Your announcements</h3><p class="mt-0.5 text-[9px] text-[#89949b]">Published posts, scheduled updates, and drafts.</p></div>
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
                                <option value="Scheduled">Scheduled</option>
                                <option value="Draft">Draft</option>
                            </select>
                            <select id="announcementCourseFilter" aria-label="Filter by audience">
                                <option value="">All audiences</option>
                                <option value="all">All my students / faculty</option>
                                <option value="MGT401">MGT401 students</option>
                                <option value="ECON202">ECON202 students</option>
                                <option value="LEAD305">LEAD305 students</option>
                                <option value="FIN201">FIN201 students</option>
                                <option value="faculty">Faculty</option>
                            </select>
                            <button id="clearAnnouncementFilters" class="admin-filter-button" type="button">Clear</button>
                        </div>
                    </div>

                    <div class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]" id="announcementList">
                        <?php foreach ($announcements as $announcement): ?>
                            <?php $searchText = strtolower($announcement['title'] . ' ' . $announcement['body'] . ' ' . $announcement['audience'] . ' ' . $announcement['category']); ?>
                            <article class="admin-announcement-row" data-search="<?= htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8') ?>" data-status="<?= htmlspecialchars($announcement['status'], ENT_QUOTES, 'UTF-8') ?>" data-course="<?= htmlspecialchars($announcement['course'] ?: 'all', ENT_QUOTES, 'UTF-8') ?>" data-category="<?= htmlspecialchars($announcement['category'], ENT_QUOTES, 'UTF-8') ?>" data-views="<?= (int) $announcement['views'] ?>">
                                <span class="admin-announcement-icon"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h4 class="truncate text-[12px] font-semibold"><?= htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8') ?></h4>
                                        <span class="admin-status status-<?= strtolower($announcement['status']) ?>"><?= htmlspecialchars($announcement['status'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="mt-1 line-clamp-2 text-[9px] leading-[1.45] text-[#89949b]"><?= htmlspecialchars($announcement['body'], ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="admin-announcement-meta">
                                    <span><?= htmlspecialchars($announcement['category'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span><?= htmlspecialchars($announcement['audience'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span><?= htmlspecialchars($announcement['date'], ENT_QUOTES, 'UTF-8') ?> &middot; <?= number_format((int) $announcement['views']) ?> views</span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <p id="announcementEmptyState" class="hidden border-t border-[#e2e8ec] p-8 text-center text-[10px] text-[#7b8790]">No announcements match your filters.</p>
                    <div class="flex items-center justify-between border-t border-[#e2e8ec] px-4 py-3 text-[9px] text-[#89949b]">
                        <span>Showing <strong id="announcementVisibleCount"><?= count($announcements) ?></strong> of <span id="announcementTotalCount"><?= count($announcements) ?></span> announcements</span>
                        <span>Course workspace</span>
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5"><h3 class="text-[14px] font-semibold">Audience reach</h3><p class="mt-0.5 text-[9px] text-[#89949b]">Enrolled students by course group</p></header>
                        <div class="space-y-4 border-t border-[#e2e8ec] p-4">
                            <?php
                            $audienceGroups = [
                                ['code' => 'MGT401', 'students' => 42, 'width' => 100, 'color' => 'bg-[#315d78]'],
                                ['code' => 'ECON202', 'students' => 38, 'width' => 90, 'color' => 'bg-[#d5a640]'],
                                ['code' => 'LEAD305', 'students' => 31, 'width' => 74, 'color' => 'bg-[#54836a]'],
                                ['code' => 'FIN201', 'students' => 36, 'width' => 86, 'color' => 'bg-[#5793b7]'],
                            ];
                            foreach ($audienceGroups as $group):
                            ?>
                                <div><div class="flex justify-between text-[9px]"><strong class="text-[#4c5c65]"><?= htmlspecialchars($group['code'], ENT_QUOTES, 'UTF-8') ?></strong><span class="text-[#7b8790]"><?= (int) $group['students'] ?> students</span></div><div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[#e8edf0]"><div class="h-full rounded-full <?= htmlspecialchars($group['color'], ENT_QUOTES, 'UTF-8') ?>" style="width: <?= (int) $group['width'] ?>%"></div></div></div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section class="admin-panel p-4">
                        <div class="flex items-start gap-3">
                            <span class="admin-summary-icon tone-blue"><img src="../icons/question.png" alt="" aria-hidden="true"></span>
                            <div><h3 class="text-[11px] font-semibold text-[#394b55]">Writing a clear update</h3><p class="mt-1 text-[9px] leading-[1.5] text-[#7b8790]">Use a specific title, choose the correct class audience, and include dates or deadlines.</p></div>
                        </div>
                    </section>

                    <a href="assignments.php" class="admin-quick-card">
                        <span class="admin-quick-icon"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Assignments</strong><p>Review 18 pending submissions</p></div>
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
        <form id="announcementForm">
            <div class="flex items-start justify-between gap-4 border-b border-[#e2e8ec] px-5 py-4">
                <div><p class="text-[8px] font-bold tracking-[.7px] text-[#718694]">COURSE COMMUNICATIONS</p><h2 id="composerTitle" class="mt-1 text-[18px] font-semibold">New announcement</h2></div>
                <button id="closeAnnouncementComposer" class="grid size-8 shrink-0 place-items-center rounded-lg text-[20px] text-[#697780] hover:bg-[#edf2f5]" type="button" aria-label="Close announcement form">&times;</button>
            </div>
            <div class="space-y-4 p-5">
                <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Announcement title</span><input id="announcementTitle" name="title" type="text" maxlength="100" required placeholder="Add a clear title" class="h-10 w-full rounded-lg border border-[#d6dee4] px-3 text-[10px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10"></label>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Audience</span><select id="announcementAudience" name="audience" required class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2]"><option value="all">All my students</option><option value="MGT401">MGT401 students</option><option value="ECON202">ECON202 students</option><option value="LEAD305">LEAD305 students</option><option value="FIN201">FIN201 students</option><option value="faculty">Faculty</option></select></label>
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Category</span><select id="announcementCategory" name="category" required class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2]"><option>Course update</option><option>Academic</option><option>Faculty</option><option>Attendance</option><option>Other</option></select></label>
                </div>
                <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Message</span><textarea id="announcementMessage" name="message" rows="5" maxlength="1200" required placeholder="Write the announcement for your audience..." class="w-full resize-y rounded-lg border border-[#d6dee4] px-3 py-2.5 text-[10px] leading-[1.5] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10"></textarea></label>
                <input id="announcementPublishStatus" type="hidden" value="Published">
                <p class="text-[8px] leading-[1.5] text-[#89949b]">Publishing and drafts are preview-only here; nothing is sent or saved to the portal.</p>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-[#e2e8ec] px-5 py-4 sm:flex-row sm:justify-end">
                <button class="admin-outline-button px-4" type="submit" data-status="Draft">Save draft</button>
                <button class="quick-action-button justify-center px-4" type="submit" data-status="Published">Publish announcement</button>
            </div>
        </form>
    </dialog>
</body>

</html>
