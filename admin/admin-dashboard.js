document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('adminSidebarBackdrop');
    const openButton = document.getElementById('openAdminSidebar');
    const closeButton = document.getElementById('closeAdminSidebar');
    const profileButton = document.getElementById('adminProfileButton');
    const profileMenu = document.getElementById('adminProfileMenu');
    const notificationButton = document.getElementById('adminNotificationButton');
    const notificationPanel = document.getElementById('adminNotificationPanel');

    function closePopover(popoverButton, popover) {
        if (!popoverButton || !popover) return;
        popoverButton.setAttribute('aria-expanded', 'false');
        popover.classList.add('hidden');
    }

    function togglePopover(popoverButton, popover, otherButton, otherPopover) {
        if (!popoverButton || !popover) return;
        const isOpen = popoverButton.getAttribute('aria-expanded') === 'true';
        closePopover(popoverButton, popover);
        if (!isOpen) {
            closePopover(otherButton, otherPopover);
            popoverButton.setAttribute('aria-expanded', 'true');
            popover.classList.remove('hidden');
        }
    }

    function openSidebar() {
        if (!sidebar || !backdrop) return;
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        backdrop.classList.remove('hidden');
        document.body.classList.add('admin-sidebar-open');
        if (closeButton) closeButton.focus();
    }

    function closeSidebar() {
        if (!sidebar || !backdrop) return;
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('translate-x-0');
        backdrop.classList.add('hidden');
        document.body.classList.remove('admin-sidebar-open');
    }

    if (openButton) openButton.addEventListener('click', openSidebar);
    if (closeButton) closeButton.addEventListener('click', closeSidebar);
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

    const tableSearch = document.getElementById('studentTableSearch');
    const headerSearch = document.getElementById('headerStudentSearch');
    const programFilter = document.getElementById('programFilter');
    const statusFilter = document.getElementById('statusFilter');
    const clearFilters = document.getElementById('clearStudentFilters');
    const resultCount = document.getElementById('studentResultCount');
    const tableRows = Array.from(document.querySelectorAll('#studentTableBody tr'));

    function filterStudents() {
        if (!tableRows.length) return;
        const query = (headerSearch?.value || tableSearch?.value || '').trim().toLowerCase();
        const program = programFilter?.value || '';
        const status = statusFilter?.value || '';
        let visible = 0;

        tableRows.forEach(function (row) {
            const matchesSearch = !query || (row.dataset.search || '').includes(query);
            const matchesProgram = !program || row.dataset.program === program;
            const matchesStatus = !status || row.dataset.status === status;
            const show = matchesSearch && matchesProgram && matchesStatus;
            row.hidden = !show;
            if (show) visible += 1;
        });

        if (resultCount) {
            resultCount.textContent = visible === tableRows.length
                ? 'Showing 1–8 of 2,846 students'
                : `Showing ${visible} matching student${visible === 1 ? '' : 's'}`;
        }
    }

    [tableSearch, headerSearch, programFilter, statusFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', filterStudents);
    });

    if (tableSearch && headerSearch) {
        headerSearch.addEventListener('input', function () {
            tableSearch.value = headerSearch.value;
        });
        tableSearch.addEventListener('input', function () {
            headerSearch.value = tableSearch.value;
        });
    }

    if (clearFilters) {
        clearFilters.addEventListener('click', function () {
            if (tableSearch) tableSearch.value = '';
            if (headerSearch) headerSearch.value = '';
            if (programFilter) programFilter.value = '';
            if (statusFilter) statusFilter.value = '';
            filterStudents();
        });
    }

    const facultySearch = document.getElementById('facultyTableSearch');
    const headerFacultySearch = document.getElementById('headerFacultySearch');
    const departmentFilter = document.getElementById('departmentFilter');
    const facultyStatusFilter = document.getElementById('facultyStatusFilter');
    const clearFacultyFilters = document.getElementById('clearFacultyFilters');
    const facultyResultCount = document.getElementById('facultyResultCount');
    const facultyRows = Array.from(document.querySelectorAll('#facultyTableBody tr'));

    function filterFaculty() {
        if (!facultyRows.length) return;
        const query = (headerFacultySearch?.value || facultySearch?.value || '').trim().toLowerCase();
        const department = departmentFilter?.value || '';
        const status = facultyStatusFilter?.value || '';
        let visible = 0;

        facultyRows.forEach(function (row) {
            const matchesSearch = !query || (row.dataset.search || '').includes(query);
            const matchesDepartment = !department || row.dataset.department === department;
            const matchesStatus = !status || row.dataset.status === status;
            const show = matchesSearch && matchesDepartment && matchesStatus;
            row.hidden = !show;
            if (show) visible += 1;
        });

        if (facultyResultCount) {
            facultyResultCount.textContent = visible === facultyRows.length
                ? 'Showing 1–8 of 186 faculty members'
                : `Showing ${visible} matching faculty member${visible === 1 ? '' : 's'}`;
        }
    }

    [facultySearch, headerFacultySearch, departmentFilter, facultyStatusFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', filterFaculty);
    });

    if (facultySearch && headerFacultySearch) {
        headerFacultySearch.addEventListener('input', function () {
            facultySearch.value = headerFacultySearch.value;
        });
        facultySearch.addEventListener('input', function () {
            headerFacultySearch.value = facultySearch.value;
        });
    }

    if (clearFacultyFilters) {
        clearFacultyFilters.addEventListener('click', function () {
            if (facultySearch) facultySearch.value = '';
            if (headerFacultySearch) headerFacultySearch.value = '';
            if (departmentFilter) departmentFilter.value = '';
            if (facultyStatusFilter) facultyStatusFilter.value = '';
            filterFaculty();
        });
    }

    const courseSearch = document.getElementById('courseTableSearch');
    const headerCourseSearch = document.getElementById('headerCourseSearch');
    const courseDepartmentFilter = document.getElementById('departmentFilter');
    const courseStatusFilter = document.getElementById('courseStatusFilter');
    const clearCourseFilters = document.getElementById('clearCourseFilters');
    const courseResultCount = document.getElementById('courseResultCount');
    const courseRows = Array.from(document.querySelectorAll('#courseTableBody tr'));

    function filterCourses() {
        if (!courseRows.length) return;
        const query = (headerCourseSearch?.value || courseSearch?.value || '').trim().toLowerCase();
        const department = courseDepartmentFilter?.value || '';
        const status = courseStatusFilter?.value || '';
        let visible = 0;

        courseRows.forEach(function (row) {
            const matchesSearch = !query || (row.dataset.search || '').includes(query);
            const matchesDepartment = !department || row.dataset.department === department;
            const matchesStatus = !status || row.dataset.status === status;
            const show = matchesSearch && matchesDepartment && matchesStatus;
            row.hidden = !show;
            if (show) visible += 1;
        });

        if (courseResultCount) {
            courseResultCount.textContent = visible === courseRows.length
                ? 'Showing 1–8 of 142 courses'
                : `Showing ${visible} matching course${visible === 1 ? '' : 's'}`;
        }
    }

    [courseSearch, headerCourseSearch, courseDepartmentFilter, courseStatusFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', filterCourses);
    });

    if (courseSearch && headerCourseSearch) {
        headerCourseSearch.addEventListener('input', function () {
            courseSearch.value = headerCourseSearch.value;
        });
        courseSearch.addEventListener('input', function () {
            headerCourseSearch.value = courseSearch.value;
        });
    }

    if (clearCourseFilters) {
        clearCourseFilters.addEventListener('click', function () {
            if (courseSearch) courseSearch.value = '';
            if (headerCourseSearch) headerCourseSearch.value = '';
            if (courseDepartmentFilter) courseDepartmentFilter.value = '';
            if (courseStatusFilter) courseStatusFilter.value = '';
            filterCourses();
        });
    }

    const attendanceSearch = document.getElementById('attendanceTableSearch');
    const headerAttendanceSearch = document.getElementById('headerAttendanceSearch');
    const attendanceStatusFilter = document.getElementById('attendanceStatusFilter');
    const clearAttendanceFilters = document.getElementById('clearAttendanceFilters');
    const attendanceResultCount = document.getElementById('attendanceResultCount');
    const attendanceRows = Array.from(document.querySelectorAll('#attendanceTableBody tr'));

    function filterAttendance() {
        if (!attendanceRows.length) return;
        const query = (headerAttendanceSearch?.value || attendanceSearch?.value || '').trim().toLowerCase();
        const status = attendanceStatusFilter?.value || '';
        let visible = 0;

        attendanceRows.forEach(function (row) {
            const matchesSearch = !query || (row.dataset.search || '').includes(query);
            const matchesStatus = !status || row.dataset.status === status;
            const show = matchesSearch && matchesStatus;
            row.hidden = !show;
            if (show) visible += 1;
        });

        if (attendanceResultCount) {
            attendanceResultCount.textContent = visible === attendanceRows.length
                ? 'Showing 6 scheduled sessions'
                : `Showing ${visible} matching session${visible === 1 ? '' : 's'}`;
        }
    }

    [attendanceSearch, headerAttendanceSearch, attendanceStatusFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', filterAttendance);
    });

    if (attendanceSearch && headerAttendanceSearch) {
        headerAttendanceSearch.addEventListener('input', function () {
            attendanceSearch.value = headerAttendanceSearch.value;
        });
        attendanceSearch.addEventListener('input', function () {
            headerAttendanceSearch.value = attendanceSearch.value;
        });
    }

    if (clearAttendanceFilters) {
        clearAttendanceFilters.addEventListener('click', function () {
            if (attendanceSearch) attendanceSearch.value = '';
            if (headerAttendanceSearch) headerAttendanceSearch.value = '';
            if (attendanceStatusFilter) attendanceStatusFilter.value = '';
            filterAttendance();
        });
    }

    const examSearch = document.getElementById('examTableSearch');
    const headerExamSearch = document.getElementById('headerExamSearch');
    const examStatusFilter = document.getElementById('examStatusFilter');
    const clearExamFilters = document.getElementById('clearExamFilters');
    const examResultCount = document.getElementById('examResultCount');
    const examRows = Array.from(document.querySelectorAll('#examTableBody tr'));

    function filterExams() {
        if (!examRows.length) return;
        const query = (headerExamSearch?.value || examSearch?.value || '').trim().toLowerCase();
        const status = examStatusFilter?.value || '';
        let visible = 0;

        examRows.forEach(function (row) {
            const matchesSearch = !query || (row.dataset.search || '').includes(query);
            const matchesStatus = !status || row.dataset.status === status;
            const show = matchesSearch && matchesStatus;
            row.hidden = !show;
            if (show) visible += 1;
        });

        if (examResultCount) {
            examResultCount.textContent = visible === examRows.length
                ? 'Showing 6 examinations'
                : `Showing ${visible} matching examination${visible === 1 ? '' : 's'}`;
        }
    }

    [examSearch, headerExamSearch, examStatusFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', filterExams);
    });

    if (examSearch && headerExamSearch) {
        headerExamSearch.addEventListener('input', function () {
            examSearch.value = headerExamSearch.value;
        });
        examSearch.addEventListener('input', function () {
            headerExamSearch.value = examSearch.value;
        });
    }

    if (clearExamFilters) {
        clearExamFilters.addEventListener('click', function () {
            if (examSearch) examSearch.value = '';
            if (headerExamSearch) headerExamSearch.value = '';
            if (examStatusFilter) examStatusFilter.value = '';
            filterExams();
        });
    }

    const transactionSearch = document.getElementById('transactionTableSearch');
    const headerTransactionSearch = document.getElementById('headerTransactionSearch');
    const transactionStatusFilter = document.getElementById('transactionStatusFilter');
    const clearTransactionFilters = document.getElementById('clearTransactionFilters');
    const transactionResultCount = document.getElementById('transactionResultCount');
    const transactionRows = Array.from(document.querySelectorAll('#transactionTableBody tr'));

    function filterTransactions() {
        if (!transactionRows.length) return;
        const query = (headerTransactionSearch?.value || transactionSearch?.value || '').trim().toLowerCase();
        const status = transactionStatusFilter?.value || '';
        let visible = 0;

        transactionRows.forEach(function (row) {
            const matchesSearch = !query || (row.dataset.search || '').includes(query);
            const matchesStatus = !status || row.dataset.status === status;
            const show = matchesSearch && matchesStatus;
            row.hidden = !show;
            if (show) visible += 1;
        });

        if (transactionResultCount) {
            transactionResultCount.textContent = visible === transactionRows.length
                ? 'Showing 6 recent transactions'
                : `Showing ${visible} matching transaction${visible === 1 ? '' : 's'}`;
        }
    }

    [transactionSearch, headerTransactionSearch, transactionStatusFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', filterTransactions);
    });

    if (transactionSearch && headerTransactionSearch) {
        headerTransactionSearch.addEventListener('input', function () {
            transactionSearch.value = headerTransactionSearch.value;
        });
        transactionSearch.addEventListener('input', function () {
            headerTransactionSearch.value = transactionSearch.value;
        });
    }

    if (clearTransactionFilters) {
        clearTransactionFilters.addEventListener('click', function () {
            if (transactionSearch) transactionSearch.value = '';
            if (headerTransactionSearch) headerTransactionSearch.value = '';
            if (transactionStatusFilter) transactionStatusFilter.value = '';
            filterTransactions();
        });
    }

    const announcementSearch = document.getElementById('announcementTableSearch');
    const headerAnnouncementSearch = document.getElementById('headerAnnouncementSearch');
    const announcementStatusFilter = document.getElementById('announcementStatusFilter');
    const announcementCategoryFilter = document.getElementById('announcementCategoryFilter');
    const clearAnnouncementFilters = document.getElementById('clearAnnouncementFilters');
    const announcementResultCount = document.getElementById('announcementResultCount');
    const announcementRows = Array.from(document.querySelectorAll('#announcementList .admin-announcement-row'));

    function filterAnnouncements() {
        if (!announcementRows.length) return;
        const query = (headerAnnouncementSearch?.value || announcementSearch?.value || '').trim().toLowerCase();
        const status = announcementStatusFilter?.value || '';
        const category = announcementCategoryFilter?.value || '';
        let visible = 0;

        announcementRows.forEach(function (row) {
            const matchesSearch = !query || (row.dataset.search || '').includes(query);
            const matchesStatus = !status || row.dataset.status === status;
            const matchesCategory = !category || row.dataset.category === category;
            const show = matchesSearch && matchesStatus && matchesCategory;
            row.hidden = !show;
            if (show) visible += 1;
        });

        if (announcementResultCount) {
            announcementResultCount.textContent = visible === announcementRows.length
                ? 'Showing 6 announcements'
                : `Showing ${visible} matching announcement${visible === 1 ? '' : 's'}`;
        }
    }

    [announcementSearch, headerAnnouncementSearch, announcementStatusFilter, announcementCategoryFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', filterAnnouncements);
    });

    if (announcementSearch && headerAnnouncementSearch) {
        headerAnnouncementSearch.addEventListener('input', function () {
            announcementSearch.value = headerAnnouncementSearch.value;
        });
        announcementSearch.addEventListener('input', function () {
            headerAnnouncementSearch.value = announcementSearch.value;
        });
    }

    if (clearAnnouncementFilters) {
        clearAnnouncementFilters.addEventListener('click', function () {
            if (announcementSearch) announcementSearch.value = '';
            if (headerAnnouncementSearch) headerAnnouncementSearch.value = '';
            if (announcementStatusFilter) announcementStatusFilter.value = '';
            if (announcementCategoryFilter) announcementCategoryFilter.value = '';
            filterAnnouncements();
        });
    }

    const settingsTabs = Array.from(document.querySelectorAll('[data-settings-tab]'));
    const settingsPanels = Array.from(document.querySelectorAll('[data-settings-panel]'));

    settingsTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            settingsTabs.forEach(function (item) {
                item.classList.toggle('is-active', item === tab);
            });
            settingsPanels.forEach(function (panel) {
                panel.classList.toggle('hidden', panel.dataset.settingsPanel !== tab.dataset.settingsTab);
            });
        });
    });

    const saveSettingsButton = document.getElementById('saveSettingsButton');
    if (saveSettingsButton) {
        saveSettingsButton.addEventListener('click', function () {
            const original = saveSettingsButton.innerHTML;
            saveSettingsButton.innerHTML = '<span aria-hidden="true">&#10003;</span> Changes Saved';
            saveSettingsButton.disabled = true;
            window.setTimeout(function () {
                saveSettingsButton.innerHTML = original;
                saveSettingsButton.disabled = false;
            }, 1800);
        });
    }
});
