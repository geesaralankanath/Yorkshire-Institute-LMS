<?php
$sidebarCurrentPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
if ($sidebarCurrentPage === 'profile.php') {
    $sidebarCurrentPage = 'settings.php';
}

$sidebarPendingCount = null;
try {
    $pendingResult = Database::search(
        "SELECT COUNT(*) AS pending_count
         FROM assignment_submissions AS submission
         INNER JOIN assignments AS assignment
             ON assignment.id = submission.assignments_id
         INNER JOIN course_offerings AS offering
             ON offering.course_offerings_id = assignment.course_offerings_course_offerings_id
         INNER JOIN courses AS course
             ON course.courses_id = offering.programme_has_courses_courses_id
         INNER JOIN status AS course_status
             ON course_status.id = course.status_id AND course_status.status = 'active'
         WHERE course.users_id = ?
           AND submission.submission_status = 'Submitted'
           AND submission.submitted_at IS NOT NULL
           AND NOT EXISTS (
               SELECT 1
               FROM grading_records AS grade
               WHERE grade.assignment_submissions_id = submission.id
                 AND grade.marks_awarded IS NOT NULL
           )",
        'i',
        [(int) $_SESSION['lecturer_id']]
    );
    $sidebarPendingCount = (int) ($pendingResult->fetch_assoc()['pending_count'] ?? 0);
} catch (Throwable $error) {
    error_log('Lecturer sidebar pending submission count error: ' . $error->getMessage());
}

$sidebarLinks = [
    ['dashboard.php', 'dashboard.svg', 'Dashboard'],
    ['courses.php', 'book-outline.svg', 'My Courses'],
    ['schedule.php', 'schedule.svg', 'Class Schedule'],
    ['attendance.php', 'check-correct.svg', 'Attendance'],
    ['assignments.php', 'assignment-outline.svg', 'Assignments'],
    ['students.php', 'grad-cap-filled.svg', 'My Students'],
    ['announcements.php', 'announcement-megaphone.svg', 'Announcements'],
    ['settings.php', 'dots-three-vertical-bold.svg', 'Settings'],
];
?>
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
        <?php foreach ($sidebarLinks as [$href, $icon, $label]): ?>
            <?php $isActive = $sidebarCurrentPage === $href; ?>
            <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" class="admin-nav-link<?= $isActive ? ' is-active' : '' ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                <img src="../icons/<?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true">
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                <?php if ($href === 'assignments.php' && $sidebarPendingCount !== null && $sidebarPendingCount > 0): ?>
                    <span class="ml-auto rounded-full bg-[#fff3cd] px-2 py-0.5 text-[8px] font-bold text-[#9a710b]"><?= $sidebarPendingCount ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="mt-auto border-t border-[#dde5e9] px-2 pt-4 text-[8px] leading-[1.55] tracking-[.45px] text-[#8b959e]">
        <strong class="block font-semibold text-[#66737d]">YORKSHIRE INSTITUTE</strong>
        &copy; 2026 Lecturer Portal
    </div>
</aside>
