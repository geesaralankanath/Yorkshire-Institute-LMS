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

$students = [
    ['initials' => 'AM', 'name' => 'Amaya Mitchell', 'id' => 'ST-2846', 'email' => 'amaya.mitchell@yorkshire.edu', 'program' => 'Business Management', 'year' => 'Year 3', 'date' => 'Nov 19, 2026', 'status' => 'Active'],
    ['initials' => 'DR', 'name' => 'Daniel Roberts', 'id' => 'ST-2845', 'email' => 'daniel.roberts@yorkshire.edu', 'program' => 'Computer Science', 'year' => 'Year 2', 'date' => 'Nov 18, 2026', 'status' => 'Pending'],
    ['initials' => 'SN', 'name' => 'Sophie Nguyen', 'id' => 'ST-2844', 'email' => 'sophie.nguyen@yorkshire.edu', 'program' => 'Economics', 'year' => 'Year 4', 'date' => 'Nov 18, 2026', 'status' => 'Active'],
    ['initials' => 'JL', 'name' => 'James Lewis', 'id' => 'ST-2843', 'email' => 'james.lewis@yorkshire.edu', 'program' => 'Leadership Studies', 'year' => 'Year 1', 'date' => 'Nov 17, 2026', 'status' => 'Review'],
    ['initials' => 'OP', 'name' => 'Olivia Parker', 'id' => 'ST-2842', 'email' => 'olivia.parker@yorkshire.edu', 'program' => 'Business Management', 'year' => 'Year 2', 'date' => 'Nov 16, 2026', 'status' => 'Active'],
    ['initials' => 'EW', 'name' => 'Ethan Williams', 'id' => 'ST-2841', 'email' => 'ethan.williams@yorkshire.edu', 'program' => 'Computer Science', 'year' => 'Year 3', 'date' => 'Nov 15, 2026', 'status' => 'Inactive'],
    ['initials' => 'IC', 'name' => 'Isabella Chen', 'id' => 'ST-2840', 'email' => 'isabella.chen@yorkshire.edu', 'program' => 'Economics', 'year' => 'Year 1', 'date' => 'Nov 14, 2026', 'status' => 'Active'],
    ['initials' => 'NB', 'name' => 'Noah Bennett', 'id' => 'ST-2839', 'email' => 'noah.bennett@yorkshire.edu', 'program' => 'Leadership Studies', 'year' => 'Year 2', 'date' => 'Nov 13, 2026', 'status' => 'Pending'],
];

$studentDirectoryError = '';
$programmes = [];
$intakes = [];
$academicStatuses = [];
$accountStatuses = [];
$studentFeedback = '';
$studentFeedbackIsError = false;
$studentFormValues = $_SESSION['add_student_form_values'] ?? [];
$openAddStudentDialog = !empty($_SESSION['open_add_student_dialog']);
unset($_SESSION['add_student_form_values'], $_SESSION['open_add_student_dialog']);

