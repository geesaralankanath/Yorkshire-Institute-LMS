document.addEventListener('DOMContentLoaded', function () {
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
    const submissionForm = document.getElementById('assignmentSubmissionForm');
    const submissionTitle = document.getElementById('submissionAssignmentTitle');
    const submissionNotes = document.getElementById('submissionNotes');
    const submissionFile = document.getElementById('submissionFile');
    const submissionDateTime = document.getElementById('submissionDateTime');
    const submissionFileSummary = document.getElementById('submissionFileSummary');
    const submissionFileRequired = document.getElementById('submissionFileRequired');
    const submissionModeLabel = document.getElementById('submissionModeLabel');
    const submissionDialogTitle = document.getElementById('submissionDialogTitle');
    const submissionDialogSubtitle = document.getElementById('submissionDialogSubtitle');
    const submissionFeedback = document.getElementById('submissionFormFeedback');
    const submitButton = document.getElementById('confirmAssignmentSubmission');
    const historyDialog = document.getElementById('assignmentHistoryDialog');
    const historyTitle = document.getElementById('assignmentHistoryTitle');
    const historySubtitle = document.getElementById('assignmentHistorySubtitle');
    const historyContent = document.getElementById('assignmentHistoryContent');
    const toast = document.getElementById('assignmentToast');
    const pageSize = 5;
    const maxFileSize = 20 * 1024 * 1024;
    let activeAssignmentId = null;
    let currentPage = 1;
    let currentStatusFilter = 'All';
    let toastTimer;

    function dateFromOffset(days, hour) {
        const date = new Date();
        date.setDate(date.getDate() + days);
        date.setHours(hour, 0, 0, 0);
        return date;
    }

    function dateBefore(date, hours) {
        return new Date(date.getTime() - (hours * 60 * 60 * 1000));
    }

    const assignments = [
        {
            id: 'mgt-case-study',
            title: 'Case Study: Market Entry',
            course: 'Business Management',
            module: 'MGT401 · Management Theory',
            lecturer: 'Dr. Alice Varrow',
            assignedAt: dateFromOffset(-12, 9),
            dueAt: dateFromOffset(1, 12),
            maxMarks: 100,
            grade: null,
            feedback: '',
            description: 'Prepare a market-entry recommendation for a regional business expanding into a new market.',
            instructions: 'Submit a structured report covering market selection, customer segments, competitive analysis, entry strategy, and key risks. Include references and a concise executive summary.',
            attachments: ['Market entry brief.pdf', 'Assessment rubric.pdf'],
            allowResubmission: true,
            submission: null,
            history: []
        },
        {
            id: 'mcs-quant-hw4',
            title: 'Quantitative Analysis HW4',
            course: 'Mathematics For Computer Science',
            module: 'MCS II · Quantitative Analysis',
            lecturer: 'Prof. Robert Henderson',
            assignedAt: dateFromOffset(-16, 10),
            dueAt: dateFromOffset(4, 17),
            maxMarks: 50,
            grade: null,
            feedback: '',
            description: 'Apply the quantitative methods from this module to the supplied problem set.',
            instructions: 'Show each calculation and explain your method. A spreadsheet export or a clearly formatted document is acceptable.',
            attachments: ['Quantitative analysis problem set.pdf'],
            allowResubmission: true,
            submission: {
                submittedAt: dateBefore(dateFromOffset(4, 17), 30),
                fileName: 'quantitative-analysis-hw4.pdf',
                fileSize: 428032,
                fileSource: 'Demo sample record; no file is stored.',
                notes: 'Completed calculations and included working for each question.'
            },
            history: []
        },
        {
            id: 'leadership-ethics',
            title: 'Leadership Ethics Essay',
            course: 'Leadership Development',
            module: 'LEAD305 · Leadership & Ethics',
            lecturer: 'Dr. Marcus Thorne',
            assignedAt: dateFromOffset(-24, 9),
            dueAt: dateFromOffset(-2, 17),
            maxMarks: 100,
            grade: null,
            feedback: '',
            description: 'Evaluate an ethical leadership challenge and its impact on stakeholders.',
            instructions: 'Write 1,500–2,000 words. Use at least three academic sources and relate your analysis to the ethical frameworks covered in class.',
            attachments: ['Essay guidance.docx'],
            allowResubmission: true,
            submission: null,
            history: []
        },
        {
            id: 'finance-budget',
            title: 'Capital Budgeting Analysis',
            course: 'Corporate Finance & Risk',
            module: 'FIN302 · Investment Decisions',
            lecturer: 'Dr. Michael Chan',
            assignedAt: dateFromOffset(-8, 11),
            dueAt: dateFromOffset(3, 17),
            maxMarks: 75,
            grade: null,
            feedback: '',
            description: 'Compare two investment proposals using appropriate capital budgeting methods.',
            instructions: 'Calculate NPV and payback period, explain your assumptions, and recommend one proposal. Include workings in an appendix.',
            attachments: ['Project cash flows.xlsx', 'Finance assignment instructions.pdf'],
            allowResubmission: true,
            submission: null,
            history: []
        },
        {
            id: 'marketing-plan',
            title: 'Strategic Marketing Plan',
            course: 'Strategic Marketing',
            module: 'MKT310 · Marketing Strategy',
            lecturer: 'Dr. Robert Vance',
            assignedAt: dateFromOffset(-6, 8),
            dueAt: dateFromOffset(7, 17),
            maxMarks: 100,
            grade: null,
            feedback: '',
            description: 'Develop a concise strategic marketing plan for a product or service of your choice.',
            instructions: 'Include a situation analysis, target audience, positioning, objectives, channel plan, and measurable evaluation criteria.',
            attachments: ['Marketing plan template.docx'],
            allowResubmission: false,
            submission: null,
            history: []
        },
        {
            id: 'business-comms',
            title: 'Professional Communication Portfolio',
            course: 'Business Communication',
            module: 'BUS210 · Professional Practice',
            lecturer: 'Emma Thompson',
            assignedAt: dateFromOffset(-18, 9),
            dueAt: dateFromOffset(-9, 17),
            maxMarks: 100,
            grade: 86,
            feedback: 'Clear, audience-focused writing. The reflection could further connect your choices to communication theory.',
            description: 'A portfolio of professional communication samples with a reflective commentary.',
            instructions: 'Include a formal email, a short business report, and a 500-word reflection on audience and tone.',
            attachments: ['Portfolio checklist.pdf'],
            allowResubmission: false,
            submission: {
                submittedAt: dateBefore(dateFromOffset(-9, 17), 42),
                fileName: 'communication-portfolio.docx',
                fileSize: 612864,
                fileSource: 'Demo sample record; no file is stored.',
                notes: 'Portfolio and reflective commentary included.'
            },
            history: []
        },
        {
            id: 'macroeconomics-brief',
            title: 'Economic Policy Brief',
            course: 'Macroeconomic Analysis',
            module: 'ECON202 · Applied Economics',
            lecturer: 'Prof. Sarah Jenkins',
            assignedAt: dateFromOffset(-10, 10),
            dueAt: dateFromOffset(1, 17),
            maxMarks: 60,
            grade: null,
            feedback: '',
            description: 'Write a policy brief explaining the likely impact of a recent fiscal or monetary policy change.',
            instructions: 'Use current data, explain the transmission mechanism, and present a balanced conclusion in no more than 1,200 words.',
            attachments: ['Policy brief guide.pdf'],
            allowResubmission: true,
            submission: null,
            history: []
        },
        {
            id: 'leadership-reflection',
            title: 'Leadership Development Reflection',
            course: 'Leadership Development',
            module: 'LEAD305 · Personal Development',
            lecturer: 'Dr. Marcus Thorne',
            assignedAt: dateFromOffset(-3, 9),
            dueAt: dateFromOffset(14, 17),
            maxMarks: 40,
            grade: null,
            feedback: '',
            description: 'Reflect on your leadership development goals and progress this term.',
            instructions: 'Use the provided reflection prompts and connect your examples to two leadership concepts from the module.',
            attachments: ['Reflection prompts.docx'],
            allowResubmission: true,
            submission: null,
            history: []
        }
    ];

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

    function getStatus(assignment, referenceTime) {
        if (assignment.grade !== null) return 'Graded';
        if (assignment.submission) return 'Submitted';
        const remaining = assignment.dueAt.getTime() - referenceTime.getTime();
        if (remaining <= 0) return 'Overdue';
        if (remaining <= 72 * 60 * 60 * 1000) return 'Due Soon';
        return 'Pending';
    }

    function canSubmit(assignment, referenceTime) {
        return assignment.grade === null &&
            assignment.dueAt.getTime() > referenceTime.getTime() &&
            (!assignment.submission || assignment.allowResubmission);
    }

    function hasSubmission(assignment) {
        return Boolean(assignment.submission);
    }

    function formatDate(date, includeTime) {
        const options = includeTime
            ? { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' }
            : { month: 'short', day: 'numeric', year: 'numeric' };
        return new Intl.DateTimeFormat(undefined, options).format(date);
    }

    function formatTime(date) {
        return new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit' }).format(date);
    }

    function formatFileSize(size) {
        if (size < 1024) return size + ' B';
        if (size < 1024 * 1024) return (size / 1024).toFixed(1) + ' KB';
        return (size / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function statusClass(status) {
        return 'status-' + status.toLowerCase().replace(/\s+/g, '-');
    }

    function renderBadge(status) {
        return '<span class="assignment-status-badge ' + statusClass(status) + '">' + escapeHtml(status) + '</span>';
    }

    function updateSummary() {
        const statuses = assignments.map(function (assignment) {
            return getStatus(assignment, new Date());
        });
        document.getElementById('totalAssignmentsStat').textContent = String(assignments.length);
        document.getElementById('pendingAssignmentsStat').textContent = String(statuses.filter(function (status) {
            return status === 'Pending' || status === 'Due Soon';
        }).length);
        document.getElementById('submittedAssignmentsStat').textContent = String(statuses.filter(function (status) {
            return status === 'Submitted' || status === 'Graded';
        }).length);
        document.getElementById('overdueAssignmentsStat').textContent = String(statuses.filter(function (status) {
            return status === 'Overdue';
        }).length);
        document.getElementById('filterCountAll').textContent = String(assignments.length);
        document.getElementById('filterCountPending').textContent = String(statuses.filter(function (status) {
            return status === 'Pending' || status === 'Due Soon';
        }).length);
        document.getElementById('filterCountSubmitted').textContent = String(statuses.filter(function (status) {
            return status === 'Submitted';
        }).length);
        document.getElementById('filterCountOverdue').textContent = String(statuses.filter(function (status) {
            return status === 'Overdue';
        }).length);
        document.getElementById('filterCountGraded').textContent = String(statuses.filter(function (status) {
            return status === 'Graded';
        }).length);
    }

    function matchesStatus(assignment, selectedStatus, referenceTime) {
        const status = getStatus(assignment, referenceTime);
        if (selectedStatus === 'All') return true;
        if (selectedStatus === 'Pending') return status === 'Pending' || status === 'Due Soon';
        return status === selectedStatus;
    }

    function getFilteredAssignments() {
        const query = searchInput.value.trim().toLowerCase();
        const selectedCourse = courseFilter.value;
        const referenceTime = new Date();
        return assignments.filter(function (assignment) {
            const searchText = [assignment.title, assignment.course, assignment.lecturer].join(' ').toLowerCase();
            return (!query || searchText.includes(query)) &&
                (!selectedCourse || assignment.course === selectedCourse) &&
                matchesStatus(assignment, currentStatusFilter, referenceTime);
        }).sort(function (left, right) {
            return left.dueAt.getTime() - right.dueAt.getTime();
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
        const referenceTime = new Date();

        tableBody.innerHTML = visible.map(function (assignment) {
            const status = getStatus(assignment, referenceTime);
            const submissionAvailable = canSubmit(assignment, referenceTime);
            const grade = assignment.grade === null ? '—' : assignment.grade + ' / ' + assignment.maxMarks;
            const menuLabel = submissionAvailable
                ? (hasSubmission(assignment) ? 'Edit / resubmit' : 'Submit assignment')
                : 'Submission locked';
            return '<tr>' +
                '<td><button class="assignment-title-button" type="button" data-open-assignment="' + escapeHtml(assignment.id) + '">' + escapeHtml(assignment.title) + '</button></td>' +
                '<td><span class="assignment-course-cell"><strong>' + escapeHtml(assignment.course) + '</strong><small>' + escapeHtml(assignment.module) + '</small></span></td>' +
                '<td>' + escapeHtml(assignment.lecturer) + '</td>' +
                '<td>' + escapeHtml(formatDate(assignment.assignedAt, false)) + '</td>' +
                '<td><strong>' + escapeHtml(formatDate(assignment.dueAt, true)) + '</strong></td>' +
                '<td>' + renderBadge(status) + '</td>' +
                '<td>' + escapeHtml(grade) + '</td>' +
                '<td><div class="assignment-row-menu-wrap">' +
                    '<button class="assignment-row-menu-button" type="button" data-toggle-actions aria-label="Actions for ' + escapeHtml(assignment.title) + '" aria-expanded="false">•••</button>' +
                    '<div class="assignment-row-menu hidden">' +
                        '<button type="button" data-assignment-action="details" data-assignment-id="' + escapeHtml(assignment.id) + '">View details</button>' +
                        '<button type="button" data-assignment-action="history" data-assignment-id="' + escapeHtml(assignment.id) + '">Submission history</button>' +
                        '<button type="button" data-assignment-action="submit" data-assignment-id="' + escapeHtml(assignment.id) + '"' + (submissionAvailable ? '' : ' disabled') + '>' + escapeHtml(menuLabel) + '</button>' +
                    '</div>' +
                '</div></td>' +
            '</tr>';
        }).join('');

        emptyState.classList.toggle('hidden', filtered.length !== 0);
        tableBody.classList.toggle('hidden', filtered.length === 0);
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
        const courses = Array.from(new Set(assignments.map(function (assignment) {
            return assignment.course;
        }))).sort();
        courses.forEach(function (course) {
            const option = document.createElement('option');
            option.value = course;
            option.textContent = course;
            courseFilter.appendChild(option);
        });
    }

    function relativeDeadline(dueAt, referenceTime) {
        const hours = Math.ceil((dueAt.getTime() - referenceTime.getTime()) / (60 * 60 * 1000));
        if (hours < 24) return 'Due in ' + Math.max(1, hours) + ' hour' + (hours === 1 ? '' : 's');
        const days = Math.ceil(hours / 24);
        if (days === 1) return 'Due tomorrow';
        return 'Due in ' + days + ' days';
    }

    function renderUpcomingDeadlines() {
        const referenceTime = new Date();
        const upcoming = assignments.filter(function (assignment) {
            return !assignment.submission &&
                assignment.grade === null &&
                assignment.dueAt.getTime() > referenceTime.getTime();
        }).sort(function (left, right) {
            return left.dueAt.getTime() - right.dueAt.getTime();
        }).slice(0, 5);

        if (upcoming.length === 0) {
            upcomingList.innerHTML = '<p class="upcoming-empty">You’re all caught up. No upcoming deadlines.</p>';
            return;
        }

        upcomingList.innerHTML = upcoming.map(function (assignment) {
            const urgent = assignment.dueAt.getTime() - referenceTime.getTime() <= 48 * 60 * 60 * 1000;
            const date = assignment.dueAt;
            return '<button type="button" class="upcoming-deadline' + (urgent ? ' is-urgent' : '') + '" data-open-assignment="' + escapeHtml(assignment.id) + '">' +
                '<span class="upcoming-deadline-date"><strong>' + date.getDate() + '</strong><small>' + escapeHtml(new Intl.DateTimeFormat(undefined, { month: 'short' }).format(date)) + '</small></span>' +
                '<span class="upcoming-deadline-copy"><strong>' + escapeHtml(assignment.title) + '</strong><small>' + escapeHtml(assignment.course) + ' · ' + escapeHtml(formatTime(date)) + '</small><span>' + escapeHtml(relativeDeadline(date, referenceTime)) + '</span></span>' +
                '</button>';
        }).join('');
    }

    function findAssignment(id) {
        return assignments.find(function (assignment) {
            return assignment.id === id;
        }) || null;
    }

    function getSubmissionSummary(assignment) {
        if (!assignment.submission) {
            return '<p>No submission recorded yet.</p>';
        }
        return '<p><strong>Submitted:</strong> ' + escapeHtml(formatDate(assignment.submission.submittedAt, true)) + '</p>' +
            '<p><strong>Selected file:</strong> ' + escapeHtml(assignment.submission.fileName) + ' (' + escapeHtml(formatFileSize(assignment.submission.fileSize)) + ')</p>' +
            '<p><strong>File record:</strong> ' + escapeHtml(assignment.submission.fileSource) + '</p>';
    }

    function openDetails(id) {
        const assignment = findAssignment(id);
        if (!assignment) return;
        activeAssignmentId = id;
        const status = getStatus(assignment, new Date());
        detailsTitle.textContent = assignment.title;
        detailsSubtitle.textContent = assignment.course + ' · ' + assignment.lecturer;
        detailsContent.innerHTML =
            '<div class="assignment-detail-status"><span>Current status</span><strong>' + renderBadge(status) + '</strong></div>' +
            '<div class="assignment-detail-grid">' +
                '<div><small>Course / module</small><strong>' + escapeHtml(assignment.course + ' · ' + assignment.module) + '</strong></div>' +
                '<div><small>Lecturer</small><strong>' + escapeHtml(assignment.lecturer) + '</strong></div>' +
                '<div><small>Assigned date</small><strong>' + escapeHtml(formatDate(assignment.assignedAt, true)) + '</strong></div>' +
                '<div><small>Deadline</small><strong>' + escapeHtml(formatDate(assignment.dueAt, true)) + '</strong></div>' +
                '<div><small>Maximum marks</small><strong>' + escapeHtml(String(assignment.maxMarks)) + '</strong></div>' +
                '<div><small>Marks / grade</small><strong>' + escapeHtml(assignment.grade === null ? 'Not graded' : assignment.grade + ' / ' + assignment.maxMarks) + '</strong></div>' +
            '</div>' +
            '<section class="assignment-detail-section"><h3>Description</h3><p>' + escapeHtml(assignment.description) + '</p></section>' +
            '<section class="assignment-detail-section"><h3>Instructions</h3><p>' + escapeHtml(assignment.instructions) + '</p></section>' +
            '<section class="assignment-detail-section"><h3>Attachments</h3><div class="assignment-attachment-list">' + assignment.attachments.map(function (attachment) {
                return '<span>' + escapeHtml(attachment) + '</span>';
            }).join('') + '</div><p>Reference names only; these demo attachments are not downloadable files.</p></section>' +
            '<section class="assignment-detail-section"><h3>Submission</h3>' + getSubmissionSummary(assignment) + '</section>';

        const allowed = canSubmit(assignment, new Date());
        detailsSubmitButton.disabled = !allowed;
        detailsSubmitButton.textContent = allowed
            ? (assignment.submission ? 'Edit / resubmit' : 'Submit assignment')
            : (assignment.grade !== null ? 'Graded · locked' : (assignment.submission ? 'Resubmission locked' : 'Submission closed'));
        if (!detailsDialog.open) detailsDialog.showModal();
    }

    function openSubmission(id) {
        const assignment = findAssignment(id);
        if (!assignment || !canSubmit(assignment, new Date())) return;
        activeAssignmentId = id;
        const editing = Boolean(assignment.submission);
        submissionForm.reset();
        submissionTitle.value = assignment.title;
        submissionNotes.value = editing ? assignment.submission.notes : '';
        submissionDateTime.value = formatDate(new Date(), true);
        submissionModeLabel.textContent = editing ? 'EDIT / RESUBMIT' : 'SUBMIT ASSIGNMENT';
        submissionDialogTitle.textContent = editing ? 'Update your submission' : 'Submit your work';
        submissionDialogSubtitle.textContent = assignment.course + ' · Due ' + formatDate(assignment.dueAt, true);
        submissionFileRequired.textContent = editing ? '' : '*';
        submissionFile.required = !editing;
        submissionFeedback.textContent = '';
        submitButton.textContent = editing ? 'Confirm resubmission' : 'Submit assignment';
        if (editing && assignment.submission.fileName) {
            submissionFileSummary.innerHTML = 'Current file: <strong>' + escapeHtml(assignment.submission.fileName) + '</strong> (' +
                escapeHtml(formatFileSize(assignment.submission.fileSize)) + ').<small>Choose a replacement file if needed. The current file is only a simulated browser record.</small>';
        } else {
            submissionFileSummary.textContent = 'No file selected.';
        }
        if (detailsDialog.open) detailsDialog.close();
        if (!submissionDialog.open) submissionDialog.showModal();
        submissionNotes.focus();
    }

    function getFileError(file) {
        if (!file) return '';
        const extension = file.name.split('.').pop().toLowerCase();
        const allowedTypes = {
            pdf: ['application/pdf'],
            docx: ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            zip: ['application/zip', 'application/x-zip-compressed', 'application/octet-stream']
        };
        if (!Object.prototype.hasOwnProperty.call(allowedTypes, extension)) {
            return 'Choose a PDF, DOCX, or ZIP file.';
        }
        if (file.type && allowedTypes[extension].indexOf(file.type) === -1) {
            return 'The selected file type does not match its file extension.';
        }
        if (file.size > maxFileSize) {
            return 'The selected file is larger than the 20 MB limit.';
        }
        if (file.size === 0) {
            return 'The selected file is empty. Choose a file with content.';
        }
        return '';
    }

    function showToast(message) {
        toast.textContent = message;
        toast.classList.remove('hidden', 'is-error');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () {
            toast.classList.add('hidden');
        }, 4200);
    }

    function openHistory(id) {
        const assignment = findAssignment(id);
        if (!assignment) return;
        activeAssignmentId = id;
        historyTitle.textContent = 'Submission history';
        historySubtitle.textContent = assignment.title + ' · ' + assignment.course;
        const entries = assignment.history.slice().reverse();
        if (assignment.submission) entries.unshift(Object.assign({ current: true }, assignment.submission));
        if (entries.length === 0) {
            historyContent.innerHTML = '<p class="assignment-history-empty">No submission has been recorded for this assignment.</p>';
        } else {
            historyContent.innerHTML = entries.map(function (entry, index) {
                const status = assignment.grade !== null && entry.current ? 'Graded' : (entry.current ? 'Submitted' : 'Replaced');
                return '<article class="assignment-history-entry">' +
                    '<header><h3>' + (entry.current ? 'Current submission' : 'Previous submission ' + index) + '</h3>' + renderBadge(status) + '</header>' +
                    '<p><strong>Submission date:</strong> ' + escapeHtml(formatDate(entry.submittedAt, true)) + '</p>' +
                    '<p><strong>Selected filename:</strong> ' + escapeHtml(entry.fileName || 'No file recorded') +
                    (entry.fileName ? ' (' + escapeHtml(formatFileSize(entry.fileSize || 0)) + ')' : '') + '</p>' +
                    '<p><strong>File status:</strong> ' + escapeHtml(entry.fileSource || 'Browser selection only; not uploaded.') + '</p>' +
                    '<p><strong>Submission notes:</strong> ' + escapeHtml(entry.notes || 'No notes recorded.') + '</p>' +
                    (entry.current && assignment.feedback ? '<p><strong>Lecturer feedback:</strong> ' + escapeHtml(assignment.feedback) + '</p>' : '') +
                    (entry.current && assignment.grade !== null ? '<p><strong>Grade:</strong> ' + escapeHtml(assignment.grade + ' / ' + assignment.maxMarks) + '</p>' : '') +
                    '</article>';
            }).join('');
        }
        if (!historyDialog.open) historyDialog.showModal();
    }

    function renderUpcomingAndAssignments() {
        renderAssignments();
        renderUpcomingDeadlines();
    }

    populateCourseFilter();
    renderUpcomingAndAssignments();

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
            if (action === 'submit') openSubmission(id);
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
        if (activeAssignmentId) openSubmission(activeAssignmentId);
    });

    document.querySelectorAll('[data-history-for-current]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (activeAssignmentId) {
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

    submissionFile.addEventListener('change', function () {
        const file = submissionFile.files[0];
        submissionFeedback.textContent = '';
        const error = getFileError(file);
        if (error) {
            submissionFeedback.textContent = error;
            submissionFileSummary.textContent = 'No valid file selected.';
            submissionFile.value = '';
            return;
        }
        if (file) {
            submissionFileSummary.innerHTML = '<strong>' + escapeHtml(file.name) + '</strong> (' +
                escapeHtml(formatFileSize(file.size)) + ').<small>Selected in this browser only — not uploaded or permanently stored.</small>';
        } else {
            const assignment = findAssignment(activeAssignmentId);
            submissionFileSummary.textContent = assignment && assignment.submission
                ? 'Current file: ' + assignment.submission.fileName + '. Select a replacement or keep the current file.'
                : 'No file selected.';
        }
    });

    submissionForm.addEventListener('submit', function (event) {
        event.preventDefault();
        const assignment = findAssignment(activeAssignmentId);
        if (!assignment || !canSubmit(assignment, new Date())) {
            submissionFeedback.textContent = 'This assignment is locked and can no longer be submitted or changed.';
            return;
        }

        const notes = submissionNotes.value.trim();
        const file = submissionFile.files[0] || null;
        const editing = Boolean(assignment.submission);
        if (notes.length === 0) {
            submissionFeedback.textContent = 'Submission notes are required.';
            submissionNotes.focus();
            return;
        }
        if (!editing && !file) {
            submissionFeedback.textContent = 'Choose a PDF, DOCX, or ZIP file before submitting.';
            submissionFile.focus();
            return;
        }
        const fileError = getFileError(file);
        if (fileError) {
            submissionFeedback.textContent = fileError;
            submissionFile.focus();
            return;
        }

        const confirmation = editing
            ? 'Replace your existing submission for "' + assignment.title + '"? This demo will only update the current browser session.'
            : 'Submit "' + assignment.title + '"? The selected file will not be uploaded or saved permanently.';
        if (!window.confirm(confirmation)) return;

        if (assignment.submission) {
            assignment.history.push(Object.assign({}, assignment.submission));
        }
        const existing = assignment.submission;
        assignment.submission = {
            submittedAt: new Date(),
            fileName: file ? file.name : existing.fileName,
            fileSize: file ? file.size : existing.fileSize,
            fileSource: file ? 'Selected in this browser only; not uploaded.' : existing.fileSource,
            notes: notes
        };

        submissionDialog.close();
        currentPage = 1;
        renderUpcomingAndAssignments();
        showToast(editing ? 'Your demo submission was updated.' : 'Your demo assignment was submitted.');
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.assignment-row-menu-wrap')) closeActionMenus();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeActionMenus();
    });

    window.setInterval(function () {
        renderUpcomingAndAssignments();
    }, 60000);
});
