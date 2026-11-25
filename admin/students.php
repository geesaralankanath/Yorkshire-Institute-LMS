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

$students = [];
$programmes = [
    ['programme' => 'Business Management'],
    ['programme' => 'Computer Science'],
    ['programme' => 'Economics'],
    ['programme' => 'Leadership Studies'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students | Yorkshire Administration</title>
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
            <a href="students.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/user.svg" alt="" aria-hidden="true">Students</a>
            <a href="faculty.php" class="admin-nav-link"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">Faculty</a>
            <a href="courses.php" class="admin-nav-link"><img src="../icons/book-outline.svg" alt="" aria-hidden="true">Courses</a>
            <a href="class_schedule.php" class="admin-nav-link"><img src="../icons/schedule.svg" alt="" aria-hidden="true">Class Schedule</a>
            <a href="attendance.php" class="admin-nav-link"><img src="../icons/check-correct.svg" alt="" aria-hidden="true">Attendance</a>
            <a href="examinations.php" class="admin-nav-link"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true">Examinations</a>
            <a href="finance.php" class="admin-nav-link"><img src="../icons/payment-16-regular.svg" alt="" aria-hidden="true">Finance</a>
            <a href="announcements.php" class="admin-nav-link"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true">Announcements</a>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">Student Management</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block">
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                    <input id="headerStudentSearch" type="search" placeholder="Search students..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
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
                        <a href="#" class="admin-notification-item"><span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]">1</span><span><strong>New student application</strong><small>Amaya Mitchell submitted an admission application.</small></span></a>
                        <a href="#" class="admin-notification-item"><span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]">2</span><span><strong>Pending admission review</strong><small>Three applications need administrative review.</small></span></a>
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
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">STUDENT DIRECTORY</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Students</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Manage student profiles, enrolments, and account status.</p>
                </div>
                <button class="quick-action-button" type="button" id="addStudentButton">
                    <span class="text-[16px] leading-none" aria-hidden="true">+</span>
                    Add Student
                </button>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Student summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TOTAL STUDENTS</p><strong id="totalStudentsStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">12</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">All registered students</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ACTIVE</p><strong id="activeStudentsStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">8</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Active student accounts</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">PENDING REVIEW</p><strong id="pendingStudentsStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">2</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/list-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Applications and changes</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">NEW THIS MONTH</p><strong id="newStudentsStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">4</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">November admissions</div></article>
            </section>

            <section class="admin-panel mt-5 overflow-hidden">
                <div class="admin-student-toolbar">
                    <label class="admin-table-search">
                        <img src="../icons/search-rounded.svg" alt="" aria-hidden="true">
                        <input id="studentTableSearch" type="search" placeholder="Search name, ID, or email">
                    </label>
                    <div class="admin-table-filters">
                        <select id="programFilter" aria-label="Filter by programme">
                            <option value="">All programmes</option>
                            <?php foreach ($programmes as $programme): ?>
                                <option value="<?= htmlspecialchars($programme['programme'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($programme['programme'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select id="statusFilter" aria-label="Filter by status">
                            <option value="">All statuses</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="pending">Pending</option>
                            <option value="review">Review</option>
                        </select>
                        <button class="admin-filter-button" type="button" id="clearStudentFilters">Clear</button>
                    </div>
                </div>

                <div class="overflow-x-auto border-t border-[#e2e8ec]">
                    <table class="admin-student-table admin-directory-table">
                        <thead>
                            <tr>
                                <th>Student</th><th>Student ID</th><th>Programme</th><th>Year</th><th>Registered</th><th>Status</th><th><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody id="studentTableBody">
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-3 border-t border-[#e2e8ec] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p id="studentResultCount" class="text-[9px] text-[#89949b]">
                        <?= count($students) > 0
                            ? 'Showing 1–' . count($students) . ' of ' . count($students) . ' students'
                            : 'No students found' ?>
                    </p>
                    <nav id="studentPagination" class="admin-pagination" aria-label="Student table pages"></nav>
                </div>
            </section>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="#" class="hover:text-[#234b67]">System Help</a><a href="#" class="hover:text-[#234b67]">Privacy Policy</a><a href="#" class="hover:text-[#234b67]">Audit Log</a></nav>
            <span>System Version: v1.0</span>
        </footer>
    </div>

    <dialog class="add-student-modal" id="addStudentModal" aria-labelledby="addStudentModalTitle">
        <div class="add-student-modal-content">
            <button class="add-student-modal-close" id="addStudentModalClose" type="button" aria-label="Close add student form">&times;</button>
            <header class="add-student-modal-header">
                <span class="add-student-modal-icon" aria-hidden="true">
                    <img src="../icons/user.svg" alt="" width="22" height="22">
                </span>
                <div>
                    <h2 id="addStudentModalTitle">Add Student</h2>
                    <p>Create a new student profile and LMS account.</p>
                </div>
            </header>

            <form id="addStudentForm" novalidate>
                <div class="add-student-grid">
                    <label>
                        <span>Student Name <b aria-hidden="true">*</b></span>
                        <input name="name" type="text" autocomplete="name" maxlength="100" placeholder="Full student name" required>
                    </label>
                    <label>
                        <span>Email <b aria-hidden="true">*</b></span>
                        <input name="email" type="email" autocomplete="email" maxlength="150" placeholder="student@yorkshire.edu" required>
                    </label>
                    <label>
                        <span>Phone <b aria-hidden="true">*</b></span>
                        <input name="phone" type="tel" autocomplete="tel" maxlength="20" placeholder="+94 70 000 0000" required>
                    </label>
                    <label>
                        <span>Programme <b aria-hidden="true">*</b></span>
                        <select name="programme" required>
                            <option value="">Select programme</option>
                            <?php foreach ($programmes as $programme): ?>
                                <option value="<?= htmlspecialchars($programme['programme'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($programme['programme'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                            <?php if (empty($programmes)): ?>
                                <option value="Business Management">Business Management</option>
                                <option value="Computer Science">Computer Science</option>
                                <option value="Economics">Economics</option>
                                <option value="Leadership Studies">Leadership Studies</option>
                            <?php endif; ?>
                        </select>
                    </label>
                    <label>
                        <span>Academic Year <b aria-hidden="true">*</b></span>
                        <select name="academic_year" required>
                            <option value="">Select year</option>
                            <option value="Year 1">Year 1</option>
                            <option value="Year 2">Year 2</option>
                            <option value="Year 3">Year 3</option>
                            <option value="Year 4">Year 4</option>
                        </select>
                    </label>
                    <label>
                        <span>Password <b aria-hidden="true">*</b></span>
                        <input name="password" type="password" autocomplete="new-password" minlength="8" maxlength="100" placeholder="Minimum 8 characters" required>
                    </label>
                    <label>
                        <span>Status <b aria-hidden="true">*</b></span>
                        <select name="status" required>
                            <option value="">Select status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="pending">Pending</option>
                            <option value="review">Review</option>
                        </select>
                    </label>
                </div>
                <p class="add-student-feedback" id="addStudentFeedback" role="status" aria-live="polite"></p>
                <div class="add-student-actions">
                    <button id="cancelAddStudent" class="add-student-cancel" type="button">Cancel</button>
                    <button id="saveAddStudent" class="add-student-save" type="submit">Save Student</button>
                </div>
            </form>
        </div>
    </dialog>

    <dialog class="add-student-modal" id="viewStudentModal" aria-labelledby="viewStudentModalTitle">
        <div class="add-student-modal-content">
            <button class="add-student-modal-close" id="viewStudentModalClose" type="button" aria-label="Close student details">&times;</button>
            <header class="add-student-modal-header">
                <span class="add-student-modal-icon" aria-hidden="true"><img src="../icons/user.svg" alt="" width="22" height="22"></span>
                <div>
                    <h2 id="viewStudentModalTitle">Student Details</h2>
                    <p>Complete student profile information.</p>
                </div>
            </header>
            <div id="studentDetails" class="student-details-grid"></div>
            <div class="add-student-actions">
                <button id="closeViewStudent" class="add-student-cancel" type="button">Close</button>
            </div>
        </div>
    </dialog>

    <dialog class="add-student-modal" id="editStudentModal" aria-labelledby="editStudentModalTitle">
        <div class="add-student-modal-content">
            <button class="add-student-modal-close" id="editStudentModalClose" type="button" aria-label="Close edit student form">&times;</button>
            <header class="add-student-modal-header">
                <span class="add-student-modal-icon" aria-hidden="true"><img src="../icons/user.svg" alt="" width="22" height="22"></span>
                <div>
                    <h2 id="editStudentModalTitle">Edit Student</h2>
                    <p>Update the selected student's profile.</p>
                </div>
            </header>
            <form id="editStudentForm" novalidate>
                <input name="student_number" type="hidden">
                <div class="add-student-grid">
                    <label><span>Student Name <b aria-hidden="true">*</b></span><input name="name" type="text" maxlength="100" required></label>
                    <label><span>Email <b aria-hidden="true">*</b></span><input name="email" type="email" maxlength="150" required></label>
                    <label><span>Phone <b aria-hidden="true">*</b></span><input name="phone" type="tel" maxlength="20" required></label>
                    <label>
                        <span>Programme <b aria-hidden="true">*</b></span>
                        <select name="programme" required>
                            <option value="">Select programme</option>
                            <?php foreach ($programmes as $programme): ?>
                                <option value="<?= htmlspecialchars($programme['programme'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($programme['programme'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        <span>Academic Year <b aria-hidden="true">*</b></span>
                        <select name="academic_year" required>
                            <option value="">Select year</option>
                            <option value="Year 1">Year 1</option>
                            <option value="Year 2">Year 2</option>
                            <option value="Year 3">Year 3</option>
                            <option value="Year 4">Year 4</option>
                        </select>
                    </label>
                    <label><span>New Password</span><input name="password" type="password" minlength="8" maxlength="100" placeholder="Leave blank to keep current"></label>
                    <label>
                        <span>Status <b aria-hidden="true">*</b></span>
                        <select name="status" required>
                            <option value="">Select status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="pending">Pending</option>
                            <option value="review">Review</option>
                        </select>
                    </label>
                </div>
                <p class="add-student-feedback" id="editStudentFeedback" role="status" aria-live="polite"></p>
                <div class="add-student-actions">
                    <button id="cancelEditStudent" class="add-student-cancel" type="button">Cancel</button>
                    <button id="saveEditStudent" class="add-student-save" type="submit">Save Changes</button>
                </div>
            </form>
        </div>
    </dialog>

    <dialog class="add-student-modal" id="deleteStudentModal" aria-labelledby="deleteStudentModalTitle">
        <div class="add-student-modal-content">
            <button class="add-student-modal-close" id="deleteStudentModalClose" type="button" aria-label="Close delete confirmation">&times;</button>
            <header class="add-student-modal-header">
                <span class="add-student-modal-icon delete-student-icon" aria-hidden="true">&times;</span>
                <div>
                    <h2 id="deleteStudentModalTitle">Delete Student</h2>
                    <p id="deleteStudentMessage">This action permanently removes the student account.</p>
                </div>
            </header>
            <p class="add-student-feedback" id="deleteStudentFeedback" role="status" aria-live="polite"></p>
            <div class="add-student-actions">
                <button id="cancelDeleteStudent" class="add-student-cancel" type="button">Cancel</button>
                <button id="confirmDeleteStudent" class="add-student-save is-delete" type="button">Delete Student</button>
            </div>
        </div>
    </dialog>

    <div id="studentPageToast" class="student-page-toast hidden" role="status" aria-live="polite"></div>
</body>
</html>