if (isset($_SESSION['add_student_feedback'])) {
    $studentFeedback = (string) $_SESSION['add_student_feedback']['message'];
    $studentFeedbackIsError = !empty($_SESSION['add_student_feedback']['is_error']);
    unset($_SESSION['add_student_feedback']);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

try {
    require_once __DIR__ . '/../config/connection.php';

    $programmeResults = Database::search('SELECT id, programme FROM programme ORDER BY programme');
    while ($programme = $programmeResults->fetch_assoc()) {
        $programmes[] = $programme;
    }

    $intakeResults = Database::search('SELECT id, intake FROM intake ORDER BY intake');
    while ($intake = $intakeResults->fetch_assoc()) {
        $intakes[] = $intake;
    }

    $academicStatusResults = Database::search('SELECT id, academic_status FROM academic_status ORDER BY academic_status');
    while ($academicStatus = $academicStatusResults->fetch_assoc()) {
        $academicStatuses[] = $academicStatus;
    }

    $accountStatusResults = Database::search("SELECT id, status FROM status WHERE status IN ('active', 'inactive') ORDER BY id");
    while ($accountStatus = $accountStatusResults->fetch_assoc()) {
        $accountStatuses[] = $accountStatus;
    }

    $sampleStudents = $students;
    $students = [];
    $databaseStudentResults = Database::search(
        "SELECT sp.id AS student_profile_id, u.first_name, u.last_name, u.email, sp.student_number, p.programme,
                sp.expected_Completion_year, s.status, u.created_at
         FROM student_profiles AS sp
         INNER JOIN users AS u ON u.id = sp.users_id
         INNER JOIN programme AS p ON p.id = sp.programme_id
         INNER JOIN status AS s ON s.id = u.status_id
         ORDER BY u.created_at DESC"
    );

    while ($student = $databaseStudentResults->fetch_assoc()) {
        $name = trim($student['first_name'] . ' ' . $student['last_name']);
        $students[] = [
            'student_profile_id' => (int) $student['student_profile_id'],
            'initials' => strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)),
            'name' => $name,
            'id' => $student['student_number'],
            'email' => $student['email'],
            'program' => $student['programme'],
            'year' => 'Expected ' . $student['expected_Completion_year'],
            'date' => date('M j, Y', strtotime($student['created_at'])),
            'status' => ucfirst($student['status']),
        ];
    }

    $students = array_merge($students, $sampleStudents);
} catch (Throwable $error) {
    error_log('Student directory database error: ' . $error->getMessage());
    $studentDirectoryError = 'Student data could not be loaded. Please try again later.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students | Yorkshire Administration</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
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
            <?php if ($studentFeedback !== ''): ?>
                <p class="mt-4 rounded-lg border px-4 py-3 text-[11px] <?= $studentFeedbackIsError ? 'border-[#f0c9cc] bg-[#fff4f4] text-[#9a3e45]' : 'border-[#c9e2d2] bg-[#f0f8f3] text-[#397050]' ?>" role="<?= $studentFeedbackIsError ? 'alert' : 'status' ?>">
                    <?= htmlspecialchars($studentFeedback, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>
            <?php if ($studentDirectoryError !== ''): ?>
                <p class="mt-4 rounded-lg border border-[#f0c9cc] bg-[#fff4f4] px-4 py-3 text-[11px] text-[#9a3e45]" role="alert">
                    <?= htmlspecialchars($studentDirectoryError, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Student summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TOTAL STUDENTS</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">2,846</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">All registered students</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ACTIVE</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">2,612</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">91.8% of all students</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">PENDING REVIEW</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">148</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/list-outline.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Applications and changes</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">NEW THIS MONTH</p><strong class="mt-2 block text-[24px] leading-none tracking-[-.7px]">86</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">November admissions</div></article>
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
                            <option>Business Management</option>
                            <option>Computer Science</option>
                            <option>Economics</option>
                            <option>Leadership Studies</option>
                            <?php foreach ($programmes as $programme): ?>
                                <?php if (!in_array($programme['programme'], ['Business Management', 'Computer Science', 'Economics', 'Leadership Studies'], true)): ?>
                                    <option><?= htmlspecialchars($programme['programme'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <select id="statusFilter" aria-label="Filter by status">
                            <option value="">All statuses</option>
                            <option>Active</option>
                            <option>Pending</option>
                            <option>Review</option>
                            <option>Inactive</option>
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
                            <?php foreach ($students as $student): ?>
                                <tr data-student-id="<?= (int) ($student['student_profile_id'] ?? 0) ?>" data-search="<?= htmlspecialchars(strtolower($student['name'] . ' ' . $student['id'] . ' ' . $student['email'] . ' ' . $student['program']), ENT_QUOTES, 'UTF-8') ?>" data-program="<?= htmlspecialchars($student['program'], ENT_QUOTES, 'UTF-8') ?>" data-status="<?= htmlspecialchars($student['status'], ENT_QUOTES, 'UTF-8') ?>">
                                    <td><div class="flex items-center gap-2.5"><span class="admin-avatar"><?= htmlspecialchars($student['initials'], ENT_QUOTES, 'UTF-8') ?></span><span><strong><?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($student['email'], ENT_QUOTES, 'UTF-8') ?></small></span></div></td>
                                    <td><strong class="admin-id"><?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= htmlspecialchars($student['program'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($student['year'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($student['date'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><span class="admin-status status-<?= strtolower($student['status']) ?>"><?= htmlspecialchars($student['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td>
                                        <?php if (!empty($student['student_profile_id'])): ?>
                                            <button class="admin-row-action view-student-details" type="button" data-student-id="<?= (int) $student['student_profile_id'] ?>" aria-label="View details for <?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?>">•••</button>
                                        <?php else: ?>
                                            <button class="admin-row-action opacity-40" type="button" disabled title="Sample record" aria-label="Actions unavailable for sample record">•••</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-3 border-t border-[#e2e8ec] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p id="studentResultCount" class="text-[9px] text-[#89949b]">Showing <?= count($students) ?> listed student records</p>
                    <nav class="admin-pagination" aria-label="Student table pages">
                        <button type="button" aria-label="Previous page" disabled>&larr;</button>
                        <button type="button" class="is-active" aria-current="page">1</button>
                        <button type="button">2</button>
                        <button type="button">3</button>
                        <span>...</span>
                        <button type="button">356</button>
                        <button type="button" aria-label="Next page">&rarr;</button>
                    </nav>
                </div>
            </section>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="#" class="hover:text-[#234b67]">System Help</a><a href="#" class="hover:text-[#234b67]">Privacy Policy</a><a href="#" class="hover:text-[#234b67]">Audit Log</a></nav>
            <span>System Version: v1.0</span>
        </footer>
    </div>

    <dialog id="addStudentDialog" data-open="<?= $openAddStudentDialog ? 'true' : 'false' ?>" class="m-auto max-h-[92vh] w-[min(94vw,680px)] overflow-y-auto rounded-2xl border border-[#dce4e9] bg-white p-0 text-[#26323a] shadow-2xl backdrop:bg-[#071f32]/55 backdrop:backdrop-blur-sm" aria-labelledby="addStudentDialogTitle">
        <form method="post" action="process/add-student-process.php" class="p-5 sm:p-7">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="flex items-start justify-between gap-4 border-b border-[#e5eaee] pb-4">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">STUDENT DIRECTORY</p>
                    <h2 id="addStudentDialogTitle" class="mt-1 text-[20px] font-semibold text-[#25313a]">Add a new student</h2>
                    <p class="mt-1 text-[10px] text-[#75818a]">Create the student profile and portal login credentials.</p>
                </div>
                <button id="closeAddStudentDialog" class="grid size-9 shrink-0 place-items-center rounded-lg text-[22px] text-[#63717c] hover:bg-[#eef2f4]" type="button" aria-label="Close add student form">&times;</button>
            </div>

            <?php if ($studentFeedbackIsError && $studentFeedback !== ''): ?>
                <p class="mt-4 rounded-lg border border-[#f0c9cc] bg-[#fff4f4] px-3 py-2.5 text-[10px] text-[#9a3e45]" role="alert">
                    <?= htmlspecialchars($studentFeedback, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>
            <?php if ($studentDirectoryError !== ''): ?>
                <p class="mt-4 rounded-lg border border-[#f0c9cc] bg-[#fff4f4] px-3 py-2.5 text-[10px] text-[#9a3e45]" role="alert">
                    <?= htmlspecialchars($studentDirectoryError, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <?php $formUnavailable = $studentDirectoryError !== '' || !$programmes || !$intakes || !$academicStatuses || !$accountStatuses; ?>
            <?php if ($formUnavailable): ?>
                <p class="mt-4 text-[10px] text-[#89949b]">The student form is unavailable until programme, intake, academic status, and account status options are loaded.</p>
            <?php else: ?>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-[10px] font-semibold text-[#52616a]">First name</span>
                        <input name="first_name" type="text" maxlength="50" autocomplete="given-name" required value="<?= htmlspecialchars((string) ($studentFormValues['first_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[11px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[10px] font-semibold text-[#52616a]">Last name</span>
                        <input name="last_name" type="text" maxlength="50" autocomplete="family-name" required value="<?= htmlspecialchars((string) ($studentFormValues['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[11px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[10px] font-semibold text-[#52616a]">University email</span>
                        <input name="email" type="email" maxlength="150" autocomplete="email" required value="<?= htmlspecialchars((string) ($studentFormValues['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[11px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[10px] font-semibold text-[#52616a]">Phone number</span>
                        <input name="phone" type="tel" maxlength="20" autocomplete="tel" required value="<?= htmlspecialchars((string) ($studentFormValues['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[11px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[10px] font-semibold text-[#52616a]">Date of birth</span>
                        <input name="dob" type="date" autocomplete="bday" required value="<?= htmlspecialchars((string) ($studentFormValues['dob'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[11px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[10px] font-semibold text-[#52616a]">Emergency contact</span>
                        <input name="emergency_contact" type="tel" maxlength="20" required value="<?= htmlspecialchars((string) ($studentFormValues['emergency_contact'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[11px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[10px] font-semibold text-[#52616a]">Programme</span>
                        <select name="programme_id" required class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[11px] outline-none focus:border-[#7e9cb2]">
                            <option value="">Select programme</option>
                            <?php foreach ($programmes as $programme): ?>
                                <option value="<?= (int) $programme['id'] ?>" <?= (string) ($studentFormValues['programme_id'] ?? '') === (string) $programme['id'] ? 'selected' : '' ?>><?= htmlspecialchars($programme['programme'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[10px] font-semibold text-[#52616a]">Intake</span>
                        <select name="intake_id" required class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[11px] outline-none focus:border-[#7e9cb2]">
                            <option value="">Select intake</option>
                            <?php foreach ($intakes as $intake): ?>
                                <option value="<?= (int) $intake['id'] ?>" <?= (string) ($studentFormValues['intake_id'] ?? '') === (string) $intake['id'] ? 'selected' : '' ?>><?= htmlspecialchars($intake['intake'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[10px] font-semibold text-[#52616a]">Academic status</span>
                        <select name="academic_status_id" required class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[11px] outline-none focus:border-[#7e9cb2]">
                            <option value="">Select academic status</option>
                            <?php foreach ($academicStatuses as $academicStatus): ?>
                                <option value="<?= (int) $academicStatus['id'] ?>" <?= (string) ($studentFormValues['academic_status_id'] ?? '') === (string) $academicStatus['id'] ? 'selected' : '' ?>><?= htmlspecialchars($academicStatus['academic_status'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[10px] font-semibold text-[#52616a]">Expected completion year</span>
                        <input name="expected_completion_year" type="number" min="<?= (int) date('Y') ?>" max="<?= (int) date('Y') + 10 ?>" required value="<?= htmlspecialchars((string) ($studentFormValues['expected_completion_year'] ?? date('Y') + 3), ENT_QUOTES, 'UTF-8') ?>" class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[11px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[10px] font-semibold text-[#52616a]">Portal account</span>
                        <select name="account_status" required class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[11px] outline-none focus:border-[#7e9cb2]">
                            <?php foreach ($accountStatuses as $accountStatus): ?>
                                <option value="<?= htmlspecialchars($accountStatus['status'], ENT_QUOTES, 'UTF-8') ?>" <?= strtolower($accountStatus['status']) === 'active' ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($accountStatus['status']), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="block sm:col-span-2">
                        <span class="mb-1.5 block text-[10px] font-semibold text-[#52616a]">Temporary password</span>
                        <input name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[11px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
                        <small class="mt-1.5 block text-[9px] text-[#89949b]">Use at least 10 characters and share it with the student securely.</small>
                    </label>
                </div>
                <div class="mt-6 flex flex-col-reverse gap-2 border-t border-[#e5eaee] pt-4 sm:flex-row sm:justify-end">
                    <button id="cancelAddStudentDialog" class="h-10 rounded-lg border border-[#d6dee4] px-4 text-[10px] font-semibold text-[#5b6972] hover:bg-[#f4f6f7]" type="button">Cancel</button>
                    <button class="quick-action-button h-10" type="submit">Create student account</button>
                </div>
            <?php endif; ?>
        </form>
    </dialog>

    <dialog id="studentDetailsDialog" class="m-auto max-h-[92vh] w-[min(94vw,720px)] overflow-y-auto rounded-2xl border border-[#dce4e9] bg-white p-0 text-[#26323a] shadow-2xl backdrop:bg-[#071f32]/55 backdrop:backdrop-blur-sm" aria-labelledby="studentDetailsTitle">
        <div class="p-5 sm:p-7">
            <div class="flex items-start justify-between gap-4 border-b border-[#e5eaee] pb-4">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">STUDENT RECORD</p>
                    <h2 id="studentDetailsTitle" class="mt-1 text-[20px] font-semibold text-[#25313a]">Student details</h2>
                    <p id="studentDetailsSubtitle" class="mt-1 text-[10px] text-[#75818a]">Loading student information...</p>
                </div>
                <button id="closeStudentDetailsDialog" class="grid size-9 shrink-0 place-items-center rounded-lg text-[22px] text-[#63717c] hover:bg-[#eef2f4]" type="button" aria-label="Close student details">&times;</button>
            </div>

            <p id="studentDetailsFeedback" class="mt-4 text-[10px] text-[#456778]" role="status" aria-live="polite"></p>

            <section id="studentDetailsView" class="mt-5">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-lg bg-[#f7f9fa] p-3"><span class="text-[8px] font-bold tracking-[.4px] text-[#89949b]">STUDENT ID</span><strong id="detailStudentNumber" class="mt-1 block text-[11px]"></strong></div>
                    <div class="rounded-lg bg-[#f7f9fa] p-3"><span class="text-[8px] font-bold tracking-[.4px] text-[#89949b]">PORTAL STATUS</span><strong id="detailAccountStatus" class="mt-1 block text-[11px]"></strong></div>
                    <div class="rounded-lg bg-[#f7f9fa] p-3"><span class="text-[8px] font-bold tracking-[.4px] text-[#89949b]">EMAIL</span><strong id="detailEmail" class="mt-1 block break-all text-[11px]"></strong></div>
                    <div class="rounded-lg bg-[#f7f9fa] p-3"><span class="text-[8px] font-bold tracking-[.4px] text-[#89949b]">PHONE</span><strong id="detailPhone" class="mt-1 block text-[11px]"></strong></div>
                    <div class="rounded-lg bg-[#f7f9fa] p-3"><span class="text-[8px] font-bold tracking-[.4px] text-[#89949b]">DATE OF BIRTH</span><strong id="detailDob" class="mt-1 block text-[11px]"></strong></div>
                    <div class="rounded-lg bg-[#f7f9fa] p-3"><span class="text-[8px] font-bold tracking-[.4px] text-[#89949b]">EMERGENCY CONTACT</span><strong id="detailEmergencyContact" class="mt-1 block text-[11px]"></strong></div>
                    <div class="rounded-lg bg-[#f7f9fa] p-3"><span class="text-[8px] font-bold tracking-[.4px] text-[#89949b]">PROGRAMME</span><strong id="detailProgramme" class="mt-1 block text-[11px]"></strong></div>
                    <div class="rounded-lg bg-[#f7f9fa] p-3"><span class="text-[8px] font-bold tracking-[.4px] text-[#89949b]">INTAKE</span><strong id="detailIntake" class="mt-1 block text-[11px]"></strong></div>
                    <div class="rounded-lg bg-[#f7f9fa] p-3"><span class="text-[8px] font-bold tracking-[.4px] text-[#89949b]">ACADEMIC STATUS</span><strong id="detailAcademicStatus" class="mt-1 block text-[11px]"></strong></div>
                    <div class="rounded-lg bg-[#f7f9fa] p-3"><span class="text-[8px] font-bold tracking-[.4px] text-[#89949b]">EXPECTED COMPLETION</span><strong id="detailCompletionYear" class="mt-1 block text-[11px]"></strong></div>
                </div>
            </section>

            <form id="editStudentForm" class="mt-5 hidden">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">First name</span><input id="editStudentFirstName" name="first_name" type="text" maxlength="50" required class="h-10 w-full rounded-lg border border-[#d6dee4] px-3 text-[10px] outline-none focus:border-[#7e9cb2]"></label>
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Last name</span><input id="editStudentLastName" name="last_name" type="text" maxlength="50" required class="h-10 w-full rounded-lg border border-[#d6dee4] px-3 text-[10px] outline-none focus:border-[#7e9cb2]"></label>
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">University email</span><input id="editStudentEmail" name="email" type="email" maxlength="150" required class="h-10 w-full rounded-lg border border-[#d6dee4] px-3 text-[10px] outline-none focus:border-[#7e9cb2]"></label>
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Phone number</span><input id="editStudentPhone" name="phone" type="tel" maxlength="20" required class="h-10 w-full rounded-lg border border-[#d6dee4] px-3 text-[10px] outline-none focus:border-[#7e9cb2]"></label>
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Date of birth</span><input id="editStudentDob" name="dob" type="date" required class="h-10 w-full rounded-lg border border-[#d6dee4] px-3 text-[10px] outline-none focus:border-[#7e9cb2]"></label>
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Emergency contact</span><input id="editStudentEmergencyContact" name="emergency_contact" type="tel" maxlength="20" required class="h-10 w-full rounded-lg border border-[#d6dee4] px-3 text-[10px] outline-none focus:border-[#7e9cb2]"></label>
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Programme</span><select id="editStudentProgramme" name="programme_id" required class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2]"><option value="">Select programme</option><?php foreach ($programmes as $programme): ?><option value="<?= (int) $programme['id'] ?>"><?= htmlspecialchars($programme['programme'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Intake</span><select id="editStudentIntake" name="intake_id" required class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2]"><option value="">Select intake</option><?php foreach ($intakes as $intake): ?><option value="<?= (int) $intake['id'] ?>"><?= htmlspecialchars($intake['intake'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Academic status</span><select id="editStudentAcademicStatus" name="academic_status_id" required class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2]"><option value="">Select status</option><?php foreach ($academicStatuses as $academicStatus): ?><option value="<?= (int) $academicStatus['id'] ?>"><?= htmlspecialchars($academicStatus['academic_status'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Expected completion year</span><input id="editStudentCompletionYear" name="expected_completion_year" type="number" min="<?= (int) date('Y') ?>" max="<?= (int) date('Y') + 10 ?>" required class="h-10 w-full rounded-lg border border-[#d6dee4] px-3 text-[10px] outline-none focus:border-[#7e9cb2]"></label>
                    <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Portal status</span><select id="editStudentAccountStatus" name="account_status" required class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2]"><?php foreach ($accountStatuses as $accountStatus): ?><option value="<?= htmlspecialchars($accountStatus['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(ucfirst($accountStatus['status']), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button id="cancelEditStudent" class="h-9 rounded-lg border border-[#d6dee4] px-4 text-[9px] font-semibold text-[#5b6972] hover:bg-[#f4f6f7]" type="button">Cancel</button>
                    <button id="saveStudentDetails" class="quick-action-button h-9" type="submit">Save changes</button>
                </div>
            </form>

            <section id="generatedPasswordPanel" class="mt-4 hidden rounded-lg border border-[#eadba8] bg-[#fff9e8] p-4" aria-live="polite">
                <p class="text-[9px] font-bold tracking-[.4px] text-[#8a6c1b]">NEW TEMPORARY PASSWORD</p>
                <p class="mt-1 text-[9px] text-[#6e6038]">This password is shown only once. Share it with the student securely.</p>
                <div class="mt-3 flex items-center gap-2">
                    <code id="generatedStudentPassword" class="min-w-0 flex-1 select-all break-all rounded-md bg-white px-3 py-2 text-[11px] font-semibold text-[#374953]"></code>
                    <button id="copyGeneratedStudentPassword" class="h-9 shrink-0 rounded-lg border border-[#ddcf9f] bg-white px-3 text-[9px] font-semibold text-[#67551e] hover:bg-[#fffdf5]" type="button">Copy</button>
                </div>
            </section>

            <div id="studentDetailsActions" class="mt-6 flex flex-col-reverse gap-2 border-t border-[#e5eaee] pt-4 sm:flex-row sm:justify-between">
                <button id="resetStudentPassword" class="h-10 rounded-lg border border-[#e8d4a0] px-4 text-[10px] font-semibold text-[#87691a] hover:bg-[#fff9e8]" type="button">Generate new password</button>
                <div class="flex justify-end gap-2">
                    <button id="editStudentDetails" class="h-10 rounded-lg border border-[#d6dee4] px-4 text-[10px] font-semibold text-[#52616a] hover:bg-[#f4f6f7]" type="button">Edit details</button>
                    <button id="doneStudentDetails" class="quick-action-button h-10" type="button">Done</button>
                </div>
            </div>
        </div>
    </dialog>
</body>
</html>
