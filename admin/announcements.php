<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', (string) (60 * 60 * 24 * 30));
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header('Location: signin.php');
    exit;
}

$adminName = 'Administrator';
$adminEmail = isset($_SESSION['admin_email']) ? trim((string) $_SESSION['admin_email']) : '';

if ($adminEmail !== '') {
    $emailName = strstr($adminEmail, '@', true) ?: $adminEmail;
    $emailName = str_replace(['.', '_'], ' ', $emailName);
    $adminName = ucwords(trim($emailName)) ?: 'Administrator';
}

$announcements = [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements | Yorkshire Administration</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>(function(){var t='light';try{t=localStorage.getItem('yorkshire-admin-theme')==='dark'?'dark':'light'}catch(e){}document.documentElement.setAttribute('data-theme',t);document.documentElement.style.colorScheme=t})()</script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="admin-dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/admin-dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="admin-dashboard-page min-h-screen min-w-80 font-sans text-[#26323a] antialiased">
    <div id="adminSidebarBackdrop" class="fixed inset-0 z-40 hidden bg-[#071f32]/55 backdrop-blur-[2px] lg:hidden" aria-hidden="true"></div>

    <aside id="adminSidebar" class="fixed inset-y-0 left-0 z-50 flex w-[238px] -translate-x-full flex-col border-r border-[#dde5e9] bg-[#f8fafb] px-3 py-4 shadow-xl transition-transform duration-200 lg:translate-x-0 lg:shadow-none" aria-label="Admin navigation">
        <div class="flex items-center justify-between px-2">
            <a href="index.php" class="flex items-center gap-2.5" aria-label="Yorkshire Institute administration">
                <img src="../icons/Yorkshire-logo.png" class="admin-sidebar-logo" alt="Yorkshire Institute">
            </a>
            <button id="closeAdminSidebar" class="grid size-9 place-items-center rounded-lg text-[#63717c] hover:bg-[#eaf0f4] lg:hidden" type="button" aria-label="Close navigation">&times;</button>
        </div>

        <nav class="mt-7 space-y-1 text-[12px]" aria-label="Main navigation">
            <a href="index.php" class="admin-nav-link"><img src="../icons/dashboard.svg" alt="" aria-hidden="true">Dashboard</a>
            <a href="students.php" class="admin-nav-link"><img src="../icons/user.svg" alt="" aria-hidden="true">Students</a>
            <a href="faculty.php" class="admin-nav-link"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">Faculty</a>
            <a href="courses.php" class="admin-nav-link"><img src="../icons/book-outline.svg" alt="" aria-hidden="true">Courses</a>
            <a href="class_schedule.php" class="admin-nav-link"><img src="../icons/schedule.svg" alt="" aria-hidden="true">Class Schedule</a>
            <a href="attendance.php" class="admin-nav-link"><img src="../icons/check-correct.svg" alt="" aria-hidden="true">Attendance</a>
            <a href="examinations.php" class="admin-nav-link"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true">Examinations</a>
            <a href="finance.php" class="admin-nav-link"><img src="../icons/payment-16-regular.svg" alt="" aria-hidden="true">Finance</a>
            <a href="announcements.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true">Announcements</a>
            <a href="settings.php" class="admin-nav-link"><img src="../icons/dots-three-vertical-bold.svg" alt="" aria-hidden="true">Settings</a>
        </nav>

        <div class="mt-auto border-t border-[#dde5e9] px-2 pt-4 text-[8px] leading-[1.55] tracking-[.45px] text-[#8b959e]">
            <strong class="block font-semibold text-[#66737d]">YORKSHIRE INSTITUTE</strong>
            &copy; 2026 Administration
        </div>
    </aside>

    <div class="admin-dashboard-shell min-h-screen lg:pl-[238px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/92 px-4 backdrop-blur-xl md:px-6">
            <button id="openAdminSidebar" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] lg:hidden" type="button" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">Announcement Management</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block">
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                    <input id="headerAnnouncementSearch" type="search" placeholder="Search announcements..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
                </label>

                <div class="relative">
                    <button id="adminNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="adminNotificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                        <span class="absolute right-1.5 top-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span>
                    </button>
                    <div id="adminNotificationPanel" class="admin-popover absolute right-0 top-full mt-2 hidden w-80" role="region" aria-label="Notifications">
                        <div class="flex items-center justify-between border-b border-[#dde5e9] px-4 py-3">
                            <h2 class="text-[12px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]">3 new</span>
                        </div>
                        <a href="#" class="admin-notification-item"><span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]">1</span><span><strong>Scheduled announcement</strong><small>Fee payment reminder is due tomorrow.</small></span></a>
                        <a href="#" class="admin-notification-item"><span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]">2</span><span><strong>Draft awaiting review</strong><small>Faculty Council agenda needs approval.</small></span></a>
                    </div>
                </div>

                <div class="relative">
                    <button id="adminProfileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="adminProfileMenu">
                        <span class="grid size-8 place-items-center rounded-full bg-[#0a3d61] text-[10px] font-bold text-white">AD</span>
                        <span class="hidden leading-tight sm:block">
                            <strong class="block text-[10px] font-semibold"><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <small class="text-[8px] text-[#7c8790]">System Administrator</small>
                        </span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="adminProfileMenu" class="admin-popover absolute right-0 top-full mt-2 hidden w-56 py-1.5" role="menu">
                        <div class="border-b border-[#dde5e9] px-3 py-2">
                            <p class="text-[10px] font-semibold"><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="mt-0.5 truncate text-[9px] text-[#89939b]"><?= htmlspecialchars($adminEmail ?: 'Administrator account', ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <a href="#" class="admin-menu-item" role="menuitem">Account Profile</a>
                        <a href="#" class="admin-menu-item" role="menuitem">System Settings</a>
                        <a href="../transition.php?to=admin-signin" class="admin-menu-item admin-menu-signout" role="menuitem">Sign Out</a>
                    </div>
                </div>
            </div>
        </header>

        <main class="admin-dashboard-content px-4 py-5 sm:px-6 lg:px-7">
            <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">INSTITUTE COMMUNICATIONS</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Announcements</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Create, schedule, publish, and review institute announcements.</p>
                </div>
                <button class="quick-action-button" type="button" id="createAnnouncementButton">
                    <span class="text-[16px] leading-none" aria-hidden="true">+</span>
                    New Announcement
                </button>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Announcement summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">PUBLISHED</p><strong id="publishedAnnouncementStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Live institute notices</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">SCHEDULED</p><strong id="scheduledAnnouncementStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/schedule.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Awaiting publication</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">DRAFTS</p><strong id="draftAnnouncementStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Unpublished communications</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TOTAL VIEWS</p><strong id="viewsAnnouncementStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Across all published notices</div></article>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_330px]">
                <section class="admin-panel overflow-hidden">
                    <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Announcement Directory</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Recent and scheduled communications</p></header>

                    <div class="admin-student-toolbar border-t border-[#e2e8ec]">
                        <label class="admin-table-search">
                            <img src="../icons/search-rounded.svg" alt="" aria-hidden="true">
                            <input id="announcementTableSearch" type="search" placeholder="Search title or author">
                        </label>
                        <div class="admin-table-filters">
                            <select id="announcementStatusFilter" aria-label="Filter by announcement status">
                                <option value="">All statuses</option>
                                <option>Published</option>
                                <option>Scheduled</option>
                                <option>Draft</option>
                                <option>Archived</option>
                            </select>
                            <select id="announcementCategoryFilter" aria-label="Filter by category">
                                <option value="">All categories</option>
                                <option>Campus</option>
                                <option>Event</option>
                                <option>Academic</option>
                                <option>Finance</option>
                                <option>Administration</option>
                            </select>
                            <button class="admin-filter-button" type="button" id="clearAnnouncementFilters">Clear</button>
                        </div>
                    </div>

                    <div class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]" id="announcementList">
                    </div>

                    <div class="flex items-center justify-between border-t border-[#e2e8ec] px-4 py-3">
                        <p id="announcementResultCount" class="text-[9px] text-[#89949b]"></p>
                        <nav id="announcementPagination" class="admin-pagination" aria-label="Announcement pages"></nav>
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Publishing Overview</h3><p class="mt-0.5 text-[10px] text-[#89949b]">November communications</p></header>
                        <div class="border-t border-[#e2e8ec] p-4 space-y-3">
                            <div class="admin-announcement-stat"><div class="flex justify-between"><span>Published</span><strong id="publishedOverviewPercent">0%</strong></div><span><i id="publishedOverviewBar" style="width:0%"></i></span></div>
                            <div class="admin-announcement-stat"><div class="flex justify-between"><span>Scheduled</span><strong id="scheduledOverviewPercent">0%</strong></div><span><i id="scheduledOverviewBar" style="width:0%"></i></span></div>
                            <div class="admin-announcement-stat"><div class="flex justify-between"><span>Draft</span><strong id="draftOverviewPercent">0%</strong></div><span><i id="draftOverviewBar" style="width:0%"></i></span></div>
                        </div>
                    </section>

                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Audience Reach</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Latest published notice</p></header>
                        <div class="border-t border-[#e2e8ec] p-4">
                            <div id="audienceReachChart" class="admin-donut admin-announcement-donut" role="img" aria-label="Audience reach distribution"><div><strong id="audienceReachPercent">65%</strong><small>Students</small></div></div>
                            <div class="mt-5 space-y-2.5 text-[9px]">
                                <div class="flex items-center justify-between"><span class="flex items-center gap-2"><i class="size-2 rounded-full bg-[#397050]"></i>Students</span><strong id="audienceStudentsCount">0</strong></div>
                                <div class="flex items-center justify-between"><span class="flex items-center gap-2"><i class="size-2 rounded-full bg-[#315d78]"></i>Faculty</span><strong id="audienceFacultyCount">0</strong></div>
                                <div class="flex items-center justify-between"><span class="flex items-center gap-2"><i class="size-2 rounded-full bg-[#d8ae4a]"></i>General Users</span><strong id="audienceGeneralCount">0</strong></div>
                            </div>
                        </div>
                    </section>

                    <section class="admin-attention-panel admin-attendance-alert">
                        <span class="admin-attention-icon"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Next Scheduled</strong><p id="nextScheduledAnnouncementText">No announcements scheduled.</p></div>
                    </section>
                </aside>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="#" class="hover:text-[#234b67]">System Help</a><a href="#" class="hover:text-[#234b67]">Privacy Policy</a><a href="#" class="hover:text-[#234b67]">Audit Log</a></nav>
            <span>System Version: v1.0</span>
        </footer>
    </div>

    <dialog class="schedule-modal" id="announcementFormModal" aria-labelledby="announcementFormModalTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="announcementFormModalClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/announcement-megaphone.svg" alt="" width="22" height="22"></span><div><h2 id="announcementFormModalTitle">New Announcement</h2><p id="announcementFormModalSubtitle">Create or update an institute announcement.</p></div></header>
            <form id="announcementForm" novalidate>
                <input type="hidden" name="announcement_id">
                <div class="schedule-form-grid">
                    <label><span>Announcement Title *</span><input name="title" type="text" maxlength="150" required></label>
                    <label><span>Category *</span><select name="category" required><option value="">Select category</option><option>Academic</option><option>Event</option><option>Finance</option><option>Campus</option><option>Administration</option><option>General</option></select></label>
                    <label><span>Author / Department *</span><input name="author" type="text" maxlength="100" required></label>
                    <label><span>Target Audience *</span><select name="audience" required><option value="">Select audience</option><option>Students</option><option>Faculty</option><option>All Users</option></select></label>
                    <label class="schedule-grid-full"><span>Announcement Content *</span><textarea name="content" maxlength="2000" rows="5" required></textarea></label>
                    <label><span>Publish Date and Time *</span><input name="publishAt" type="datetime-local" required></label>
                    <label><span>Expiry Date</span><input name="expiryAt" type="date"></label>
                    <label><span>Status *</span><select name="status" required><option>Draft</option><option>Scheduled</option><option>Published</option><option>Archived</option></select></label>
                </div>
                <p id="announcementFormFeedback" class="schedule-feedback" role="status" aria-live="polite"></p>
                <div class="schedule-actions"><button id="cancelAnnouncementForm" class="schedule-cancel" type="button">Cancel</button><button id="saveAnnouncementDraft" class="schedule-secondary" type="button">Save Draft</button><button id="scheduleAnnouncement" class="schedule-secondary" type="button">Schedule</button><button id="publishAnnouncementNow" class="schedule-save" type="button">Publish Now</button></div>
            </form>
        </div>
    </dialog>

    <dialog class="schedule-modal" id="announcementDetailsModal" aria-labelledby="announcementDetailsTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="announcementDetailsClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/announcement-megaphone.svg" alt="" width="22" height="22"></span><div><h2 id="announcementDetailsTitle">Announcement Details</h2><p>Read-only announcement information.</p></div></header>
            <div id="announcementDetails" class="schedule-details-grid"></div>
            <div class="schedule-actions"><button id="closeAnnouncementDetails" class="schedule-cancel" type="button">Close</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal" id="announcementDeleteModal" aria-labelledby="announcementDeleteTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="announcementDeleteClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon schedule-danger-icon">&times;</span><div><h2 id="announcementDeleteTitle">Delete Announcement</h2><p id="announcementDeleteMessage">Remove this announcement?</p></div></header>
            <div class="schedule-actions"><button id="cancelDeleteAnnouncement" class="schedule-cancel" type="button">Cancel</button><button id="confirmDeleteAnnouncement" class="schedule-delete" type="button">Delete Announcement</button></div>
        </div>
    </dialog>
    <div id="announcementToast" class="schedule-toast hidden" role="status" aria-live="polite"></div>
</body>
</html>
