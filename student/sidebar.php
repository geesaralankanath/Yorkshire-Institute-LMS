<?php
$studentSidebarActive = $studentSidebarActive ?? 'dashboard';
$studentSidebarHome = $studentSidebarHome ?? 'dashboard.php';
$studentSidebarIconPath = $studentSidebarIconPath ?? '../icons/';

$studentSidebarItems = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => $studentSidebarHome, 'icon' => 'dashboard.svg'],
    ['key' => 'courses', 'label' => 'Courses', 'href' => 'courses.php', 'icon' => 'book-outline.svg'],
    ['key' => 'assignments', 'label' => 'Assignments', 'href' => 'dashboard.php#assignments', 'icon' => 'assignment-outline.svg'],
    ['key' => 'schedule', 'label' => 'Schedule', 'href' => 'dashboard.php#schedule', 'icon' => 'schedule.svg'],
    ['key' => 'attendance', 'label' => 'Attendance', 'href' => 'dashboard.php#attendance', 'icon' => 'check-correct.svg'],
    ['key' => 'announcements', 'label' => 'Announcements', 'href' => 'dashboard.php#announcements', 'icon' => 'announcement-megaphone.svg'],
    ['key' => 'payments', 'label' => 'Payments', 'href' => 'dashboard.php#payments', 'icon' => 'payment-16-regular.svg'],
    ['key' => 'certificates', 'label' => 'Certificates', 'href' => '#', 'icon' => 'certificate-32-regular.svg'],
    ['key' => 'profile', 'label' => 'Profile', 'href' => '#', 'icon' => 'user.svg'],
];
$studentStylesVersion = (string) microtime(true);
?>

<link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars($studentStylesVersion, ENT_QUOTES, 'UTF-8') ?>">

<div id="sidebarBackdrop" class="fixed inset-0 z-40 hidden bg-[#071f32]/55 backdrop-blur-[2px] md:hidden" aria-hidden="true"></div>

<aside id="studentSidebar" class="fixed inset-y-0 left-0 z-50 flex w-[218px] -translate-x-full flex-col border-r border-[#d9e0e5] bg-[#f8fafb]/95 px-3 py-4 shadow-xl transition-transform duration-200 md:translate-x-0 md:shadow-none" aria-label="Student navigation">

    <div class="flex items-center justify-between px-2">
        <a href="<?= htmlspecialchars($studentSidebarHome, ENT_QUOTES, 'UTF-8') ?>" class="flex items-center gap-2.5">
            <img src="../icons/Yorkshire-logo.png" class="student-sidebar-logo" alt="Yorkshire Institute Logo" aria-hidden="true">
        </a>

        <button id="closeSidebar" class="grid size-9 place-items-center rounded-lg text-[#63717c] hover:bg-[#eaf0f4] md:hidden" type="button" aria-label="Close navigation">&times;</button>
    </div>

    <nav class="mt-8 space-y-1 text-[12px]">
        
        <?php foreach ($studentSidebarItems as $item):
            $isActive = $studentSidebarActive === $item['key'];
            $itemClass = $isActive
                ? 'flex h-10 items-center gap-3 rounded-lg bg-[#e6edf2] px-3 font-semibold text-[#123753]'
                : 'flex h-10 items-center gap-3 rounded-lg px-3 text-[#56626c] transition hover:bg-[#edf2f5] hover:text-[#123753]';
        ?>
        
            <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>" class="<?= $itemClass ?>" <?= $isActive ? ' aria-current="page"' : '' ?>>
                <img src="<?= htmlspecialchars($studentSidebarIconPath . $item['icon'], ENT_QUOTES, 'UTF-8') ?>" class="size-4" alt="" aria-hidden="true">
                <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
            </a>

        <?php endforeach; ?>

    </nav>

    <div class="mt-auto border-t border-[#dce3e8] px-2 pt-4 text-[8px] leading-[1.55] tracking-[.45px] text-[#8b959e]">
        <strong class="block font-semibold text-[#66737d]">YORKSHIRE INSTITUTE</strong>
        &copy; 2026 Management Dept.
    </div>
</aside>
