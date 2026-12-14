<<<<<<< HEAD
document.querySelectorAll('[data-checkin]').forEach(function (form) {
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const button = form.querySelector('button');
        const status = form.querySelector('[role="status"]');
        button.disabled = true;
        status.textContent = 'Checking in…';
        try {
            const response = await fetch('attendance.php', {
                method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            status.textContent = result.message;
            if (response.ok && result.success) {
                window.location.reload();
                return;
            }
        } catch {
            status.textContent = 'Could not confirm attendance. Refresh to check your record.';
        }
        button.disabled = false;
    });
=======
document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('attendanceCourseSearch');
    const statusFilter = document.getElementById('attendanceStatusFilter');
    const courseMonthFilter = document.getElementById('courseMonthFilter');
    const monthlyMonthFilter = document.getElementById('monthlyAttendanceMonth');
    const recordCards = document.getElementById('attendanceCourseCards');
    const emptyState = document.getElementById('attendanceCourseEmpty');
    const availabilityList = document.getElementById('attendanceAvailabilityList');
    const detailsDialog = document.getElementById('viewAttendanceModal');
    const detailsContent = document.getElementById('attendanceDetails');
    const historyContent = document.getElementById('attendanceHistory');
    const dataNotice = document.getElementById('attendanceDataNotice');
    const printButton = document.getElementById('printAttendanceButton');
    let attendanceRecords = [];
    let nextClass = null;

    function pad(value) {
        return String(value).padStart(2, '0');
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[character];
        });
    }

    function dateFromKey(key) {
        const parts = String(key).slice(0, 10).split('-').map(Number);
        if (parts.length !== 3 || !parts[0] || !parts[1] || !parts[2]) return null;
        const date = new Date(parts[0], parts[1] - 1, parts[2]);
        if (
            Number.isNaN(date.getTime())
            || date.getFullYear() !== parts[0]
            || date.getMonth() !== parts[1] - 1
            || date.getDate() !== parts[2]
        ) return null;
        return date;
    }

    function formatDate(key, options) {
        const date = dateFromKey(key);
        return date ? date.toLocaleDateString(undefined, options || {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        }) : 'Date not recorded';
    }

    function formatTimestamp(value) {
        if (!value) return 'Not recorded';
        const date = new Date(String(value).replace(' ', 'T'));
        return Number.isNaN(date.getTime())
            ? 'Not recorded'
            : date.toLocaleString(undefined, { year: 'numeric', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    }

    function formatTime(value) {
        if (!value) return 'Not recorded';
        const parts = String(value).split(':').map(Number);
        const date = new Date(2000, 0, 1, parts[0], parts[1] || 0);
        return Number.isNaN(date.getTime())
            ? 'Not recorded'
            : date.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
    }

    function normalizeStatus(rawStatus) {
        const raw = String(rawStatus || '').trim();
        const key = raw.toLowerCase().replace(/[_-]+/g, ' ').replace(/\s+/g, ' ');
        const knownStatuses = {
            present: 'Present',
            attended: 'Present',
            absent: 'Absent',
            late: 'Late',
            excused: 'Excused'
        };
        if (Object.prototype.hasOwnProperty.call(knownStatuses, key)) return knownStatuses[key];
        if (!raw) return 'Unclassified';
        return raw.replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').replace(/\b[a-z]/g, function (letter) {
            return letter.toUpperCase();
        });
    }

    function normalizeRecord(record) {
        const timestamp = record.timeline_at || '';
        const date = /^\d{4}-\d{2}-\d{2}/.test(timestamp) && dateFromKey(timestamp)
            ? timestamp.slice(0, 10)
            : '';
        return Object.assign({}, record, {
            status: normalizeStatus(record.raw_status),
            date: date
        });
    }

    function statusClass(status) {
        return 'status-' + String(status).toLowerCase().replace(/[^a-z0-9-]+/g, '-').replace(/^-|-$/g, '');
    }

    function statusBadge(status) {
        return '<span class="admin-status ' + statusClass(status) + '">' + escapeHtml(status) + '</span>';
    }

    function getCounts(records) {
        const counts = { Present: 0, Absent: 0, Late: 0, Excused: 0, Unclassified: 0 };
        records.forEach(function (record) {
            if (Object.prototype.hasOwnProperty.call(counts, record.status)) {
                counts[record.status] += 1;
            } else {
                counts.Unclassified += 1;
            }
        });
        const eligible = counts.Present + counts.Absent + counts.Late;
        const attended = counts.Present + counts.Late;
        return {
            counts: counts,
            eligible: eligible,
            attended: attended,
            percentage: eligible ? (attended / eligible) * 100 : null
        };
    }

    function formatPercentage(value) {
        return Number.isFinite(value) ? value.toFixed(1) + '%' : '—';
    }

    function fillFilters() {
        const statuses = Array.from(new Set(attendanceRecords.map(function (record) {
            return record.status;
        }))).sort();
        statusFilter.innerHTML = '<option value="">All statuses</option>';
        statuses.forEach(function (status) {
            const option = document.createElement('option');
            option.value = status;
            option.textContent = status;
            statusFilter.appendChild(option);
        });

        const now = new Date();
        const currentMonth = now.getFullYear() + '-' + pad(now.getMonth() + 1);
        const monthKeys = Array.from(new Set(attendanceRecords
            .filter(function (record) { return record.date; })
            .map(function (record) { return record.date.slice(0, 7); })
            .concat([currentMonth]))).sort().reverse();
        const monthOptions = monthKeys.map(function (key) {
            const monthDate = dateFromKey(key + '-01');
            return '<option value="' + key + '">' +
                escapeHtml(monthDate.toLocaleDateString(undefined, { month: 'long', year: 'numeric' })) +
                '</option>';
        }).join('');
        courseMonthFilter.innerHTML = '<option value="">All months</option>' + monthOptions;
        monthlyMonthFilter.innerHTML = monthOptions;
        monthlyMonthFilter.value = currentMonth;
    }

    function renderSummary() {
        const stats = getCounts(attendanceRecords);
        const overall = stats.percentage;
        document.getElementById('overallAttendanceStat').textContent = formatPercentage(overall);
        document.getElementById('presentAttendanceStat').textContent = String(stats.counts.Present);
        document.getElementById('absentAttendanceStat').textContent = String(stats.counts.Absent);
        document.getElementById('lateAttendanceStat').textContent = String(stats.counts.Late);
        document.getElementById('attendanceTargetPercent').textContent = formatPercentage(overall);
        document.getElementById('attendanceDonutPercent').textContent = formatPercentage(overall);

        const standing = document.getElementById('attendanceStanding');
        standing.textContent = overall === null ? 'No eligible records' : 'Policy not recorded';
        standing.className = 'attendance-standing is-no-data';

        const progress = document.querySelector('.student-attendance-progress');
        const progressFill = document.getElementById('attendanceProgressFill');
        const progressValue = overall === null ? 0 : Math.min(100, overall);
        progressFill.style.width = progressValue + '%';
        progress.setAttribute('aria-valuenow', String(Math.round(progressValue)));
        document.getElementById('attendanceTargetMessage').textContent = overall === null
            ? 'An attendance percentage will be available when recognized attendance marks are recorded.'
            : 'This percentage uses recognized Present, Attended, Late, and Absent marks. The institutional attendance target is not stored.';

        document.getElementById('attendancePresentLegend').textContent = String(stats.counts.Present);
        document.getElementById('attendanceAbsentLegend').textContent = String(stats.counts.Absent);
        document.getElementById('attendanceLateLegend').textContent = String(stats.counts.Late);

        const chartTotal = stats.counts.Present + stats.counts.Absent + stats.counts.Late;
        const presentEnd = chartTotal ? (stats.counts.Present / chartTotal) * 100 : 0;
        const absentEnd = chartTotal ? ((stats.counts.Present + stats.counts.Absent) / chartTotal) * 100 : 0;
        const donut = document.getElementById('attendanceDonut');
        donut.style.setProperty('--present-end', presentEnd + '%');
        donut.style.setProperty('--absent-end', absentEnd + '%');
        donut.setAttribute('aria-label', 'Attendance status distribution: ' + stats.counts.Present +
            ' present or attended, ' + stats.counts.Absent + ' absent, ' + stats.counts.Late +
            ' late. Overall attendance ' + formatPercentage(overall) + '.');
        renderWarnings(stats);
    }

    function renderWarnings(stats) {
        const warningContainer = document.getElementById('attendanceWarnings');
        if (stats.eligible === 0) {
            warningContainer.innerHTML = '<div class="student-attendance-warning"><span class="student-attendance-warning-icon" aria-hidden="true">!</span><div><strong>Attendance standing unavailable</strong><p>No recognized Present, Attended, Late, or Absent marks are available to calculate a percentage.</p></div></div>';
            return;
        }
        warningContainer.innerHTML = '<div class="student-attendance-warning"><span class="student-attendance-warning-icon" aria-hidden="true">i</span><div><strong>Attendance standing unavailable</strong><p>Your recorded attendance is ' +
            formatPercentage(stats.percentage) + '. The institutional target is not stored, so standing cannot be determined.</p></div></div>';
    }

    function getFilteredRecords() {
        const query = search.value.trim().toLowerCase();
        const selectedStatus = statusFilter.value;
        const selectedMonth = courseMonthFilter.value;
        return attendanceRecords.filter(function (record) {
            const searchable = [
                record.status,
                record.raw_status,
                record.register_id,
                record.id,
                record.date,
                record.timeline_source,
                record.marked_at
            ].join(' ').toLowerCase();
            return (!query || searchable.includes(query)) &&
                (!selectedStatus || record.status === selectedStatus) &&
                (!selectedMonth || record.date.slice(0, 7) === selectedMonth);
        });
    }

    function renderRecords() {
        const visibleRecords = getFilteredRecords();
        recordCards.innerHTML = visibleRecords.map(function (record) {
            const recordNote = record.status === 'Excused'
                ? 'Excused marks are excluded from attendance percentages.'
                : (['Present', 'Absent', 'Late'].includes(record.status)
                    ? 'Included in the attendance percentage.'
                    : 'This status is not included in attendance percentages.');
            return '<article class="student-attendance-course-card">' +
                '<header><div><span class="student-attendance-course-code">Register #' + escapeHtml(record.register_id) +
                '</span><h4>' + escapeHtml(record.status) + '</h4><p>' +
                escapeHtml(formatDate(record.date, { year: 'numeric', month: 'short', day: 'numeric' })) +
                ' · ' + escapeHtml(record.timeline_source || 'Date unavailable') +
                '</p></div>' + statusBadge(record.status) + '</header>' +
                '<div class="student-attendance-course-stats">' +
                '<div><span>Mark ID</span><strong>' + escapeHtml(record.id) + '</strong></div>' +
                '<div><span>Marked at</span><strong>' + escapeHtml(formatTimestamp(record.marked_at)) + '</strong></div>' +
                '<div><span>Register opened</span><strong>' + escapeHtml(formatTimestamp(record.opened_at)) + '</strong></div>' +
                '<div><span>Register closed</span><strong>' + escapeHtml(formatTimestamp(record.closed_at)) + '</strong></div>' +
                '</div><footer><small>' + escapeHtml(recordNote) + '</small>' +
                '<button class="attendance-view-button" type="button" data-record-id="' + escapeHtml(record.id) + '">View Details</button>' +
                '</footer></article>';
        }).join('');
        const hasRecords = visibleRecords.length > 0;
        emptyState.classList.toggle('hidden', hasRecords);
        emptyState.querySelector('p').textContent = attendanceRecords.length
            ? 'Try changing your search or date/status filters.'
            : 'No attendance marks have been recorded for your profile.';
        document.getElementById('attendanceCourseCount').textContent =
            'Showing ' + visibleRecords.length + ' of ' + attendanceRecords.length + ' recorded marks';
    }

    function updateMonthlySummary() {
        const month = monthlyMonthFilter.value;
        const records = attendanceRecords.filter(function (record) {
            return record.date && record.date.slice(0, 7) === month;
        });
        const stats = getCounts(records);
        document.getElementById('attendanceMonthCaption').textContent = month
            ? 'Recorded marks for ' + formatDate(month + '-01', { month: 'long', year: 'numeric' }) + '.'
            : 'Recorded marks for the selected month.';
        document.getElementById('monthlyAttendancePercent').textContent = formatPercentage(stats.percentage);
        document.getElementById('monthlyClassesHeld').textContent = String(records.length);
        document.getElementById('monthlyPresent').textContent = String(stats.counts.Present);
        document.getElementById('monthlyAbsent').textContent = String(stats.counts.Absent);
        document.getElementById('monthlyLate').textContent = String(stats.counts.Late);
        const progress = stats.percentage === null ? 0 : Math.min(100, stats.percentage);
        document.getElementById('monthlyAttendanceFill').style.width = progress + '%';
        document.querySelector('.student-attendance-month-progress').setAttribute('aria-valuenow', String(Math.round(progress)));
    }

    function renderNextClass() {
        const courseElement = document.getElementById('nextClassCourse');
        const detailsElement = document.getElementById('nextClassDetails');
        if (!nextClass) {
            courseElement.textContent = 'No upcoming classes are currently scheduled.';
            detailsElement.textContent = '';
            return;
        }
        courseElement.textContent = nextClass.course;
        detailsElement.textContent = formatDate(nextClass.date, { weekday: 'short', month: 'short', day: 'numeric' }) +
            ' · ' + formatTime(nextClass.start) + (nextClass.end ? '–' + formatTime(nextClass.end) : '') +
            ' · ' + nextClass.lecturer + ' · ' + nextClass.location;
    }

    function renderAvailability() {
        availabilityList.innerHTML = '<p class="student-attendance-no-session">Attendance cannot be marked here because the database does not connect attendance registers to class sessions.</p>';
    }

    function openRecordDetails(recordId) {
        const record = attendanceRecords.find(function (item) {
            return String(item.id) === String(recordId);
        });
        if (!record) return;
        const fields = [
            ['Attendance Mark', String(record.id)],
            ['Attendance Register', String(record.register_id)],
            ['Status', record.status],
            ['Recorded Date', formatDate(record.date, { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })],
            ['Timestamp Source', record.timeline_source || 'Date unavailable'],
            ['Marked At', formatTimestamp(record.marked_at)],
            ['Register Opened', formatTimestamp(record.opened_at)],
            ['Register Closed', formatTimestamp(record.closed_at)],
            ['Course / Session', 'Not linked in the current database schema']
        ];
        detailsContent.innerHTML = fields.map(function (field) {
            const value = field[0] === 'Status' ? statusBadge(field[1]) : escapeHtml(field[1]);
            return '<div><span>' + escapeHtml(field[0]) + '</span><strong>' + value + '</strong></div>';
        }).join('');
        historyContent.innerHTML = '<div class="student-attendance-history-heading"><strong>Session association</strong></div>' +
            '<p class="student-attendance-no-session">This mark is linked to an attendance register only. The schema has no register-to-session or course relationship.</p>';
        document.body.classList.add('modal-open');
        detailsDialog.showModal();
    }

    function renderPrintReport() {
        const stats = getCounts(attendanceRecords);
        const studentName = document.getElementById('attendanceStudentName').textContent.trim();
        const studentId = document.getElementById('attendanceStudentId').textContent.trim();
        const courseRows = '<tr><td colspan="2">Course-wise attendance is unavailable because attendance registers are not linked to courses.</td></tr>';
        const recordRows = attendanceRecords.map(function (record) {
            return '<tr><td>' + escapeHtml(record.register_id) + '</td><td>' +
                escapeHtml(formatDate(record.date)) + '</td><td>' + escapeHtml(record.status) + '</td><td>' +
                escapeHtml(formatTimestamp(record.marked_at)) + '</td><td>' +
                escapeHtml(record.timeline_source || 'Date unavailable') + '</td></tr>';
        }).join('');
        document.getElementById('attendancePrintArea').innerHTML =
            '<header><p>YORKSHIRE INSTITUTE OF MANAGEMENT</p><h1>Student Attendance Report</h1><p>' +
            escapeHtml(new Date().toLocaleDateString()) + '</p></header>' +
            '<section class="print-student-summary"><div><span>Student Name</span><strong>' + escapeHtml(studentName) +
            '</strong></div><div><span>Student ID</span><strong>' + escapeHtml(studentId) +
            '</strong></div><div><span>Overall Attendance</span><strong>' + formatPercentage(stats.percentage) +
            '</strong></div><div><span>Present / Absent / Late</span><strong>' + stats.counts.Present + ' / ' +
            stats.counts.Absent + ' / ' + stats.counts.Late + '</strong></div></section>' +
            '<h2>Course Attendance</h2><table><tbody>' + courseRows + '</tbody></table>' +
            '<h2>Recorded Attendance Marks</h2><table><thead><tr><th>Register</th><th>Date</th><th>Status</th>' +
            '<th>Marked At</th><th>Date Source</th></tr></thead><tbody>' +
            (recordRows || '<tr><td colspan="5">No attendance marks are recorded.</td></tr>') +
            '</tbody></table><p class="print-disclaimer">Attendance records are limited to the relationships available in the current database schema.</p>';
        window.print();
    }

    function setLoadFailure(message) {
        dataNotice.textContent = message;
        dataNotice.hidden = false;
        availabilityList.innerHTML = '<p class="student-attendance-no-session">Attendance information could not be loaded.</p>';
        recordCards.innerHTML = '';
        emptyState.classList.remove('hidden');
        emptyState.querySelector('strong').textContent = 'Attendance data unavailable';
        emptyState.querySelector('p').textContent = message;
        document.getElementById('attendanceCourseCount').textContent = 'Unavailable';
        document.getElementById('overallAttendanceStat').textContent = '—';
        document.getElementById('attendanceTargetPercent').textContent = '—';
        document.getElementById('attendanceDonutPercent').textContent = '—';
        document.getElementById('attendanceTargetMessage').textContent = message;
        document.getElementById('attendanceWarnings').textContent = message;
        const standing = document.getElementById('attendanceStanding');
        standing.textContent = 'Unavailable';
        standing.className = 'attendance-standing is-no-data';
        document.getElementById('presentAttendanceStat').textContent = '—';
        document.getElementById('absentAttendanceStat').textContent = '—';
        document.getElementById('lateAttendanceStat').textContent = '—';
        document.getElementById('attendancePresentLegend').textContent = '—';
        document.getElementById('attendanceAbsentLegend').textContent = '—';
        document.getElementById('attendanceLateLegend').textContent = '—';
        document.getElementById('monthlyAttendancePercent').textContent = '—';
        document.getElementById('monthlyClassesHeld').textContent = '—';
        document.getElementById('monthlyPresent').textContent = '—';
        document.getElementById('monthlyAbsent').textContent = '—';
        document.getElementById('monthlyLate').textContent = '—';
        document.querySelector('.student-attendance-progress').setAttribute('aria-valuenow', '0');
        document.getElementById('attendanceProgressFill').style.width = '0%';
        document.querySelector('.student-attendance-month-progress').setAttribute('aria-valuenow', '0');
        document.getElementById('monthlyAttendanceFill').style.width = '0%';
        document.getElementById('nextClassCourse').textContent = 'Schedule information unavailable.';
        document.getElementById('nextClassDetails').textContent = '';
        printButton.disabled = true;
    }

    async function loadAttendance() {
        try {
            const response = await fetch('process/attendance-data-process.php', {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' }
            });
            if (!(response.headers.get('content-type') || '').toLowerCase().includes('application/json')) {
                throw new Error('The server returned an invalid attendance response.');
            }
            const payload = await response.json();
            if (!response.ok || payload.success !== true || !Array.isArray(payload.records)) {
                throw new Error(payload.message || 'Attendance data is temporarily unavailable.');
            }

            attendanceRecords = payload.records.map(normalizeRecord);
            nextClass = payload.next_class || null;
            if (payload.limitations && payload.limitations.message) {
                dataNotice.textContent = payload.limitations.message;
                dataNotice.hidden = false;
            }
            printButton.disabled = false;
            fillFilters();
            renderSummary();
            updateMonthlySummary();
            renderRecords();
            renderNextClass();
            renderAvailability();
        } catch (error) {
            console.error('Unable to load student attendance data.', error);
            setLoadFailure(error instanceof Error ? error.message : 'Attendance data is temporarily unavailable.');
        }
    }

    search.addEventListener('input', renderRecords);
    [statusFilter, courseMonthFilter].forEach(function (filter) {
        filter.addEventListener('change', renderRecords);
    });
    monthlyMonthFilter.addEventListener('change', updateMonthlySummary);
    document.getElementById('clearAttendanceFilters').addEventListener('click', function () {
        search.value = '';
        statusFilter.value = '';
        courseMonthFilter.value = '';
        renderRecords();
    });
    recordCards.addEventListener('click', function (event) {
        const button = event.target.closest('[data-record-id]');
        if (button) openRecordDetails(button.dataset.recordId);
    });
    document.getElementById('viewAttendanceModalClose').addEventListener('click', function () {
        detailsDialog.close();
    });
    document.getElementById('closeViewAttendance').addEventListener('click', function () {
        detailsDialog.close();
    });
    detailsDialog.addEventListener('close', function () {
        document.body.classList.remove('modal-open');
    });
    detailsDialog.addEventListener('click', function (event) {
        if (event.target === detailsDialog) detailsDialog.close();
    });
    printButton.addEventListener('click', renderPrintReport);
    printButton.disabled = true;

    loadAttendance();
>>>>>>> cfb402f22a16060de4944e66fc429049485fea24
});
