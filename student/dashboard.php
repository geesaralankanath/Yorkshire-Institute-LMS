<?php
session_start();

$studentName = 'Student Name';
$studentId = 'B-12345';

if (!empty($_SESSION['student_name'])) {
    $studentName = trim((string) $_SESSION['student_name']);
}

$firstName = explode(' ', $studentName)[0] ?: 'Student';

$assignments = [
    ['title' => 'Case Study: Market Entry', 'course' => 'Business Management', 'due' => 'Tomorrow, 12:00', 'status' => 'Due Soon', 'urgent' => true],
    ['title' => 'Quantitative Analysis HW4', 'course' => 'MCS II', 'due' => 'Oct 24, 2026', 'status' => 'Submitted', 'urgent' => false],
    ['title' => 'Leadership Ethics Essay', 'course' => 'EMP', 'due' => 'Oct 28, 2026', 'status' => 'Pending', 'urgent' => false],
];

$courses = [
    ['code' => 'MGT401', 'title' => 'Management Theory', 'lecturer' => 'Dr. Alice Varrow', 'progress' => 65, 'image' => 'course-management'],
    ['code' => 'ECON202', 'title' => 'Macroeconomics', 'lecturer' => 'Prof. Robert Henderson', 'progress' => 42, 'image' => 'course-economics'],
    ['code' => 'LEAD305', 'title' => 'Leadership Dev', 'lecturer' => 'Dr. Marcus Thorne', 'progress' => 88, 'image' => 'course-leadership'],
];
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

