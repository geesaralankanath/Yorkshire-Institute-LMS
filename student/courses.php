<?php
session_start();

$studentName = !empty($_SESSION['student_name']) ? trim((string) $_SESSION['student_name']) : 'Student Name';
$studentId = 'B-12345';

$courses = [
    ['category' => 'Management', 'title' => 'Management Theory & Organizational Behavior', 'lecturer' => 'Dr. Alistair Graham', 'lessons' => 24, 'activity' => '2 hours ago', 'progress' => 65, 'modules' => '15/24 Modules', 'status' => 'In Progress', 'type' => 'active', 'image' => 'course-cover-one'],
    ['category' => 'Economics', 'title' => 'Macroeconomic Analysis', 'lecturer' => 'Prof. Sarah Jenkins', 'lessons' => 18, 'activity' => 'Yesterday', 'progress' => 42, 'modules' => '7/18 Modules', 'status' => 'In Progress', 'type' => 'active', 'image' => 'course-cover-two'],
    ['category' => 'Leadership', 'title' => 'Leadership Development', 'lecturer' => 'James Worthington', 'lessons' => 12, 'activity' => '3 days ago', 'progress' => 88, 'modules' => '10/12 Modules', 'status' => 'In Progress', 'type' => 'active', 'image' => 'course-cover-three'],
    ['category' => 'Finance', 'title' => 'Corporate Finance & Risk', 'lecturer' => 'Dr. Michael Chan', 'lessons' => 20, 'activity' => '1 week ago', 'progress' => 15, 'modules' => '3/20 Modules', 'status' => 'In Progress', 'type' => 'active', 'image' => 'course-cover-four'],
    ['category' => 'Management', 'title' => 'Business Communication', 'lecturer' => 'Emma Thompson', 'lessons' => 10, 'activity' => 'Completed on Oct 12', 'progress' => 100, 'modules' => '10/10 Modules', 'status' => 'Completed', 'type' => 'completed', 'image' => 'course-cover-five'],
    ['category' => 'Marketing', 'title' => 'Strategic Marketing', 'lecturer' => 'Dr. Robert Vance', 'lessons' => 18, 'activity' => 'Not started', 'progress' => 0, 'modules' => '0/18 Modules', 'status' => 'Not Started', 'type' => 'active', 'image' => 'course-cover-six'],
];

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

