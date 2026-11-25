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

$summaryCards = [
    ['label' => 'Total Students', 'value' => '2,846', 'change' => '+8.2%', 'detail' => 'Compared with last month', 'tone' => 'navy', 'icon' => 'users'],
    ['label' => 'Active Faculty', 'value' => '186', 'change' => '+3.1%', 'detail' => '12 departments', 'tone' => 'gold', 'icon' => 'faculty'],
    ['label' => 'Active Courses', 'value' => '142', 'change' => '+5', 'detail' => 'Across 9 programmes', 'tone' => 'blue', 'icon' => 'courses'],
    ['label' => 'Monthly Revenue', 'value' => '$284K', 'change' => '+12.4%', 'detail' => 'Collection rate 92%', 'tone' => 'green', 'icon' => 'revenue'],
];

$recentStudents = [
    ['initials' => 'AM', 'name' => 'Amaya Mitchell', 'id' => 'ST-2846', 'program' => 'Business Management', 'date' => 'Nov 19, 2026', 'status' => 'Active'],
    ['initials' => 'DR', 'name' => 'Daniel Roberts', 'id' => 'ST-2845', 'program' => 'Computer Science', 'date' => 'Nov 18, 2026', 'status' => 'Pending'],
    ['initials' => 'SN', 'name' => 'Sophie Nguyen', 'id' => 'ST-2844', 'program' => 'Economics', 'date' => 'Nov 18, 2026', 'status' => 'Active'],
    ['initials' => 'JL', 'name' => 'James Lewis', 'id' => 'ST-2843', 'program' => 'Leadership Studies', 'date' => 'Nov 17, 2026', 'status' => 'Review'],
];

