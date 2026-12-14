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

$lecturerOptions = [];
$facultyRecords = [];
$lecturerLookupError = '';
$facultyDirectoryError = '';
$csrfToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $csrfToken;
}

try {
    require_once __DIR__ . '/../config/connection.php';
    $lecturerResult = Database::search(
        'SELECT lp.id AS lecturer_profile_id, u.first_name, u.last_name, lp.lecturer_number
         FROM lecturer_profiles AS lp
         INNER JOIN users AS u ON u.id = lp.users_id
         ORDER BY u.last_name, u.first_name'
    );
    while ($row = $lecturerResult->fetch_assoc()) {
        $lecturerName = trim((string) $row['first_name'] . ' ' . (string) $row['last_name']);
        $lecturerNumber = trim((string) $row['lecturer_number']);
        $lecturerOptions[] = [
            'id' => (int) $row['lecturer_profile_id'],
            'label' => $lecturerNumber === '' ? $lecturerName : $lecturerName . ' (' . $lecturerNumber . ')',
        ];
    }
} catch (Throwable $exception) {
    error_log('Faculty dean options could not be loaded: ' . $exception->getMessage());
    $lecturerLookupError = 'Lecturer options could not be loaded. Please try again later.';
}

try {
    require_once __DIR__ . '/../config/connection.php';
    $facultyResult = Database::search(
        'SELECT f.faculty_id, f.faculty_name, f.contact_email, f.phone, f.description,
                f.status_id, f.dean_id, s.status,
                u.first_name AS dean_first_name, u.last_name AS dean_last_name,
                lp.lecturer_number AS dean_lecturer_number
         FROM faculty AS f
         INNER JOIN status AS s ON s.id = f.status_id
         LEFT JOIN lecturer_profiles AS lp ON lp.id = f.dean_id
         LEFT JOIN users AS u ON u.id = lp.users_id
         ORDER BY f.faculty_name'
    );
    while ($row = $facultyResult->fetch_assoc()) {
        $name = (string) $row['faculty_name'];
        $nameParts = array_values(array_filter(
            preg_split('/\s+/u', $name) ?: [],
            static fn (string $part): bool => !in_array(strtolower($part), ['of', 'the', 'and'], true)
        ));
        $deanName = trim((string) ($row['dean_first_name'] ?? '') . ' ' . (string) ($row['dean_last_name'] ?? ''));
        $deanLecturerNumber = trim((string) ($row['dean_lecturer_number'] ?? ''));
        $facultyRecords[] = [
            'id' => (string) $row['faculty_id'],
            'code' => (string) $row['faculty_id'],
            'name' => $name,
            'initials' => strtoupper(substr((string) ($nameParts[0] ?? ''), 0, 1) . substr((string) ($nameParts[1] ?? ''), 0, 1)),
            'deanId' => $row['dean_id'] === null ? '' : (string) $row['dean_id'],
            'dean' => $deanName === '' ? '' : ($deanLecturerNumber === '' ? $deanName : $deanName . ' (' . $deanLecturerNumber . ')'),
            'email' => (string) ($row['contact_email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'status' => ucfirst((string) $row['status']),
        ];
    }
} catch (Throwable $exception) {
    error_log('Faculty directory could not be loaded: ' . $exception->getMessage());
    $facultyDirectoryError = 'Faculty records could not be loaded. Please check the faculty table and try again.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty | Yorkshire Administration</title>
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
            <a href="faculty.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">Faculty</a>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">Faculty Management</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block">
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                    <input id="headerFacultySearch" type="search" placeholder="Search faculty..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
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
                        <a href="#" class="admin-notification-item"><span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]">1</span><span><strong>Faculty management</strong><small>Academic faculty records are managed here.</small></span></a>
                        <a href="#" class="admin-notification-item"><span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]">2</span><span><strong>Dean assignments</strong><small>Assign a lecturer as Dean or leave it unassigned.</small></span></a>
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
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">ACADEMIC ORGANIZATION</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Faculty</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Manage academic faculties such as Business and Engineering.</p>
                </div>
                <button class="quick-action-button" type="button" id="addFacultyButton">
                    <span class="text-[16px] leading-none" aria-hidden="true">+</span>
                    Add Faculty
                </button>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Faculty summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TOTAL FACULTIES</p><strong id="totalFacultyStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Academic faculties</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ACTIVE FACULTIES</p><strong id="activeFacultyStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/tick-circle.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Currently active</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">DEANS ASSIGNED</p><strong id="facultyDeanStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/user.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Faculties with a Dean or Head</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">DESCRIPTIONS</p><strong id="facultyDescriptionStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/schedule.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Faculties with a description</div></article>
            </section>

            <?php if ($facultyDirectoryError !== ''): ?>
                <p class="mt-4 rounded-lg border border-[#f0c7ca] bg-[#fff1f1] px-4 py-3 text-[10px] text-[#9f3039]" role="alert"><?= htmlspecialchars($facultyDirectoryError, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <section class="admin-panel mt-5 overflow-hidden">
                <div class="admin-student-toolbar">
                    <label class="admin-table-search">
                        <img src="../icons/search-rounded.svg" alt="" aria-hidden="true">
                        <input id="facultyTableSearch" type="search" placeholder="Search faculty name or code">
                    </label>
                    <div class="admin-table-filters">
                        <select id="facultyStatusFilter" aria-label="Filter by status">
                            <option value="">All statuses</option>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                        <button class="admin-filter-button" type="button" id="clearFacultyFilters">Clear</button>
                    </div>
                </div>

                <div class="overflow-x-auto border-t border-[#e2e8ec]">
                    <table class="admin-student-table admin-directory-table">
                        <thead>
                            <tr><th>Faculty</th><th>Faculty Code</th><th>Dean / Head</th><th>Contact</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr>
                        </thead>
                        <tbody id="facultyTableBody">
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-3 border-t border-[#e2e8ec] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p id="facultyResultCount" class="text-[9px] text-[#89949b]"></p>
                    <nav id="facultyPagination" class="admin-pagination" aria-label="Faculty table pages"></nav>
                </div>
            </section>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="#" class="hover:text-[#234b67]">System Help</a><a href="#" class="hover:text-[#234b67]">Privacy Policy</a><a href="#" class="hover:text-[#234b67]">Audit Log</a></nav>
            <span>System Version: v1.0</span>
        </footer>
    </div>

    <dialog class="add-student-modal" id="facultyFormModal" aria-labelledby="facultyFormModalTitle">
        <div class="add-student-modal-content">
            <button class="add-student-modal-close" id="facultyFormModalClose" type="button" aria-label="Close faculty form">&times;</button>
            <header class="add-student-modal-header">
                <span class="add-student-modal-icon" aria-hidden="true"><img src="../icons/grad-cap-filled.svg" alt="" width="22" height="22"></span>
                <div><h2 id="facultyFormModalTitle">Add Faculty</h2><p id="facultyFormModalSubtitle">Create an academic faculty such as Business or Engineering.</p></div>
            </header>
            <form id="facultyForm" novalidate>
                <input name="faculty_id" type="hidden">
                <input name="csrf_token" type="hidden" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="add-student-grid">
                    <label><span>Faculty Name <b aria-hidden="true">*</b></span><input name="faculty_name" type="text" maxlength="45" placeholder="Faculty of Business" required></label>
                    <label><span>Faculty Code <b aria-hidden="true">*</b></span><input name="faculty_code" type="text" maxlength="10" placeholder="BUS" required></label>
                    <label>
                        <span>Dean / Head</span>
                        <select name="dean" required aria-describedby="deanLookupFeedback">
                            <option value="">Select a lecturer</option>
                            <?php foreach ($lecturerOptions as $lecturer): ?>
                                <option value="<?= $lecturer['id'] ?>"><?= htmlspecialchars($lecturer['label'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($lecturerLookupError !== ''): ?>
                            <small id="deanLookupFeedback" class="text-[#b45b62]" role="alert"><?= htmlspecialchars($lecturerLookupError, ENT_QUOTES, 'UTF-8') ?></small>
                        <?php elseif ($lecturerOptions === []): ?>
                            <small id="deanLookupFeedback" class="text-[#b45b62]" role="alert">No lecturers are available. Add a lecturer profile before assigning a Dean / Head.</small>
                        <?php else: ?>
                            <small id="deanLookupFeedback" class="text-[#89949b]">Select a lecturer to assign as Dean / Head.</small>
                        <?php endif; ?>
                    </label>
                    <label><span>Contact Email</span><input name="email" type="email" maxlength="250" placeholder="business@yorkshire.edu"></label>
                    <label><span>Contact Phone</span><input name="phone" type="tel" maxlength="10" placeholder="0712345678"></label>
                    <label class="sm:col-span-2"><span>Description</span><textarea name="description" rows="3" maxlength="2000" placeholder="Brief description of the faculty"></textarea></label>
                    <label><span>Status <b aria-hidden="true">*</b></span><select name="status" required><option value="Active" selected>Active</option><option value="Inactive">Inactive</option></select></label>
                </div>
                <p class="add-student-feedback" id="facultyFormFeedback" role="status" aria-live="polite"></p>
                <div class="add-student-actions">
                    <button id="cancelFacultyForm" class="add-student-cancel" type="button">Cancel</button>
                    <button id="saveFaculty" class="add-student-save" type="submit">Add Faculty</button>
                </div>
            </form>
        </div>
    </dialog>

    <dialog class="add-student-modal" id="viewFacultyModal" aria-labelledby="viewFacultyModalTitle">
        <div class="add-student-modal-content">
            <button class="add-student-modal-close" id="viewFacultyModalClose" type="button" aria-label="Close faculty details">&times;</button>
            <header class="add-student-modal-header"><span class="add-student-modal-icon" aria-hidden="true"><img src="../icons/grad-cap-filled.svg" alt="" width="22" height="22"></span><div><h2 id="viewFacultyModalTitle">Faculty Details</h2><p>Complete faculty profile information.</p></div></header>
            <div id="facultyDetails" class="student-details-grid"></div>
            <div class="add-student-actions"><button id="closeViewFaculty" class="add-student-cancel" type="button">Close</button></div>
        </div>
    </dialog>

    <dialog class="add-student-modal" id="deleteFacultyModal" aria-labelledby="deleteFacultyModalTitle">
        <div class="add-student-modal-content">
            <button class="add-student-modal-close" id="deleteFacultyModalClose" type="button" aria-label="Close delete confirmation">&times;</button>
            <header class="add-student-modal-header"><span class="add-student-modal-icon delete-student-icon" aria-hidden="true">&times;</span><div><h2 id="deleteFacultyModalTitle">Mark Faculty Inactive</h2><p id="deleteFacultyMessage">This keeps the faculty record and marks it inactive.</p></div></header>
            <p class="add-student-feedback" id="deleteFacultyFeedback" role="status" aria-live="polite"></p>
            <div class="add-student-actions"><button id="cancelDeleteFaculty" class="add-student-cancel" type="button">Cancel</button><button id="confirmDeleteFaculty" class="add-student-save is-delete" type="button">Mark Inactive</button></div>
        </div>
    </dialog>
    <div id="facultyToast" class="student-page-toast hidden" role="status" aria-live="polite"></div>
    <script>window.adminFacultyDirectory = <?= json_encode($facultyRecords, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
</body>
</html>
