function setLecturerHeaderPhoto(photoUrl, altText) {
    const photo = document.getElementById('lecturerHeaderPhoto');
    const initials = document.getElementById('lecturerHeaderInitials');
    if (!photo) return;

    photo.classList.add('hidden');
    if (initials) initials.classList.remove('hidden');
    photo.removeAttribute('src');
    if (typeof photoUrl !== 'string' || photoUrl.trim() === '') return;

    let safeUrl;
    try {
        const parsedUrl = new URL(photoUrl, window.location.href);
        if (parsedUrl.protocol !== 'https:' && parsedUrl.origin !== window.location.origin) return;
        safeUrl = parsedUrl.href;
    } catch (error) {
        return;
    }

    photo.alt = altText || 'Lecturer profile photo';
    photo.onerror = function () {
        photo.classList.add('hidden');
        if (initials) initials.classList.remove('hidden');
    };
    photo.onload = function () {
        photo.classList.remove('hidden');
        if (initials) initials.classList.add('hidden');
    };
    photo.src = safeUrl;
    if (photo.complete && photo.naturalWidth > 0) {
        photo.classList.remove('hidden');
        if (initials) initials.classList.add('hidden');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const headerPhoto = document.getElementById('lecturerHeaderPhoto');
    if (headerPhoto) {
        setLecturerHeaderPhoto(headerPhoto.getAttribute('src') || '', headerPhoto.alt);
    }

    const sidebar = document.getElementById('lecturerSidebar');
    const backdrop = document.getElementById('lecturerSidebarBackdrop');
    const openSidebarButton = document.getElementById('openLecturerSidebar');
    const closeSidebarButton = document.getElementById('closeLecturerSidebar');
    const profileButton = document.getElementById('lecturerProfileButton');
    const profileMenu = document.getElementById('lecturerProfileMenu');
    const notificationButton = document.getElementById('lecturerNotificationButton');
    const notificationPanel = document.getElementById('lecturerNotificationPanel');

    function closePopover(button, panel) {
        if (!button || !panel) return;
        button.setAttribute('aria-expanded', 'false');
        panel.classList.add('hidden');
    }

    function togglePopover(button, panel, otherButton, otherPanel) {
        if (!button || !panel) return;
        const isOpen = button.getAttribute('aria-expanded') === 'true';
        closePopover(button, panel);
        if (isOpen) return;

        closePopover(otherButton, otherPanel);
        button.setAttribute('aria-expanded', 'true');
        panel.classList.remove('hidden');
    }

    function closeSidebar() {
        if (!sidebar || !backdrop) return;
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('translate-x-0');
        backdrop.classList.add('hidden');
        document.body.classList.remove('admin-sidebar-open');
    }

    function openSidebar() {
        if (!sidebar || !backdrop) return;
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        backdrop.classList.remove('hidden');
        document.body.classList.add('admin-sidebar-open');
        if (closeSidebarButton) closeSidebarButton.focus();
    }

    if (openSidebarButton) openSidebarButton.addEventListener('click', openSidebar);
    if (closeSidebarButton) closeSidebarButton.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    if (profileButton) {
        profileButton.addEventListener('click', function () {
            togglePopover(profileButton, profileMenu, notificationButton, notificationPanel);
        });
    }

    if (notificationButton) {
        notificationButton.addEventListener('click', function () {
            togglePopover(notificationButton, notificationPanel, profileButton, profileMenu);
        });
    }

    document.addEventListener('click', function (event) {
        if (profileButton && profileMenu && !profileButton.parentElement.contains(event.target)) {
            closePopover(profileButton, profileMenu);
        }
        if (notificationButton && notificationPanel && !notificationButton.parentElement.contains(event.target)) {
            closePopover(notificationButton, notificationPanel);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeSidebar();
            closePopover(profileButton, profileMenu);
            closePopover(notificationButton, notificationPanel);
        }
    });

    document.querySelectorAll('#lecturerSidebar nav a').forEach(function (link) {
        link.addEventListener('click', function () {
            document.querySelectorAll('#lecturerSidebar nav a').forEach(function (item) {
                item.classList.toggle('is-active', item === link);
                if (item === link) item.setAttribute('aria-current', 'page');
                else item.removeAttribute('aria-current');
            });
            closeSidebar();
        });
    });

    const courseSearch = document.getElementById('courseSearch');
    const courseDepartmentFilter = document.getElementById('courseDepartmentFilter');
    const clearCourseFilters = document.getElementById('clearCourseFilters');
    const courseResultCount = document.getElementById('courseResultCount');
    const courseEmptyState = document.getElementById('courseEmptyState');

    function filterCourses() {
        const query = courseSearch ? courseSearch.value.trim().toLowerCase() : '';
        const department = courseDepartmentFilter ? courseDepartmentFilter.value : '';
        const courseCards = Array.from(document.querySelectorAll('#courseList [data-course]'));
        if (courseCards.length === 0) return;
        let visible = 0;

        courseCards.forEach(function (card) {
            const matchesQuery = (card.dataset.course || '').includes(query);
            const matchesDepartment = !department || card.dataset.department === department;
            const show = matchesQuery && matchesDepartment;
            card.hidden = !show;
            if (show) visible += 1;
        });

        if (courseResultCount) {
            courseResultCount.textContent = `${visible} course${visible === 1 ? '' : 's'}`;
        }
        if (courseEmptyState) courseEmptyState.classList.toggle('hidden', visible !== 0);
    }

    if (courseSearch) courseSearch.addEventListener('input', filterCourses);
    if (courseDepartmentFilter) courseDepartmentFilter.addEventListener('change', filterCourses);

    if (clearCourseFilters) {
        clearCourseFilters.addEventListener('click', function () {
            if (courseSearch) courseSearch.value = '';
            if (courseDepartmentFilter) courseDepartmentFilter.value = '';
            filterCourses();
        });
    }

    const courseDialog = document.getElementById('courseDetailsDialog');
    const closeCourseDialogButton = document.getElementById('closeCourseDialog');

    function closeCourseDialog() {
        if (courseDialog && courseDialog.open) courseDialog.close();
    }

    document.querySelectorAll('.view-course-button').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!courseDialog) return;
            document.getElementById('courseDialogCode').textContent = button.dataset.code || '';
            document.getElementById('courseDialogTitle').textContent = button.dataset.title || '';
            document.getElementById('courseDialogDepartment').textContent = button.dataset.department || '';
            document.getElementById('courseDialogStudents').textContent = button.dataset.students || '0';
            document.getElementById('courseDialogCredits').textContent = button.dataset.credits || '—';
            document.getElementById('courseDialogAttendance').textContent = button.dataset.attendance ? `${button.dataset.attendance}%` : '—';
            document.getElementById('courseDialogNext').textContent = button.dataset.next || '';
            document.getElementById('courseDialogRoom').textContent = button.dataset.room || '';
            courseDialog.showModal();
        });
    });

    if (closeCourseDialogButton) closeCourseDialogButton.addEventListener('click', closeCourseDialog);
    if (courseDialog) {
        courseDialog.addEventListener('click', function (event) {
            if (event.target === courseDialog) closeCourseDialog();
        });
    }

    const scheduleDayFilter = document.getElementById('scheduleDayFilter');
    const scheduleDays = Array.from(document.querySelectorAll('[data-schedule-day]'));
    const scheduleResultCount = document.getElementById('scheduleResultCount');
    const scheduleEmptyState = document.getElementById('scheduleEmptyState');

    if (scheduleDayFilter) {
        scheduleDayFilter.addEventListener('change', function () {
            const selectedDay = scheduleDayFilter.value;
            let visibleSessions = 0;

            scheduleDays.forEach(function (day) {
                const matchesDay = !selectedDay
                    || (selectedDay === 'today' ? day.dataset.today === 'true' : day.dataset.scheduleDay === selectedDay);
                const sessionCount = day.querySelectorAll('.schedule-session').length;
                const show = matchesDay && (!selectedDay || sessionCount > 0);
                day.hidden = !show;
                if (show) visibleSessions += sessionCount;
            });

            if (scheduleResultCount) {
                scheduleResultCount.textContent = selectedDay
                    ? `${visibleSessions} scheduled session${visibleSessions === 1 ? '' : 's'}`
                    : `${visibleSessions} scheduled sessions this week`;
            }
            if (scheduleEmptyState) {
                scheduleEmptyState.classList.toggle('hidden', !selectedDay || visibleSessions > 0);
            }
        });
    }

    const assignmentSearch = document.getElementById('assignmentSearch');
    const assignmentCourseFilter = document.getElementById('assignmentCourseFilter');
    const clearAssignmentFilters = document.getElementById('clearAssignmentFilters');
    const assignmentTabs = Array.from(document.querySelectorAll('[data-assignment-tab]'));
    const assignmentRows = Array.from(document.querySelectorAll('#assignmentTableBody tr'));
    const assignmentResultCount = document.getElementById('assignmentResultCount');
    const assignmentVisibleCount = document.getElementById('assignmentVisibleCount');
    const assignmentEmptyState = document.getElementById('assignmentEmptyState');
    let activeAssignmentTab = 'all';

    function filterAssignments() {
        const query = assignmentSearch ? assignmentSearch.value.trim().toLowerCase() : '';
        const course = assignmentCourseFilter ? assignmentCourseFilter.value : '';
        let visible = 0;

        assignmentRows.forEach(function (row) {
            const matchesQuery = (row.dataset.search || '').includes(query);
            const matchesCourse = !course || row.dataset.course === course;
            const matchesTab = activeAssignmentTab === 'all'
                || (activeAssignmentTab === 'needs-grading' && row.dataset.status === 'Needs grading')
                || (activeAssignmentTab === 'graded' && row.dataset.status === 'Graded');
            const show = matchesQuery && matchesCourse && matchesTab;
            row.hidden = !show;
            if (show) visible += 1;
        });

        if (assignmentResultCount) assignmentResultCount.textContent = `Showing ${visible} assignment${visible === 1 ? '' : 's'}`;
        if (assignmentVisibleCount) assignmentVisibleCount.textContent = String(visible);
        if (assignmentEmptyState) assignmentEmptyState.classList.toggle('hidden', visible !== 0);
    }

    function updateAssignmentTabs(selectedTab) {
        assignmentTabs.forEach(function (tab) {
            const selected = tab.dataset.assignmentTab === selectedTab;
            tab.setAttribute('aria-pressed', String(selected));
            tab.classList.toggle('bg-white', selected);
            tab.classList.toggle('shadow-sm', selected);
            tab.classList.toggle('font-semibold', selected);
            tab.classList.toggle('text-[#1e425c]', selected);
            tab.classList.toggle('text-[#68747d]', !selected);
        });
    }

    if (assignmentSearch) assignmentSearch.addEventListener('input', filterAssignments);
    if (assignmentCourseFilter) assignmentCourseFilter.addEventListener('change', filterAssignments);

    assignmentTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            activeAssignmentTab = tab.dataset.assignmentTab || 'all';
            updateAssignmentTabs(activeAssignmentTab);
            filterAssignments();
        });
    });

    if (clearAssignmentFilters) {
        clearAssignmentFilters.addEventListener('click', function () {
            if (assignmentSearch) assignmentSearch.value = '';
            if (assignmentCourseFilter) assignmentCourseFilter.value = '';
            activeAssignmentTab = 'all';
            updateAssignmentTabs(activeAssignmentTab);
            filterAssignments();
        });
    }

    const reviewDialog = document.getElementById('assignmentReviewDialog');
    const closeReviewDialog = document.getElementById('closeReviewDialog');
    const submissionList = document.getElementById('assignmentSubmissionList');
    const submissionCountLabel = document.getElementById('submissionCountLabel');
    const submissionStudentName = document.getElementById('submissionStudentName');
    const submissionStudentId = document.getElementById('submissionStudentId');
    const submissionFileName = document.getElementById('submissionFileName');
    const submissionStatusBadge = document.getElementById('submissionStatusBadge');
    const submissionMark = document.getElementById('submissionMark');
    const submissionMarkMaximum = document.getElementById('submissionMarkMaximum');
    const submissionFeedback = document.getElementById('submissionFeedback');
    const gradeFeedback = document.getElementById('assignmentGradeFeedback');
    const gradeForm = document.getElementById('assignmentGradeForm');
    const saveGradeButton = document.getElementById('saveAssignmentGrade');
    let submissionRows = [];
    let currentMaximumMarks = 0;

    function selectSubmission(row) {
        if (!row) return;
        submissionRows.forEach(function (item) {
            item.setAttribute('aria-pressed', String(item === row));
            item.classList.toggle('bg-[#edf3f7]', item === row);
        });
        if (submissionStudentName) submissionStudentName.textContent = row.dataset.name || 'Student';
        if (submissionStudentId) submissionStudentId.textContent = row.dataset.id || 'No student number';
        if (submissionFileName) submissionFileName.textContent = 'No uploaded file is linked to this submission.';
        if (submissionMark) {
            submissionMark.value = row.dataset.mark || '';
            submissionMark.max = String(currentMaximumMarks);
            submissionMark.disabled = currentMaximumMarks <= 0;
        }
        if (submissionMarkMaximum) submissionMarkMaximum.textContent = `/${currentMaximumMarks || '—'}`;
        if (submissionFeedback) {
            submissionFeedback.value = row.dataset.feedback || '';
            submissionFeedback.disabled = currentMaximumMarks <= 0;
        }

        if (submissionStatusBadge) {
            const isGraded = row.dataset.status === 'Graded';
            submissionStatusBadge.textContent = isGraded
                ? `Graded · ${row.dataset.mark || '0'} / ${currentMaximumMarks}`
                : 'Needs review';
            submissionStatusBadge.className = `admin-status ${isGraded ? 'status-completed' : 'status-review'}`;
        }
        if (saveGradeButton) saveGradeButton.disabled = currentMaximumMarks <= 0;
        if (gradeFeedback) gradeFeedback.textContent = '';
    }

    function showSubmissionMessage(message) {
        if (!submissionList) return;
        const paragraph = document.createElement('p');
        paragraph.className = 'px-3 py-3 text-[9px] text-[#89949b]';
        paragraph.textContent = message;
        submissionList.replaceChildren(paragraph);
        submissionRows = [];
    }

    function renderSubmissions(submissions) {
        if (!submissionList) return;
        submissionRows = [];
        if (!Array.isArray(submissions) || submissions.length === 0) {
            showSubmissionMessage('No submissions have been received for this assignment.');
            if (submissionCountLabel) submissionCountLabel.textContent = '0 submissions';
            return;
        }

        const rows = submissions.map(function (submission) {
            const row = document.createElement('button');
            const isGraded = submission.marksAwarded !== null && submission.marksAwarded !== undefined;
            row.type = 'button';
            row.className = 'submission-row flex w-full items-center gap-3 px-3 py-3 text-left hover:bg-[#f7f9fa]';
            row.dataset.name = submission.studentName || 'Student';
            row.dataset.id = submission.studentNumber || '';
            row.dataset.submissionId = String(submission.id);
            row.dataset.submitted = submission.submittedAt || '';
            row.dataset.status = isGraded ? 'Graded' : 'Needs review';
            row.dataset.mark = isGraded ? String(submission.marksAwarded) : '';
            row.dataset.feedback = submission.feedback || '';

            const initials = row.dataset.name.split(/\s+/).filter(Boolean).slice(0, 2)
                .map(function (part) { return part.charAt(0); }).join('').toUpperCase() || 'S';
            const avatar = document.createElement('span');
            avatar.className = 'admin-avatar';
            avatar.textContent = initials;

            const student = document.createElement('span');
            student.className = 'min-w-0 flex-1';
            const name = document.createElement('strong');
            name.className = 'block truncate text-[9px]';
            name.textContent = row.dataset.name;
            const submitted = document.createElement('small');
            submitted.className = 'mt-0.5 block text-[8px] text-[#89949b]';
            submitted.textContent = row.dataset.submitted;
            student.append(name, submitted);

            const status = document.createElement('span');
            status.className = `submission-status admin-status ${isGraded ? 'status-completed' : 'status-review'}`;
            status.textContent = isGraded
                ? `Graded · ${row.dataset.mark}`
                : 'Needs review';
            row.append(avatar, student, status);
            row.addEventListener('click', function () {
                selectSubmission(row);
            });
            submissionRows.push(row);
            return row;
        });

        submissionList.replaceChildren(...rows);
        if (submissionCountLabel) {
            submissionCountLabel.textContent = `${rows.length} submission${rows.length === 1 ? '' : 's'}`;
        }
        selectSubmission(submissionRows.find(function (row) {
            return row.dataset.status !== 'Graded';
        }) || submissionRows[0]);
    }

    async function loadAssignmentReview(button) {
        if (!reviewDialog || !gradeForm) return;
        const assignmentId = button.dataset.assignmentId || '';
        const endpoint = gradeForm.dataset.endpoint;
        currentMaximumMarks = 0;
        document.getElementById('reviewDialogCode').textContent = button.dataset.code || '';
        document.getElementById('reviewDialogTitle').textContent = button.dataset.title || '';
        document.getElementById('reviewDialogCourse').textContent = button.dataset.course || '';
        document.getElementById('reviewDialogType').textContent = button.dataset.type || 'Assignment';
        document.getElementById('reviewDialogDue').textContent = button.dataset.due || 'No due date';
        document.getElementById('reviewDialogSubmitted').textContent = button.dataset.submitted || '0';
        document.getElementById('reviewDialogPending').textContent = button.dataset.pending || '0';
        if (submissionStudentName) submissionStudentName.textContent = 'Loading submission...';
        if (submissionStudentId) submissionStudentId.textContent = '';
        if (submissionFileName) submissionFileName.textContent = 'No uploaded file is linked to this submission.';
        if (submissionStatusBadge) {
            submissionStatusBadge.textContent = 'Loading';
            submissionStatusBadge.className = 'admin-status status-scheduled';
        }
        if (submissionCountLabel) submissionCountLabel.textContent = 'Loading submissions...';
        if (submissionMark) submissionMark.disabled = true;
        if (submissionFeedback) submissionFeedback.disabled = true;
        if (saveGradeButton) saveGradeButton.disabled = true;
        if (gradeFeedback) gradeFeedback.textContent = '';
        showSubmissionMessage('Loading submissions...');
        reviewDialog.showModal();

        try {
            const response = await fetch(`${endpoint}?assignment_id=${encodeURIComponent(assignmentId)}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin'
            });
            let result;
            try {
                result = await response.json();
            } catch {
                throw new Error('The server returned an invalid response.');
            }
            if (!response.ok || !result.success || !result.data) {
                throw new Error(result.message || 'Assignment submissions could not be loaded.');
            }

            const assignment = result.data.assignment;
            currentMaximumMarks = Number(assignment.totalMarks) || 0;
            document.getElementById('reviewDialogCode').textContent = assignment.courseCode || '';
            document.getElementById('reviewDialogTitle').textContent = assignment.title || 'Assignment';
            document.getElementById('reviewDialogCourse').textContent = assignment.courseTitle || '';
            document.getElementById('reviewDialogType').textContent = assignment.description || 'Assignment';
            document.getElementById('reviewDialogDue').textContent = assignment.dueDate || 'No due date';
            document.getElementById('reviewDialogSubmitted').textContent = String(result.data.summary.submitted);
            document.getElementById('reviewDialogPending').textContent = String(result.data.summary.pending);
            renderSubmissions(result.data.submissions);
            if (currentMaximumMarks <= 0 && gradeFeedback) {
                gradeFeedback.textContent = 'This assignment has no valid maximum mark configured.';
            }
        } catch (error) {
            showSubmissionMessage(error.message || 'Submission details could not be loaded.');
            if (submissionCountLabel) submissionCountLabel.textContent = 'Submissions unavailable';
        }
    }

    document.querySelectorAll('.review-assignment-button').forEach(function (button) {
        button.addEventListener('click', function () {
            loadAssignmentReview(button);
        });
    });

    if (gradeForm) {
        gradeForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (!gradeForm.checkValidity()) {
                gradeForm.reportValidity();
                return;
            }

            const mark = Number(submissionMark ? submissionMark.value : 0);
            const selectedRow = submissionRows.find(function (row) {
                return row.getAttribute('aria-pressed') === 'true';
            });
            if (!selectedRow) {
                if (gradeFeedback) gradeFeedback.textContent = 'Select a student submission first.';
                return;
            }
            if (mark < 0 || mark > currentMaximumMarks) {
                if (gradeFeedback) gradeFeedback.textContent = `Enter a mark between 0 and ${currentMaximumMarks}.`;
                return;
            }

            const csrfInput = gradeForm.querySelector('input[name="csrf_token"]');
            if (saveGradeButton) saveGradeButton.disabled = true;
            if (gradeFeedback) gradeFeedback.textContent = 'Saving grade...';
            try {
                const response = await fetch(gradeForm.dataset.endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        csrf_token: csrfInput ? csrfInput.value : '',
                        submission_id: Number(selectedRow.dataset.submissionId),
                        marks_awarded: mark,
                        feedback: submissionFeedback ? submissionFeedback.value : ''
                    })
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Grade could not be saved.');
                }
                if (gradeFeedback) gradeFeedback.textContent = result.message;
                window.setTimeout(function () {
                    window.location.reload();
                }, 700);
            } catch (error) {
                if (gradeFeedback) gradeFeedback.textContent = error.message || 'Grade could not be saved.';
                if (saveGradeButton) saveGradeButton.disabled = false;
            }
        });
    }

    function closeAssignmentDialog() {
        if (reviewDialog && reviewDialog.open) reviewDialog.close();
    }

    if (closeReviewDialog) closeReviewDialog.addEventListener('click', closeAssignmentDialog);
    if (reviewDialog) {
        reviewDialog.addEventListener('click', function (event) {
            if (event.target === reviewDialog) closeAssignmentDialog();
        });
    }

    const studentSearch = document.getElementById('studentSearch');
    const studentCourseFilter = document.getElementById('studentCourseFilter');
    const studentStatusFilter = document.getElementById('studentStatusFilter');
    const clearStudentFilters = document.getElementById('clearStudentFilters');
    const studentRows = Array.from(document.querySelectorAll('#studentTableBody tr'));
    const studentResultCount = document.getElementById('studentResultCount');
    const studentVisibleCount = document.getElementById('studentVisibleCount');
    const studentEmptyState = document.getElementById('studentEmptyState');

    function filterStudents() {
        const query = studentSearch ? studentSearch.value.trim().toLowerCase() : '';
        const course = studentCourseFilter ? studentCourseFilter.value : '';
        const status = studentStatusFilter ? studentStatusFilter.value : '';
        let visible = 0;

        studentRows.forEach(function (row) {
            const matchesSearch = (row.dataset.search || '').includes(query);
            const matchesCourse = !course || row.dataset.course === course;
            const matchesStatus = !status || row.dataset.status === status;
            const show = matchesSearch && matchesCourse && matchesStatus;
            row.hidden = !show;
            if (show) visible += 1;
        });

        if (studentResultCount) {
            studentResultCount.textContent = `Showing ${visible} enrolment${visible === 1 ? '' : 's'}`;
        }
        if (studentVisibleCount) studentVisibleCount.textContent = String(visible);
        if (studentEmptyState) studentEmptyState.classList.toggle('hidden', visible !== 0);
    }

    if (studentSearch) studentSearch.addEventListener('input', filterStudents);
    if (studentCourseFilter) studentCourseFilter.addEventListener('change', filterStudents);
    if (studentStatusFilter) studentStatusFilter.addEventListener('change', filterStudents);

    if (clearStudentFilters) {
        clearStudentFilters.addEventListener('click', function () {
            if (studentSearch) studentSearch.value = '';
            if (studentCourseFilter) studentCourseFilter.value = '';
            if (studentStatusFilter) studentStatusFilter.value = '';
            filterStudents();
        });
    }

    const studentProfileDialog = document.getElementById('studentProfileDialog');
    const closeStudentDialog = document.getElementById('closeStudentDialog');

    document.querySelectorAll('.view-student-button').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!studentProfileDialog) return;
            const email = button.dataset.email || '';
            document.getElementById('studentDialogInitials').textContent = (button.dataset.name || '')
                .split(/\s+/)
                .map(function (part) { return part.charAt(0); })
                .slice(0, 2)
                .join('')
                .toUpperCase();
            document.getElementById('studentDialogName').textContent = button.dataset.name || '';
            document.getElementById('studentDialogId').textContent = button.dataset.id || '';
            const emailLink = document.getElementById('studentDialogEmail');
            emailLink.textContent = email;
            emailLink.href = `mailto:${email}`;
            document.getElementById('studentDialogCourse').textContent = button.dataset.course || '';
            document.getElementById('studentDialogAttendance').textContent = button.dataset.attendance
                ? `${button.dataset.attendance}%`
                : '—';
            document.getElementById('studentDialogGpa').textContent = button.dataset.gpa || '';
            document.getElementById('studentDialogStatus').textContent = button.dataset.status || '';
            document.getElementById('studentDialogActivity').textContent = button.dataset.activity || '';
            studentProfileDialog.showModal();
        });
    });

    function closeStudentProfileDialog() {
        if (studentProfileDialog && studentProfileDialog.open) studentProfileDialog.close();
    }

    if (closeStudentDialog) closeStudentDialog.addEventListener('click', closeStudentProfileDialog);
    if (studentProfileDialog) {
        studentProfileDialog.addEventListener('click', function (event) {
            if (event.target === studentProfileDialog) closeStudentProfileDialog();
        });
    }

    const announcementSearch = document.getElementById('announcementSearch');
    const announcementStatusFilter = document.getElementById('announcementStatusFilter');
    const announcementCategoryFilter = document.getElementById('announcementCategoryFilter');
    const clearAnnouncementFilters = document.getElementById('clearAnnouncementFilters');
    const announcementList = document.getElementById('announcementList');
    const announcementResultCount = document.getElementById('announcementResultCount');
    const announcementVisibleCount = document.getElementById('announcementVisibleCount');
    const announcementTotalCount = document.getElementById('announcementTotalCount');
    const announcementEmptyState = document.getElementById('announcementEmptyState');
    const announcementFeedback = document.getElementById('announcementFeedback');

    function filterAnnouncements() {
        const query = announcementSearch ? announcementSearch.value.trim().toLowerCase() : '';
        const status = announcementStatusFilter ? announcementStatusFilter.value : '';
        const category = announcementCategoryFilter ? announcementCategoryFilter.value : '';
        const rows = announcementList ? Array.from(announcementList.querySelectorAll('.admin-announcement-row')) : [];
        let visible = 0;

        rows.forEach(function (row) {
            const matchesQuery = (row.dataset.search || '').includes(query);
            const matchesStatus = !status || row.dataset.status === status;
            const matchesCategory = !category || row.dataset.category === category;
            const show = matchesQuery && matchesStatus && matchesCategory;
            row.hidden = !show;
            if (show) visible += 1;
        });

        if (announcementResultCount) announcementResultCount.textContent = `Showing ${visible} announcement${visible === 1 ? '' : 's'}`;
        if (announcementVisibleCount) announcementVisibleCount.textContent = String(visible);
        if (announcementTotalCount) announcementTotalCount.textContent = String(rows.length);
        if (announcementEmptyState) announcementEmptyState.classList.toggle('hidden', visible !== 0);
    }

    if (announcementSearch) announcementSearch.addEventListener('input', filterAnnouncements);
    if (announcementStatusFilter) announcementStatusFilter.addEventListener('change', filterAnnouncements);
    if (announcementCategoryFilter) announcementCategoryFilter.addEventListener('change', filterAnnouncements);

    if (clearAnnouncementFilters) {
        clearAnnouncementFilters.addEventListener('click', function () {
            if (announcementSearch) announcementSearch.value = '';
            if (announcementStatusFilter) announcementStatusFilter.value = '';
            if (announcementCategoryFilter) announcementCategoryFilter.value = '';
            filterAnnouncements();
        });
    }

    const announcementComposer = document.getElementById('announcementComposer');
    const openAnnouncementComposer = document.getElementById('openAnnouncementComposer');
    const closeAnnouncementComposer = document.getElementById('closeAnnouncementComposer');
    const announcementForm = document.getElementById('announcementForm');
    const announcementTitle = document.getElementById('announcementTitle');
    const announcementCategory = document.getElementById('announcementCategory');
    const announcementMessage = document.getElementById('announcementMessage');
    const announcementExpiry = document.getElementById('announcementExpiry');
    const publishAnnouncementButton = document.getElementById('publishAnnouncementButton');

    if (openAnnouncementComposer && announcementComposer) {
        openAnnouncementComposer.addEventListener('click', function () {
            if (announcementFeedback) announcementFeedback.textContent = '';
            announcementComposer.showModal();
            announcementTitle.focus();
        });
    }

    if (closeAnnouncementComposer && announcementComposer) {
        closeAnnouncementComposer.addEventListener('click', function () {
            announcementComposer.close();
        });
    }

    function addAnnouncementText(parent, tagName, className, text) {
        const element = document.createElement(tagName);
        element.className = className;
        element.textContent = text;
        parent.appendChild(element);
        return element;
    }

    function updateAnnouncementSummary() {
        if (!announcementList) return;
        const rows = Array.from(announcementList.querySelectorAll('.admin-announcement-row'));
        const publishedCount = rows.filter(function (row) {
            return row.dataset.status === 'Published';
        }).length;
        document.getElementById('publishedAnnouncementCount').textContent = String(publishedCount);
        document.getElementById('scheduledAnnouncementCount').textContent = '—';
        document.getElementById('draftAnnouncementCount').textContent = '—';
        document.getElementById('announcementViewsCount').textContent = '—';
    }

    if (announcementForm && announcementComposer) {
        announcementForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (!announcementForm.checkValidity()) {
                announcementForm.reportValidity();
                return;
            }

            const formData = new FormData(announcementForm);
            const csrfToken = String(formData.get('csrf_token') || '');
            const title = announcementTitle.value.trim();
            const message = announcementMessage.value.trim();
            const category = announcementCategory.value;
            const row = document.createElement('article');
            if (publishAnnouncementButton) {
                publishAnnouncementButton.disabled = true;
                publishAnnouncementButton.textContent = 'Publishing…';
            }
            if (announcementFeedback) announcementFeedback.textContent = '';

            try {
                const response = await fetch(announcementForm.dataset.endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        csrf_token: csrfToken,
                        title: title,
                        message: message,
                        category: category,
                        expiry: announcementExpiry ? announcementExpiry.value : ''
                    })
                });
                const result = await response.json();
                if (!response.ok || !result.success || !result.data || !result.data.announcement) {
                    throw new Error(result.message || 'The announcement could not be published.');
                }

                const announcement = result.data.announcement;
                row.className = 'admin-announcement-row';
                row.dataset.search = `${announcement.title} ${announcement.body} ${announcement.category}`.toLowerCase();
                row.dataset.status = announcement.status;
                row.dataset.category = announcement.category;

                const icon = document.createElement('span');
                icon.className = 'admin-announcement-icon';
                const image = document.createElement('img');
                image.src = '../icons/announcement-megaphone.svg';
                image.alt = '';
                image.setAttribute('aria-hidden', 'true');
                icon.appendChild(image);
                row.appendChild(icon);

                const content = document.createElement('div');
                content.className = 'min-w-0 flex-1';
                const heading = document.createElement('div');
                heading.className = 'flex flex-wrap items-center gap-2';
                addAnnouncementText(heading, 'h4', 'truncate text-[12px] font-semibold', announcement.title);
                addAnnouncementText(heading, 'span', 'admin-status status-published', 'Published');
                content.appendChild(heading);
                addAnnouncementText(content, 'p', 'mt-1 line-clamp-2 text-[9px] leading-[1.45] text-[#89949b]', announcement.body);
                row.appendChild(content);

                const meta = document.createElement('div');
                meta.className = 'admin-announcement-meta';
                addAnnouncementText(meta, 'span', '', announcement.category);
                addAnnouncementText(meta, 'span', '', announcement.expiryLabel);
                addAnnouncementText(meta, 'span', '', `${announcement.date} · Views not tracked`);
                row.appendChild(meta);

                announcementList.prepend(row);
                updateAnnouncementSummary();
                filterAnnouncements();
                announcementComposer.close();
                announcementForm.reset();
                if (announcementFeedback) announcementFeedback.textContent = 'Announcement saved. Student portal display is not connected yet.';
            } catch (error) {
                if (announcementFeedback) {
                    announcementFeedback.textContent = error instanceof Error
                        ? error.message
                        : 'The announcement could not be published. Please try again.';
                }
            } finally {
                if (publishAnnouncementButton) {
                    publishAnnouncementButton.disabled = false;
                    publishAnnouncementButton.textContent = 'Publish announcement';
                }
            }
        });

        announcementComposer.addEventListener('click', function (event) {
            if (event.target === announcementComposer) announcementComposer.close();
        });
    }

    const profileForm = document.getElementById('lecturerProfileForm');
    const profileFeedback = document.getElementById('profileSaveFeedback');
    const allowedProfileImageTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const maxProfileImageSize = 5 * 1024 * 1024;

    function setupProfileImageControls(inputId, chooseButtonId, removeButtonId, imageIds, feedbackId, persistent = false) {
        const imageInput = document.getElementById(inputId);
        const chooseButton = document.getElementById(chooseButtonId);
        const removeButton = document.getElementById(removeButtonId);
        const imageElements = imageIds.map(function (id) {
            return document.getElementById(id);
        }).filter(Boolean);
        const feedbackElement = document.getElementById(feedbackId);
        if (!imageInput || !chooseButton) return null;

        const initialImageUrl = imageElements.find(function (image) {
            return !image.classList.contains('hidden');
        })?.getAttribute('src') || '';
        let imageUrl = '';
        let selectedFile = null;
        let removalRequested = false;

        function setPreview(url) {
            imageElements.forEach(function (image) {
                if (url) image.src = url;
                else image.removeAttribute('src');
                image.classList.toggle('hidden', !url);
            });
            const headerInitials = document.getElementById('lecturerHeaderInitials');
            if (headerInitials && imageElements.some(function (image) {
                return image.id === 'lecturerHeaderPhoto';
            })) {
                headerInitials.classList.toggle('hidden', Boolean(url));
            }
            if (removeButton) removeButton.classList.toggle('hidden', !url);
        }

        function setFeedback(message) {
            if (!feedbackElement) return;
            feedbackElement.textContent = message;
            feedbackElement.classList.remove('hidden');
        }

        chooseButton.addEventListener('click', function () {
            imageInput.click();
        });

        imageInput.addEventListener('change', function () {
            const file = imageInput.files && imageInput.files[0];
            if (!file) return;

            if (!allowedProfileImageTypes.includes(file.type)) {
                imageInput.value = '';
                selectedFile = null;
                if (imageUrl) URL.revokeObjectURL(imageUrl);
                imageUrl = '';
                setPreview(removalRequested ? '' : initialImageUrl);
                setFeedback('Choose a JPG, PNG, or WebP image.');
                return;
            }
            if (file.size > maxProfileImageSize) {
                imageInput.value = '';
                selectedFile = null;
                if (imageUrl) URL.revokeObjectURL(imageUrl);
                imageUrl = '';
                setPreview(removalRequested ? '' : initialImageUrl);
                setFeedback('Choose an image smaller than 5 MB.');
                return;
            }

            if (imageUrl) URL.revokeObjectURL(imageUrl);
            imageUrl = URL.createObjectURL(file);
            selectedFile = file;
            removalRequested = false;
            setPreview(imageUrl);
            setFeedback(persistent
                ? 'Photo selected. Save changes to upload it to your account.'
                : 'Photo preview updated. It is not saved to your account.');
        });

        if (removeButton) {
            removeButton.addEventListener('click', function () {
                if (imageUrl) URL.revokeObjectURL(imageUrl);
                imageUrl = '';
                selectedFile = null;
                removalRequested = true;
                imageInput.value = '';
                setPreview('');
                setFeedback(persistent
                    ? 'Photo will be removed when you save changes.'
                    : 'Photo preview removed. Changes are not saved to your account.');
            });
        }

        return {
            get selectedFile() {
                return selectedFile;
            },
            get removalRequested() {
                return removalRequested;
            }
        };
    }

    const profileImageState = setupProfileImageControls(
        'profileImageInput',
        'chooseProfileImage',
        'removeProfileImage',
        ['profileAvatarImage', 'lecturerHeaderPhoto'],
        'profileSaveFeedback',
        true
    );
    const settingsImageState = setupProfileImageControls(
        'settingsProfileImageInput',
        'settingsChooseProfileImage',
        'settingsRemoveProfileImage',
        ['settingsProfileAvatarImage', 'lecturerHeaderPhoto'],
        'settingsProfileImageFeedback',
        true
    );

    const settingsForm = document.getElementById('lecturerSettingsForm');
    const settingsSaveButton = document.getElementById('saveLecturerSettings');
    const settingsFeedback = document.getElementById('lecturerSettingsFeedback');
    const settingsCsrfInput = settingsForm && settingsForm.querySelector('[name="csrf_token"]');
    const passwordButton = document.getElementById('lecturerChangePasswordButton');
    const passwordFeedback = document.getElementById('lecturerPasswordFeedback');

    async function submitLecturerSettings(payload) {
        const response = await fetch('api/settings.php', {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: payload
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'The request could not be completed.');
        }
        return result;
    }

    if (settingsForm && settingsSaveButton) {
        settingsForm.addEventListener('submit', function (event) {
            event.preventDefault();
            settingsSaveButton.click();
        });

        settingsSaveButton.addEventListener('click', async function () {
            if (!settingsForm.checkValidity()) {
                settingsForm.reportValidity();
                return;
            }

            const formData = new FormData(settingsForm);
            formData.append('action', 'save');
            if (settingsImageState && settingsImageState.removalRequested) {
                formData.append('remove_photo', '1');
            }

            settingsSaveButton.disabled = true;
            settingsSaveButton.textContent = 'Saving...';
            try {
                const result = await submitLecturerSettings(formData);
                if (settingsFeedback) {
                    settingsFeedback.textContent = result.message;
                    settingsFeedback.classList.remove('hidden', 'border-[#f0caca]', 'bg-[#fff4f4]', 'text-[#9b4141]');
                    settingsFeedback.classList.add('border-[#c9e2d2]', 'bg-[#f0f8f3]', 'text-[#397050]');
                }
                window.setTimeout(function () {
                    window.location.reload();
                }, 700);
            } catch (error) {
                if (settingsFeedback) {
                    settingsFeedback.textContent = error instanceof Error
                        ? error.message
                        : 'Settings could not be saved. Please try again.';
                    settingsFeedback.classList.remove('hidden', 'border-[#c9e2d2]', 'bg-[#f0f8f3]', 'text-[#397050]');
                    settingsFeedback.classList.add('border-[#f0caca]', 'bg-[#fff4f4]', 'text-[#9b4141]');
                }
            } finally {
                settingsSaveButton.disabled = false;
                settingsSaveButton.innerHTML = '<span class="text-[16px] leading-none" aria-hidden="true">&#10003;</span>Save changes';
            }
        });
    }

    if (passwordButton && settingsCsrfInput) {
        passwordButton.addEventListener('click', async function () {
            const currentPasswordInput = document.getElementById('lecturerCurrentPassword');
            const newPasswordInput = document.getElementById('lecturerNewPassword');
            const currentPassword = currentPasswordInput ? currentPasswordInput.value : '';
            const newPassword = newPasswordInput ? newPasswordInput.value : '';
            if (!currentPassword || newPassword.length < 8) {
                if (passwordFeedback) {
                    passwordFeedback.textContent = 'Enter your current password and a new password of at least 8 characters.';
                    passwordFeedback.classList.remove('hidden', 'text-[#397050]');
                    passwordFeedback.classList.add('text-[#9b4141]');
                }
                return;
            }

            const payload = new FormData();
            payload.append('csrf_token', settingsCsrfInput.value);
            payload.append('action', 'password');
            payload.append('current_password', currentPassword);
            payload.append('new_password', newPassword);
            passwordButton.disabled = true;
            passwordButton.textContent = 'Updating...';
            try {
                const result = await submitLecturerSettings(payload);
                if (typeof result.data.csrf_token === 'string') {
                    settingsCsrfInput.value = result.data.csrf_token;
                }
                if (currentPasswordInput) currentPasswordInput.value = '';
                if (newPasswordInput) newPasswordInput.value = '';
                if (passwordFeedback) {
                    passwordFeedback.textContent = result.message;
                    passwordFeedback.classList.remove('hidden', 'text-[#9b4141]');
                    passwordFeedback.classList.add('text-[#397050]');
                }
            } catch (error) {
                if (passwordFeedback) {
                    passwordFeedback.textContent = error instanceof Error
                        ? error.message
                        : 'The password could not be updated. Please try again.';
                    passwordFeedback.classList.remove('hidden', 'text-[#397050]');
                    passwordFeedback.classList.add('text-[#9b4141]');
                }
            } finally {
                passwordButton.disabled = false;
                passwordButton.textContent = 'Update password';
            }
        });
    }

    if (profileForm) {
        profileForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            const button = profileForm.querySelector('[type="submit"]');
            const payload = new FormData(profileForm);
            payload.set('action', 'profile');
            if (profileImageState?.selectedFile) payload.set('profile_photo', profileImageState.selectedFile);
            if (profileImageState?.removalRequested) payload.set('remove_photo', '1');
            button.disabled = true;
            profileFeedback.textContent = 'Saving…';
            try {
                await submitLecturerSettings(payload);
                profileFeedback.textContent = 'Profile saved.';
                window.setTimeout(() => window.location.reload(), 700);
            } catch (error) {
                profileFeedback.textContent = error.message || 'Unable to confirm changes.';
                button.disabled = false;
            }
        });
    }

    const password = document.getElementById('lecturerPassword');
    const passwordToggle = document.getElementById('lecturerPasswordToggle');
    if (password && passwordToggle) {
        passwordToggle.addEventListener('click', function () {
            const showing = password.type === 'text';
            password.type = showing ? 'password' : 'text';
            passwordToggle.setAttribute('aria-pressed', String(!showing));
            passwordToggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
            password.focus();
        });
    }

});

document.addEventListener('DOMContentLoaded', function () {
    const settingsTabs = Array.from(document.querySelectorAll('[data-lecturer-settings-tab]'));
    const settingsPanels = Array.from(document.querySelectorAll('[data-lecturer-settings-panel]'));
    if (!settingsTabs.length) return;

    settingsTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            settingsTabs.forEach(function (item) {
                item.classList.toggle('is-active', item === tab);
            });
            settingsPanels.forEach(function (panel) {
                panel.classList.toggle('hidden', panel.dataset.lecturerSettingsPanel !== tab.dataset.lecturerSettingsTab);
            });
        });
    });
});

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('startAttendanceForm');
    if (!form) return;

    const byId = id => document.getElementById(id);
    const course = byId('attendanceCourse');
    const history = byId('attendanceHistory');
    const setup = byId('attendanceSetup');
    const refresh = byId('refreshAttendance');
    const end = byId('endAttendanceButton');
    const feedback = byId('attendanceFeedback');
    const live = byId('attendanceLiveSession');
    const link = byId('attendanceLink');
    const open = byId('openAttendanceLink');
    const badge = byId('attendanceSessionStatus');
    let expiry = 0;
    let busy = false;
    let nextPoll = 0;

    function hideLink() {
        expiry = 0;
        live.hidden = true;
        link.value = '';
        open.removeAttribute('href');
        byId('liveAttendanceCode').textContent = '';
    }

    function updateClock() {
        if (!expiry) return;
        const seconds = Math.ceil((expiry - Date.now()) / 1000);
        if (seconds <= 0) {
            hideLink();
            badge.textContent = 'Checking expiry…';
            if (!busy) request('load');
            return;
        }
        byId('attendanceTimer').textContent = Math.floor(seconds / 60) + ':' +
            String(seconds % 60).padStart(2, '0') + ' remaining';
    }

    function render(data, sent) {
        const { current, history: sessions, marks, enrolled } = data;
        hideLink();
        history.replaceChildren();
        sessions.forEach(row => {
            const state = row.remaining > 0 ? 'Live' : row.closed_at ? 'Ended' : row.expires_at ? 'Expired' : 'Archived';
            history.add(new Option(state + ' · ' + (row.opened_at || '#' + row.id), row.id, false, row.id === current.id));
        });
        if (!current) history.add(new Option('No registers yet', ''));
        const active = current && current.remaining > 0;
        badge.textContent = current ? history.selectedOptions[0].textContent : 'No register';
        setup.hidden = sessions.some(row => row.remaining > 0) || course.selectedOptions[0].dataset.scheduled !== '1';
        setup.disabled = setup.hidden;
        if (active) {
            const url = new URL(current.link, location.href);
            if (!current.link || url.origin !== location.origin) throw new Error('Invalid class link.');
            link.value = url.href;
            open.href = url.href;
            byId('liveAttendanceCode').textContent = current.code
                ? (current.checkin_method === 'both' ? 'Optional code: ' : 'Joining code: ') + current.code
                : 'Students can check in without a code.';
            expiry = sent + current.remaining * 1000;
            if (expiry <= Date.now()) {
                hideLink();
                badge.textContent = 'Checking expiry…';
                window.setTimeout(() => request('load'), 500);
            } else {
                live.hidden = false;
                updateClock();
            }
        }
        const rows = byId('attendanceMarks');
        rows.replaceChildren();
        marks.forEach(mark => {
            const row = rows.insertRow();
            [mark.name, mark.student_number, mark.marked_at, mark.attendance_status].forEach(value => {
                const cell = row.insertCell();
                cell.className = 'border-t py-3 pr-3';
                cell.textContent = value || '—';
            });
        });
        const present = marks.filter(mark => /^(present|late)$/i.test(mark.attendance_status)).length;
        byId('attendanceTotals').textContent = enrolled + ' enrolled' + (current
            ? ' · ' + marks.length + ' marks · ' + present + ' present or late' : '');
    }

    async function request(action, register = history.value, quiet = false) {
        if (busy) return;
        busy = true;
        const sent = Date.now();
        const payload = new FormData(form);
        payload.set('action', action);
        if (register && action !== 'start') payload.set('register', register);
        course.disabled = history.disabled = refresh.disabled = end.disabled = setup.disabled = true;
        form.setAttribute('aria-busy', 'true');
        if (!quiet) {
            hideLink();
            feedback.textContent = 'Updating attendance…';
            badge.textContent = 'Checking status…';
            byId('attendanceMarks').replaceChildren();
            byId('attendanceTotals').textContent = '';
        }
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);
        try {
            const options = { headers: { Accept: 'application/json' }, signal: controller.signal };
            let path = 'api/attendance.php';
            if (action === 'load') {
                payload.delete('csrf_token');
                path += '?' + new URLSearchParams(payload);
            } else {
                options.method = 'POST';
                options.body = payload;
            }
            const response = await fetch(path, options);
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Attendance unavailable.');
            render(result.data, sent);
            if (!quiet || !expiry) feedback.textContent = result.message;
        } catch (error) {
            hideLink();
            history.replaceChildren();
            setup.disabled = true;
            byId('attendanceMarks').replaceChildren();
            byId('attendanceTotals').textContent = '';
            badge.textContent = 'Status unavailable';
            feedback.textContent = (error instanceof SyntaxError ? 'Invalid server response.' : error.message) +
                ' Refresh to verify the current register.';
        } finally {
            clearTimeout(timeout);
            course.disabled = history.disabled = refresh.disabled = end.disabled = false;
            form.removeAttribute('aria-busy');
            nextPoll = Date.now() + 15000;
            busy = false;
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        if (!setup.disabled) request('start');
    });
    course.addEventListener('change', () => request('load', ''));
    history.addEventListener('change', () => request('load'));
    refresh.addEventListener('click', () => request('load'));
    end.addEventListener('click', () => request('end'));
    byId('copyAttendanceLink').addEventListener('click', async () => {
        if (!expiry || expiry <= Date.now()) return updateClock();
        try {
            await navigator.clipboard.writeText(link.value);
            feedback.textContent = 'Class link copied.';
        } catch {
            link.select();
            feedback.textContent = 'Link selected. Use your device’s Copy command.';
        }
    });
    open.addEventListener('click', event => {
        if (!expiry || expiry <= Date.now()) {
            event.preventDefault();
            updateClock();
        }
    });
    setInterval(() => {
        updateClock();
        if (expiry && Date.now() >= nextPoll) request('load', history.value, true);
    }, 1000);
    request('load', '');
});

document.addEventListener('DOMContentLoaded', function () {
    const dashboard = document.getElementById('dashboard');
    if (!dashboard || !dashboard.dataset.dashboardEndpoint) return;

    function setText(id, value) {
        const element = document.getElementById(id);
        if (element) element.textContent = value == null ? '' : String(value);
    }

    function updateProfile(profile) {
        const fullName = profile.fullName || 'Lecturer';
        const firstName = profile.firstName || fullName.split(/\s+/)[0] || 'Lecturer';
        const nameParts = fullName.trim().split(/\s+/).filter(Boolean);
        const initials = nameParts.slice(0, 2).map(function (part) {
            return part.charAt(0);
        }).join('').toUpperCase() || 'L';
        const hour = new Date().getHours();
        const greeting = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';

        setText('lecturerProfileName', fullName);
        setText('lecturerProfileEmail', profile.email);
        setText('lecturerProfileDesignation', profile.designation || 'Lecturer');
        setText('lecturerProfileDepartment', profile.department || 'Department not set');
        setText('lecturerProfileNumber', profile.lecturerNumber ? `Lecturer ID: ${profile.lecturerNumber}` : '');
        setText('lecturerProfilePhone', profile.phone || '');
        setText('lecturerProfileAppointed', profile.appointedDate ? `Appointed: ${profile.appointedDate}` : '');
        setText('lecturerProfileAbout', profile.about || '');
        setText('lecturerDashboardGreeting', `${greeting}, ${firstName}`);

        const initialsElement = document.getElementById('lecturerHeaderInitials');
        if (initialsElement) initialsElement.textContent = initials;
        setLecturerHeaderPhoto(profile.photoUrl, fullName);
    }

    function showEmptyState(container, message, className) {
        const paragraph = document.createElement('p');
        paragraph.className = className;
        paragraph.textContent = message;
        container.replaceChildren(paragraph);
    }

    function updateStatistics(data) {
        const statistics = data.statistics || {};
        ['myCourses', 'todayClasses', 'toGrade', 'attendanceRate'].forEach(function (key) {
            const stat = statistics[key] || {};
            setText(`lecturerStat-${key}`, stat.value == null ? '—' : stat.value);
            setText(`lecturerStatDetail-${key}`, stat.detail || '');
        });
    }

    function updateSchedule(classes) {
        const list = document.getElementById('lecturerScheduleList');
        const items = Array.isArray(classes) ? classes : [];
        setText('lecturerTodayClassCount', `${items.length} CLASSES`);
        if (!list) return;

        if (items.length === 0) {
            showEmptyState(list, 'No classes are scheduled for today.', 'px-4 py-5 text-[10px] text-[#89949b]');
            return;
        }

        const rows = items.map(function (item) {
            const article = document.createElement('article');
            article.className = 'flex flex-col gap-3 px-4 py-3.5 sm:flex-row sm:items-center';

            const times = document.createElement('div');
            times.className = 'w-24 shrink-0';
            const start = document.createElement('strong');
            start.className = 'block text-[10px] text-[#334653]';
            start.textContent = item.time || 'Time not set';
            const end = document.createElement('small');
            end.className = 'mt-0.5 block text-[8px] text-[#89949b]';
            end.textContent = item.end || '';
            times.append(start, end);

            const detail = document.createElement('div');
            detail.className = 'min-w-0 flex-1 border-l-2 border-[#cbd9e2] pl-3';
            const titleRow = document.createElement('div');
            titleRow.className = 'flex flex-wrap items-center gap-2';
            const title = document.createElement('h4');
            title.className = 'text-[11px] font-semibold text-[#354650]';
            title.textContent = item.course || item.courseTitle || 'Class session';
            const code = document.createElement('span');
            code.className = 'rounded bg-[#edf3f7] px-1.5 py-0.5 text-[8px] font-bold text-[#456778]';
            code.textContent = item.code || '';
            titleRow.append(title, code);

            const room = document.createElement('p');
            room.className = 'mt-1 text-[9px] text-[#89949b]';
            room.textContent = item.room || 'Location not set';
            detail.append(titleRow, room);

            const status = document.createElement('span');
            status.className = `admin-status ${item.status === 'In progress' ? 'status-in-progress' : item.status === 'Completed' ? 'status-active' : 'status-scheduled'}`;
            status.textContent = item.status || 'Upcoming';
            article.append(times, detail, status);
            return article;
        });
        list.replaceChildren(...rows);
    }

    function updateCourses(courses) {
        const list = document.getElementById('courseList');
        const items = Array.isArray(courses) ? courses : [];
        setText('courseResultCount', `${items.length} course${items.length === 1 ? '' : 's'}`);
        setText('courseAssignmentNotice', '');
        setText('lecturerCourseModuleNotice', 'Student counts use active students in each course offering’s programme.');
        if (!list) return;

        if (items.length === 0) {
            showEmptyState(list, 'No active courses are assigned to your account.', 'admin-panel p-5 text-[10px] text-[#89949b]');
            return;
        }

        const allowedTones = new Set(['navy', 'gold', 'green', 'blue']);
        const cards = items.map(function (course) {
            const card = document.createElement('article');
            card.className = 'admin-panel p-4';
            card.dataset.course = `${course.code || ''} ${course.title || ''} ${course.department || ''}`.toLowerCase();

            const headingRow = document.createElement('div');
            headingRow.className = 'flex items-start justify-between gap-3';
            const icon = document.createElement('span');
            const tone = allowedTones.has(course.color) ? course.color : 'navy';
            icon.className = `admin-summary-icon tone-${tone}`;
            const image = document.createElement('img');
            image.src = '../icons/book-outline.svg';
            image.alt = '';
            image.setAttribute('aria-hidden', 'true');
            icon.append(image);

            const code = document.createElement('span');
            code.className = 'rounded bg-[#edf3f7] px-2 py-1 text-[8px] font-bold text-[#456778]';
            code.textContent = course.code || '';
            headingRow.append(icon, code);

            const title = document.createElement('h4');
            title.className = 'mt-3 min-h-9 text-[12px] font-semibold leading-[1.45] text-[#33444e]';
            title.textContent = course.title || 'Untitled course';

            const footer = document.createElement('div');
            footer.className = 'mt-3 flex items-center justify-between border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]';
            const students = document.createElement('span');
            students.className = 'flex items-center gap-1.5';
            const studentIcon = document.createElement('img');
            studentIcon.src = '../icons/user.svg';
            studentIcon.className = 'size-3';
            studentIcon.alt = '';
            studentIcon.setAttribute('aria-hidden', 'true');
            const studentCount = Number(course.students) || 0;
            students.append(studentIcon, document.createTextNode(`${studentCount} student${studentCount === 1 ? '' : 's'}`));
            const next = document.createElement('span');
            next.textContent = `Next: ${course.next || 'No upcoming class'}`;
            footer.append(students, next);
            card.append(headingRow, title, footer);
            return card;
        });
        list.replaceChildren(...cards);
        const search = document.getElementById('courseSearch');
        if (search) search.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function updateAssignments(assignments, statistics) {
        const body = document.getElementById('lecturerAssignmentsBody');
        const items = Array.isArray(assignments) ? assignments : [];
        const total = Number((statistics.toGrade || {}).value) || 0;
        setText('lecturerToGradeBadge', `${total} TO GRADE`);
        if (!body) return;

        if (items.length === 0) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.className = 'px-4 py-5 text-center text-[10px] text-[#89949b]';
            cell.colSpan = 4;
            cell.textContent = 'No submissions are waiting for review.';
            row.append(cell);
            body.replaceChildren(row);
            return;
        }

        const rows = items.map(function (assignment) {
            const row = document.createElement('tr');
            const title = document.createElement('td');
            const strong = document.createElement('strong');
            strong.textContent = assignment.title || 'Untitled assignment';
            title.append(strong);

            const course = document.createElement('td');
            course.textContent = assignment.course || '';

            const pending = document.createElement('td');
            pending.textContent = `${Number(assignment.pending) || 0} to review`;

            const due = document.createElement('td');
            const badge = document.createElement('span');
            badge.className = `admin-status ${assignment.dueToday ? 'status-pending' : 'status-scheduled'}`;
            badge.textContent = assignment.due || 'No due date';
            due.append(badge);
            row.append(title, course, pending, due);
            return row;
        });
        body.replaceChildren(...rows);
    }

    function updateAttendance(attendance) {
        const data = attendance || {};
        const state = document.getElementById('lecturerCourseAttendanceState');
        if (data.available === false) {
            const message = data.message || 'Attendance data is unavailable for this dashboard.';
            setText('lecturerAttendanceRate', '—');
            setText('lecturerAttendanceSummary', 'Not available');
            setText('lecturerAttendanceState', message);
            setText('lecturerEngagementCourseCount', '— COURSES');
            if (state) state.textContent = message;
            return;
        }

        const rate = data.rate == null ? null : Number(data.rate);
        setText('lecturerAttendanceRate', rate == null ? '—' : `${rate}%`);
        setText(
            'lecturerAttendanceSummary',
            Number(data.total) > 0 ? `${Number(data.present)} / ${Number(data.total)} marks` : 'No marks recorded'
        );

        const items = Array.isArray(data.byCourse) ? data.byCourse : [];
        setText(
            'lecturerAttendanceState',
            Number(data.total) > 0
                ? `${Number(data.present)} of ${Number(data.total)} recorded attendance marks count as present or late.`
                : 'No attendance marks have been recorded yet.'
        );
        if (!state) return;

        if (items.length === 0) {
            state.textContent = 'No attendance has been recorded for your courses yet.';
            setText('lecturerEngagementCourseCount', '0 COURSES');
            return;
        }

        setText('lecturerEngagementCourseCount', `${items.length} COURSES`);
        const rows = items.map(function (course) {
            const article = document.createElement('article');
            const top = document.createElement('div');
            top.className = 'flex items-start justify-between gap-2';
            const copy = document.createElement('div');
            copy.className = 'min-w-0';
            const name = document.createElement('p');
            name.className = 'truncate text-[9px] font-semibold text-[#43545d]';
            name.textContent = `${course.code} · ${course.title}`;
            const total = document.createElement('p');
            total.className = 'mt-1 text-[8px] text-[#89949b]';
            total.textContent = `${Number(course.present)} of ${Number(course.total)} marks present or late`;
            copy.append(name, total);
            const percentage = document.createElement('strong');
            percentage.className = 'shrink-0 text-[9px] text-[#43545d]';
            percentage.textContent = `${Number(course.rate) || 0}%`;
            top.append(copy, percentage);

            const track = document.createElement('div');
            track.className = 'mt-2 h-1.5 overflow-hidden rounded-full bg-[#e7ecef]';
            track.setAttribute('role', 'progressbar');
            track.setAttribute('aria-label', `${course.code} attendance`);
            track.setAttribute('aria-valuemin', '0');
            track.setAttribute('aria-valuemax', '100');
            track.setAttribute('aria-valuenow', String(Number(course.rate) || 0));
            const bar = document.createElement('div');
            bar.className = 'h-full rounded-full bg-[#547f68]';
            bar.style.width = `${Math.max(0, Math.min(100, Number(course.rate) || 0))}%`;
            track.append(bar);
            article.append(top, track);
            return article;
        });
        state.replaceChildren(...rows);
    }

    function updateNotifications(notifications) {
        const panel = document.getElementById('lecturerNotificationPanel');
        const items = Array.isArray(notifications) ? notifications : [];
        setText('lecturerNotificationCount', String(items.length));
        const indicator = document.querySelector('#lecturerNotificationButton > span');
        if (indicator) indicator.classList.toggle('hidden', items.length === 0);
        if (!panel) return;

        const header = panel.querySelector('div');
        const loadingState = document.getElementById('lecturerNotificationsState');
        if (loadingState) loadingState.remove();
        const list = document.createElement('div');
        if (items.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'px-4 py-5 text-[10px] text-[#89949b]';
            empty.textContent = 'No new dashboard notifications.';
            list.append(empty);
        } else {
            items.forEach(function (item) {
                const link = document.createElement('a');
                link.className = 'admin-notification-item';
                link.href = item.href === 'schedule.php' ? 'schedule.php' : 'assignments.php';
                const icon = document.createElement('span');
                icon.className = 'admin-notification-icon bg-[#fff4d8] text-[#9a710b]';
                icon.textContent = '!';
                const content = document.createElement('span');
                const title = document.createElement('strong');
                title.textContent = item.title || 'Dashboard update';
                const detail = document.createElement('small');
                detail.textContent = item.detail || '';
                content.append(title, detail);
                link.append(icon, content);
                list.append(link);
            });
        }
        if (header) header.after(list);
    }

    function showDashboardError(message) {
        const safeMessage = message || 'Dashboard data could not be loaded. Please try again.';
        [
            'lecturerProfileDesignation',
            'lecturerScheduleState',
            'lecturerCoursesState',
            'lecturerAssignmentsState',
            'lecturerAttendanceState',
            'lecturerCourseAttendanceState',
            'courseAssignmentNotice',
            'lecturerCourseModuleNotice'
        ].forEach(function (id) {
            setText(id, safeMessage);
        });
        ['myCourses', 'todayClasses', 'toGrade', 'attendanceRate'].forEach(function (key) {
            setText(`lecturerStat-${key}`, '—');
            setText(`lecturerStatDetail-${key}`, 'Dashboard data unavailable.');
        });
        setText('lecturerTodayClassCount', '— CLASSES');
        setText('courseResultCount', 'Courses unavailable');
        setText('lecturerEngagementCourseCount', '— COURSES');
        setText('lecturerToGradeBadge', '— TO GRADE');
        setText('lecturerAttendanceRate', '—');
        setText('lecturerAttendanceSummary', 'Not available');
        setText('lecturerNotificationCount', '—');
        setText('lecturerNotificationsState', 'Notifications could not be loaded.');
    }

    async function loadDashboardData() {
        try {
            const response = await fetch(dashboard.dataset.dashboardEndpoint, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' }
            });

            let result;
            try {
                result = await response.json();
            } catch (error) {
                throw new Error('The server returned an invalid dashboard response.');
            }

            if (response.status === 401) {
                window.location.assign('index.php');
                return;
            }
            if (!response.ok || !result.success || !result.data) {
                throw new Error(result.message || 'Dashboard data could not be loaded.');
            }

            if (result.data.profile) updateProfile(result.data.profile);
            updateStatistics(result.data);
            updateSchedule(result.data.todayClasses);
            updateCourses(result.data.courses);
            updateAssignments(result.data.assignments, result.data.statistics || {});
            updateAttendance(result.data.attendance);
            updateNotifications(result.data.notifications);
        } catch (error) {
            console.error('Lecturer dashboard data request failed:', error);
            showDashboardError('Dashboard data could not be loaded. Please refresh the page.');
        }
    }

    loadDashboardData();
});
