<?php
require_once __DIR__ . '/auth.php';
$student = studentRequireAuth();

$studentName = trim($student['first_name'] . ' ' . $student['last_name']);
$studentId = (string) $student['student_number'];
$nameParts = preg_split('/\s+/', $studentName, -1, PREG_SPLIT_NO_EMPTY);
$studentInitials = '';
foreach (array_slice($nameParts ?: [], 0, 2) as $namePart) {
    $studentInitials .= strtoupper(substr($namePart, 0, 1));
}
$studentInitials = $studentInitials !== '' ? $studentInitials : 'ST';
?>

<!DOCTYPE html>
<html lang="en" class="student-finance-document">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments &amp; Finance | Yorkshire Student Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="payments.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/payments.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="announcements.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/announcements.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="payments.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/payments.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="dashboard-page student-payments-page min-h-screen min-w-80 font-sans text-[#20262c] antialiased">
    <?php
    $studentSidebarActive = 'payments';
    include __DIR__ . '/sidebar.php';
    ?>

    <div class="dashboard-shell min-h-screen md:pl-[218px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/90 px-4 backdrop-blur-xl md:px-6">
            <button id="openSidebar" type="button" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] md:hidden" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">Payments &amp; Finance</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block">
                    <span class="sr-only">Search payments</span>
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                    <input id="paymentHeaderSearch" type="search" placeholder="Search payments..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10 xl:w-72">
                </label>

                <div class="relative">
                    <button id="notificationButton" class="relative grid size-9 place-items-center rounded-lg text-[#52606b] transition hover:bg-[#e7eef3]" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                    </button>
                    <div id="notificationPanel" class="notification-panel absolute top-full right-0 z-40 mt-2 hidden w-80 overflow-hidden rounded-lg border border-[#d9e1e6] bg-white text-[#334653] shadow-lg" role="region" aria-label="Notifications">
                        <div class="notification-panel-header flex items-center justify-between border-b border-[#d9e1e6] px-3 py-2.5">
                            <h2 class="text-[11px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#eaf2f8] px-2 py-0.5 text-[8px] font-semibold text-[#35617e]">0 unread</span>
                        </div>
                        <div class="notification-list max-h-60 overflow-y-auto"></div>
                        <a href="announcements.php" class="notification-panel-footer block border-t border-[#d9e1e6] px-3 py-2.5 text-center text-[9px] font-semibold text-[#35536a] transition hover:bg-[#f4f7f9]">View all announcements</a>
                    </div>
                </div>

                <div class="relative">
                    <button id="profileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="profileMenu">
                        <span class="grid size-8 place-items-center rounded-full bg-[#dfe8ee] text-[10px] font-bold text-[#23445c]"><?= htmlspecialchars($studentInitials, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="hidden leading-tight sm:block">
                            <strong class="block text-[10px] font-semibold"><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <small class="text-[8px] text-[#7c8790]">Student ID: <?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></small>
                        </span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="profileMenu" class="notification-panel profile-menu absolute top-full right-0 z-40 mt-2 hidden w-64 overflow-hidden rounded-lg py-1.5 shadow-lg" role="menu" aria-labelledby="profileButton">
                        <div class="profile-menu-header px-3 py-2">
                            <p class="text-[10px] font-semibold">Account</p>
                            <p class="profile-menu-student-id mt-0.5 truncate text-[9px]"><?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <a href="profile.php" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">My Profile</a>
                        <a href="dashboard.php#settings" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">Settings</a>
                        <div class="profile-menu-divider my-1"></div>
                        <form action="process/sign-out-process.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?= studentEscape(studentCsrfToken()) ?>">
                            <button type="submit" class="profile-menu-signout block w-full px-3 py-2 text-left text-[10px]" role="menuitem">Sign Out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="dashboard-scrollbar px-4 py-5 sm:px-6 lg:px-7">
            <section class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">STUDENT FINANCE</p>
                    <h2 class="mt-1 text-[25px] leading-tight font-semibold tracking-[-.7px] text-[#25313a]">Payments &amp; Finance</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Review your tuition, invoices, payment history and account balance.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button id="downloadStatementButton" class="admin-outline-button px-4" type="button">Download Statement</button>
                    <button id="makePaymentButton" class="student-payment-primary-action" type="button">
                        <img src="../icons/hand-money-outline.svg" alt="" aria-hidden="true">
                        Make Payment
                    </button>
                </div>
            </section>

            <div class="student-finance-demo-notice" role="note">
                <span aria-hidden="true">i</span>
                <p><strong>Frontend demo:</strong> payments, invoices, receipts and refunds shown here are sample data. The payment flow is simulated; no payment is processed and no card details are requested or stored.</p>
            </div>

            <section class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Finance summary">
                <article class="admin-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TOTAL FEES</p><strong id="financeTotalFees" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">£0.00</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Current account invoices</div>
                </article>
                <article class="admin-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TOTAL PAID</p><strong id="financeTotalPaid" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">£0.00</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/payment-16-regular.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Net of completed refunds</div>
                </article>
                <article class="admin-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">OUTSTANDING</p><strong id="financeOutstanding" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">£0.00</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span></div>
                    <div id="financeOutstandingNote" class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">No outstanding invoices</div>
                </article>
                <article class="admin-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">PAYMENT STATUS</p><strong id="financeAccountStatus" class="mt-2 block text-[20px] leading-none tracking-[-.5px]">—</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/progress-check.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Your current fee account</div>
                </article>
            </section>

            <section class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1.35fr)_minmax(280px,.65fr)]" aria-label="Tuition overview">
                <article class="admin-panel student-finance-panel overflow-hidden">
                    <header class="student-finance-panel-heading">
                        <div><h3>Tuition Overview</h3><p>Semester 1 · 2026/27 academic year</p></div>
                        <span id="tuitionProgressLabel" class="student-finance-pill">0% paid</span>
                    </header>
                    <div class="student-finance-panel-body">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div><span class="student-finance-muted-label">TUITION FEE</span><strong id="tuitionFeeTotal" class="mt-1 block text-[25px] font-semibold tracking-[-.6px]">£0.00</strong></div>
                            <div class="text-right"><span class="student-finance-muted-label">REMAINING BALANCE</span><strong id="tuitionFeeBalance" class="mt-1 block text-[17px] font-semibold">£0.00</strong></div>
                        </div>
                        <div class="student-finance-progress-track mt-4" role="progressbar" aria-label="Tuition paid" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span id="tuitionProgressBar"></span></div>
                        <div class="mt-2 flex justify-between text-[9px] text-[#87939a]"><span id="tuitionPaidLabel">£0.00 paid</span><span id="tuitionProgressPercent">0%</span></div>
                        <div class="student-finance-next-due mt-5">
                            <span class="student-finance-next-due-icon"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span>
                            <div><span class="student-finance-muted-label">NEXT PAYMENT DUE</span><strong id="nextPaymentDue" class="mt-1 block text-[11px] font-semibold">—</strong><p id="nextPaymentAmount" class="mt-1 text-[9px] text-[#7e8991]"></p></div>
                            <button id="tuitionPayNowButton" class="student-finance-small-action ml-auto" type="button">Pay Now</button>
                        </div>
                        <div id="tuitionInstallmentList" class="student-finance-installment-list mt-4" aria-label="Tuition instalment schedule"></div>
                    </div>
                </article>

                <article class="admin-panel student-finance-panel overflow-hidden">
                    <header class="student-finance-panel-heading">
                        <div><h3>Payment Methods</h3><p>Options available in this demo</p></div>
                        <span class="student-finance-method-lock" aria-label="No payment details stored">Demo</span>
                    </header>
                    <div class="student-finance-method-list">
                        <div><span class="student-finance-method-mark">V</span><span><strong>Visa</strong><small>Credit or debit</small></span><i>Available</i></div>
                        <div><span class="student-finance-method-mark">M</span><span><strong>Mastercard</strong><small>Credit or debit</small></span><i>Available</i></div>
                        <div><span class="student-finance-method-mark"><img src="../icons/payment-16-regular.svg" alt="" aria-hidden="true"></span><span><strong>Bank transfer</strong><small>Manual transfer option</small></span><i>Available</i></div>
                        <div><span class="student-finance-method-mark"><img src="../icons/hand-money-outline.svg" alt="" aria-hidden="true"></span><span><strong>Online banking</strong><small>Demo selection only</small></span><i>Available</i></div>
                    </div>
                    <p class="student-finance-method-footnote">Selecting a method only records a frontend demonstration. No gateway is opened and no funds are moved.</p>
                </article>
            </section>

            <section id="financeAccountNotice" class="student-finance-account-notice mt-5" aria-live="polite">
                <span class="student-finance-notice-icon"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span>
                <div><strong id="financeNoticeTitle">Account information</strong><p id="financeNoticeText"></p></div>
                <button id="financeHelpButton" class="student-finance-text-button ml-auto" type="button">Payment guidance</button>
            </section>

            <section class="admin-panel mt-5 min-w-0 overflow-hidden" aria-labelledby="paymentHistoryHeading">
                <header class="student-finance-panel-heading">
                    <div><h3 id="paymentHistoryHeading">Payment History</h3><p>Completed, pending and unsuccessful payment attempts.</p></div>
                    <span class="student-finance-panel-icon"><img src="../icons/payment-16-regular.svg" alt="" aria-hidden="true"></span>
                </header>
                <div class="student-finance-filter-grid" aria-label="Filter payment history">
                    <label class="student-finance-search"><span class="sr-only">Search transactions</span><img src="../icons/search-rounded.svg" alt="" aria-hidden="true"><input id="paymentSearch" type="search" placeholder="Transaction, invoice or description"></label>
                    <label><span class="sr-only">Filter payment status</span><select id="paymentStatusFilter"><option value="">All statuses</option><option>Paid</option><option>Partially Refunded</option><option>Refunded</option><option>Pending</option><option>Failed</option></select></label>
                    <label><span class="sr-only">Filter payment method</span><select id="paymentMethodFilter"><option value="">All methods</option><option>Visa</option><option>Mastercard</option><option>Bank Transfer</option><option>Online Banking</option></select></label>
                    <label><span class="sr-only">Filter payments from date</span><input id="paymentDateFrom" type="date" aria-label="Payment date from"></label>
                    <label><span class="sr-only">Filter payments to date</span><input id="paymentDateTo" type="date" aria-label="Payment date to"></label>
                    <label><span class="sr-only">Filter payment academic period</span><select id="paymentPeriodFilter"><option value="">All periods</option><option value="current-semester">Current semester</option><option value="academic-year">Academic year 2026/27</option><option value="previous-year">Previous academic year</option></select></label>
                    <button id="clearPaymentFilters" class="admin-filter-button" type="button">Clear Filters</button>
                </div>
                <div class="overflow-x-auto border-t border-[#e2e8ec]">
                    <table class="admin-student-table admin-directory-table student-finance-table">
                        <thead><tr><th>Transaction</th><th>Invoice</th><th>Date</th><th>Method</th><th>Amount</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody id="paymentHistoryBody"></tbody>
                    </table>
                </div>
                <div class="student-finance-table-footer"><p id="paymentHistoryCount" class="text-[9px] text-[#89949b]" aria-live="polite"></p><nav id="paymentHistoryPagination" class="admin-pagination" aria-label="Payment history pages"></nav></div>
            </section>

            <section class="admin-panel mt-5 min-w-0 overflow-hidden" aria-labelledby="invoiceDirectoryHeading">
                <header class="student-finance-panel-heading">
                    <div><h3 id="invoiceDirectoryHeading">Invoices &amp; Fee Breakdown</h3><p>View and print invoices issued to your student account.</p></div>
                    <span class="student-finance-panel-icon"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span>
                </header>
                <div class="student-finance-filter-grid student-finance-invoice-filters" aria-label="Filter invoices">
                    <label class="student-finance-search"><span class="sr-only">Search invoices</span><img src="../icons/search-rounded.svg" alt="" aria-hidden="true"><input id="invoiceSearch" type="search" placeholder="Invoice number or description"></label>
                    <label><span class="sr-only">Filter invoice status</span><select id="invoiceStatusFilter"><option value="">All statuses</option><option>Paid</option><option>Partially Paid</option><option>Unpaid</option><option>Overdue</option></select></label>
                    <label><span class="sr-only">Filter invoice payment method</span><select id="invoiceMethodFilter"><option value="">All methods</option><option>Visa</option><option>Mastercard</option><option>Bank Transfer</option><option>Online Banking</option></select></label>
                    <label><span class="sr-only">Filter invoice issue date from</span><input id="invoiceDateFrom" type="date" aria-label="Invoice issue date from"></label>
                    <label><span class="sr-only">Filter invoice issue date to</span><input id="invoiceDateTo" type="date" aria-label="Invoice issue date to"></label>
                    <label><span class="sr-only">Filter invoice academic period</span><select id="invoicePeriodFilter"><option value="">All periods</option><option value="current-semester">Current semester</option><option value="academic-year">Academic year 2026/27</option><option value="previous-year">Previous academic year</option></select></label>
                    <button id="clearInvoiceFilters" class="admin-filter-button" type="button">Clear Filters</button>
                </div>
                <div class="overflow-x-auto border-t border-[#e2e8ec]">
                    <table class="admin-student-table admin-directory-table student-finance-table">
                        <thead><tr><th>Invoice</th><th>Fee Description</th><th>Issue Date</th><th>Due Date</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody id="invoiceTableBody"></tbody>
                    </table>
                </div>
                <div class="student-finance-table-footer"><p id="invoiceCount" class="text-[9px] text-[#89949b]" aria-live="polite"></p><nav id="invoicePagination" class="admin-pagination" aria-label="Invoice pages"></nav></div>
            </section>

            <section class="admin-panel mt-5 min-w-0 overflow-hidden" aria-labelledby="refundHistoryHeading">
                <header class="student-finance-panel-heading">
                    <div><h3 id="refundHistoryHeading">Refund History</h3><p>Read-only status of refunds associated with your account.</p></div>
                    <span class="student-finance-panel-icon"><img src="../icons/hand-money-outline.svg" alt="" aria-hidden="true"></span>
                </header>
                <div class="overflow-x-auto border-t border-[#e2e8ec]">
                    <table class="admin-student-table admin-directory-table student-finance-table">
                        <thead><tr><th>Refund Reference</th><th>Original Payment</th><th>Reason</th><th>Requested Date</th><th>Amount</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody id="refundHistoryBody"></tbody>
                    </table>
                </div>
                <div class="student-finance-table-footer"><p id="refundHistoryCount" class="text-[9px] text-[#89949b]"></p></div>
            </section>

            <section class="mt-5 grid gap-5 md:grid-cols-2">
                <article class="admin-panel student-finance-help-card">
                    <span class="student-finance-help-icon"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span>
                    <div><h3>Need help with your account?</h3><p>Review common tuition and payment questions, or contact the institute through your usual student services channel.</p><button id="financeFaqButton" class="student-finance-text-button mt-3" type="button">View payment FAQs</button></div>
                </article>
                <article class="admin-panel student-finance-help-card">
                    <span class="student-finance-help-icon"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span>
                    <div><h3>Payment timeline</h3><p>Bank transfers may take several working days to appear on your account. This prototype does not connect to a bank or payment provider.</p><button id="financeTimelineButton" class="student-finance-text-button mt-3" type="button">Read payment guidance</button></div>
                </article>
            </section>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="dashboard.php#portal-help" class="hover:text-[#234b67]">Student Help</a><a href="profile.php" class="hover:text-[#234b67]">Account Profile</a></nav>
            <span>Student Finance • Demo</span>
        </footer>
    </div>

    <dialog class="schedule-modal student-finance-modal" id="paymentWizardModal" aria-labelledby="paymentWizardTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="paymentWizardModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/payment-16-regular.svg" alt="" width="22" height="22"></span><div><h2 id="paymentWizardTitle">Make a Payment</h2><p>Five-step frontend demonstration. No payment details are collected.</p></div></header>
            <div class="student-payment-stepper" aria-label="Payment steps"><span data-step-marker="1">1</span><i></i><span data-step-marker="2">2</span><i></i><span data-step-marker="3">3</span><i></i><span data-step-marker="4">4</span><i></i><span data-step-marker="5">5</span></div>
            <form id="paymentWizardForm" novalidate>
                <section class="student-payment-step" data-payment-step="1">
                    <h3>Step 1 · Select an invoice</h3>
                    <p>Choose an invoice with an outstanding balance.</p>
                    <label class="student-payment-field"><span>Invoice</span><select id="wizardInvoiceSelect" required></select></label>
                    <div id="wizardInvoiceSummary" class="student-payment-selection-summary" aria-live="polite"></div>
                </section>
                <section class="student-payment-step" data-payment-step="2" hidden>
                    <h3>Step 2 · Enter an amount</h3>
                    <p>You may pay the full outstanding balance or a smaller amount.</p>
                    <label class="student-payment-field"><span>Payment amount (<span class="currency-code">GBP</span>)</span><input id="wizardAmount" type="number" min="0.01" step="0.01" inputmode="decimal" required></label>
                    <p id="wizardAmountLimit" class="student-payment-field-hint"></p>
                </section>
                <section class="student-payment-step" data-payment-step="3" hidden>
                    <h3>Step 3 · Payment method &amp; billing</h3>
                    <p>Select a sample method. No gateway or card form will be opened.</p>
                    <div class="student-payment-form-grid">
                        <label class="student-payment-field"><span>Payment method</span><select id="wizardMethod" required><option value="">Select a method</option><option>Visa</option><option>Mastercard</option><option>Bank Transfer</option><option>Online Banking</option></select></label>
                        <label class="student-payment-field"><span>Billing email</span><input id="wizardEmail" type="email" maxlength="120" placeholder="name@example.com" autocomplete="email" required></label>
                        <label class="student-payment-field student-payment-field-wide"><span>Reference / notes <small>(optional)</small></span><input id="wizardReferenceNote" type="text" maxlength="120" placeholder="Add a note for this demo transaction"></label>
                    </div>
                    <p id="wizardGatewayNotice" class="student-payment-safety-note"><strong>Privacy:</strong> Secure payment gateway would open here for a real card payment. No gateway is connected; never enter a card number, CVV, PIN or bank password in this prototype.</p>
                </section>
                <section class="student-payment-step" data-payment-step="4" hidden>
                    <h3>Step 4 · Review your payment</h3>
                    <p>Check the invoice and amount before continuing to the demo confirmation.</p>
                    <div id="wizardReviewDetails" class="student-payment-review-grid"></div>
                    <div class="student-payment-safety-note"><strong>Demo only:</strong> Continuing will update this page's sample data until you refresh. No real payment will be processed.</div>
                </section>
                <section class="student-payment-step" data-payment-step="5" hidden>
                    <h3>Step 5 · Confirm demo payment</h3>
                    <div id="wizardFinalReview" class="student-payment-final-review"></div>
                    <label class="student-payment-confirm-check"><input id="wizardDemoConfirm" type="checkbox" required><span>I understand this is a frontend simulation and no funds will be transferred.</span></label>
                    <p id="demoProcessingMessage" class="student-payment-processing" role="status" hidden><span aria-hidden="true"></span>Recording this demo payment locally…</p>
                </section>
                <p id="paymentWizardFeedback" class="schedule-feedback" role="status" aria-live="polite"></p>
                <div class="schedule-actions student-payment-wizard-actions">
                    <button id="cancelPaymentWizard" class="schedule-cancel" type="button">Cancel</button>
                    <button id="paymentWizardBack" class="schedule-secondary" type="button" hidden>Back</button>
                    <button id="paymentWizardNext" class="schedule-save" type="button">Continue</button>
                    <button id="confirmDemoPayment" class="schedule-save" type="button" hidden>Confirm Demo Payment</button>
                </div>
            </form>
        </div>
    </dialog>

    <dialog class="schedule-modal student-finance-modal" id="paymentSuccessModal" aria-labelledby="paymentSuccessTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="paymentSuccessModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon student-finance-success-icon"><img src="../icons/progress-check.svg" alt="" width="22" height="22"></span><div><h2 id="paymentSuccessTitle">Demo Payment Recorded</h2><p>No payment was sent to a bank or payment provider.</p></div></header>
            <div id="paymentSuccessDetails" class="student-payment-success-details"></div>
            <div class="student-payment-safety-note mt-4">This confirmation and reference exist only in the current page session. Refreshing the page restores the original sample data.</div>
            <div class="schedule-actions"><button id="successViewReceipt" class="schedule-secondary" type="button">View Receipt</button><button id="closePaymentSuccess" class="schedule-save" type="button">Done</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal student-finance-modal" id="paymentDetailsModal" aria-labelledby="paymentDetailsTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="paymentDetailsModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/payment-16-regular.svg" alt="" width="22" height="22"></span><div><h2 id="paymentDetailsTitle">Payment Details</h2><p>Read-only transaction record.</p></div></header>
            <div id="paymentDetailsContent" class="schedule-details-grid"></div>
            <div class="schedule-actions"><button id="paymentDetailsReceipt" class="schedule-secondary" type="button">View Receipt</button><button class="schedule-cancel" type="button" data-close-dialog="paymentDetailsModal">Close</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal student-finance-modal" id="invoiceDetailsModal" aria-labelledby="invoiceDetailsTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="invoiceDetailsModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/assignment-outline.svg" alt="" width="22" height="22"></span><div><h2 id="invoiceDetailsTitle">Invoice Details</h2><p>Review fee breakdown and due date.</p></div></header>
            <div id="invoiceDetailsContent" class="schedule-details-grid"></div>
            <div class="schedule-actions"><button id="invoiceDetailsPay" class="schedule-save" type="button">Pay Now</button><button id="invoiceDetailsPrint" class="schedule-secondary" type="button">Print Invoice</button><button class="schedule-cancel" type="button" data-close-dialog="invoiceDetailsModal">Close</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal student-finance-modal" id="receiptModal" aria-labelledby="receiptTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="receiptModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/payment-16-regular.svg" alt="" width="22" height="22"></span><div><h2 id="receiptTitle">Payment Receipt</h2><p>Printable frontend demo receipt.</p></div></header>
            <div id="receiptPreview" class="student-finance-document-preview"></div>
            <p class="student-finance-print-note">Use your browser’s print dialog and choose “Save as PDF” to save a copy.</p>
            <div class="schedule-actions"><button id="printReceiptButton" class="schedule-save" type="button">Print / Save as PDF</button><button class="schedule-cancel" type="button" data-close-dialog="receiptModal">Close</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal student-finance-modal" id="refundDetailsModal" aria-labelledby="refundDetailsTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="refundDetailsModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/hand-money-outline.svg" alt="" width="22" height="22"></span><div><h2 id="refundDetailsTitle">Refund Details</h2><p>Read-only refund information.</p></div></header>
            <div id="refundDetailsContent" class="schedule-details-grid"></div>
            <div class="schedule-actions"><button class="schedule-cancel" type="button" data-close-dialog="refundDetailsModal">Close</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal student-finance-modal" id="statementModal" aria-labelledby="statementTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="statementModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/assignment-outline.svg" alt="" width="22" height="22"></span><div><h2 id="statementTitle">Account Statement</h2><p>Generate a frontend account summary for printing or CSV export.</p></div></header>
            <div class="student-statement-controls">
                <label class="student-payment-field"><span>Academic period</span><select id="statementPeriod"><option value="current-semester">Current semester · 2026/27</option><option value="academic-year">Academic year · 2026/27</option><option value="previous-year">Previous academic year</option><option value="custom">Custom date range</option></select></label>
                <div id="statementCustomDates" class="student-statement-date-grid" hidden>
                    <label class="student-payment-field"><span>From</span><input id="statementFrom" type="date"></label>
                    <label class="student-payment-field"><span>To</span><input id="statementTo" type="date"></label>
                </div>
            </div>
            <div id="statementPreview" class="student-finance-document-preview" aria-live="polite"></div>
            <p class="student-finance-print-note">Statement output is generated locally from the sample data displayed on this page.</p>
            <div class="schedule-actions"><button id="printStatementButton" class="schedule-secondary" type="button">Print Statement</button><button id="exportStatementCsvButton" class="schedule-save" type="button">Export CSV</button><button class="schedule-cancel" type="button" data-close-dialog="statementModal">Close</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal student-finance-modal" id="financeHelpModal" aria-labelledby="financeHelpTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="financeHelpModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/announcement-megaphone.svg" alt="" width="22" height="22"></span><div><h2 id="financeHelpTitle">Payment Guidance</h2><p>General information for your student finance account.</p></div></header>
            <div id="financeHelpContent" class="student-finance-help-content"></div>
            <div class="schedule-actions"><button class="schedule-cancel" type="button" data-close-dialog="financeHelpModal">Close</button></div>
        </div>
    </dialog>

    <div id="financeToast" class="schedule-toast hidden" role="status" aria-live="polite"></div>
    <section id="paymentPrintSheet" class="student-finance-print-sheet" aria-hidden="true"></section>
</body>
</html>