$events = [
    ['month' => 'NOV', 'day' => '21', 'title' => 'Faculty Council Meeting', 'meta' => '10:00 AM  •  Conference Hall A'],
    ['month' => 'NOV', 'day' => '23', 'title' => 'Semester Examination Board', 'meta' => '09:30 AM  •  Examination Centre'],
    ['month' => 'NOV', 'day' => '25', 'title' => 'Career & Industry Fair', 'meta' => '11:00 AM  •  Main Auditorium'],
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Yorkshire Institute</title>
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
            <a href="index.php" class="admin-nav-link is-active" aria-current="page">
                <img src="../icons/dashboard.svg" alt="" aria-hidden="true">
                Dashboard
            </a>
            <a href="students.php" class="admin-nav-link">
                <img src="../icons/user.svg" alt="" aria-hidden="true">
                Students
            </a>
            <a href="faculty.php" class="admin-nav-link">
                <img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">
                Faculty
            </a>
            <a href="courses.php" class="admin-nav-link">
                <img src="../icons/book-outline.svg" alt="" aria-hidden="true">
                Courses
            </a>
            <a href="class_schedule.php" class="admin-nav-link">
                <img src="../icons/schedule.svg" alt="" aria-hidden="true">
                Class Schedule
            </a>
            <a href="attendance.php" class="admin-nav-link">
                <img src="../icons/check-correct.svg" alt="" aria-hidden="true">
                Attendance
            </a>
            <a href="examinations.php" class="admin-nav-link">
                <img src="../icons/assignment-outline.svg" alt="" aria-hidden="true">
                Examinations
            </a>
            <a href="finance.php" class="admin-nav-link">
                <img src="../icons/payment-16-regular.svg" alt="" aria-hidden="true">
                Finance
            </a>
            <a href="announcements.php" class="admin-nav-link">
                <img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true">
                Announcements
            </a>
            <a href="settings.php" class="admin-nav-link">
                <img src="../icons/dots-three-vertical-bold.svg" alt="" aria-hidden="true">
                Settings
            </a>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">Administration Dashboard</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block" id="dashboardGlobalSearchWrap">
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                    <input id="dashboardGlobalSearch" type="search" placeholder="Search students, faculty, courses..." autocomplete="off" class="h-9 w-72 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
                    <div id="dashboardSearchResults" class="hidden"></div>
                </label>

                <div class="relative">
                    <button id="adminNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="adminNotificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                        <span class="absolute right-1.5 top-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span>
                    </button>
                    <div id="adminNotificationPanel" class="admin-popover absolute right-0 top-full mt-2 hidden w-80" role="region" aria-label="Notifications">
                        <div class="flex items-center justify-between border-b border-[#dde5e9] px-4 py-3">
                            <h2 class="text-[12px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]">4 new</span>
                        </div>
                        <a href="#" class="admin-notification-item">
                            <span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]">1</span>
                            <span><strong>New student application</strong><small>Amaya Mitchell submitted an admission application.</small></span>
                        </a>
                        <a href="#" class="admin-notification-item">
                            <span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]">2</span>
                            <span><strong>Fee reconciliation required</strong><small>Four transactions need administrative review.</small></span>
                        </a>
                        <a href="#" class="admin-notification-item">
                            <span class="admin-notification-icon bg-[#edf7f1] text-[#397050]">3</span>
                            <span><strong>Attendance report ready</strong><small>October attendance summary is available.</small></span>
                        </a>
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
                    <p id="dashboardDateGreeting" class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]"></p>
                    <h2 id="dashboardGreeting" class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]"></h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Here is today's institutional overview.</p>
                </div>
                <div class="relative">
                    <button class="quick-action-button" type="button" id="adminQuickAction" aria-expanded="false" aria-controls="dashboardQuickActions">
                        <span class="text-[16px] leading-none" aria-hidden="true">+</span>
                        Add New
                    </button>
                    <div id="dashboardQuickActions" class="admin-popover dashboard-quick-actions hidden" role="menu">
                        <button type="button" data-action="student" role="menuitem">Add Student</button>
                        <button type="button" data-action="faculty" role="menuitem">Add Faculty</button>
                        <button type="button" data-action="course" role="menuitem">Add Course</button>
                        <button type="button" data-action="schedule" role="menuitem">Schedule Class</button>
                        <button type="button" data-action="exam" role="menuitem">Schedule Exam</button>
                        <button type="button" data-action="payment" role="menuitem">Record Payment</button>
                        <button type="button" data-action="announcement" role="menuitem">New Announcement</button>
                    </div>
                </div>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Institution summary">
                <?php foreach ($summaryCards as $card): ?>
                    <article class="admin-summary-card">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]"><?= htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8') ?></p>
                                <strong class="mt-2 block text-[24px] leading-none tracking-[-.7px] text-[#263842]"><?= htmlspecialchars($card['value'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <span class="admin-summary-icon tone-<?= htmlspecialchars($card['tone'], ENT_QUOTES, 'UTF-8') ?>">
                                <?php if ($card['icon'] === 'users'): ?>
                                    <img src="../icons/user.svg" alt="" aria-hidden="true">
                                <?php elseif ($card['icon'] === 'faculty'): ?>
                                    <img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">
                                <?php elseif ($card['icon'] === 'courses'): ?>
                                    <img src="../icons/book-outline.svg" alt="" aria-hidden="true">
                                <?php else: ?>
                                    <img src="../icons/payment-16-regular.svg" alt="" aria-hidden="true">
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="mt-4 flex items-end justify-between gap-2 border-t border-[#e6ecef] pt-3">
                            <span class="text-[9px] text-[#87939a]"><?= htmlspecialchars($card['detail'], ENT_QUOTES, 'UTF-8') ?></span>
                            <strong class="text-[9px] text-[#3d8460]"><?= htmlspecialchars($card['change'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_330px]">
                <div class="min-w-0 space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="flex items-center justify-between px-4 py-3.5">
                            <div>
                                <h3 class="text-[15px] font-semibold">Institution Growth</h3>
                                <p class="mt-0.5 text-[10px] text-[#89949b]">Student enrollment over the last 12 months</p>
                            </div>
                            <select id="growthRange" class="admin-select" aria-label="Institution growth period">
                                <option value="12">Last 12 months</option>
                                <option value="6">Last 6 months</option>
                                <option value="3">Last 3 months</option>
                            </select>
                        </header>
                        <div class="border-t border-[#e2e8ec] px-4 pb-4 pt-3">
                            <div class="mb-2 flex items-center justify-between">
                                <div>
                                    <strong class="text-[20px] tracking-[-.5px]">2,846</strong>
                                    <span class="ml-2 text-[9px] font-semibold text-[#3d8460]">+8.2%</span>
                                </div>
                                <div class="flex items-center gap-4 text-[9px] text-[#7d8991]">
                                    <span class="flex items-center gap-1.5"><i class="size-2 rounded-full bg-[#315d78]"></i>Students</span>
                                    <span class="flex items-center gap-1.5"><i class="size-2 rounded-full bg-[#d8ae4a]"></i>Retention</span>
                                </div>
                            </div>
                            <div class="admin-chart" role="img" aria-label="Enrollment trend chart">
                                <div class="admin-chart-grid"></div>
                                <svg id="growthChartSvg" viewBox="0 0 720 210" preserveAspectRatio="none" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="adminChartFill" x1="0" x2="0" y1="0" y2="1">
                                            <stop offset="0%" stop-color="#315d78" stop-opacity=".20"/>
                                            <stop offset="100%" stop-color="#315d78" stop-opacity=".02"/>
                                        </linearGradient>
                                    </defs>
                                    <path id="growthStudentFill" d="M0 176 C55 168 85 150 120 154 C165 158 180 118 240 128 C300 138 315 108 360 112 C405 116 430 84 480 92 C530 100 555 72 600 78 C650 84 675 48 720 54 L720 210 L0 210 Z" fill="url(#adminChartFill)"/>
                                    <path id="growthStudentLine" d="M0 176 C55 168 85 150 120 154 C165 158 180 118 240 128 C300 138 315 108 360 112 C405 116 430 84 480 92 C530 100 555 72 600 78 C650 84 675 48 720 54" fill="none" stroke="#315d78" stroke-width="3" stroke-linecap="round"/>
                                    <path id="growthRetentionLine" d="M0 190 C70 184 100 170 150 174 C210 178 250 146 310 154 C370 162 410 138 470 142 C530 146 580 126 630 132 C675 136 700 118 720 120" fill="none" stroke="#d8ae4a" stroke-width="2" stroke-dasharray="6 7" stroke-linecap="round"/>
                                </svg>
                                <div id="growthChartLabels" class="admin-chart-labels">
                                    <span>Dec</span><span>Jan</span><span>Feb</span><span>Mar</span><span>Apr</span><span>May</span><span>Jun</span><span>Jul</span><span>Aug</span><span>Sep</span><span>Oct</span><span>Nov</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="admin-panel overflow-hidden">
                        <header class="flex items-center justify-between px-4 py-3.5">
                            <div>
                                <h3 class="text-[15px] font-semibold">Recent Student Admissions</h3>
                                <p class="mt-0.5 text-[10px] text-[#89949b]">Latest applications and registration activity</p>
                            </div>
                            <a href="students.php" class="text-[9px] font-semibold text-[#35536a] hover:underline">View All Students</a>
                        </header>
                        <div class="overflow-x-auto border-t border-[#e2e8ec]">
                            <table class="admin-student-table">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Programme</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentStudents as $student): ?>
                                        <tr>
                                            <td>
                                                <div class="flex items-center gap-2.5">
                                                    <span class="admin-avatar"><?= htmlspecialchars($student['initials'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <span><strong><?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8') ?></small></span>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($student['program'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($student['date'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><span class="admin-status status-<?= strtolower($student['status']) ?>"><?= htmlspecialchars($student['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td>
                                                <div class="dashboard-admission-action">
                                                    <button class="admin-row-action dashboard-admission-menu-button" type="button" data-student-id="<?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8') ?>" aria-expanded="false" aria-label="Actions for <?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?>">•••</button>
                                                    <div class="dashboard-admission-menu hidden" role="menu">
                                                        <button type="button" data-action="view" role="menuitem">View Student</button>
                                                        <button type="button" data-action="edit" role="menuitem">Edit Student</button>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="grid gap-4 md:grid-cols-3">
                        <button class="admin-quick-card text-left" type="button" data-dashboard-card="student">
                            <span class="admin-quick-icon"><img src="../icons/user.svg" alt="" aria-hidden="true"></span>
                            <div><strong>Add Student</strong><p>Register a new student</p></div>
                        </button>
                        <button class="admin-quick-card text-left" type="button" data-dashboard-card="faculty">
                            <span class="admin-quick-icon"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true"></span>
                            <div><strong>Add Faculty</strong><p>Create a faculty account</p></div>
                        </button>
                        <button class="admin-quick-card text-left" type="button" data-dashboard-card="announcement">
                            <span class="admin-quick-icon"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span>
                            <div><strong>New Announcement</strong><p>Publish an institute update</p></div>
                        </button>
                    </section>
                </div>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="flex items-center justify-between px-4 py-3.5">
                            <div>
                                <h3 class="text-[15px] font-semibold">Upcoming Schedule</h3>
                                <p class="mt-0.5 text-[10px] text-[#89949b]">Important institutional events</p>
                            </div>
                            <a href="class_schedule.php" class="text-[9px] font-semibold text-[#35536a] hover:underline">View Calendar</a>
                        </header>
                        <div class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]">
                            <?php foreach ($events as $event): ?>
                                <a href="class_schedule.php" class="dashboard-schedule-item flex items-center gap-3 px-4 py-3.5">
                                    <div class="admin-event-date"><small><?= htmlspecialchars($event['month'], ENT_QUOTES, 'UTF-8') ?></small><strong><?= htmlspecialchars($event['day'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                    <div class="min-w-0">
                                        <h4 class="truncate text-[11px] font-semibold"><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></h4>
                                        <p class="mt-1 text-[9px] leading-[1.4] text-[#89949b]"><?= htmlspecialchars($event['meta'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section class="admin-panel overflow-hidden" id="dashboardFeeCollection">
                        <header class="px-4 py-3.5">
                            <h3 class="text-[15px] font-semibold">Fee Collection</h3>
                            <p id="dashboardFeeMonth" class="mt-0.5 text-[10px] text-[#89949b]">November 2026</p>
                        </header>
                        <div class="border-t border-[#e2e8ec] p-4">
                            <div class="flex items-end justify-between">
                                <div><small class="block text-[8px] font-bold tracking-[.45px] text-[#89949b]">COLLECTED</small><strong id="dashboardFeeCollected" class="mt-1 block text-[22px]">$284,650</strong></div>
                                <span id="dashboardFeePercent" class="rounded-full bg-[#edf7f1] px-2 py-1 text-[9px] font-bold text-[#397050]">92%</span>
                            </div>
                            <div class="mt-4 h-2 overflow-hidden rounded-full bg-[#e7ecef]">
                                <div id="dashboardFeeProgress" class="h-full rounded-full bg-[#315d78]" style="width:92%"></div>
                            </div>
                            <div class="mt-3 flex justify-between text-[9px] text-[#89949b]">
                                <span id="dashboardFeeTarget">Target: $310,000</span>
                                <strong id="dashboardFeeRemaining" class="text-[#65737d]">$25,350 remaining</strong>
                            </div>
                            <a class="admin-outline-button mt-4 w-full" href="finance.php" role="button">View Financial Reports</a>
                        </div>
                    </section>

                    <section class="admin-attention-panel">
                        <span class="admin-attention-icon">
                            <img src="../icons/tick-circle.svg" alt="" aria-hidden="true">
                        </span>
                        <div>
                            <strong>System Status: Operational</strong>
                            <p>All institute systems are running normally.</p>
                        </div>
                    </section>
                </aside>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap">
                <img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">
                Yorkshire Institute of Management
            </p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2">
                <a href="#" class="hover:text-[#234b67]">System Help</a>
                <a href="#" class="hover:text-[#234b67]">Privacy Policy</a>
                <a href="#" class="hover:text-[#234b67]">Audit Log</a>
            </nav>
            <span>System Version: v1.0</span>
        </footer>
    </div>
</body>

</html>