<body class="dashboard-page min-h-screen min-w-80 font-sans text-[#20262c] antialiased">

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

                    <input type="search" placeholder="Search courses, assignments..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10 xl:w-72">

                </label>

                <div class="relative">
                    <button id="notificationButton" class="relative grid size-9 place-items-center rounded-lg text-[#52606b] transition hover:bg-[#e7eef3]" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="Notification Bell Icon" aria-hidden="true">
                        <span class="absolute top-1.5 right-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span>
                    </button>

                    <div id="notificationPanel" class="notification-panel absolute top-full right-0 z-40 mt-2 hidden w-80 overflow-hidden rounded-lg border border-[#d9e1e6] bg-white text-[#334653] shadow-lg" role="region" aria-label="Notifications">
                        <div class="notification-panel-header flex items-center justify-between border-b border-[#d9e1e6] px-3 py-2.5">
                            <h2 class="text-[11px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#eaf2f8] px-2 py-0.5 text-[8px] font-semibold text-[#35617e]">3 new</span>
                        </div>
                        <div class="notification-list max-h-60 overflow-y-auto">
                            <a href="#assignments" class="notification-item flex gap-2.5 px-3 py-3" role="menuitem">
                                <span class="mt-0.5 grid size-7 shrink-0 place-items-center rounded-full bg-[#d9e1e6] text-[#a66b00]">
                                    <img src="../icons/assignment-outline.svg" class="size-3.5" alt="Assignment Icon" aria-hidden="true">
                                </span>

                                <span class="min-w-0">
                                    <strong class="block text-[10px] font-semibold">Assignment due tomorrow</strong>
                                    <span class="mt-0.5 block text-[9px] leading-[1.4] text-[#7b8790]">Case Study: Market Entry is due at 12:00.</span>
                                    <small class="mt-1 block text-[8px] text-[#a0a9af]">Just now</small>
                                </span>
                            </a>

                            <a href="#announcements" class="notification-item flex gap-2.5 px-3 py-3" role="menuitem">
                                <span class="mt-0.5 grid size-7 shrink-0 place-items-center rounded-full bg-[#e8f3f8] text-[#2c6688]">
                                    <img src="../icons/announcement-megaphone.svg" class="size-3.5" alt="Announcement Icon" aria-hidden="true">
                                </span>
                                <span class="min-w-0">
                                    <strong class="block text-[10px] font-semibold">New campus announcement</strong>
                                    <span class="mt-0.5 block text-[9px] leading-[1.4] text-[#7b8790]">Library 24/7 access starts next week.</span>
                                    <small class="mt-1 block text-[8px] text-[#a0a9af]">2 hours ago</small>
                                </span>
                            </a>

                            <a href="#schedule" class="notification-item flex gap-2.5 px-3 py-3" role="menuitem">
                                <span class="mt-0.5 grid size-7 shrink-0 place-items-center rounded-full bg-[#eaf1ed] text-[#397050]">
                                    <img src="../icons/schedule.svg" class="size-3.5" alt="Schedule Icon" aria-hidden="true">
                                </span>
                                <span class="min-w-0">
                                    <strong class="block text-[10px] font-semibold">Class starts soon</strong>
                                    <span class="mt-0.5 block text-[9px] leading-[1.4] text-[#7b8790]">Mathematics For Computer Science begins at 14:00.</span>
                                    <small class="mt-1 block text-[8px] text-[#a0a9af]">Today</small>
                                </span>
                            </a>

                        </div>
                        <a href="#announcements" class="notification-panel-footer block border-t border-[#d9e1e6] px-3 py-2.5 text-center text-[9px] font-semibold text-[#35536a] transition hover:bg-[#f4f7f9]">
                            View all notifications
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
                        <a href="#settings" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">Settings</a>
                        <a href="#help" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">Help &amp; Support</a>
                        <div class="profile-menu-divider my-1"></div>
                        <a href="../transition.php?to=signin" class="profile-menu-signout block px-3 py-2 text-[10px]" role="menuitem">Sign Out</a>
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
                    <div><small class="text-[10px] font-bold tracking-[.5px] text-white/60">ACTIVE COURSES</small>
                        <strong class="mt-0.5 block text-[25px] leading-none">4</strong>
                    </div>
                </article>

                <article class="flex min-h-24 items-center gap-4 rounded-xl border border-[#d9e1e6] bg-white/60 px-5 panel-shadow">
                    <span class="grid size-10 place-items-center rounded-lg bg-[#edf2f4]">
                        <img src="../icons/check-correct.svg" class="size-5" alt="" aria-hidden="true"></span>
                    <div><small class="text-[10px] font-bold tracking-[.5px] text-[#84909a]">COMPLETED</small>
                        <strong class="mt-0.5 block text-[25px] leading-none">12</strong>
                    </div>
                </article>

                <article class="flex min-h-24 items-center gap-4 rounded-xl border border-[#d9e1e6] bg-white/60 px-5 panel-shadow">
                    <span class="grid size-10 place-items-center rounded-lg bg-[#fff4d2]">
                        <img src="../icons/schedule.svg" class="size-5" alt="" aria-hidden="true">
                    </span>
                    <div>
                        <small class="text-[10px] font-bold tracking-[.5px] text-[#84909a]">HOURS LEARNED</small>
                        <strong class="mt-0.5 block text-[25px] leading-none">148</strong>
                    </div>
                </article>
            </section>

            <section class="mt-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="inline-flex w-fit rounded-lg bg-[#e9eef2]/80 p-1 text-[9px]" role="tablist" aria-label="Course filters">
                    <button class="course-tab rounded-md bg-white px-4 py-2 font-semibold text-[#1e425c] shadow-sm" type="button" data-course-tab="all" aria-selected="true">All Courses</button>
                    <button class="course-tab rounded-md px-4 py-2 text-[#68747d]" type="button" data-course-tab="active" aria-selected="false">In Progress</button>
                    <button class="course-tab rounded-md px-4 py-2 text-[#68747d]" type="button" data-course-tab="completed" aria-selected="false">Completed</button>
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

            <section id="courseGrid" class="mt-5 grid gap-5 sm:grid-cols-2 xl:grid-cols-3" aria-live="polite">
                <?php foreach ($courses as $index => $course): ?>

                    <article class="course-card overflow-hidden rounded-xl border border-[#d7dfe5] bg-white/72 panel-shadow transition duration-200 hover:-translate-y-1 hover:shadow-lg" data-course-type="<?= htmlspecialchars($course['type'], ENT_QUOTES, 'UTF-8') ?>" data-course-name="<?= htmlspecialchars(strtolower($course['title'] . ' ' . $course['category'] . ' ' . $course['lecturer']), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="course-card-cover <?= htmlspecialchars($course['image'], ENT_QUOTES, 'UTF-8') ?> relative h-44 bg-cover">
                            <span class="absolute top-3 left-3 rounded bg-white/90 px-2 py-1 text-[8px] font-semibold text-[#4d5a63] shadow-sm">
                                <?= htmlspecialchars($course['status'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="absolute right-3 bottom-3 rounded bg-[#062d50]/90 px-2 py-1 text-[7px] font-bold tracking-[.45px] text-white">
                                <?= htmlspecialchars($course['category'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="course-card-body">
                            <div class="p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-[8px] font-bold tracking-[.55px] text-[#45627a]">
                                            <?= strtoupper(htmlspecialchars($course['category'], ENT_QUOTES, 'UTF-8')) ?>
                                        </p>
                                        <h2 class="mt-1 min-h-12 text-[17px] leading-[1.25] font-semibold tracking-[-.25px]">
                                            <?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </h2>
                                    </div>
                                    <button class="mt-1 text-lg leading-none text-[#76818a]" type="button" aria-label="Course options">
                                        <img src="../icons/dots-three-vertical-bold.svg" class="size-4" alt="More Options Icon" aria-hidden="true">
                                    </button>
                                </div>

                                <div class="course-meta mt-3 text-[10px] text-[#77838c]">
                                    <span>
                                        <img src="../icons/book-outline.svg" class="size-3" alt="Lesson Icon" aria-hidden="true">
                                        <span><?= (int) $course['lessons'] ?> Lessons</span>
                                    </span>
                                    <span>
                                        <img src="../icons/time-line.svg" class="size-3" alt="time Icon" aria-hidden="true">
                                        <span><?= htmlspecialchars($course['activity'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </span>
                                </div>

                                <div class="mt-4 flex items-center justify-between text-[10px]">
                                    <strong><?= (int) $course['progress'] ?>% Complete</strong>
                                    <span class="text-[#7b8790]"><?= htmlspecialchars($course['modules'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>

                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[#dfe6eb]">
                                    <div class="h-full rounded-full bg-[#146da9]" style="width: <?= (int) $course['progress'] ?>%"></div>
                                </div>

                            </div>

                            <!--card footer-->
                            <footer class="flex items-center border-t border-[#dce3e8] px-4 py-3">
                                <span class="grid size-7 place-items-center rounded-full bg-[#e8eef2] text-[#234b64]">
                                    <img src="../icons/lecture.svg" class="size-3" alt="Lecturer Icon" aria-hidden="true">
                                </span>
                                <span class="ml-2 min-w-0 flex-1 truncate text-[10px] text-[#707c85]">
                                    <?= htmlspecialchars($course['lecturer'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <a href="#" class="text-[10px] font-semibold text-[#244f6b] hover:underline">
                                    <span>
                                        Continue <img src="../icons/arrow-right-2.svg" class="size-3.5 inline-block" alt="Next Icon" aria-hidden="true">
                                    </span>
                                </a>
                            </footer>

                        </div>
                    </article>
                <?php endforeach; ?>

            </section>

            <!-- empty state -->
            <p id="courseEmptyState" class="mt-8 hidden rounded-xl border border-dashed border-[#cbd7df] bg-white/55 p-10 text-center text-[12px] text-[#6d7b85]">No courses match your current search.</p>

            <section class="relative mt-8 overflow-hidden rounded-xl border border-[#d5e1e9] bg-[linear-gradient(120deg,#eaf5fb,#f6fbfd)] px-6 py-8 panel-shadow sm:px-8 sm:py-10">
                <div class="relative z-10 max-w-xl">
                    <h2 class="text-[20px] font-semibold text-[#214761]">Discover New Learning Paths</h2>
                    <p class="mt-2 text-[10px] leading-[1.55] text-[#617581]">Browse the Yorkshire Institute course catalog to find your next academic challenge. From executive management to specialized finance modules.</p>
                    
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="#" class="course-action course-action-primary rounded-md px-4 py-2.5 text-[9px] font-semibold">
                            View Catalog
                        </a>
                        <a href="#" class="course-action course-action-secondary rounded-md px-4 py-2.5 text-[9px] font-semibold">
                            Request New Course
                        </a>
                    </div>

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