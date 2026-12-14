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
    <title>Announcements | Yorkshire Student Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="announcements.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/announcements.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="announcements.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/announcements.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="dashboard-page student-announcements-page min-h-screen min-w-80 font-sans text-[#20262c] antialiased">
    <?php
    $studentSidebarActive = 'announcements';
    include __DIR__ . '/sidebar.php';
    ?>

    <div class="dashboard-shell min-h-screen md:pl-[218px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/90 px-4 backdrop-blur-xl md:px-6">
            <button id="openSidebar" type="button" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] md:hidden" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">Announcements</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block">
                    <span class="sr-only">Search announcements</span>
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 -translate-y-1/2 size-4" alt="" aria-hidden="true">
                    <input id="announcementHeaderSearch" type="search" placeholder="Search announcements..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10 xl:w-72">
                </label>

                <div class="relative">
                    <button id="notificationButton" class="relative grid size-9 place-items-center rounded-lg text-[#52606b] transition hover:bg-[#e7eef3]" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                    </button>
                    <div id="notificationPanel" class="notification-panel absolute top-full right-0 z-40 mt-2 hidden w-80 overflow-hidden rounded-lg border border-[#d9e1e6] bg-white text-[#334653] shadow-lg" role="region" aria-label="Notifications">
                        <div class="notification-panel-header flex items-center justify-between border-b border-[#d9e1e6] px-3 py-2.5">
                            <h2 class="text-[11px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#eaf2f8] px-2 py-0.5 text-[8px] font-semibold text-[#35617e]">0 unread</span>
                        </div>
                        <div class="notification-list max-h-60 overflow-y-auto"></div>
                        <a href="announcements.php" class="notification-panel-footer block border-t border-[#d9e1e6] px-3 py-2.5 text-center text-[9px] font-semibold text-[#35536a] transition hover:bg-[#f4f7f9]">View all announcements</a>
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
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">INSTITUTE COMMUNICATIONS</p>
                    <h2 class="mt-1 text-[25px] leading-tight font-semibold tracking-[-.7px] text-[#25313a]">Announcements</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Stay updated with academic, campus, finance and institute notices.</p>
                </div>
                <span class="student-announcement-student-chip"><strong>Student</strong><span><?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></span></span>
            </section>

            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Announcement summary">
                <article class="admin-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">NEW ANNOUNCEMENTS</p><strong id="newAnnouncementStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Published in the past week</div>
                </article>
                <article class="admin-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ACADEMIC NOTICES</p><strong id="academicAnnouncementStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Academic updates and guidance</div>
                </article>
                <article class="admin-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">UPCOMING EVENTS</p><strong id="upcomingAnnouncementStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/schedule.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Notices with upcoming dates</div>
                </article>
                <article class="admin-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">UNREAD ANNOUNCEMENTS</p><strong id="unreadAnnouncementStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/bell.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Notices you have not opened</div>
                </article>
            </section>

            <section class="mt-5 admin-panel student-announcement-important-panel overflow-hidden" aria-labelledby="importantAnnouncementsHeading">
                <header class="student-announcement-panel-heading">
                    <div><h3 id="importantAnnouncementsHeading">Important Notices</h3><p>Priority updates from across the institute.</p></div>
                    <span class="student-announcement-priority-label">Priority</span>
                </header>
                <div id="importantAnnouncementList" class="student-announcement-priority-list" aria-live="polite"></div>
            </section>

            <div class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_300px]">
                <section class="admin-panel min-w-0 overflow-hidden">
                    <header class="student-announcement-panel-heading">
                        <div><h3>Announcement Directory</h3><p>Open a notice to read the full details and attachments.</p></div>
                        <span class="student-announcement-demo-badge">Frontend sample data</span>
                    </header>

                    <div class="student-announcement-filter-bar">
                        <label class="student-announcement-search">
                            <span class="sr-only">Search title, category, department, or content</span>
                            <img src="../icons/search-rounded.svg" alt="" aria-hidden="true">
                            <input id="announcementSearch" type="search" placeholder="Search title, category, department, or content">
                        </label>
                        <label><span class="sr-only">Filter by category</span><select id="announcementCategoryFilter" aria-label="Filter by category"><option value="">All categories</option></select></label>
                        <label><span class="sr-only">Filter by read status</span><select id="announcementReadFilter" aria-label="Filter by read status"><option value="">Read and unread</option><option value="unread">Unread</option><option value="read">Read</option></select></label>
                        <label><span class="sr-only">Filter by month</span><select id="announcementMonthFilter" aria-label="Filter by month"><option value="">All months</option></select></label>
                        <button id="clearAnnouncementFilters" class="admin-filter-button" type="button">Clear Filters</button>
                    </div>

                    <div id="announcementList" class="student-announcement-list divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]" aria-live="polite"></div>
                    <div class="flex items-center justify-between gap-3 border-t border-[#e2e8ec] px-4 py-3">
                        <p id="announcementResultCount" class="text-[9px] text-[#89949b]" aria-live="polite"></p>
                        <nav id="announcementPagination" class="admin-pagination" aria-label="Announcement pages"></nav>
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden" aria-labelledby="upcomingAnnouncementsHeading">
                        <header class="px-4 py-3.5"><h3 id="upcomingAnnouncementsHeading" class="text-[15px] font-semibold">Upcoming</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Nearest event and notice dates</p></header>
                        <div id="upcomingAnnouncementList" class="student-announcement-upcoming-list border-t border-[#e2e8ec]" aria-live="polite"></div>
                    </section>
                    <section class="student-announcement-demo-note">
                        <span aria-hidden="true">i</span>
                        <p>Announcements and read states are frontend demonstrations for this student profile. Nothing is sent to or stored on a server.</p>
                    </section>
                </aside>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="dashboard.php" class="hover:text-[#234b67]">Student Dashboard</a><a href="schedule.php" class="hover:text-[#234b67]">My Schedule</a></nav>
            <span>System Version: v1.0</span>
        </footer>
    </div>

    <dialog class="schedule-modal student-announcement-dialog" id="announcementDetailsModal" aria-labelledby="announcementDetailsTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="announcementDetailsClose" aria-label="Close announcement details">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/announcement-megaphone.svg" alt="" width="22" height="22"></span><div><h2 id="announcementDetailsTitle">Announcement Details</h2><p id="announcementDetailsSubtitle">Read-only institute notice.</p></div></header>
            <div id="announcementDetails" class="schedule-details-grid student-announcement-details"></div>
            <div class="schedule-actions"><button id="closeAnnouncementDetails" class="schedule-cancel" type="button">Close</button></div>
        </div>
    </dialog>
    <div id="announcementToast" class="student-page-toast hidden" role="status" aria-live="polite"></div>
</body>
</html>
