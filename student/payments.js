(function () {
    'use strict';

    const currency = 'GBP';
    const studentNameElement = document.querySelector('#profileButton strong');
    const studentName = studentNameElement ? studentNameElement.textContent.trim() : 'Student Name';
    const studentId = 'B-12345';

    const invoices = [
        { id: 'INV-2026-001', reference: 'INV-2026-001', description: 'Semester Tuition Fee', category: 'Tuition', issueDate: '2026-08-01', dueDate: '2026-12-15', subtotal: 8000, discount: 0, total: 8000, paid: 6750, currency: currency, period: '2026/27' },
        { id: 'INV-2026-002', reference: 'INV-2026-002', description: 'Student Registration Fee', category: 'Registration', issueDate: '2026-08-10', dueDate: '2026-09-10', subtotal: 250, discount: 0, total: 250, paid: 250, currency: currency, period: '2026/27' },
        { id: 'INV-2026-003', reference: 'INV-2026-003', description: 'Semester Examination Fee', category: 'Examination', issueDate: '2026-09-01', dueDate: '2026-12-01', subtotal: 100, discount: 0, total: 100, paid: 100, currency: currency, period: '2026/27' },
        { id: 'INV-2026-004', reference: 'INV-2026-004', description: 'Library and Learning Resources', category: 'Course Materials', issueDate: '2026-09-15', dueDate: '2026-10-15', subtotal: 50, discount: 0, total: 50, paid: 30, currency: currency, period: '2026/27' },
        { id: 'INV-2026-005', reference: 'INV-2026-005', description: 'Graduation Services Fee', category: 'Student Services', issueDate: '2026-10-01', dueDate: '2026-12-30', subtotal: 300, discount: 0, total: 300, paid: 300, currency: currency, period: '2026/27' },
        { id: 'INV-2025-0192', reference: 'INV-2025-0192', description: 'Student ID Card Replacement', category: 'Student Services', issueDate: '2025-09-10', dueDate: '2025-09-30', subtotal: 30, discount: 30, total: 0, paid: 0, currency: currency, period: '2025/26' }
    ];

    const paymentHistory = [
        { id: 'TXN-2026-0815', reference: 'PAY-2026-0815', invoiceId: 'INV-2026-001', description: 'Tuition instalment 1', date: '2026-08-15', method: 'Bank Transfer', amount: 2000, currency: currency, status: 'Paid', receiptNumber: 'YI-RCPT-260815' },
        { id: 'TXN-2026-1015', reference: 'PAY-2026-1015', invoiceId: 'INV-2026-001', description: 'Tuition instalment 2', date: '2026-10-15', method: 'Visa', amount: 2000, currency: currency, status: 'Paid', receiptNumber: 'YI-RCPT-261015' },
        { id: 'TXN-2026-1115', reference: 'PAY-2026-1115', invoiceId: 'INV-2026-001', description: 'Tuition instalment 3', date: '2026-11-15', method: 'Mastercard', amount: 2000, currency: currency, status: 'Paid', receiptNumber: 'YI-RCPT-261115' },
        { id: 'TXN-2026-1122', reference: 'PAY-2026-1122', invoiceId: 'INV-2026-001', description: 'Tuition instalment 4', date: '2026-11-22', method: 'Online Banking', amount: 750, currency: currency, status: 'Paid', receiptNumber: 'YI-RCPT-261122' },
        { id: 'TXN-2026-0903', reference: 'PAY-2026-0903', invoiceId: 'INV-2026-002', description: 'Student registration', date: '2026-09-03', method: 'Bank Transfer', amount: 250, currency: currency, status: 'Paid', receiptNumber: 'YI-RCPT-260903' },
        { id: 'TXN-2026-1002', reference: 'PAY-2026-1002', invoiceId: 'INV-2026-003', description: 'Examination fee', date: '2026-10-02', method: 'Visa', amount: 100, currency: currency, status: 'Paid', receiptNumber: 'YI-RCPT-261002' },
        { id: 'TXN-2026-1018', reference: 'PAY-2026-1018', invoiceId: 'INV-2026-004', description: 'Library and learning resources', date: '2026-10-18', method: 'Mastercard', amount: 50, currency: currency, status: 'Partially Refunded', receiptNumber: 'YI-RCPT-261018', refundedAmount: 20 },
        { id: 'TXN-2026-1110', reference: 'PAY-2026-1110', invoiceId: 'INV-2026-005', description: 'Graduation services fee', date: '2026-11-10', method: 'Bank Transfer', amount: 300, currency: currency, status: 'Paid', receiptNumber: 'YI-RCPT-261110' },
        { id: 'TXN-2025-0922', reference: 'PAY-2025-0922', invoiceId: 'INV-2025-0192', description: 'Student ID card replacement', date: '2025-09-22', method: 'Visa', amount: 30, currency: currency, status: 'Refunded', receiptNumber: 'YI-RCPT-250922', refundedAmount: 30 },
        { id: 'TXN-2026-1124-P', reference: 'PAY-TRY-1124', invoiceId: 'INV-2026-001', description: 'Tuition payment attempt', date: '2026-11-24', method: 'Online Banking', amount: 125, currency: currency, status: 'Pending', receiptNumber: '' },
        { id: 'TXN-2026-1108-F', reference: 'PAY-TRY-1108', invoiceId: 'INV-2026-004', description: 'Library fee payment attempt', date: '2026-11-08', method: 'Mastercard', amount: 80, currency: currency, status: 'Failed', receiptNumber: '' }
    ];

    const refunds = [
        { id: 'REF-2026-0048', originalPaymentId: 'TXN-2026-1018', reason: 'Duplicate library resource charge', date: '2026-10-28', amount: 20, currency: currency, status: 'Refunded', note: 'Partial refund completed.' },
        { id: 'REF-2025-0012', originalPaymentId: 'TXN-2025-0922', reason: 'Student ID card replacement cancelled', date: '2025-10-02', amount: 30, currency: currency, status: 'Refunded', note: 'Full refund completed.' },
        { id: 'REF-2026-0052', originalPaymentId: 'TXN-2026-1115', reason: 'Tuition adjustment review', date: '2026-11-21', amount: 45, currency: currency, status: 'Processing', note: 'The sample request is awaiting review.' },
        { id: 'REF-2026-0054', originalPaymentId: 'TXN-2026-1002', reason: 'Examination fee review', date: '2026-11-18', amount: 12, currency: currency, status: 'Rejected', note: 'The sample request was not approved.' },
        { id: 'REF-2026-0055', originalPaymentId: 'TXN-2026-1018', reason: 'Learning resource charge query', date: '2026-11-23', amount: 18, currency: currency, status: 'Requested', note: 'The sample request has been received.' }
    ];

    const tuitionInstallments = [
        { number: 1, dueDate: '2026-08-15', amount: 2000 },
        { number: 2, dueDate: '2026-10-15', amount: 2000 },
        { number: 3, dueDate: '2026-11-15', amount: 2000 },
        { number: 4, dueDate: '2026-12-15', amount: 2000 }
    ];

    const pageSize = 5;
    let paymentPage = 1;
    let invoicePage = 1;
    let activePaymentId = '';
    let activeInvoiceId = '';
    let lastDemoTransactionId = '';
    let demoReferenceSequence = 0;
    let wizardStep = 1;
    let lastStatement = null;
    let financeToastTimer = null;

    const $ = function (id) {
        return document.getElementById(id);
    };

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatMoney(amount, moneyCurrency) {
        const selectedCurrency = moneyCurrency || currency;
        return new Intl.NumberFormat('en-GB', {
            style: 'currency',
            currency: selectedCurrency,
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(Number(amount) || 0);
    }

    function formatDate(dateValue) {
        if (!dateValue) return '—';
        const date = new Date(dateValue + 'T12:00:00');
        if (Number.isNaN(date.getTime())) return '—';
        return new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }).format(date);
    }

    function getTodayKey() {
        const now = new Date();
        return now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
    }

    function findInvoice(invoiceId) {
        return invoices.find(function (invoice) { return invoice.id === invoiceId; }) || null;
    }

    function findPayment(paymentId) {
        return paymentHistory.find(function (payment) { return payment.id === paymentId; }) || null;
    }

    function findRefund(refundId) {
        return refunds.find(function (refund) { return refund.id === refundId; }) || null;
    }

    function invoiceBalance(invoice) {
        return Math.max(0, Number(invoice.total) - Number(invoice.paid));
    }

    function invoiceStatus(invoice) {
        const balance = invoiceBalance(invoice);
        if (balance <= 0.001) return 'Paid';
        if (invoice.dueDate < getTodayKey()) return 'Overdue';
        if (Number(invoice.paid) > 0) return 'Partially Paid';
        return 'Unpaid';
    }

    function statusBadge(status) {
        const standard = {
            Paid: 'status-paid',
            Pending: 'status-pending',
            Overdue: 'status-overdue',
            Refunded: 'status-refunded'
        };
        const custom = {
            'Partially Paid': 'student-finance-status-partially-paid',
            'Partially Refunded': 'student-finance-status-partially-refunded',
            Processing: 'student-finance-status-processing',
            Requested: 'student-finance-status-requested',
            Failed: 'student-finance-status-failed',
            Rejected: 'student-finance-status-rejected',
            Unpaid: 'student-finance-status-unpaid',
            Upcoming: 'student-finance-status-processing',
            'Due Soon': 'status-pending'
        };
        const className = standard[status] || custom[status] || 'status-review';
        return '<span class="admin-status ' + className + '">' + escapeHtml(status) + '</span>';
    }

    function showToast(message) {
        const toast = $('financeToast');
        if (!toast) return;
        toast.textContent = message;
        toast.classList.remove('hidden');
        window.clearTimeout(financeToastTimer);
        financeToastTimer = window.setTimeout(function () {
            toast.classList.add('hidden');
        }, 3200);
    }

    function setFeedback(message) {
        const feedback = $('paymentWizardFeedback');
        if (feedback) feedback.textContent = message;
    }

    function renderGatewayNotice(method) {
        const notice = $('wizardGatewayNotice');
        if (method === 'Visa' || method === 'Mastercard') {
            notice.innerHTML = '<strong>Secure payment gateway would open here.</strong> This frontend demo is not connected to a gateway. Do not enter card numbers, CVV or a PIN.';
        } else if (method) {
            notice.innerHTML = '<strong>Demo selection only:</strong> ' + escapeHtml(method) + ' will not initiate a transfer. No bank details or passwords are requested or stored.';
        } else {
            notice.innerHTML = '<strong>Privacy:</strong> Secure payment gateway would open here for a real card payment. No gateway is connected; never enter a card number, CVV, PIN or bank password in this prototype.';
        }
    }

    function showDialog(dialogId) {
        const dialog = $(dialogId);
        if (dialog && !dialog.open) dialog.showModal();
    }

    function closeDialog(dialogId) {
        const dialog = $(dialogId);
        if (dialog && dialog.open) dialog.close();
    }

    function getPeriodRange(period) {
        if (period === 'current-semester') return { start: '2026-08-01', end: '2027-01-31', label: 'Current semester · 2026/27' };
        if (period === 'academic-year') return { start: '2026-08-01', end: '2027-07-31', label: 'Academic year · 2026/27' };
        if (period === 'previous-year') return { start: '2025-08-01', end: '2026-07-31', label: 'Previous academic year' };
        return null;
    }

    function matchesPeriod(date, period) {
        if (!period) return true;
        const range = getPeriodRange(period);
        return !!range && date >= range.start && date <= range.end;
    }

    function isSettledPayment(payment) {
        return payment.status === 'Paid' || payment.status === 'Partially Refunded' || payment.status === 'Refunded';
    }

    function getOpenInvoices() {
        return invoices.filter(function (invoice) { return invoiceBalance(invoice) > 0.001; });
    }

    function renderSummary() {
        const total = invoices.reduce(function (sum, invoice) { return sum + Number(invoice.total); }, 0);
        const paid = invoices.reduce(function (sum, invoice) { return sum + Number(invoice.paid); }, 0);
        const outstanding = invoices.reduce(function (sum, invoice) { return sum + invoiceBalance(invoice); }, 0);
        const openInvoices = getOpenInvoices();
        const overdueInvoices = openInvoices.filter(function (invoice) { return invoiceStatus(invoice) === 'Overdue'; });
        const tuitionInvoice = invoices.find(function (invoice) { return invoice.category === 'Tuition'; });
        const tuitionPercent = tuitionInvoice && tuitionInvoice.total
            ? Math.round((tuitionInvoice.paid / tuitionInvoice.total) * 100)
            : 0;

        $('financeTotalFees').textContent = formatMoney(total);
        $('financeTotalPaid').textContent = formatMoney(paid);
        $('financeOutstanding').textContent = formatMoney(outstanding);
        $('financeOutstandingNote').textContent = openInvoices.length + ' outstanding invoice' + (openInvoices.length === 1 ? '' : 's');

        let accountStatus = 'Paid in Full';
        if (overdueInvoices.length) accountStatus = 'Overdue';
        else if (outstanding > 0 && paid > 0) accountStatus = 'Partially Paid';
        else if (outstanding > 0) accountStatus = 'Unpaid';
        $('financeAccountStatus').textContent = accountStatus;
        $('financeAccountStatus').className = 'mt-2 block text-[20px] leading-none tracking-[-.5px]' + (accountStatus === 'Overdue' ? ' text-[#b25e62]' : '');

        if (tuitionInvoice) {
            $('tuitionFeeTotal').textContent = formatMoney(tuitionInvoice.total);
            $('tuitionFeeBalance').textContent = formatMoney(invoiceBalance(tuitionInvoice));
            $('tuitionPaidLabel').textContent = formatMoney(tuitionInvoice.paid) + ' paid';
            $('tuitionProgressPercent').textContent = tuitionPercent + '%';
            $('tuitionProgressLabel').textContent = tuitionPercent + '% paid';
            $('tuitionProgressBar').style.width = tuitionPercent + '%';
            const progress = $('tuitionProgressBar').parentElement;
            progress.setAttribute('aria-valuenow', String(tuitionPercent));
        }

        const nextInstallment = getInstallmentDetails().find(function (installment) {
            return installment.status !== 'Paid' && installment.balance > 0;
        });
        if (overdueInvoices.length) {
            const firstOverdue = overdueInvoices.slice().sort(function (a, b) { return a.dueDate.localeCompare(b.dueDate); })[0];
            $('nextPaymentDue').textContent = 'Overdue · ' + formatDate(firstOverdue.dueDate);
            $('nextPaymentAmount').textContent = formatMoney(invoiceBalance(firstOverdue), firstOverdue.currency) + ' outstanding · ' + firstOverdue.reference;
        } else if (nextInstallment) {
            $('nextPaymentDue').textContent = formatDate(nextInstallment.dueDate);
            $('nextPaymentAmount').textContent = formatMoney(nextInstallment.balance) + ' remaining on instalment ' + nextInstallment.number;
        } else if (openInvoices.length) {
            const nextInvoice = openInvoices.slice().sort(function (a, b) { return a.dueDate.localeCompare(b.dueDate); })[0];
            $('nextPaymentDue').textContent = formatDate(nextInvoice.dueDate);
            $('nextPaymentAmount').textContent = formatMoney(invoiceBalance(nextInvoice)) + ' remaining · ' + nextInvoice.reference;
        } else {
            $('nextPaymentDue').textContent = 'No payment due';
            $('nextPaymentAmount').textContent = 'Your account has no outstanding balance.';
        }

        const notice = $('financeAccountNotice');
        const noticeTitle = $('financeNoticeTitle');
        const noticeText = $('financeNoticeText');
        if (overdueInvoices.length) {
            const overdueBalance = overdueInvoices.reduce(function (sum, invoice) { return sum + invoiceBalance(invoice); }, 0);
            notice.classList.add('is-warning');
            noticeTitle.textContent = 'Payment attention';
            noticeText.textContent = formatMoney(overdueBalance) + ' is overdue across ' + overdueInvoices.length + ' invoice' + (overdueInvoices.length === 1 ? '' : 's') + '. Review the invoice list for due dates.';
        } else if (nextInstallment) {
            notice.classList.remove('is-warning');
            noticeTitle.textContent = 'Upcoming instalment';
            noticeText.textContent = formatMoney(nextInstallment.balance) + ' remains on your next tuition instalment, due ' + formatDate(nextInstallment.dueDate) + '.';
        } else if (outstanding > 0) {
            notice.classList.remove('is-warning');
            noticeTitle.textContent = 'Account in good standing';
            noticeText.textContent = 'Your next account balance is ' + formatMoney(outstanding) + '. Check individual invoice dates for payment deadlines.';
        } else {
            notice.classList.remove('is-warning');
            noticeTitle.textContent = 'Account in good standing';
            noticeText.textContent = 'Your current sample account has no outstanding balance.';
        }

        renderInstallments();
    }

    function getInstallmentDetails() {
        const tuitionInvoice = invoices.find(function (invoice) { return invoice.category === 'Tuition'; });
        let remainingPaid = tuitionInvoice ? Number(tuitionInvoice.paid) : 0;
        return tuitionInstallments.map(function (installment) {
            const paid = Math.min(installment.amount, Math.max(0, remainingPaid));
            remainingPaid -= paid;
            const balance = Math.max(0, installment.amount - paid);
            let status = 'Upcoming';
            if (balance <= 0.001) status = 'Paid';
            else if (installment.dueDate < getTodayKey()) status = 'Overdue';
            else {
                const daysToDue = Math.ceil((new Date(installment.dueDate + 'T12:00:00').getTime() - new Date(getTodayKey() + 'T12:00:00').getTime()) / 86400000);
                if (daysToDue <= 7) status = 'Due Soon';
            }
            return {
                number: installment.number,
                dueDate: installment.dueDate,
                amount: installment.amount,
                paid: paid,
                balance: balance,
                status: status
            };
        });
    }

    function renderInstallments() {
        const target = $('tuitionInstallmentList');
        if (!target) return;
        target.innerHTML = getInstallmentDetails().map(function (installment) {
            const installmentSummary = installment.balance > 0
                ? (installment.paid > 0 ? formatMoney(installment.paid) + ' paid · ' : '') + formatMoney(installment.balance) + ' remaining'
                : 'Paid in full';
            return '<div class="student-finance-installment-row">' +
                '<div><strong>Instalment ' + installment.number + '</strong><small>Due ' + escapeHtml(formatDate(installment.dueDate)) + '</small></div>' +
                '<div class="student-finance-installment-amount"><strong>' + escapeHtml(formatMoney(installment.amount)) + '</strong><small>' + escapeHtml(installmentSummary) + '</small></div>' +
                statusBadge(installment.status) +
            '</div>';
        }).join('');
    }

    function renderPagination(navId, total, currentPage, limit, onPageChange) {
        const nav = $(navId);
        if (!nav) return;
        nav.innerHTML = '';
        const pages = Math.max(1, Math.ceil(total / limit));
        if (pages <= 1) return;

        const previous = document.createElement('button');
        previous.type = 'button';
        previous.textContent = '‹';
        previous.setAttribute('aria-label', 'Previous page');
        previous.disabled = currentPage <= 1;
        previous.addEventListener('click', function () { onPageChange(Math.max(1, currentPage - 1)); });
        nav.appendChild(previous);

        for (let page = 1; page <= pages; page += 1) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = String(page);
            button.setAttribute('aria-label', 'Page ' + page);
            if (page === currentPage) {
                button.classList.add('is-active');
                button.setAttribute('aria-current', 'page');
            }
            button.addEventListener('click', function () { onPageChange(page); });
            nav.appendChild(button);
        }

        const next = document.createElement('button');
        next.type = 'button';
        next.textContent = '›';
        next.setAttribute('aria-label', 'Next page');
        next.disabled = currentPage >= pages;
        next.addEventListener('click', function () { onPageChange(Math.min(pages, currentPage + 1)); });
        nav.appendChild(next);
    }

    function getPaymentFilters() {
        return {
            query: ($('paymentSearch').value || '').trim().toLowerCase(),
            status: $('paymentStatusFilter').value,
            method: $('paymentMethodFilter').value,
            from: $('paymentDateFrom').value,
            to: $('paymentDateTo').value,
            period: $('paymentPeriodFilter').value
        };
    }

    function getFilteredPayments() {
        const filters = getPaymentFilters();
        return paymentHistory.filter(function (payment) {
            const invoice = findInvoice(payment.invoiceId);
            const haystack = [payment.reference, payment.id, payment.description, invoice ? invoice.reference : '', invoice ? invoice.description : ''].join(' ').toLowerCase();
            return (!filters.query || haystack.includes(filters.query)) &&
                (!filters.status || payment.status === filters.status) &&
                (!filters.method || payment.method === filters.method) &&
                (!filters.from || payment.date >= filters.from) &&
                (!filters.to || payment.date <= filters.to) &&
                matchesPeriod(payment.date, filters.period);
        });
    }

    function renderPayments() {
        const body = $('paymentHistoryBody');
        const filtered = getFilteredPayments().sort(function (a, b) {
            return b.date.localeCompare(a.date) || b.id.localeCompare(a.id);
        });
        const pages = Math.max(1, Math.ceil(filtered.length / pageSize));
        paymentPage = Math.min(paymentPage, pages);
        const start = (paymentPage - 1) * pageSize;
        const visible = filtered.slice(start, start + pageSize);
        if (!visible.length) {
            body.innerHTML = '<tr><td class="student-finance-empty" colspan="7">No payments match these filters.</td></tr>';
        } else {
            body.innerHTML = visible.map(function (payment) {
                const invoice = findInvoice(payment.invoiceId);
                const canReceipt = !!payment.receiptNumber && isSettledPayment(payment);
                return '<tr>' +
                    '<td><strong class="admin-id">' + escapeHtml(payment.reference) + '</strong><small>' + escapeHtml(payment.description) + '</small></td>' +
                    '<td><strong class="admin-id">' + escapeHtml(invoice ? invoice.reference : '—') + '</strong><small>' + escapeHtml(invoice ? invoice.description : '') + '</small></td>' +
                    '<td>' + escapeHtml(formatDate(payment.date)) + '</td>' +
                    '<td>' + escapeHtml(payment.method) + '</td>' +
                    '<td><strong>' + escapeHtml(formatMoney(payment.amount, payment.currency)) + '</strong>' + (payment.refundedAmount ? '<small>' + escapeHtml(formatMoney(payment.refundedAmount, payment.currency)) + ' refunded</small>' : '') + '</td>' +
                    '<td>' + statusBadge(payment.status) + '</td>' +
                    '<td><div class="student-finance-actions"><button class="student-finance-row-button" type="button" data-payment-action="view" data-id="' + escapeHtml(payment.id) + '">Details</button><button class="student-finance-row-button" type="button" data-payment-action="receipt" data-id="' + escapeHtml(payment.id) + '"' + (canReceipt ? '' : ' disabled') + '>Receipt</button></div></td>' +
                '</tr>';
            }).join('');
        }
        $('paymentHistoryCount').textContent = filtered.length ? 'Showing ' + (start + 1) + '–' + Math.min(start + pageSize, filtered.length) + ' of ' + filtered.length + ' transactions' : '0 transactions';
        renderPagination('paymentHistoryPagination', filtered.length, paymentPage, pageSize, function (page) {
            paymentPage = page;
            renderPayments();
        });
    }

    function getInvoiceFilters() {
        return {
            query: ($('invoiceSearch').value || '').trim().toLowerCase(),
            status: $('invoiceStatusFilter').value,
            method: $('invoiceMethodFilter').value,
            from: $('invoiceDateFrom').value,
            to: $('invoiceDateTo').value,
            period: $('invoicePeriodFilter').value
        };
    }

    function getFilteredInvoices() {
        const filters = getInvoiceFilters();
        return invoices.filter(function (invoice) {
            const haystack = [invoice.reference, invoice.description, invoice.category, invoice.period].join(' ').toLowerCase();
            const statusMatches = !filters.status || invoiceStatus(invoice) === filters.status;
            const methodMatches = !filters.method || paymentHistory.some(function (payment) {
                return payment.invoiceId === invoice.id && payment.method === filters.method;
            });
            return (!filters.query || haystack.includes(filters.query)) &&
                statusMatches &&
                methodMatches &&
                (!filters.from || invoice.issueDate >= filters.from) &&
                (!filters.to || invoice.issueDate <= filters.to) &&
                matchesPeriod(invoice.issueDate, filters.period);
        });
    }

    function renderInvoices() {
        const body = $('invoiceTableBody');
        const filtered = getFilteredInvoices().sort(function (a, b) { return b.issueDate.localeCompare(a.issueDate); });
        const pages = Math.max(1, Math.ceil(filtered.length / pageSize));
        invoicePage = Math.min(invoicePage, pages);
        const start = (invoicePage - 1) * pageSize;
        const visible = filtered.slice(start, start + pageSize);
        if (!visible.length) {
            body.innerHTML = '<tr><td class="student-finance-empty" colspan="9">No invoices match these filters.</td></tr>';
        } else {
            body.innerHTML = visible.map(function (invoice) {
                const balance = invoiceBalance(invoice);
                return '<tr>' +
                    '<td><strong class="admin-id">' + escapeHtml(invoice.reference) + '</strong></td>' +
                    '<td><strong>' + escapeHtml(invoice.description) + '</strong><small>' + escapeHtml(invoice.category + ' · ' + invoice.period) + '</small></td>' +
                    '<td>' + escapeHtml(formatDate(invoice.issueDate)) + '</td>' +
                    '<td>' + escapeHtml(formatDate(invoice.dueDate)) + '</td>' +
                    '<td><strong>' + escapeHtml(formatMoney(invoice.total, invoice.currency)) + '</strong></td>' +
                    '<td>' + escapeHtml(formatMoney(invoice.paid, invoice.currency)) + '</td>' +
                    '<td><strong>' + escapeHtml(formatMoney(balance, invoice.currency)) + '</strong></td>' +
                    '<td>' + statusBadge(invoiceStatus(invoice)) + '</td>' +
                    '<td><div class="student-finance-actions"><button class="student-finance-row-button" type="button" data-invoice-action="view" data-id="' + escapeHtml(invoice.id) + '">View</button><button class="student-finance-row-button" type="button" data-invoice-action="pay" data-id="' + escapeHtml(invoice.id) + '"' + (balance > 0 ? '' : ' disabled') + '>Pay now</button><button class="student-finance-row-button" type="button" data-invoice-action="print" data-id="' + escapeHtml(invoice.id) + '">Print</button></div></td>' +
                '</tr>';
            }).join('');
        }
        $('invoiceCount').textContent = filtered.length ? 'Showing ' + (start + 1) + '–' + Math.min(start + pageSize, filtered.length) + ' of ' + filtered.length + ' invoices' : '0 invoices';
        renderPagination('invoicePagination', filtered.length, invoicePage, pageSize, function (page) {
            invoicePage = page;
            renderInvoices();
        });
    }

    function renderRefunds() {
        const body = $('refundHistoryBody');
        const ordered = refunds.slice().sort(function (a, b) { return b.date.localeCompare(a.date); });
        body.innerHTML = ordered.map(function (refund) {
            const original = findPayment(refund.originalPaymentId);
            return '<tr>' +
                '<td><strong class="admin-id">' + escapeHtml(refund.id) + '</strong></td>' +
                '<td><strong class="admin-id">' + escapeHtml(original ? original.reference : '—') + '</strong></td>' +
                '<td>' + escapeHtml(refund.reason) + '</td>' +
                '<td>' + escapeHtml(formatDate(refund.date)) + '</td>' +
                '<td><strong>' + escapeHtml(formatMoney(refund.amount, refund.currency)) + '</strong></td>' +
                '<td>' + statusBadge(refund.status) + '</td>' +
                '<td><div class="student-finance-actions"><button class="student-finance-row-button" type="button" data-refund-action="view" data-id="' + escapeHtml(refund.id) + '">Details</button></div></td>' +
            '</tr>';
        }).join('');
        $('refundHistoryCount').textContent = ordered.length + ' refund record' + (ordered.length === 1 ? '' : 's');
    }

    function renderAll() {
        renderSummary();
        renderPayments();
        renderInvoices();
        renderRefunds();
    }

    function detailMarkup(items) {
        return items.map(function (item) {
            return '<div><dt>' + escapeHtml(item[0]) + '</dt><dd>' + (item[2] ? item[1] : escapeHtml(item[1])) + '</dd></div>';
        }).join('');
    }

    function openPaymentDetails(paymentId) {
        const payment = findPayment(paymentId);
        if (!payment) return;
        activePaymentId = paymentId;
        const invoice = findInvoice(payment.invoiceId);
        const receiptButton = $('paymentDetailsReceipt');
        const receiptAvailable = !!payment.receiptNumber && isSettledPayment(payment);
        receiptButton.disabled = !receiptAvailable;
        receiptButton.textContent = receiptAvailable ? 'View Receipt' : 'Receipt unavailable';
        $('paymentDetailsContent').innerHTML = detailMarkup([
            ['Student', studentName],
            ['Student ID', studentId],
            ['Transaction reference', payment.reference],
            ['Invoice', invoice ? invoice.reference + ' · ' + invoice.description : '—'],
            ['Date', formatDate(payment.date)],
            ['Payment method', payment.method],
            ['Amount', formatMoney(payment.amount, payment.currency)],
            ['Status', statusBadge(payment.status), true],
            ['Receipt number', payment.receiptNumber || 'Not available for this payment attempt'],
            ['Refunded amount', payment.refundedAmount ? formatMoney(payment.refundedAmount, payment.currency) : '—'],
            ['Billing email', payment.billingEmail || '—'],
            ['Reference / notes', payment.note || payment.referenceNote || 'No additional notes']
        ]);
        showDialog('paymentDetailsModal');
    }

    function openInvoiceDetails(invoiceId) {
        const invoice = findInvoice(invoiceId);
        if (!invoice) return;
        activeInvoiceId = invoiceId;
        const balance = invoiceBalance(invoice);
        const taxLabel = invoice.discount ? 'Discount / waiver' : 'Discount';
        $('invoiceDetailsContent').innerHTML = detailMarkup([
            ['Invoice number', invoice.reference],
            ['Fee description', invoice.description],
            ['Fee category', invoice.category],
            ['Academic period', invoice.period],
            ['Issued date', formatDate(invoice.issueDate)],
            ['Due date', formatDate(invoice.dueDate)],
            ['Subtotal', formatMoney(invoice.subtotal, invoice.currency)],
            [taxLabel, invoice.discount ? '− ' + formatMoney(invoice.discount, invoice.currency) : formatMoney(0, invoice.currency)],
            ['Invoice total', formatMoney(invoice.total, invoice.currency)],
            ['Paid to date', formatMoney(invoice.paid, invoice.currency)],
            ['Outstanding balance', formatMoney(balance, invoice.currency)],
            ['Status', statusBadge(invoiceStatus(invoice)), true]
        ]);
        $('invoiceDetailsPay').disabled = balance <= 0.001;
        showDialog('invoiceDetailsModal');
    }

    function openRefundDetails(refundId) {
        const refund = findRefund(refundId);
        if (!refund) return;
        const original = findPayment(refund.originalPaymentId);
        $('refundDetailsContent').innerHTML = detailMarkup([
            ['Refund reference', refund.id],
            ['Original payment', original ? original.reference + ' · ' + original.description : '—'],
            ['Reason', refund.reason],
            ['Requested date', formatDate(refund.date)],
            ['Amount', formatMoney(refund.amount, refund.currency)],
            ['Status', statusBadge(refund.status), true],
            ['Additional details', refund.note]
        ]);
        showDialog('refundDetailsModal');
    }

    function populateWizardInvoices(selectedId) {
        const select = $('wizardInvoiceSelect');
        const openInvoices = getOpenInvoices().sort(function (a, b) { return a.dueDate.localeCompare(b.dueDate); });
        select.innerHTML = '<option value="">Select an outstanding invoice</option>' + openInvoices.map(function (invoice) {
            return '<option value="' + escapeHtml(invoice.id) + '">' + escapeHtml(invoice.reference + ' · ' + invoice.description + ' — ' + formatMoney(invoiceBalance(invoice), invoice.currency)) + '</option>';
        }).join('');
        if (selectedId && openInvoices.some(function (invoice) { return invoice.id === selectedId; })) select.value = selectedId;
        renderWizardInvoiceSummary();
    }

    function renderWizardInvoiceSummary() {
        const invoice = findInvoice($('wizardInvoiceSelect').value);
        const summary = $('wizardInvoiceSummary');
        if (!invoice) {
            summary.innerHTML = '<p class="student-payment-summary-empty">Select an invoice to see its outstanding balance.</p>';
            $('wizardAmountLimit').textContent = '';
            return;
        }
        const balance = invoiceBalance(invoice);
        summary.innerHTML = '<div class="student-payment-review-item"><small>Invoice</small><strong>' + escapeHtml(invoice.reference + ' · ' + invoice.description) + '</strong></div>' +
            '<div class="student-payment-review-item"><small>Student account</small><strong>' + escapeHtml(studentName + ' · ' + studentId) + '</strong></div>' +
            '<div class="student-payment-review-item"><small>Outstanding balance</small><strong>' + escapeHtml(formatMoney(balance, invoice.currency)) + '</strong></div>' +
            '<div class="student-payment-review-item"><small>Due date</small><strong>' + escapeHtml(formatDate(invoice.dueDate)) + '</strong></div>';
        $('wizardAmountLimit').textContent = 'Maximum amount for this invoice: ' + formatMoney(balance, invoice.currency) + '.';
        $('wizardAmount').max = String(balance);
        $('wizardAmount').value = balance.toFixed(2);
    }

    function setWizardStep(step) {
        wizardStep = step;
        document.querySelectorAll('[data-payment-step]').forEach(function (section) {
            section.hidden = Number(section.getAttribute('data-payment-step')) !== step;
        });
        document.querySelectorAll('[data-step-marker]').forEach(function (marker) {
            const markerStep = Number(marker.getAttribute('data-step-marker'));
            marker.classList.toggle('is-active', markerStep === step);
            marker.classList.toggle('is-complete', markerStep < step);
        });
        $('paymentWizardBack').hidden = step <= 1;
        $('paymentWizardNext').hidden = step >= 5;
        $('confirmDemoPayment').hidden = step !== 5;
        $('demoProcessingMessage').hidden = true;
        if (step === 4) $('paymentWizardNext').textContent = 'Continue to confirmation';
        else $('paymentWizardNext').textContent = 'Continue';
        setFeedback('');
    }

    function validateWizardStep(step) {
        if (step === 1) {
            const invoice = findInvoice($('wizardInvoiceSelect').value);
            if (!invoice || invoiceBalance(invoice) <= 0.001) {
                setFeedback('Select an invoice that still has an outstanding balance.');
                return false;
            }
        }
        if (step === 2) {
            const invoice = findInvoice($('wizardInvoiceSelect').value);
            const amount = Number($('wizardAmount').value);
            if (!invoice || !Number.isFinite(amount) || amount <= 0) {
                setFeedback('Enter an amount greater than zero.');
                return false;
            }
            if (amount > invoiceBalance(invoice) + 0.001) {
                setFeedback('The payment amount cannot exceed the invoice balance of ' + formatMoney(invoiceBalance(invoice), invoice.currency) + '.');
                return false;
            }
            if (!$('wizardAmount').checkValidity()) {
                setFeedback('Enter an amount with no more than two decimal places.');
                return false;
            }
        }
        if (step === 3) {
            const email = $('wizardEmail');
            if (!$('wizardMethod').value) {
                setFeedback('Choose one of the sample payment methods.');
                return false;
            }
            if (!email.value.trim() || !email.checkValidity()) {
                setFeedback('Enter a valid billing email address.');
                email.focus();
                return false;
            }
        }
        if (step === 5 && !$('wizardDemoConfirm').checked) {
            setFeedback('Confirm that you understand this is a frontend-only simulation.');
            return false;
        }
        return true;
    }

    function buildWizardReview() {
        const invoice = findInvoice($('wizardInvoiceSelect').value);
        if (!invoice) return;
        const items = [
            ['Student', studentName],
            ['Student ID', studentId],
            ['Invoice', invoice.reference + ' · ' + invoice.description],
            ['Payment amount', formatMoney(Number($('wizardAmount').value), invoice.currency)],
            ['Payment method', $('wizardMethod').value],
            ['Billing email', $('wizardEmail').value.trim()],
            ['Reference / notes', $('wizardReferenceNote').value.trim() || 'None provided']
        ];
        const html = items.map(function (item) {
            return '<div class="student-payment-review-item"><small>' + escapeHtml(item[0]) + '</small><strong>' + escapeHtml(item[1]) + '</strong></div>';
        }).join('');
        $('wizardReviewDetails').innerHTML = html;
        $('wizardFinalReview').innerHTML = '<div class="student-payment-final-card"><span>Demo payment amount</span><strong>' + escapeHtml(formatMoney(Number($('wizardAmount').value), invoice.currency)) + '</strong><small>' + escapeHtml(invoice.reference + ' · ' + invoice.description) + '</small><p>Confirming updates only the sample data visible on this page.</p></div>';
    }

    function startPaymentFlow(invoiceId) {
        if (!getOpenInvoices().length) {
            showToast('There are no outstanding invoices to pay.');
            return;
        }
        $('paymentWizardForm').reset();
        $('wizardDemoConfirm').checked = false;
        $('wizardEmail').value = '';
        $('wizardReferenceNote').value = '';
        renderGatewayNotice('');
        populateWizardInvoices(invoiceId || '');
        setWizardStep(1);
        showDialog('paymentWizardModal');
    }

    function localDateTime() {
        const now = new Date();
        return {
            date: getTodayKey(),
            time: new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit' }).format(now)
        };
    }

    function createDemoReference(prefix) {
        demoReferenceSequence += 1;
        return prefix + '-' + getTodayKey().replace(/-/g, '') + '-' + Date.now() + '-' + String(demoReferenceSequence).padStart(2, '0');
    }

    function recordDemoPayment() {
        const invoice = findInvoice($('wizardInvoiceSelect').value);
        const amount = Math.round(Number($('wizardAmount').value) * 100) / 100;
        if (!invoice || amount <= 0 || amount > invoiceBalance(invoice) + 0.001) {
            setFeedback('The invoice balance changed. Review the amount and try again.');
            populateWizardInvoices(invoice ? invoice.id : '');
            setWizardStep(1);
            return;
        }

        const timestamp = localDateTime();
        const reference = createDemoReference('DEMO');
        const transaction = {
            id: 'TXN-DEMO-' + Date.now(),
            reference: reference,
            invoiceId: invoice.id,
            description: 'Demo payment · ' + invoice.description,
            date: timestamp.date,
            time: timestamp.time,
            method: $('wizardMethod').value,
            amount: amount,
            currency: invoice.currency,
            status: 'Paid',
            receiptNumber: 'YI-' + createDemoReference('RCPT'),
            note: $('wizardReferenceNote').value.trim(),
            billingEmail: $('wizardEmail').value.trim(),
            isDemo: true
        };
        invoice.paid = Math.min(invoice.total, Math.round((invoice.paid + amount) * 100) / 100);
        paymentHistory.unshift(transaction);
        lastDemoTransactionId = transaction.id;
        renderAll();
        closeDialog('paymentWizardModal');
        $('paymentSuccessDetails').innerHTML = '<strong>' + escapeHtml(formatMoney(amount, invoice.currency)) + ' · ' + escapeHtml(invoice.description) + '</strong><span>Demo reference: ' + escapeHtml(reference) + '</span><span>Method selected: ' + escapeHtml(transaction.method) + '</span><span>Recorded locally at ' + escapeHtml(timestamp.time) + ' on ' + escapeHtml(formatDate(timestamp.date)) + '</span>';
        showDialog('paymentSuccessModal');
        showToast('Sample account updated. No payment was processed.');
    }

    function documentHeader(title, subtitle) {
        return '<header class="student-finance-print-header"><h1>Yorkshire Institute</h1><p>Student Finance · ' + escapeHtml(studentName) + ' · ' + escapeHtml(studentId) + '</p></header>' +
            '<h2 class="student-finance-print-heading">' + escapeHtml(title) + '</h2><p class="student-finance-print-subtitle">' + escapeHtml(subtitle) + '</p>';
    }

    function printInvoice(invoice) {
        const balance = invoiceBalance(invoice);
        const html = documentHeader('Invoice ' + invoice.reference, invoice.description) +
            '<div class="student-finance-print-grid">' +
            '<div><small>Student</small><strong>' + escapeHtml(studentName) + '</strong></div>' +
            '<div><small>Student ID</small><strong>' + escapeHtml(studentId) + '</strong></div>' +
            '<div><small>Academic period</small><strong>' + escapeHtml(invoice.period) + '</strong></div>' +
            '<div><small>Category</small><strong>' + escapeHtml(invoice.category) + '</strong></div>' +
            '<div><small>Issue date</small><strong>' + escapeHtml(formatDate(invoice.issueDate)) + '</strong></div>' +
            '<div><small>Due date</small><strong>' + escapeHtml(formatDate(invoice.dueDate)) + '</strong></div>' +
            '<div><small>Status</small><strong>' + escapeHtml(invoiceStatus(invoice)) + '</strong></div>' +
            '</div><table class="student-finance-print-table"><thead><tr><th>Fee description</th><th>Subtotal</th><th>Discount / waiver</th><th>Invoice total</th></tr></thead><tbody><tr><td>' + escapeHtml(invoice.description) + '</td><td>' + escapeHtml(formatMoney(invoice.subtotal, invoice.currency)) + '</td><td>' + escapeHtml(formatMoney(invoice.discount, invoice.currency)) + '</td><td>' + escapeHtml(formatMoney(invoice.total, invoice.currency)) + '</td></tr></tbody></table>' +
            '<div class="student-finance-print-total"><span>Paid to date</span><span>' + escapeHtml(formatMoney(invoice.paid, invoice.currency)) + '</span></div>' +
            '<div class="student-finance-print-total"><span>Outstanding balance</span><span>' + escapeHtml(formatMoney(balance, invoice.currency)) + '</span></div>' +
            '<p class="student-finance-print-demo">Frontend demo document generated from sample data. This is not a tax invoice or proof of a real payment.</p>';
        printDocument(html);
    }

    function printReceipt(payment) {
        const invoice = findInvoice(payment.invoiceId);
        const html = documentHeader('Payment Receipt', payment.receiptNumber) +
            '<div class="student-finance-print-grid">' +
            '<div><small>Receipt number</small><strong>' + escapeHtml(payment.receiptNumber) + '</strong></div>' +
            '<div><small>Transaction reference</small><strong>' + escapeHtml(payment.reference) + '</strong></div>' +
            '<div><small>Student</small><strong>' + escapeHtml(studentName) + '</strong></div>' +
            '<div><small>Student ID</small><strong>' + escapeHtml(studentId) + '</strong></div>' +
            '<div><small>Invoice</small><strong>' + escapeHtml(invoice ? invoice.reference + ' · ' + invoice.description : '—') + '</strong></div>' +
            '<div><small>Payment date</small><strong>' + escapeHtml(formatDate(payment.date)) + (payment.time ? ' · ' + escapeHtml(payment.time) : '') + '</strong></div>' +
            '<div><small>Payment method</small><strong>' + escapeHtml(payment.method) + '</strong></div>' +
            '<div><small>Payment status</small><strong>' + escapeHtml(payment.status) + '</strong></div>' +
            '</div><div class="student-finance-print-total"><span>Amount</span><span>' + escapeHtml(formatMoney(payment.amount, payment.currency)) + '</span></div>' +
            (payment.refundedAmount ? '<div class="student-finance-print-total"><span>Refunded amount</span><span>' + escapeHtml(formatMoney(payment.refundedAmount, payment.currency)) + '</span></div>' : '') +
            '<p class="student-finance-print-demo">Frontend demo receipt only. This record was generated locally and does not confirm that funds were transferred.</p>';
        printDocument(html);
    }

    function printDocument(content) {
        const sheet = $('paymentPrintSheet');
        sheet.innerHTML = content;
        window.setTimeout(function () { window.print(); }, 40);
    }

    function openReceipt(paymentId) {
        const payment = findPayment(paymentId);
        if (!payment || !payment.receiptNumber || !isSettledPayment(payment)) {
            showToast('A receipt is not available for this payment attempt.');
            return;
        }
        activePaymentId = payment.id;
        const invoice = findInvoice(payment.invoiceId);
        $('receiptPreview').innerHTML = '<h3>Yorkshire Institute</h3><p>Student Finance · Frontend demo receipt</p>' +
            '<div class="student-finance-document-grid">' +
            '<div><small>Receipt number</small><strong>' + escapeHtml(payment.receiptNumber) + '</strong></div>' +
            '<div><small>Transaction reference</small><strong>' + escapeHtml(payment.reference) + '</strong></div>' +
            '<div><small>Student</small><strong>' + escapeHtml(studentName) + '</strong></div>' +
            '<div><small>Student ID</small><strong>' + escapeHtml(studentId) + '</strong></div>' +
            '<div><small>Invoice</small><strong>' + escapeHtml(invoice ? invoice.reference + ' · ' + invoice.description : '—') + '</strong></div>' +
            '<div><small>Date</small><strong>' + escapeHtml(formatDate(payment.date)) + (payment.time ? ' · ' + escapeHtml(payment.time) : '') + '</strong></div>' +
            '<div><small>Payment method</small><strong>' + escapeHtml(payment.method) + '</strong></div>' +
            '<div><small>Status</small><strong>' + escapeHtml(payment.status) + '</strong></div>' +
            '</div><div class="student-finance-document-total"><span>Amount</span><strong>' + escapeHtml(formatMoney(payment.amount, payment.currency)) + '</strong></div>' +
            (payment.refundedAmount ? '<div class="student-finance-document-total"><span>Refunded</span><strong>' + escapeHtml(formatMoney(payment.refundedAmount, payment.currency)) + '</strong></div>' : '') +
            '<p class="student-finance-document-demo">Demo only. This locally generated receipt is not proof of a real payment or bank transfer.</p>';
        showDialog('receiptModal');
    }

    function getStatementRange() {
        const period = $('statementPeriod').value;
        if (period === 'custom') {
            const start = $('statementFrom').value;
            const end = $('statementTo').value;
            if (!start || !end || start > end) return null;
            return { start: start, end: end, label: formatDate(start) + ' – ' + formatDate(end) };
        }
        return getPeriodRange(period);
    }

    function getStatementData() {
        const range = getStatementRange();
        if (!range) return null;
        const settledPayments = paymentHistory.filter(isSettledPayment);
        const completedRefunds = refunds.filter(function (refund) { return refund.status === 'Refunded'; });
        const chargesBefore = invoices.filter(function (invoice) { return invoice.issueDate < range.start; }).reduce(function (sum, invoice) { return sum + Number(invoice.total); }, 0);
        const paymentsBefore = settledPayments.filter(function (payment) { return payment.date < range.start; }).reduce(function (sum, payment) { return sum + Number(payment.amount); }, 0);
        const refundsBefore = completedRefunds.filter(function (refund) { return refund.date < range.start; }).reduce(function (sum, refund) { return sum + Number(refund.amount); }, 0);
        const periodInvoices = invoices.filter(function (invoice) { return invoice.issueDate >= range.start && invoice.issueDate <= range.end; });
        const periodPayments = settledPayments.filter(function (payment) { return payment.date >= range.start && payment.date <= range.end; });
        const periodRefunds = completedRefunds.filter(function (refund) { return refund.date >= range.start && refund.date <= range.end; });
        const openingBalance = chargesBefore - paymentsBefore + refundsBefore;
        const charges = periodInvoices.reduce(function (sum, invoice) { return sum + Number(invoice.total); }, 0);
        const payments = periodPayments.reduce(function (sum, payment) { return sum + Number(payment.amount); }, 0);
        const refundTotal = periodRefunds.reduce(function (sum, refund) { return sum + Number(refund.amount); }, 0);
        return {
            range: range,
            openingBalance: openingBalance,
            invoices: periodInvoices,
            paymentsList: periodPayments,
            refundsList: periodRefunds,
            charges: charges,
            payments: payments,
            refunds: refundTotal,
            closingBalance: openingBalance + charges - payments + refundTotal
        };
    }

    function renderStatement() {
        const custom = $('statementPeriod').value === 'custom';
        $('statementCustomDates').hidden = !custom;
        const data = getStatementData();
        lastStatement = data;
        if (!data) {
            $('statementPreview').innerHTML = '<p class="student-finance-empty">Choose a valid start and end date for the statement.</p>';
            $('printStatementButton').disabled = true;
            $('exportStatementCsvButton').disabled = true;
            return;
        }
        $('printStatementButton').disabled = false;
        $('exportStatementCsvButton').disabled = false;
        $('statementPreview').innerHTML = '<h3>Yorkshire Institute</h3><p>Account statement · ' + escapeHtml(data.range.label) + '</p>' +
            '<div class="student-finance-document-grid">' +
            '<div><small>Student</small><strong>' + escapeHtml(studentName) + '</strong></div>' +
            '<div><small>Student ID</small><strong>' + escapeHtml(studentId) + '</strong></div>' +
            '<div><small>Opening balance</small><strong>' + escapeHtml(formatMoney(data.openingBalance)) + '</strong></div>' +
            '<div><small>Fees issued</small><strong>' + escapeHtml(formatMoney(data.charges)) + '</strong></div>' +
            '<div><small>Payments received</small><strong>' + escapeHtml(formatMoney(data.payments)) + '</strong></div>' +
            '<div><small>Completed refunds</small><strong>' + escapeHtml(formatMoney(data.refunds)) + '</strong></div>' +
            '</div><div class="student-finance-document-total"><span>Closing balance</span><strong>' + escapeHtml(formatMoney(data.closingBalance)) + '</strong></div>' +
            '<p class="student-finance-document-demo">Amounts are shown in GBP and are calculated from the sample student account data.</p>';
    }

    function printStatement(data) {
        const lines = [];
        data.invoices.forEach(function (invoice) {
            lines.push(['Invoice', invoice.reference, formatDate(invoice.issueDate), invoice.description, formatMoney(invoice.total), invoiceStatus(invoice)]);
        });
        data.paymentsList.forEach(function (payment) {
            lines.push(['Payment', payment.reference, formatDate(payment.date), payment.description, formatMoney(payment.amount, payment.currency), payment.status]);
        });
        data.refundsList.forEach(function (refund) {
            lines.push(['Refund', refund.id, formatDate(refund.date), refund.reason, '− ' + formatMoney(refund.amount, refund.currency), refund.status]);
        });
        const rows = lines.map(function (line) {
            return '<tr>' + line.map(function (cell) { return '<td>' + escapeHtml(cell) + '</td>'; }).join('') + '</tr>';
        }).join('');
        const html = documentHeader('Account Statement', data.range.label) +
            '<div class="student-finance-print-grid">' +
            '<div><small>Student</small><strong>' + escapeHtml(studentName) + '</strong></div><div><small>Student ID</small><strong>' + escapeHtml(studentId) + '</strong></div>' +
            '<div><small>Opening balance</small><strong>' + escapeHtml(formatMoney(data.openingBalance)) + '</strong></div><div><small>Fees issued</small><strong>' + escapeHtml(formatMoney(data.charges)) + '</strong></div>' +
            '<div><small>Payments received</small><strong>' + escapeHtml(formatMoney(data.payments)) + '</strong></div><div><small>Completed refunds</small><strong>' + escapeHtml(formatMoney(data.refunds)) + '</strong></div></div>' +
            '<table class="student-finance-print-table"><thead><tr><th>Type</th><th>Reference</th><th>Date</th><th>Description</th><th>Amount</th><th>Status</th></tr></thead><tbody>' + rows + '</tbody></table>' +
            '<div class="student-finance-print-total"><span>Closing balance</span><span>' + escapeHtml(formatMoney(data.closingBalance)) + '</span></div>' +
            '<p class="student-finance-print-demo">Frontend demo statement generated locally from sample data.</p>';
        printDocument(html);
    }

    function csvCell(value) {
        let text = String(value == null ? '' : value);
        if (/^[=+\-@]/.test(text)) text = "'" + text;
        return '"' + text.replace(/"/g, '""') + '"';
    }

    function exportStatementCsv(data) {
        const rows = [
            ['Type', 'Reference', 'Date', 'Description', 'Amount', 'Status', 'Currency'],
            ['Period', '', data.range.start + ' to ' + data.range.end, data.range.label, '', '', currency],
            ['Opening Balance', '', data.range.start, 'Balance brought forward', data.openingBalance.toFixed(2), '', currency]
        ];
        data.invoices.forEach(function (invoice) {
            rows.push(['Invoice', invoice.reference, invoice.issueDate, invoice.description, invoice.total.toFixed(2), invoiceStatus(invoice), invoice.currency]);
        });
        data.paymentsList.forEach(function (payment) {
            rows.push(['Payment', payment.reference, payment.date, payment.description, payment.amount.toFixed(2), payment.status, payment.currency]);
        });
        data.refundsList.forEach(function (refund) {
            rows.push(['Refund', refund.id, refund.date, refund.reason, '-' + refund.amount.toFixed(2), refund.status, refund.currency]);
        });
        rows.push(['Closing Balance', '', data.range.end, 'Balance at end of period', data.closingBalance.toFixed(2), '', currency]);
        const csv = rows.map(function (row) { return row.map(csvCell).join(','); }).join('\r\n');
        const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'yorkshire-student-statement-' + data.range.start + '-to-' + data.range.end + '.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }

    function openStatement() {
        $('statementPeriod').value = 'current-semester';
        $('statementFrom').value = '';
        $('statementTo').value = '';
        renderStatement();
        showDialog('statementModal');
    }

    function openHelp(kind) {
        const content = $('financeHelpContent');
        if (kind === 'faq') {
            $('financeHelpTitle').textContent = 'Payment FAQs';
            content.innerHTML = '<h3>How is my outstanding amount calculated?</h3><p>It is the total of sample invoices less completed payments and refunds. Pending and failed attempts do not reduce the balance.</p><h3>Can I split an instalment?</h3><p>The demo checkout accepts a partial amount up to the balance shown for the selected invoice.</p><h3>Can I pay with a real card here?</h3><p>No. This prototype does not connect to a payment gateway and never requests card numbers, CVV, PINs or bank passwords.</p>';
        } else {
            $('financeHelpTitle').textContent = 'Payment Guidance';
            content.innerHTML = '<h3>Allow time for transfers</h3><p>In a real student portal, bank transfers can take several working days to appear. The dates and statuses on this page are sample data only.</p><h3>Check invoice details</h3><p>Review the invoice number, due date and outstanding balance before using any official institute payment channel.</p><h3>Need account support?</h3><p>Use your usual official student services or finance office channel for real account questions. No support request is sent from this prototype.</p>';
        }
        showDialog('financeHelpModal');
    }

    function bindFilters() {
        const paymentFields = ['paymentSearch', 'paymentStatusFilter', 'paymentMethodFilter', 'paymentDateFrom', 'paymentDateTo', 'paymentPeriodFilter'];
        paymentFields.forEach(function (id) {
            const field = $(id);
            field.addEventListener(field.type === 'search' ? 'input' : 'change', function () {
                paymentPage = 1;
                if (id === 'paymentSearch') $('paymentHeaderSearch').value = field.value;
                renderPayments();
            });
        });
        $('paymentHeaderSearch').addEventListener('input', function () {
            $('paymentSearch').value = this.value;
            paymentPage = 1;
            renderPayments();
        });
        $('clearPaymentFilters').addEventListener('click', function () {
            paymentFields.forEach(function (id) { $(id).value = ''; });
            $('paymentHeaderSearch').value = '';
            paymentPage = 1;
            renderPayments();
        });

        const invoiceFields = ['invoiceSearch', 'invoiceStatusFilter', 'invoiceMethodFilter', 'invoiceDateFrom', 'invoiceDateTo', 'invoicePeriodFilter'];
        invoiceFields.forEach(function (id) {
            const field = $(id);
            field.addEventListener(field.type === 'search' ? 'input' : 'change', function () {
                invoicePage = 1;
                renderInvoices();
            });
        });
        $('clearInvoiceFilters').addEventListener('click', function () {
            invoiceFields.forEach(function (id) { $(id).value = ''; });
            invoicePage = 1;
            renderInvoices();
        });
    }

    function bindActions() {
        $('paymentHistoryBody').addEventListener('click', function (event) {
            const button = event.target.closest('[data-payment-action]');
            if (!button) return;
            if (button.dataset.paymentAction === 'view') openPaymentDetails(button.dataset.id);
            if (button.dataset.paymentAction === 'receipt') openReceipt(button.dataset.id);
        });
        $('invoiceTableBody').addEventListener('click', function (event) {
            const button = event.target.closest('[data-invoice-action]');
            if (!button) return;
            if (button.dataset.invoiceAction === 'view') openInvoiceDetails(button.dataset.id);
            if (button.dataset.invoiceAction === 'pay') startPaymentFlow(button.dataset.id);
            if (button.dataset.invoiceAction === 'print') {
                const invoice = findInvoice(button.dataset.id);
                if (invoice) printInvoice(invoice);
            }
        });
        $('refundHistoryBody').addEventListener('click', function (event) {
            const button = event.target.closest('[data-refund-action]');
            if (button) openRefundDetails(button.dataset.id);
        });

        $('makePaymentButton').addEventListener('click', function () { startPaymentFlow(''); });
        $('tuitionPayNowButton').addEventListener('click', function () {
            const invoice = invoices.find(function (item) { return item.category === 'Tuition' && invoiceBalance(item) > 0.001; });
            startPaymentFlow(invoice ? invoice.id : '');
        });
        $('downloadStatementButton').addEventListener('click', openStatement);
        $('paymentDetailsReceipt').addEventListener('click', function () {
            closeDialog('paymentDetailsModal');
            openReceipt(activePaymentId);
        });
        $('invoiceDetailsPay').addEventListener('click', function () {
            const invoiceId = activeInvoiceId;
            closeDialog('invoiceDetailsModal');
            startPaymentFlow(invoiceId);
        });
        $('invoiceDetailsPrint').addEventListener('click', function () {
            const invoice = findInvoice(activeInvoiceId);
            if (invoice) printInvoice(invoice);
        });
        $('printReceiptButton').addEventListener('click', function () {
            const payment = findPayment(activePaymentId);
            if (payment) printReceipt(payment);
        });
        $('successViewReceipt').addEventListener('click', function () {
            const transactionId = lastDemoTransactionId;
            closeDialog('paymentSuccessModal');
            openReceipt(transactionId);
        });
        $('closePaymentSuccess').addEventListener('click', function () { closeDialog('paymentSuccessModal'); });

        $('cancelPaymentWizard').addEventListener('click', function () { closeDialog('paymentWizardModal'); });
        $('paymentWizardBack').addEventListener('click', function () { setWizardStep(Math.max(1, wizardStep - 1)); });
        $('paymentWizardNext').addEventListener('click', function () {
            if (!validateWizardStep(wizardStep)) return;
            if (wizardStep === 3) buildWizardReview();
            if (wizardStep === 4) buildWizardReview();
            setWizardStep(Math.min(5, wizardStep + 1));
        });
        $('confirmDemoPayment').addEventListener('click', function () {
            if (!validateWizardStep(5)) return;
            const confirmButton = this;
            confirmButton.disabled = true;
            $('demoProcessingMessage').hidden = false;
            setFeedback('');
            window.setTimeout(function () {
                recordDemoPayment();
                confirmButton.disabled = false;
                $('demoProcessingMessage').hidden = true;
            }, 450);
        });
        $('wizardInvoiceSelect').addEventListener('change', renderWizardInvoiceSummary);
        $('wizardAmount').addEventListener('input', function () { setFeedback(''); });
        $('wizardMethod').addEventListener('change', function () {
            setFeedback('');
            renderGatewayNotice(this.value);
        });
        $('wizardEmail').addEventListener('input', function () { setFeedback(''); });

        $('statementPeriod').addEventListener('change', renderStatement);
        $('statementFrom').addEventListener('change', renderStatement);
        $('statementTo').addEventListener('change', renderStatement);
        $('printStatementButton').addEventListener('click', function () {
            if (lastStatement) printStatement(lastStatement);
        });
        $('exportStatementCsvButton').addEventListener('click', function () {
            if (lastStatement) exportStatementCsv(lastStatement);
        });

        $('financeFaqButton').addEventListener('click', function () { openHelp('faq'); });
        $('financeHelpButton').addEventListener('click', function () { openHelp('guidance'); });
        $('financeTimelineButton').addEventListener('click', function () { openHelp('guidance'); });
        document.querySelectorAll('[data-close-dialog]').forEach(function (button) {
            button.addEventListener('click', function () { closeDialog(button.getAttribute('data-close-dialog')); });
        });
    }

    function init() {
        if (!$('paymentHistoryBody') || !$('invoiceTableBody')) return;
        bindFilters();
        bindActions();
        renderAll();
        populateWizardInvoices('');
        setWizardStep(1);
    }

    init();
}());
