document.addEventListener('DOMContentLoaded', function () {
    const dataElement = document.getElementById('assignmentData');
    const pageData = dataElement ? JSON.parse(dataElement.textContent || '{}') : {};
    const assignments = Array.isArray(pageData.assignments) ? pageData.assignments : [];
    const tableBody = document.getElementById('assignmentTableBody');
    const searchInput = document.getElementById('assignmentSearch');
    const headerSearchInput = document.getElementById('assignmentHeaderSearch');
    const courseFilter = document.getElementById('assignmentCourseFilter');
    const clearFiltersButton = document.getElementById('clearAssignmentFilters');
    const emptyState = document.getElementById('assignmentEmptyState');
    const resultCount = document.getElementById('assignmentResultCount');
    const pageStatus = document.getElementById('assignmentPageStatus');
    const previousPageButton = document.getElementById('assignmentPreviousPage');
    const nextPageButton = document.getElementById('assignmentNextPage');
    const upcomingList = document.getElementById('upcomingDeadlineList');
    const detailsDialog = document.getElementById('assignmentDetailsDialog');
    const detailsTitle = document.getElementById('assignmentDetailsTitle');
    const detailsSubtitle = document.getElementById('assignmentDetailsSubtitle');
    const detailsContent = document.getElementById('assignmentDetailsContent');
    const detailsSubmitButton = document.getElementById('assignmentDetailsSubmit');
    const submissionDialog = document.getElementById('assignmentSubmissionDialog');
    const submissionDialogTitle = document.getElementById('submissionDialogTitle');
    const submissionDialogSubtitle = document.getElementById('submissionDialogSubtitle');
    const submissionUnavailableMessage = document.getElementById('submissionUnavailableMessage');
    const historyDialog = document.getElementById('assignmentHistoryDialog');
    const historyTitle = document.getElementById('assignmentHistoryTitle');
    const historySubtitle = document.getElementById('assignmentHistorySubtitle');
    const historyContent = document.getElementById('assignmentHistoryContent');
    const pageSize = 5;
    let activeAssignmentId = null;
    let currentPage = 1;
    let currentStatusFilter = 'All';
    const standardStatusFilters = new Set(['Pending', 'Submitted', 'Overdue', 'Graded']);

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

    function dateValue(value) {
        if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?)?$/.test(value)) return null;
        const parts = value.slice(0, 10).split('-').map(Number);
        return new Date(parts[0], parts[1] - 1, parts[2], 12);
    }

    function formatDate(value) {
        const date = dateValue(value);
        return date
            ? new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', year: 'numeric' }).format(date)
            : 'Not set';
    }

    function formatMark(value) {
        if (value === null || value === undefined || !Number.isFinite(Number(value))) return '—';
        return Number(value).toFixed(2).replace(/\.?0+$/, '');
    }

    function statusClass(status) {
        return 'status-' + status.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    }

    function renderBadge(status) {
        return '<span class="assignment-status-badge ' + statusClass(status) + '">' + escapeHtml(status) + '</span>';
    }

    function findAssignment(id) {
        return assignments.find(function (assignment) {
            return String(assignment.id) === String(id);
        }) || null;
    }

    function updateSummary() {
        const buckets = assignments.map(function (assignment) {
            return assignment.bucket || assignment.status;
        });
        const counts = {
            all: assignments.length,
            pending: buckets.filter(function (status) { return status === 'Pending'; }).length,
            submitted: assignments.filter(function (assignment) { return assignment.hasSubmission; }).length,
            overdue: buckets.filter(function (status) { return status === 'Overdue'; }).length,
            graded: buckets.filter(function (status) { return status === 'Graded'; }).length
        };

        document.getElementById('totalAssignmentsStat').textContent = String(counts.all);
        document.getElementById('pendingAssignmentsStat').textContent = String(counts.pending);
        document.getElementById('submittedAssignmentsStat').textContent = String(counts.submitted);
        document.getElementById('overdueAssignmentsStat').textContent = String(counts.overdue);
        document.querySelectorAll('[data-status-filter]').forEach(function (button) {
            const filter = button.dataset.statusFilter;
            let count;
            if (filter === 'All') {
                count = assignments.length;
            } else if (filter.startsWith('recorded:')) {
                const recordedStatus = filter.slice('recorded:'.length);
                count = assignments.filter(function (assignment) { return assignment.status === recordedStatus; }).length;
            } else {
                count = buckets.filter(function (status) { return status === filter; }).length;
            }
            const countElement = button.querySelector('span');
            if (countElement) countElement.textContent = String(count);
        });
    }

    function getFilteredAssignments() {
        const query = searchInput.value.trim().toLowerCase();
        const selectedCourse = courseFilter.value;

        return assignments.filter(function (assignment) {
            const searchText = [
                assignment.title,
                assignment.course,
                assignment.courseCode,
                assignment.period,
                assignment.lecturer,
                assignment.description
            ].join(' ').toLowerCase();

            const matchesStatus = currentStatusFilter === 'All'
                || (currentStatusFilter.startsWith('recorded:')
                    ? assignment.status === currentStatusFilter.slice('recorded:'.length)
                    : (assignment.bucket || assignment.status) === currentStatusFilter);

            return (!query || searchText.includes(query))
                && (!selectedCourse || assignment.courseCode === selectedCourse)
                && matchesStatus;
        }).sort(function (left, right) {
            if (!left.dueAt) return right.dueAt ? 1 : left.title.localeCompare(right.title);
            if (!right.dueAt) return -1;
            return left.dueAt.localeCompare(right.dueAt) || left.title.localeCompare(right.title);
        });
    }

    function closeActionMenus() {
        tableBody.querySelectorAll('.assignment-row-menu').forEach(function (menu) {
            menu.classList.add('hidden');
        });
        tableBody.querySelectorAll('[data-toggle-actions]').forEach(function (button) {
            button.setAttribute('aria-expanded', 'false');
        });
    }

    function renderAssignments() {
        const filtered = getFilteredAssignments();
        const pageCount = Math.max(1, Math.ceil(filtered.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const start = (currentPage - 1) * pageSize;
        const visible = filtered.slice(start, start + pageSize);

        tableBody.innerHTML = visible.map(function (assignment) {
            const grade = assignment.grade === null
                ? '—'
                : formatMark(assignment.grade) + ' / ' + (assignment.maxMarks === null ? '—' : formatMark(assignment.maxMarks));
            const detailsId = escapeHtml(assignment.id);
            return '<tr>' +
                '<td><button class="assignment-title-button" type="button" data-open-assignment="' + detailsId + '">' + escapeHtml(assignment.title) + '</button></td>' +
                '<td><span class="assignment-course-cell"><strong>' + escapeHtml(assignment.course) + '</strong><small>' +
                    escapeHtml(assignment.courseCode) + (assignment.period ? ' · ' + escapeHtml(assignment.period) : '') + '</small></span></td>' +
                '<td>' + escapeHtml([assignment.designation, assignment.lecturer].filter(Boolean).join(' ')) + '</td>' +
                '<td>' + escapeHtml(formatDate(assignment.assignedAt)) + '</td>' +
                '<td><strong>' + escapeHtml(formatDate(assignment.dueAt)) + '</strong></td>' +
                '<td>' + renderBadge(assignment.status) + '</td>' +
                '<td>' + escapeHtml(grade) + '</td>' +
                '<td><div class="assignment-row-menu-wrap">' +
                    '<button class="assignment-row-menu-button" type="button" data-toggle-actions aria-label="Actions for ' + escapeHtml(assignment.title) + '" aria-expanded="false">•••</button>' +
                    '<div class="assignment-row-menu hidden">' +
                        '<button type="button" data-assignment-action="details" data-assignment-id="' + detailsId + '">View details</button>' +
                        '<button type="button" data-assignment-action="history" data-assignment-id="' + detailsId + '">Submission history</button>' +
                        '<button type="button" data-assignment-action="submit" data-assignment-id="' + detailsId + '">Submission unavailable</button>' +
                    '</div>' +
                '</div></td>' +
            '</tr>';
        }).join('');

        emptyState.classList.toggle('hidden', filtered.length !== 0);
        tableBody.classList.toggle('hidden', filtered.length === 0);
        if (assignments.length > 0) {
            emptyState.querySelector('strong').textContent = 'No assignments found';
            emptyState.querySelector('p').textContent = 'Try changing your search or filters.';
        } else if (pageData.loadError) {
            emptyState.querySelector('strong').textContent = 'Assignments unavailable';
            emptyState.querySelector('p').textContent = 'Course assignment records could not be loaded. Please try again later.';
        } else if (pageData.scopeUnavailable) {
            emptyState.querySelector('strong').textContent = 'Programme not assigned';
            emptyState.querySelector('p').textContent = 'Your student record has no programme linked to available course offerings.';
        }
        resultCount.textContent = filtered.length === 0
            ? 'Showing 0 of ' + assignments.length + ' assignments'
            : 'Showing ' + (start + 1) + '–' + (start + visible.length) + ' of ' + filtered.length + ' assignments';
        pageStatus.textContent = 'Page ' + currentPage + ' of ' + pageCount;
        previousPageButton.disabled = currentPage <= 1;
        nextPageButton.disabled = currentPage >= pageCount;
        closeActionMenus();
        updateSummary();
    }

    function populateCourseFilter() {
        const courses = new Map();
        assignments.forEach(function (assignment) {
            if (assignment.courseCode && !courses.has(assignment.courseCode)) {
                courses.set(assignment.courseCode, assignment.course);
            }
        });

        Array.from(courses.entries()).sort(function (left, right) {
            return left[1].localeCompare(right[1]);
        }).forEach(function (entry) {
            const option = document.createElement('option');
            option.value = entry[0];
            option.textContent = entry[1];
            courseFilter.appendChild(option);
        });
    }

    function populateRecordedStatusFilters() {
        const container = document.getElementById('assignmentStatusFilters');
        const recordedStatuses = new Set();
        assignments.forEach(function (assignment) {
            const status = String(assignment.status || '').trim();
            const bucket = assignment.bucket || status;
            if (status && (!standardStatusFilters.has(status) || (assignment.hasSubmission && status !== bucket))) {
                recordedStatuses.add(status);
            }
        });

        Array.from(recordedStatuses).sort().forEach(function (status) {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.statusFilter = 'recorded:' + status;
            button.setAttribute('aria-pressed', 'false');
            button.append(document.createTextNode('Recorded: ' + status + ' '));
            const count = document.createElement('span');
            count.textContent = '0';
            button.append(count);
            container.append(button);
        });
    }

    function relativeDeadline(value) {
        const dueDate = dateValue(value);
        if (!dueDate) return '';
        const today = new Date();
        today.setHours(12, 0, 0, 0);
        const days = Math.round((dueDate.getTime() - today.getTime()) / 86400000);
        if (days < 0) return 'Past due';
        if (days === 0) return 'Due today';
        if (days === 1) return 'Due tomorrow';
        return 'Due in ' + days + ' days';
    }

    function renderUpcomingDeadlines() {
        const upcoming = assignments.filter(function (assignment) {
            return assignment.isUpcoming;
        }).sort(function (left, right) {
            return left.dueAt.localeCompare(right.dueAt);
        }).slice(0, 5);

        if (upcoming.length === 0) {
            upcomingList.innerHTML = '<p class="upcoming-empty">No upcoming open assignments are recorded.</p>';
            return;
        }

        upcomingList.innerHTML = upcoming.map(function (assignment) {
            const dueDate = dateValue(assignment.dueAt);
            const urgent = dueDate && dueDate.getTime() - new Date().setHours(12, 0, 0, 0) <= 2 * 86400000;
            return '<button type="button" class="upcoming-deadline' + (urgent ? ' is-urgent' : '') + '" data-open-assignment="' + escapeHtml(assignment.id) + '">' +
                '<span class="upcoming-deadline-date"><strong>' + dueDate.getDate() + '</strong><small>' +
                    escapeHtml(new Intl.DateTimeFormat(undefined, { month: 'short' }).format(dueDate)) + '</small></span>' +
                '<span class="upcoming-deadline-copy"><strong>' + escapeHtml(assignment.title) + '</strong><small>' +
                    escapeHtml(assignment.course) + '</small><span>' + escapeHtml(relativeDeadline(assignment.dueAt)) + '</span></span>' +
            '</button>';
        }).join('');
    }

    function gradeSummary(historyEntry, maxMarks) {
        if (!historyEntry || !historyEntry.graded) return 'Not graded';
        return formatMark(historyEntry.marks) + ' / ' + (maxMarks === null ? 'Maximum not set' : formatMark(maxMarks));
    }

    function submissionSummary(assignment) {
        if (!assignment.history.length) return '<p>No submission record exists.</p>';
        const latest = assignment.history[assignment.history.length - 1];
        const recordedStatus = latest.submissionStatus || (latest.graded ? 'Graded' : 'Submitted');
        return '<p><strong>Submitted:</strong> ' + escapeHtml(formatDate(latest.submittedAt)) + '</p>' +
            '<p><strong>Record status:</strong> ' + escapeHtml(recordedStatus) + '</p>' +
            '<p><strong>Marks:</strong> ' + escapeHtml(gradeSummary(latest, assignment.maxMarks)) + '</p>' +
            (latest.feedback ? '<p><strong>Lecturer feedback:</strong> ' + escapeHtml(latest.feedback) + '</p>' : '');
    }

    function openDetails(id) {
        const assignment = findAssignment(id);
        if (!assignment) return;
        activeAssignmentId = String(id);
        detailsTitle.textContent = assignment.title;
        detailsSubtitle.textContent = assignment.course + ' · ' + assignment.lecturer;
        const lecturerEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(assignment.lecturerEmail)
            ? '<a href="mailto:' + escapeHtml(assignment.lecturerEmail) + '">' + escapeHtml(assignment.lecturerEmail) + '</a>'
            : '<span>Not listed</span>';
        const latest = assignment.history.length ? assignment.history[assignment.history.length - 1] : null;

        detailsContent.innerHTML =
            '<div class="assignment-detail-status"><span>Current status</span><strong>' + renderBadge(assignment.status) + '</strong></div>' +
            '<div class="assignment-detail-grid">' +
                '<div><small>Course / module</small><strong>' + escapeHtml(assignment.course + ' · ' + assignment.courseCode) + '</strong></div>' +
                '<div><small>Academic period</small><strong>' + escapeHtml(assignment.period || 'Not listed') + '</strong></div>' +
                '<div><small>Lecturer</small><strong>' + escapeHtml([assignment.designation, assignment.lecturer].filter(Boolean).join(' ')) + '</strong></div>' +
                '<div><small>Lecturer email</small><strong>' + lecturerEmail + '</strong></div>' +
                '<div><small>Assigned date</small><strong>' + escapeHtml(formatDate(assignment.assignedAt)) + '</strong></div>' +
                '<div><small>Deadline</small><strong>' + escapeHtml(formatDate(assignment.dueAt)) + '</strong></div>' +
                '<div><small>Maximum marks</small><strong>' + escapeHtml(assignment.maxMarks === null ? 'Not set' : formatMark(assignment.maxMarks)) + '</strong></div>' +
                '<div><small>Marks awarded</small><strong>' + escapeHtml(gradeSummary(latest, assignment.maxMarks)) + '</strong></div>' +
            '</div>' +
            '<section class="assignment-detail-section"><h3>Description</h3><p>' + escapeHtml(assignment.description || 'No description is available.') + '</p></section>' +
            '<section class="assignment-detail-section"><h3>Latest submission</h3>' + submissionSummary(assignment) + '</section>';

        detailsSubmitButton.textContent = 'Submission unavailable';
        if (!detailsDialog.open) detailsDialog.showModal();
    }

    function openSubmissionNotice(id) {
        const assignment = findAssignment(id);
        if (!assignment) return;
        activeAssignmentId = String(id);
        submissionDialogTitle.textContent = 'Submission unavailable';
        submissionDialogSubtitle.textContent = assignment.title;
        submissionUnavailableMessage.textContent = 'A file or note cannot be submitted for "' + assignment.title +
            '" because the database has no file or notes fields, and does not record resubmission permission. No changes were made.';
        if (detailsDialog.open) detailsDialog.close();
        if (!submissionDialog.open) submissionDialog.showModal();
    }

    function openHistory(id) {
        const assignment = findAssignment(id);
        if (!assignment) return;
        activeAssignmentId = String(id);
        historyTitle.textContent = 'Submission history';
        historySubtitle.textContent = assignment.title + ' · ' + assignment.course;

        if (assignment.history.length === 0) {
            historyContent.innerHTML = '<p class="assignment-history-empty">No submission has been recorded for this assignment.</p>';
        } else {
            historyContent.innerHTML = assignment.history.map(function (entry, index) {
                const status = entry.graded ? 'Graded' : (entry.submissionStatus || 'Submitted');
                const marks = entry.graded
                    ? formatMark(entry.marks) + ' / ' + (assignment.maxMarks === null ? 'Maximum not set' : formatMark(assignment.maxMarks))
                    : 'Not graded';
                return '<article class="assignment-history-entry">' +
                    '<header><h3>Submission ' + (index + 1) + '</h3>' + renderBadge(status) + '</header>' +
                    '<p><strong>Submission date:</strong> ' + escapeHtml(formatDate(entry.submittedAt)) + '</p>' +
                    '<p><strong>Marks:</strong> ' + escapeHtml(marks) + '</p>' +
                    (entry.feedback ? '<p><strong>Lecturer feedback:</strong> ' + escapeHtml(entry.feedback) + '</p>' : '<p>No lecturer feedback is recorded.</p>') +
                    '</article>';
            }).join('');
        }
        if (!historyDialog.open) historyDialog.showModal();
    }

    populateRecordedStatusFilters();
    populateCourseFilter();
    renderAssignments();
    renderUpcomingDeadlines();

    searchInput.addEventListener('input', function () {
        currentPage = 1;
        if (headerSearchInput) headerSearchInput.value = searchInput.value;
        renderAssignments();
    });

    if (headerSearchInput) {
        headerSearchInput.addEventListener('input', function () {
            searchInput.value = headerSearchInput.value;
            currentPage = 1;
            renderAssignments();
        });
    }

    courseFilter.addEventListener('change', function () {
        currentPage = 1;
        renderAssignments();
    });

    document.querySelectorAll('[data-status-filter]').forEach(function (button) {
        button.addEventListener('click', function () {
            currentStatusFilter = button.dataset.statusFilter;
            currentPage = 1;
            document.querySelectorAll('[data-status-filter]').forEach(function (filterButton) {
                const selected = filterButton === button;
                filterButton.classList.toggle('is-active', selected);
                filterButton.setAttribute('aria-pressed', String(selected));
            });
            renderAssignments();
        });
    });

    clearFiltersButton.addEventListener('click', function () {
        searchInput.value = '';
        if (headerSearchInput) headerSearchInput.value = '';
        courseFilter.value = '';
        currentStatusFilter = 'All';
        currentPage = 1;
        document.querySelectorAll('[data-status-filter]').forEach(function (button) {
            const selected = button.dataset.statusFilter === 'All';
            button.classList.toggle('is-active', selected);
            button.setAttribute('aria-pressed', String(selected));
        });
        renderAssignments();
        searchInput.focus();
    });

    previousPageButton.addEventListener('click', function () {
        if (currentPage > 1) {
            currentPage -= 1;
            renderAssignments();
        }
    });

    nextPageButton.addEventListener('click', function () {
        const pageCount = Math.max(1, Math.ceil(getFilteredAssignments().length / pageSize));
        if (currentPage < pageCount) {
            currentPage += 1;
            renderAssignments();
        }
    });

    tableBody.addEventListener('click', function (event) {
        const toggleButton = event.target.closest('[data-toggle-actions]');
        if (toggleButton) {
            const menu = toggleButton.nextElementSibling;
            const wasOpen = !menu.classList.contains('hidden');
            closeActionMenus();
            menu.classList.toggle('hidden', wasOpen);
            toggleButton.setAttribute('aria-expanded', String(!wasOpen));
            return;
        }

        const actionButton = event.target.closest('[data-assignment-action]');
        if (actionButton) {
            const id = actionButton.dataset.assignmentId;
            const action = actionButton.dataset.assignmentAction;
            closeActionMenus();
            if (action === 'details') openDetails(id);
            if (action === 'history') openHistory(id);
            if (action === 'submit') openSubmissionNotice(id);
            return;
        }

        const openButton = event.target.closest('[data-open-assignment]');
        if (openButton) openDetails(openButton.dataset.openAssignment);
    });

    upcomingList.addEventListener('click', function (event) {
        const button = event.target.closest('[data-open-assignment]');
        if (button) openDetails(button.dataset.openAssignment);
    });

    detailsSubmitButton.addEventListener('click', function () {
        if (activeAssignmentId !== null) openSubmissionNotice(activeAssignmentId);
    });

    document.querySelectorAll('[data-history-for-current]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (activeAssignmentId !== null) {
                const id = activeAssignmentId;
                if (detailsDialog.open) detailsDialog.close();
                openHistory(id);
            }
        });
    });

    document.querySelectorAll('[data-close-dialog]').forEach(function (button) {
        button.addEventListener('click', function () {
            const dialog = document.getElementById(button.dataset.closeDialog);
            if (dialog && dialog.open) dialog.close();
        });
    });

    document.querySelectorAll('.assignment-dialog').forEach(function (dialog) {
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) dialog.close();
        });
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.assignment-row-menu-wrap')) closeActionMenus();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeActionMenus();
    });
});