<body class="dashboard-page min-h-screen min-w-80 font-sans text-[#20262c] antialiased">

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
        </header>

        <main class="dashboard-scrollbar px-4 py-5 sm:px-6 lg:px-7">
            <section class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>

                    <h2 class="text-[25px] leading-tight font-semibold tracking-[-.7px] text-[#25313a]">
                        Welcome back, <?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>
                    </h2>

                    <p class="mt-1 text-[11px] text-[#75818a]">You have
                        <strong class="font-semibold text-[#405666]">3 assignments</strong>due this week. Stay focused!
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <div class="flex min-w-[145px] items-center gap-2 rounded-lg border border-[#d9e1e6] bg-white/70 px-3 py-2 panel-shadow">

                        <span class="grid size-10 place-items-center rounded-full bg-[#e5eef4] text-[#173e5b]">
                            <img src="../icons/grad-cap-filled.svg" class="size-5" alt="Graduate Icon" aria-hidden="true">
                        </span>

                        <span>
                            <small class="block text-[7px] font-bold tracking-[.4px] text-[#84909a]">
                                ACADEMIC STANDING
                            </small>
                            <strong class="text-[10px]">
                                Excellent (GPA 3.8)
                            </strong>
                        </span>
                    </div>

                    <div class="flex min-w-[145px] items-center gap-2 rounded-lg border border-[#d9e1e6] bg-white/70 px-3 py-2 panel-shadow">

                        <span class="grid size-10 place-items-center rounded-full bg-[#e5eef4] text-[#173e5b]">
                            <img src="../icons/tick-circle.svg" class="size-5" alt="Tick Icon" aria-hidden="true">
                        </span>

                        <span>
                            <small class="block text-[7px] font-bold tracking-[.4px] text-[#84909a]">
                                REGISTRATION STATUS
                            </small>
                            <strong class="text-[10px]">
                                2026/2027 Active
                            </strong>
                        </span>

                    </div>
                </div>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_330px]">
                <div class="min-w-0 space-y-5">
                    <section id="schedule" class="grid gap-4 md:grid-cols-2">
                        <article class="rounded-xl border border-[#d9e1e6] bg-white/65 p-4 panel-shadow">
                            <div class="flex items-start justify-between">

                                <div>
                                    <p class="text-[12px] font-bold tracking-[.6px] text-[#6d7780]">UP NEXT</p>
                                    <h3 class="mt-1 text-[11px] font-semibold">Mathematics For Computer Science</h3>

                                </div>

                                <img src="../icons/time-line.svg" class="size-4 text-[#6d7780]" alt="Clock Icon" aria-hidden="true">

                            </div>

                            <div class="mt-3 space-y-2 text-[11px] text-[#65717a]">
                                <p class="flex items-center gap-2">
                                    <img src="../icons/time-fill.svg" alt="Time">
                                    <strong class="font-semibold text-[#364c5c]">Starts in 45 minutes (14:00 PM)</strong>
                                </p>

                                <p class="flex items-center gap-2">
                                    <span>
                                        <img src="../icons/location-fill.svg" alt="Location">
                                    </span>Room 111, Building ABC (Main Campus)
                                </p>

                                <p class="flex items-center gap-2">
                                    <span>
                                        <img src="../icons/chalkboard-teacher.svg" alt="Instructor">
                                    </span>
                                    Prof. Lecturer Name
                                </p>
                            </div>
                            <button class="session-materials-button mt-4 flex h-8 w-full items-center justify-between rounded-md border border-[#d8e0e5] bg-white/70 px-3 text-[9px] font-semibold text-[#344b5a] transition hover:bg-white" type="button">
                                <span>View Session Materials</span>
                                <span><img src="../icons/arrow-right-2.svg" alt="Next"></span>
                            </button>

                        </article>

                        <article id="attendance" class="relative overflow-hidden rounded-xl bg-[#062d50] p-4 text-white panel-shadow">
                            <div class="absolute -top-8 -right-8 size-28 rounded-full border border-white/10"></div>
                            <div class="flex items-start justify-between">
                                <div>
                                    <p class="text-[13px] font-bold tracking-[1px]">ATTENDANCE</p>
                                    <p class="mt-1 text-[11px] text-white/70">95% Attendance Rate</p>
                                </div>

                                <img src="../icons/progress-check.svg" class="size-5 text-white/70" alt="Check Icon" aria-hidden="true">

                            </div>

                            <div class="mt-5 flex items-center justify-between text-[8px]">
                                <span>
                                    <p class="text-[10px]">Progress to Target (90%)</p>
                                </span>
                                <p class="text-[10px] font-bold">Excellent</p>
                            </div>

                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/15">
                                <div class="h-full w-[94.2%] rounded-full bg-[#e5b847]"></div>
                            </div>

                            <p class="mt-5 text-[9px] leading-[1.45] text-white/72">You have missed only 2 sessions this semester. Well done on your consistency.</p>
                            <a href="#" class="smooth-underline mt-5 block text-center text-[9px] font-semibold">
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
                            <a href="#" class="inline-flex shrink-0 items-center whitespace-nowrap text-[9px] font-semibold text-[#35536a] hover:underline">
                                <span class="inline-flex items-center gap-1 whitespace-nowrap">
                                    View All Assignments
                                </span>
                            </a>
                        </header>

                        <div class="divide-y divide-[#dfe5e9] border-t border-[#dfe5e9]">
                            <?php foreach ($assignments as $assignment): ?>
                                <article class="flex items-center gap-3 px-4 py-3 transition hover:bg-white/65">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-[#edf1f3] text-[#566570]">
                                        <img src="../icons/assignment-outline.svg" class="size-4" alt="Assignment Icon" aria-hidden="true">
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <h4 class="truncate text-[12px] font-semibold"><?= htmlspecialchars($assignment['title'], ENT_QUOTES, 'UTF-8') ?></h4>
                                        <p class="mt-1 truncate text-[10px] text-[#7d8891]"><?= htmlspecialchars($assignment['course'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>

                                    <div class="shrink-0 text-right">
                                        <strong class="block text-[10px] <?= $assignment['urgent'] ? 'text-[#d8444e]' : 'text-[#4f5a63]' ?>"><?= htmlspecialchars($assignment['due'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-[9px] <?= $assignment['urgent'] ? 'bg-[#fee8e9] text-[#d13c47]' : 'bg-[#edf1f3] text-[#69747d]' ?>"><?= htmlspecialchars($assignment['status'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>

                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section id="courses">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-[16px] font-semibold">Current Enrollments</h3>
                            <a href="#" class="text-[11px] font-semibold text-[#35536a] hover:underline">Browse All Courses</a>
                        </div>

                        <!-- display a list of the student's current courses -->

                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <?php foreach ($courses as $course): ?>
                                <article class="overflow-hidden rounded-xl border border-[#d9e1e6] bg-white/75 panel-shadow transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                                    <div class="<?= htmlspecialchars($course['image'], ENT_QUOTES, 'UTF-8') ?> relative h-28 bg-cover">
                                        <span class="absolute top-2 right-2 rounded bg-white/90 px-2 py-1 text-[7px] font-bold tracking-[.45px] text-[#334653] shadow-sm"><?= htmlspecialchars($course['code'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <div class="p-3">
                                        <h4 class="text-[14px] font-semibold"><?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?></h4>
                                        <p class="mt-1 text-[12px] text-[#7d8790]"><?= htmlspecialchars($course['lecturer'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <div class="mt-3 flex justify-between text-[11px] text-[#66727b]">
                                            <span>Course Progress</span>
                                            <strong><?= (int) $course['progress'] ?>%</strong>
                                        </div>

                                        <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-[#dfe6eb]">
                                            <div class="h-full rounded-full bg-[#1768aa]" style="width: <?= (int) $course['progress'] ?>%"></div>
                                        </div>
                                    </div>
                                </article>

                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section class="flex flex-col gap-3 rounded-xl border border-[#d7dfe5] bg-white/55 p-4 panel-shadow sm:flex-row sm:items-center">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-[#fff2c9] text-[#b27a00]">
                            <img src="../icons/star-line.svg" class="size-5" alt="Support Icon" aria-hidden="true">
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-[12px] font-semibold">Need Academic Support?</h3>
                            <p class="mt-1 text-[10px] text-[#77838c]">Our student advisors are available for virtual appointments daily from 9:00 AM - 5:00 PM.</p>
                        </div>
                        <button class="advisor-book-button h-8 shrink-0 rounded-md border border-[#6f8fa7] bg-white/80 px-4 text-[8px] font-semibold text-[#244b66] transition" type="button">
                            <span>Book an Advisor</span>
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

                            <article class="mt-3">
                                <h4 class="text-[12px] font-semibold">Library 24/7 Access starts next week</h4>
                                <p class="mt-1 text-[10px] leading-[1.5] text-[#7b868f]">Extended hours for the upcoming mid-term period are now available.</p>
                            </article>

                            <article class="mt-4">
                                <h4 class="text-[12px] font-semibold">Career Fair 2026! Register now</h4>
                                <p class="mt-1 text-[10px] leading-[1.5] text-[#7b868f]">Connect with over 50+ institutional partners.</p>
                            </article>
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
                            <p class="text-[10px] font-bold tracking-[.55px] text-[#af7a00]">TUITION PAYMENT PREVIEW</p>
                            <h3 class="mt-3 text-[16px] font-semibold">Tuition Balance</h3>
                            <div class="mt-4 flex items-end justify-between">
                                <span class="text-[9px] text-[#7b868e]">Pending Amount</span>
                                <strong class="text-[20px] tracking-[-.4px]">£1,270.00</strong>
                            </div>

                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[#e3e8eb]">
                                <div class="h-full w-[84%] rounded-full bg-[#385f7d]"></div>
                            </div>
                            <p class="mt-1 text-right text-[9px] text-[#9099a1]">84% of tuition paid</p>
                            <p class="mt-4 text-[8px] text-[#68747d] flex items-center gap-1">
                                <img src="../icons/time-line.svg" class="inline size-3" alt="Due Date">
                                Next instalment due: Dec 15, 2026
                            </p>
                            <a href="payments.php" class="pay-now-button mt-4 flex h-9 w-full items-center justify-center rounded-md text-[9px] font-semibold">
                                Pay Now &nbsp;
                                <img src="../icons/hand-money-outline.svg" class="ml-1 mg-1 inline size-[6px] items-center" alt="" aria-hidden="true">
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