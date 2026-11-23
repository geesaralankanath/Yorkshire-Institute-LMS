document.addEventListener('DOMContentLoaded', function () {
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
    const courseCards = Array.from(document.querySelectorAll('#courseList [data-course]'));
    const courseResultCount = document.getElementById('courseResultCount');
    const courseEmptyState = document.getElementById('courseEmptyState');

    function filterCourses() {
        const query = courseSearch ? courseSearch.value.trim().toLowerCase() : '';
        const department = courseDepartmentFilter ? courseDepartmentFilter.value : '';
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
            document.getElementById('courseDialogModules').textContent = button.dataset.modules || '0';
            document.getElementById('courseDialogAttendance').textContent = `${button.dataset.attendance || '0'}%`;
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

    document.querySelectorAll('.review-assignment-button').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!reviewDialog) return;
            document.getElementById('reviewDialogCode').textContent = button.dataset.code || '';
            document.getElementById('reviewDialogTitle').textContent = button.dataset.title || '';
            document.getElementById('reviewDialogCourse').textContent = button.dataset.course || '';
            document.getElementById('reviewDialogType').textContent = button.dataset.type || '';
            document.getElementById('reviewDialogDue').textContent = button.dataset.due || '';
            document.getElementById('reviewDialogSubmitted').textContent = button.dataset.submitted || '0';
            document.getElementById('reviewDialogPending').textContent = button.dataset.pending || '0';
            reviewDialog.showModal();
        });
    });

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
            studentResultCount.textContent = `Showing ${visible} sample student${visible === 1 ? '' : 's'}`;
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
            document.getElementById('studentDialogAttendance').textContent = `${button.dataset.attendance || '0'}%`;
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
    const announcementAudienceFilter = document.getElementById('announcementCourseFilter');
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
        const audience = announcementAudienceFilter ? announcementAudienceFilter.value : '';
        const rows = announcementList ? Array.from(announcementList.querySelectorAll('.admin-announcement-row')) : [];
        let visible = 0;

        rows.forEach(function (row) {
            const matchesQuery = (row.dataset.search || '').includes(query);
            const matchesStatus = !status || row.dataset.status === status;
            const matchesAudience = !audience || row.dataset.course === audience;
            const show = matchesQuery && matchesStatus && matchesAudience;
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
    if (announcementAudienceFilter) announcementAudienceFilter.addEventListener('change', filterAnnouncements);

    if (clearAnnouncementFilters) {
        clearAnnouncementFilters.addEventListener('click', function () {
            if (announcementSearch) announcementSearch.value = '';
            if (announcementStatusFilter) announcementStatusFilter.value = '';
            if (announcementAudienceFilter) announcementAudienceFilter.value = '';
            filterAnnouncements();
        });
    }

    const announcementComposer = document.getElementById('announcementComposer');
    const openAnnouncementComposer = document.getElementById('openAnnouncementComposer');
    const closeAnnouncementComposer = document.getElementById('closeAnnouncementComposer');
    const announcementForm = document.getElementById('announcementForm');
    const announcementTitle = document.getElementById('announcementTitle');
    const announcementAudience = document.getElementById('announcementAudience');
    const announcementCategory = document.getElementById('announcementCategory');
    const announcementMessage = document.getElementById('announcementMessage');
    const announcementPublishStatus = document.getElementById('announcementPublishStatus');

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
        const counts = { Published: 0, Scheduled: 0, Draft: 0 };
        let views = 0;

        rows.forEach(function (row) {
            if (Object.prototype.hasOwnProperty.call(counts, row.dataset.status)) {
                counts[row.dataset.status] += 1;
            }
            if (row.dataset.status === 'Published') {
                views += Number(row.dataset.views || 0);
            }
        });

        document.getElementById('publishedAnnouncementCount').textContent = String(counts.Published);
        document.getElementById('scheduledAnnouncementCount').textContent = String(counts.Scheduled);
        document.getElementById('draftAnnouncementCount').textContent = String(counts.Draft);
        document.getElementById('announcementViewsCount').textContent = views.toLocaleString();
    }

    if (announcementForm && announcementComposer) {
        announcementForm.querySelectorAll('button[type="submit"]').forEach(function (button) {
            button.addEventListener('click', function () {
                announcementPublishStatus.value = button.dataset.status || 'Draft';
            });
        });

        announcementForm.addEventListener('submit', function (event) {
            event.preventDefault();
            const title = announcementTitle.value.trim();
            const message = announcementMessage.value.trim();
            if (!title || !message) {
                if (announcementFeedback) announcementFeedback.textContent = 'Enter a title and message before continuing.';
                return;
            }

            const status = announcementPublishStatus.value;
            const audience = announcementAudience.value;
            const audienceLabel = announcementAudience.options[announcementAudience.selectedIndex].text;
            const category = announcementCategory.value;
            const date = new Date().toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            const row = document.createElement('article');
            row.className = 'admin-announcement-row';
            row.dataset.search = `${title} ${message} ${audienceLabel} ${category}`.toLowerCase();
            row.dataset.status = status;
            row.dataset.course = audience;
            row.dataset.category = category;
            row.dataset.views = '0';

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
            addAnnouncementText(heading, 'h4', 'truncate text-[12px] font-semibold', title);
            addAnnouncementText(heading, 'span', `admin-status status-${status.toLowerCase()}`, status);
            content.appendChild(heading);
            addAnnouncementText(content, 'p', 'mt-1 line-clamp-2 text-[9px] leading-[1.45] text-[#89949b]', message);
            row.appendChild(content);

            const meta = document.createElement('div');
            meta.className = 'admin-announcement-meta';
            addAnnouncementText(meta, 'span', '', category);
            addAnnouncementText(meta, 'span', '', audienceLabel);
            addAnnouncementText(meta, 'span', '', `${date} · 0 views`);
            row.appendChild(meta);

            announcementList.prepend(row);
            updateAnnouncementSummary();
            filterAnnouncements();
            announcementComposer.close();
            announcementForm.reset();
            announcementPublishStatus.value = 'Published';
            if (announcementFeedback) announcementFeedback.textContent = `${status} in this browser preview only; not saved to the portal.`;
        });

        announcementComposer.addEventListener('click', function (event) {
            if (event.target === announcementComposer) announcementComposer.close();
        });
    }

    const profileForm = document.getElementById('lecturerProfileForm');
    const profileNameInput = document.getElementById('profileName');
    const profileEmailInput = document.getElementById('profileEmail');
    const profilePhoneInput = document.getElementById('profilePhone');
    const profileOfficeInput = document.getElementById('profileOffice');
    const profileBioInput = document.getElementById('profileBio');
    const profileFeedback = document.getElementById('profileSaveFeedback');

    if (profileForm && profileNameInput && profileEmailInput) {
        profileForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!profileForm.checkValidity()) {
                profileForm.reportValidity();
                return;
            }

            const name = profileNameInput.value.trim();
            const email = profileEmailInput.value.trim();
            if (!name || !email) {
                if (profileFeedback) profileFeedback.textContent = 'Enter a name and a valid university email.';
                return;
            }

            profileNameInput.value = name;
            profileEmailInput.value = email;
            document.getElementById('profileDisplayName').textContent = name;
            const emailLink = document.getElementById('profileDisplayEmail');
            emailLink.textContent = email;
            emailLink.href = `mailto:${email}`;

            const nameParts = name.replace(/^(dr\.?|prof\.?|professor)\s+/i, '').split(/\s+/).filter(Boolean);
            const initials = nameParts.length > 1
                ? `${nameParts[0].charAt(0)}${nameParts[nameParts.length - 1].charAt(0)}`.toUpperCase()
                : (nameParts[0] || '').slice(0, 2).toUpperCase();
            document.getElementById('profileAvatar').textContent = initials;
            document.getElementById('headerLecturerInitials').textContent = initials;

            const contactPreview = document.getElementById('profileContactPreview');
            const contactDetails = [];
            if (profilePhoneInput && profilePhoneInput.value.trim()) contactDetails.push(profilePhoneInput.value.trim());
            if (profileOfficeInput && profileOfficeInput.value.trim()) contactDetails.push(profileOfficeInput.value.trim());
            contactPreview.textContent = contactDetails.length ? contactDetails.join(' · ') : 'Phone and office information not added';

            const bioPreview = document.getElementById('profileBioPreview');
            if (bioPreview && profileBioInput) {
                bioPreview.textContent = profileBioInput.value.trim();
                bioPreview.classList.toggle('hidden', profileBioInput.value.trim() === '');
            }

            if (profileFeedback) profileFeedback.textContent = 'Profile preview updated. Changes are not saved to your account.';
        });
    }

    const password = document.getElementById('lecturerPassword');
    const passwordToggle = document.getElementById('lecturerPasswordToggle');
    const signInForm = document.getElementById('lecturerSigninForm');
    const signInFeedback = document.getElementById('lecturerSigninFeedback');

    if (password && passwordToggle) {
        passwordToggle.addEventListener('click', function () {
            const showing = password.type === 'text';
            password.type = showing ? 'password' : 'text';
            passwordToggle.setAttribute('aria-pressed', String(!showing));
            passwordToggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
            password.focus();
        });
    }

    if (signInForm) {
        signInForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!signInForm.checkValidity()) {
                signInForm.reportValidity();
                return;
            }

            if (signInFeedback) signInFeedback.textContent = 'Lecturer sign-in is not connected yet.';
        });
    }
});
