<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/auth.php';
require_lecturer_auth();

try {
    $accountResult = Database::search(
        'SELECT u.first_name, u.last_name, u.email, lp.lecturer_number, d.department, des.designation, u.phone, u.profile_photo_url, lp.about, ls.office_location
         FROM users AS u
         INNER JOIN lecturer_profiles AS lp ON lp.users_id = u.id
         LEFT JOIN department d ON d.id = lp.department_id
         LEFT JOIN designation des ON des.id = lp.designation_id
         LEFT JOIN lecturer_settings AS ls ON ls.users_id = u.id
         WHERE u.id = ?
         LIMIT 1',
        'i',
        [(int) $_SESSION['lecturer_id']]
    );
    $account = $accountResult->fetch_assoc();
    if (!$account) {
        throw new RuntimeException('Lecturer account was not found.');
    }
    $courses = Database::search(
        "SELECT c.courses_id AS code, c.courses_name AS title,
                COUNT(DISTINCT CASE WHEN LOWER(a.academic_status) IN ('active','enrolled') THEN sp.id END) AS students
         FROM courses c JOIN status s ON s.id = c.status_id AND s.status = 'active'
         LEFT JOIN course_offerings co ON co.programme_has_courses_courses_id = c.courses_id
             AND DATE(co.start_date) <= CURRENT_DATE AND DATE(co.end_date) >= CURRENT_DATE
         LEFT JOIN student_profiles sp ON sp.programme_id = co.programme_has_courses_programme_id
         LEFT JOIN academic_status a ON a.id = sp.academic_status_id
         WHERE c.users_id = ? GROUP BY c.courses_id, c.courses_name ORDER BY c.courses_id",
        'i', [(int) $_SESSION['lecturer_id']]
    )->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $error) {
    error_log('Lecturer profile load failed: ' . $error->getMessage());
    http_response_code(503);
    exit('Your profile is unavailable right now. Please try again later.');
}
$lecturerPhone = (string) $account['phone'];
$officeLocation = (string) ($account['office_location'] ?? '');
$about = (string) $account['about'];
$profilePhotoUrl = trim((string) ($account['profile_photo_url'] ?? ''));
$lecturerName = trim($account['first_name'] . ' ' . $account['last_name']);
$lecturerEmail = (string) $account['email'];
$lecturerId = $account['lecturer_number'] ?: 'Not assigned';
$department = $account['department'] ?: 'Not assigned';
$position = $account['designation'] ?: 'Not assigned';
$lecturerNameParts = preg_split('/\s+/u', trim($lecturerName), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$lecturerInitials = strtoupper(
    substr((string) ($lecturerNameParts[0] ?? ''), 0, 1)
    . substr((string) ($lecturerNameParts[count($lecturerNameParts) - 1] ?? ''), 0, 1)
);
?>
<!DOCTYPE html>
<html lang="en" class="lecturer-portal-html">

<head>
    <meta charset="UTF-8">
    <script src="theme.js?v=<?= filemtime(__DIR__ . '/theme.js') ?>"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Yorkshire Lecturer Portal</title>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">My Profile</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <div class="relative">
                    <button id="lecturerNotificationButton" class="admin-icon-button" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="lecturerNotificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                        <span class="absolute right-1.5 top-1.5 size-2 rounded-full border-2 border-[#f8fafb] bg-[#d3424d]"></span>
                    </button>
                    <div id="lecturerNotificationPanel" class="admin-popover absolute right-0 top-full mt-2 hidden w-80" role="region" aria-label="Notifications">
                        <div class="flex items-center justify-between border-b border-[#dde5e9] px-4 py-3"><h2 class="text-[12px] font-semibold">Notifications</h2><span class="rounded-full bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]">2 new</span></div>
                        <a href="assignments.php" class="admin-notification-item"><span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]">18</span><span><strong>Submissions ready to grade</strong><small>Student work is waiting for your feedback.</small></span></a>
                        <a href="announcements.php" class="admin-notification-item"><span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]">!</span><span><strong>New course announcements</strong><small>Review the latest updates for your classes.</small></span></a>
                    </div>
                </div>

                <div class="relative">
                    <button id="lecturerProfileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="lecturerProfileMenu">
                        <?php lecturer_header_avatar(); ?>
                        <span class="hidden leading-tight sm:block"><strong class="block text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></strong><small class="text-[8px] text-[#7c8790]">Faculty Portal</small></span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="lecturerProfileMenu" class="admin-popover absolute right-0 top-full mt-2 hidden w-56 py-1.5" role="menu">
                        <div class="border-b border-[#dde5e9] px-3 py-2"><p class="text-[10px] font-semibold"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></p><p class="mt-0.5 truncate text-[9px] text-[#89939b]"><?= htmlspecialchars($lecturerEmail, ENT_QUOTES, 'UTF-8') ?></p></div>
                        <a href="settings.php" class="admin-menu-item" role="menuitem">Settings</a>
                        <?php lecturer_logout_form('admin-menu-item admin-menu-signout', true); ?>
                    </div>
                </div>
            </div>
        </header>

        <main class="admin-dashboard-content px-4 py-5 sm:px-6 lg:px-7">
            <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">ACCOUNT</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">My Profile</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Manage your lecturer details and how your profile appears in the portal.</p>
                </div>
                <a href="#profileForm" class="admin-outline-button inline-flex items-center gap-2 px-4"><img src="../icons/user.svg" class="size-3.5" alt="" aria-hidden="true">Edit profile</a>
            </section>

            <section class="admin-panel mt-5 overflow-hidden" aria-label="Lecturer profile">
                <div class="flex flex-col gap-4 bg-[linear-gradient(115deg,#edf4f8,#f8fafb)] p-5 sm:flex-row sm:items-center sm:px-6">
                    <div class="flex shrink-0 flex-col items-center gap-2">
                        <span id="profileAvatar" class="relative grid size-16 place-items-center overflow-hidden rounded-full bg-[#0a3d61] text-[18px] font-bold text-white shadow-sm">
                            <span id="profileAvatarInitials"><?= htmlspecialchars($lecturerInitials, ENT_QUOTES, 'UTF-8') ?></span>
                            <img id="profileAvatarImage" src="<?= htmlspecialchars($profilePhotoUrl, ENT_QUOTES, 'UTF-8') ?>" class="absolute inset-0 <?= $profilePhotoUrl === '' ? 'hidden' : '' ?> size-full object-cover" alt="">
                        </span>
                        <input id="profileImageInput" class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" aria-label="Choose profile photo">
                        <div class="flex items-center gap-2">
                            <button id="chooseProfileImage" class="rounded-md border border-[#d6dee4] bg-white px-2 py-1 text-[8px] font-semibold text-[#35536a] hover:bg-[#f4f7f9]" type="button">Change photo</button>
                            <button id="removeProfileImage" class="<?= $profilePhotoUrl === '' ? 'hidden' : '' ?> rounded-md border border-[#e5d7d7] bg-white px-2 py-1 text-[8px] font-semibold text-[#975256] hover:bg-[#fff7f7]" type="button">Remove</button>
                        </div>
                        <small class="text-center text-[7px] text-[#89949b]">JPG, PNG or WebP · Max 5 MB</small>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 id="profileDisplayName" class="text-[18px] font-semibold text-[#2e414c]"><?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?></h3>
                            <span class="admin-status status-active">Active lecturer</span>
                        </div>
                        <p id="profileDisplayPosition" class="mt-1 text-[10px] text-[#667984]"><?= htmlspecialchars($position, ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars($department, ENT_QUOTES, 'UTF-8') ?></p>
                        <a id="profileDisplayEmail" href="mailto:<?= htmlspecialchars($lecturerEmail, ENT_QUOTES, 'UTF-8') ?>" class="mt-1 inline-block text-[9px] text-[#315d78] hover:underline"><?= htmlspecialchars($lecturerEmail, ENT_QUOTES, 'UTF-8') ?></a>
                        <p id="profileContactPreview" class="mt-1 text-[9px] text-[#7b8790]"><?= htmlspecialchars(implode(' · ', array_filter([$lecturerPhone, $officeLocation])), ENT_QUOTES, 'UTF-8') ?: 'Phone and office information not added' ?></p>
                        <p id="profileBioPreview" class="mt-2 <?= $about === '' ? 'hidden ' : '' ?>max-w-2xl text-[9px] leading-[1.5] text-[#667984]"><?= htmlspecialchars($about, ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="rounded-lg border border-[#d8e2e8] bg-white/75 px-3 py-2 text-left sm:text-right">
                        <small class="block text-[7px] font-bold tracking-[.5px] text-[#8a979f]">FACULTY ID</small>
                        <strong class="mt-1 block text-[11px] text-[#435761]"><?= htmlspecialchars($lecturerId, ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                </div>
                <div class="grid gap-px border-t border-[#e2e8ec] bg-[#e2e8ec] sm:grid-cols-3">
                    <div class="bg-white/80 px-5 py-3"><small class="block text-[8px] font-bold tracking-[.4px] text-[#89949b]">ASSIGNED COURSES</small><strong class="mt-1 block text-[14px] text-[#374953]"><?= count($courses) ?></strong></div>
                    <div class="bg-white/80 px-5 py-3"><small class="block text-[8px] font-bold tracking-[.4px] text-[#89949b]">STUDENT ENROLMENTS</small><strong class="mt-1 block text-[14px] text-[#374953]"><?= array_sum(array_column($courses, 'students')) ?></strong></div>
                    <div class="bg-white/80 px-5 py-3"><small class="block text-[8px] font-bold tracking-[.4px] text-[#89949b]">DEPARTMENT</small><strong class="mt-1 block text-[14px] text-[#374953]"><?= htmlspecialchars($department, ENT_QUOTES, 'UTF-8') ?></strong></div>
                </div>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_320px]">
                <section id="profileForm" class="admin-panel overflow-hidden">
                    <header class="px-4 py-3.5"><h3 class="text-[14px] font-semibold">Personal information</h3><p class="mt-0.5 text-[9px] text-[#89949b]">Update your contact details and lecturer biography.</p></header>
                    <form method="post" id="lecturerProfileForm" class="border-t border-[#e2e8ec] p-4 sm:p-5">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['lecturer_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Full name</span><input id="profileName" name="name" type="text" required maxlength="100" value="<?= htmlspecialchars($lecturerName, ENT_QUOTES, 'UTF-8') ?>" class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10"></label>
                            <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">University email</span><input id="profileEmail" name="email" type="email" required value="<?= htmlspecialchars($lecturerEmail, ENT_QUOTES, 'UTF-8') ?>" class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10"></label>
                            <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Phone number</span><input id="profilePhone" name="phone" type="tel" autocomplete="tel" maxlength="20" value="<?= htmlspecialchars($lecturerPhone, ENT_QUOTES, 'UTF-8') ?>" placeholder="Add a contact number" class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10"></label>
                            <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Office location</span><input id="profileOffice" name="office_location" type="text" maxlength="80" value="<?= htmlspecialchars($officeLocation, ENT_QUOTES, 'UTF-8') ?>" placeholder="Add building or room" class="h-10 w-full rounded-lg border border-[#d6dee4] bg-white px-3 text-[10px] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10"></label>
                            <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Academic position</span><input type="text" readonly value="<?= htmlspecialchars($position, ENT_QUOTES, 'UTF-8') ?>" class="h-10 w-full rounded-lg border border-[#e1e7eb] bg-[#f7f9fa] px-3 text-[10px] text-[#6d7b84]"></label>
                            <label class="block"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">Department</span><input type="text" readonly value="<?= htmlspecialchars($department, ENT_QUOTES, 'UTF-8') ?>" class="h-10 w-full rounded-lg border border-[#e1e7eb] bg-[#f7f9fa] px-3 text-[10px] text-[#6d7b84]"></label>
                            <label class="block sm:col-span-2"><span class="mb-1.5 block text-[9px] font-semibold text-[#52616a]">About</span><textarea id="profileBio" name="about" rows="4" maxlength="600" placeholder="Share a short professional introduction with your students." class="w-full resize-y rounded-lg border border-[#d6dee4] bg-white px-3 py-2.5 text-[10px] leading-[1.5] outline-none focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10"><?= htmlspecialchars($about, ENT_QUOTES, 'UTF-8') ?></textarea></label>
                        </div>
                        <div class="mt-4 flex flex-col gap-2 border-t border-[#e2e8ec] pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p id="profileSaveFeedback" class="min-h-4 text-[9px] text-[#526675]" role="status" aria-live="polite"></p>
                            <button class="quick-action-button justify-center px-4" type="submit">Save changes</button>
                        </div>
                    </form>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5"><h3 class="text-[14px] font-semibold">Teaching assignments</h3><p class="mt-0.5 text-[9px] text-[#89949b]">Current courses in your portal</p></header>
                        <div class="divide-y divide-[#e2e8ec] border-t border-[#e2e8ec]">
                            <?php if (!$courses): ?><p class="p-4 text-xs">No active courses assigned.</p><?php endif; ?>
                            <?php foreach ($courses as $course): ?>
                                <article class="flex items-center gap-3 px-4 py-3">
                                    <span class="admin-course-icon"><?= htmlspecialchars(substr($course['code'], 0, 2), ENT_QUOTES, 'UTF-8') ?></span>
                                    <div class="min-w-0 flex-1"><strong class="block truncate text-[9px] text-[#43545d]"><?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?></strong><small class="mt-1 block text-[8px] text-[#89949b]"><?= htmlspecialchars($course['code'], ENT_QUOTES, 'UTF-8') ?> &middot; <?= (int) $course['students'] ?> students</small></div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        <a href="courses.php" class="block border-t border-[#e2e8ec] px-4 py-3 text-center text-[9px] font-semibold text-[#35536a] hover:bg-[#f8fafb]">View all courses</a>
                    </section>

                    <section class="admin-panel p-4">
                        <div class="flex items-start gap-3">
                            <span class="admin-summary-icon tone-blue"><img src="../icons/verified.png" alt="" aria-hidden="true"></span>
                            <div><h3 class="text-[11px] font-semibold text-[#394b55]">Account status</h3><p class="mt-1 text-[9px] leading-[1.5] text-[#7b8790]">Department and academic position are managed by the institute.</p></div>
                        </div>
                    </section>
                </aside>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <span>Lecturer Workspace &middot; 2026</span>
            <a href="dashboard.php" class="hover:text-[#234b67]">Back to dashboard</a>
        </footer>
    </div>
</body>

</html>
