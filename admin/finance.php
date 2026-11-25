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

$transactions = [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finance | Yorkshire Administration</title>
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
            <a href="faculty.php" class="admin-nav-link"><img src="../icons/grad-cap-filled.svg" alt="" aria-hidden="true">Faculty</a>
            <a href="courses.php" class="admin-nav-link"><img src="../icons/book-outline.svg" alt="" aria-hidden="true">Courses</a>
            <a href="class_schedule.php" class="admin-nav-link"><img src="../icons/schedule.svg" alt="" aria-hidden="true">Class Schedule</a>
            <a href="attendance.php" class="admin-nav-link"><img src="../icons/check-correct.svg" alt="" aria-hidden="true">Attendance</a>
            <a href="examinations.php" class="admin-nav-link"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true">Examinations</a>
            <a href="finance.php" class="admin-nav-link is-active" aria-current="page"><img src="../icons/payment-16-regular.svg" alt="" aria-hidden="true">Finance</a>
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
            <h1 class="text-[14px] font-semibold text-[#273139]">Finance Management</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block">
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                    <input id="headerTransactionSearch" type="search" placeholder="Search payments..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10">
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
                        <a href="#" class="admin-notification-item"><span class="admin-notification-icon bg-[#edf3f7] text-[#315d78]">1</span><span><strong>Payment reconciliation</strong><small>Five transactions require review.</small></span></a>
                        <a href="#" class="admin-notification-item"><span class="admin-notification-icon bg-[#fff4d8] text-[#9a710b]">2</span><span><strong>Overdue tuition accounts</strong><small>There are 38 overdue student accounts.</small></span></a>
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
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">FINANCIAL OVERVIEW</p>
                    <h2 class="mt-1 text-[25px] font-semibold leading-tight tracking-[-.7px] text-[#25313a]">Finance</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Monitor tuition, payments, outstanding balances, and refunds.</p>
                </div>
                <button class="quick-action-button" type="button" id="addPaymentButton">
                    <span class="text-[16px] leading-none" aria-hidden="true">+</span>
                    Record Payment
                </button>
            </section>

            <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Finance summary">
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TOTAL COLLECTED</p><strong id="totalCollectedStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">$0</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/payment-16-regular.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 flex justify-between border-t border-[#e6ecef] pt-3 text-[9px]"><span id="financeReportingMonth" class="text-[#87939a]">November 2026</span><strong class="text-[#397050]">Collected</strong></div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">OUTSTANDING</p><strong id="outstandingFinanceStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">$0</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div><div id="outstandingFinanceText" class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">0 outstanding invoices</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">COLLECTION RATE</p><strong id="collectionRateStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0%</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/progress-check.svg" alt="" aria-hidden="true"></span></div><div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Target 95% by month end</div></article>
                <article class="admin-summary-card"><div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">REFUNDS ISSUED</p><strong id="refundsFinanceStat" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">$0</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/hand-money-outline.svg" alt="" aria-hidden="true"></span></div><div id="refundsFinanceText" class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">0 approved refunds</div></article>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_330px]">
                <section class="admin-panel overflow-hidden">
                    <header class="flex items-center justify-between px-4 py-3.5">
                        <div><h3 class="text-[15px] font-semibold">Recent Transactions</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Payments, invoices, and refunds</p></div>
                        <div class="flex gap-2"><button id="createFinanceInvoice" class="admin-outline-button px-4" type="button">Create Invoice</button><button id="exportFinanceStatement" class="admin-outline-button px-4" type="button">Export Statement</button></div>
                    </header>

                    <div class="admin-student-toolbar border-t border-[#e2e8ec]">
                        <label class="admin-table-search">
                            <img src="../icons/search-rounded.svg" alt="" aria-hidden="true">
                            <input id="transactionTableSearch" type="search" placeholder="Search reference or student">
                        </label>
                        <div class="admin-table-filters">
                            <select id="transactionStatusFilter" aria-label="Filter by transaction status">
                                <option value="">All statuses</option>
                                <option>Paid</option>
                                <option>Pending</option>
                                <option>Overdue</option>
                                <option>Refunded</option>
                            </select>
                            <button class="admin-filter-button" type="button" id="clearTransactionFilters">Clear</button>
                        </div>
                    </div>

                    <div class="overflow-x-auto border-t border-[#e2e8ec]">
                        <table class="admin-student-table admin-directory-table">
                            <thead><tr><th>Student</th><th>Reference</th><th>Description</th><th>Date</th><th>Method</th><th>Amount</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                            <tbody id="transactionTableBody">
                            </tbody>
                        </table>
                    </div>
                    <div class="flex items-center justify-between border-t border-[#e2e8ec] px-4 py-3">
                        <p id="transactionResultCount" class="text-[9px] text-[#89949b]"></p>
                        <nav id="transactionPagination" class="admin-pagination" aria-label="Transaction table pages"></nav>
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">November Collection</h3><p class="mt-0.5 text-[10px] text-[#89949b]">Monthly tuition target</p></header>
                        <div class="border-t border-[#e2e8ec] p-4">
                            <div class="flex items-end justify-between"><div><small id="collectionMonthLabel" class="text-[8px] font-bold tracking-[.45px] text-[#89949b]">COLLECTED</small><strong id="monthlyCollectedAmount" class="mt-1 block text-[22px]">$0</strong></div><span id="monthlyCollectionPercent" class="rounded-full bg-[#edf7f1] px-2 py-1 text-[9px] font-bold text-[#397050]">0%</span></div>
                            <div class="mt-4 h-2 overflow-hidden rounded-full bg-[#e7ecef]"><div id="monthlyCollectionProgress" class="h-full rounded-full bg-[#315d78]" style="width:0%"></div></div>
                            <div class="mt-3 flex justify-between text-[9px] text-[#89949b]"><span id="monthlyCollectionTarget">Target: $310,000</span><strong id="monthlyCollectionRemaining" class="text-[#65737d]">$310,000 remaining</strong></div>
                        </div>
                    </section>

                    <section class="admin-panel overflow-hidden">
                        <header class="px-4 py-3.5"><h3 class="text-[15px] font-semibold">Payment Methods</h3><p class="mt-0.5 text-[10px] text-[#89949b]">November distribution</p></header>
                        <div class="border-t border-[#e2e8ec] p-4 space-y-3">
                            <div class="admin-payment-method" id="bankTransferMethod"><div class="flex justify-between"><span>Bank Transfer</span><strong>0%</strong></div><span><i style="width:0%"></i></span></div>
                            <div class="admin-payment-method" id="cardPaymentMethod"><div class="flex justify-between"><span>Credit / Debit Card</span><strong>0%</strong></div><span><i style="width:0%"></i></span></div>
                            <div class="admin-payment-method" id="cashPaymentMethod"><div class="flex justify-between"><span>Cash</span><strong>0%</strong></div><span><i style="width:0%"></i></span></div>
                        </div>
                    </section>

                    <section class="admin-attention-panel admin-attendance-alert">
                        <span class="admin-attention-icon"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span>
                        <div><strong>Reconciliation Due</strong><p id="reconciliationDueText">November bank reconciliation is due on Nov 30.</p></div>
                    </section>
                </aside>
            </div>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="#" class="hover:text-[#234b67]">System Help</a><a href="#" class="hover:text-[#234b67]">Privacy Policy</a><a href="#" class="hover:text-[#234b67]">Audit Log</a></nav>
            <span>System Version: v1.0</span>
        </footer>
    </div>

    <dialog class="schedule-modal" id="financePaymentModal" aria-labelledby="financePaymentModalTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="financePaymentModalClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/payment-16-regular.svg" alt="" width="22" height="22"></span><div><h2 id="financePaymentModalTitle">Record Payment</h2><p id="financePaymentModalSubtitle">Record or update a student transaction.</p></div></header>
            <form id="financePaymentForm" novalidate>
                <input type="hidden" name="transaction_id">
                <div class="schedule-form-grid">
                    <label><span>Student Name / ID *</span><select name="student" required><option value="">Select student</option><option value="Amaya Mitchell|ST-2846|AM">Amaya Mitchell • ST-2846</option><option value="Daniel Roberts|ST-2845|DR">Daniel Roberts • ST-2845</option><option value="Sophie Nguyen|ST-2844|SN">Sophie Nguyen • ST-2844</option><option value="James Lewis|ST-2843|JL">James Lewis • ST-2843</option><option value="Olivia Parker|ST-2842|OP">Olivia Parker • ST-2842</option><option value="Ethan Williams|ST-2841|EW">Ethan Williams • ST-2841</option></select></label>
                    <label><span>Payment Reference *</span><input name="reference" type="text" maxlength="30" required></label>
                    <label><span>Payment Type *</span><select name="type" required><option value="">Select type</option><option>Tuition Fee</option><option>Examination Fee</option><option>Course Materials</option><option>Registration Fee</option><option>Other</option></select></label>
                    <label><span>Description *</span><input name="description" type="text" maxlength="120" required></label>
                    <label><span>Amount *</span><input name="amount" type="number" min="0.01" step="0.01" required></label>
                    <label><span>Payment Date *</span><input name="date" type="date" required></label>
                    <label><span>Payment Method *</span><select name="method" required><option value="">Select method</option><option>Bank Transfer</option><option>Credit Card</option><option>Debit Card</option><option>Cash</option></select></label>
                    <label><span>Status *</span><select name="status" required><option>Paid</option><option>Pending</option><option>Overdue</option></select></label>
                    <label class="schedule-grid-full"><span>Notes</span><textarea name="notes" maxlength="500" rows="3"></textarea></label>
                </div>
                <p id="financePaymentFeedback" class="schedule-feedback" role="status" aria-live="polite"></p>
                <div class="schedule-actions"><button id="cancelFinancePayment" class="schedule-cancel" type="button">Cancel</button><button id="saveFinancePayment" class="schedule-save" type="submit">Save Payment</button></div>
            </form>
        </div>
    </dialog>

    <dialog class="schedule-modal" id="financeDetailsModal" aria-labelledby="financeDetailsTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="financeDetailsClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/payment-16-regular.svg" alt="" width="22" height="22"></span><div><h2 id="financeDetailsTitle">Transaction Details</h2><p>Read-only financial transaction information.</p></div></header>
            <div id="financeDetails" class="schedule-details-grid"></div>
            <div class="schedule-actions"><button id="closeFinanceDetails" class="schedule-cancel" type="button">Close</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal" id="financeRefundModal" aria-labelledby="financeRefundTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="financeRefundClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/hand-money-outline.svg" alt="" width="22" height="22"></span><div><h2 id="financeRefundTitle">Record Refund</h2><p>Demo refund record only.</p></div></header>
            <form id="financeRefundForm" novalidate>
                <input type="hidden" name="original_id">
                <div class="schedule-form-grid">
                    <label><span>Student *</span><input name="student" type="text" readonly required></label>
                    <label><span>Original Payment *</span><input name="original" type="text" readonly required></label>
                    <label><span>Refund Amount *</span><input name="amount" type="number" min="0.01" step="0.01" required></label>
                    <label><span>Refund Date *</span><input name="date" type="date" required></label>
                    <label class="schedule-grid-full"><span>Reason *</span><textarea name="reason" maxlength="300" rows="3" required></textarea></label>
                    <label><span>Status *</span><select name="status" required><option>Refunded</option><option>Pending</option></select></label>
                </div>
                <p id="financeRefundFeedback" class="schedule-feedback" role="status" aria-live="polite"></p>
                <div class="schedule-actions"><button id="cancelFinanceRefund" class="schedule-cancel" type="button">Cancel</button><button id="saveFinanceRefund" class="schedule-save" type="submit">Record Refund</button></div>
            </form>
        </div>
    </dialog>

    <dialog class="schedule-modal" id="financeInvoiceModal" aria-labelledby="financeInvoiceTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="financeInvoiceClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/assignment-outline.svg" alt="" width="22" height="22"></span><div><h2 id="financeInvoiceTitle">Create Invoice</h2><p>Create or edit a sample student invoice.</p></div></header>
            <form id="financeInvoiceForm" novalidate>
                <input type="hidden" name="invoice_id">
                <div class="schedule-form-grid">
                    <label><span>Student *</span><select name="student" required><option value="">Select student</option><option value="Amaya Mitchell|ST-2846|AM">Amaya Mitchell • ST-2846</option><option value="Daniel Roberts|ST-2845|DR">Daniel Roberts • ST-2845</option><option value="Sophie Nguyen|ST-2844|SN">Sophie Nguyen • ST-2844</option><option value="James Lewis|ST-2843|JL">James Lewis • ST-2843</option><option value="Olivia Parker|ST-2842|OP">Olivia Parker • ST-2842</option><option value="Ethan Williams|ST-2841|EW">Ethan Williams • ST-2841</option></select></label>
                    <label><span>Invoice Number *</span><input name="reference" type="text" maxlength="30" required></label>
                    <label><span>Description *</span><input name="description" type="text" maxlength="120" required></label>
                    <label><span>Due Date *</span><input name="date" type="date" required></label>
                    <label><span>Amount *</span><input name="amount" type="number" min="0.01" step="0.01" required></label>
                    <label><span>Status *</span><select name="status" required><option>Pending</option><option>Overdue</option><option>Paid</option></select></label>
                </div>
                <p id="financeInvoiceFeedback" class="schedule-feedback" role="status" aria-live="polite"></p>
                <div class="schedule-actions"><button id="cancelFinanceInvoice" class="schedule-cancel" type="button">Cancel</button><button id="printFinanceInvoice" class="schedule-secondary" type="button">Print Invoice</button><button id="saveFinanceInvoice" class="schedule-save" type="submit">Save Invoice</button></div>
            </form>
        </div>
    </dialog>

    <dialog class="schedule-modal" id="financeDeleteModal" aria-labelledby="financeDeleteTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" id="financeDeleteClose" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon schedule-danger-icon">&times;</span><div><h2 id="financeDeleteTitle">Delete Transaction</h2><p id="financeDeleteMessage">Remove this transaction?</p></div></header>
            <div class="schedule-actions"><button id="cancelDeleteFinance" class="schedule-cancel" type="button">Cancel</button><button id="confirmDeleteFinance" class="schedule-delete" type="button">Delete Transaction</button></div>
        </div>
    </dialog>
    <div id="financeToast" class="schedule-toast hidden" role="status" aria-live="polite"></div>
</body>
</html>
