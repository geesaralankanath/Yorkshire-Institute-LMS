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
    const studentTableBody = document.getElementById('studentTableBody');
    const studentPagination = document.getElementById('studentPagination');
    let studentPage = 1;
    const perPage = 8;
    const sampleStudents = [
        { initials:'AM', name:'Amaya Mitchell', id:'ST-2846', email:'amaya.mitchell@yorkshire.edu', phone:'+94 71 284 6001', program:'Business Management', year:'Year 3', date:'Nov 19, 2026', status:'Active' },
        { initials:'DR', name:'Daniel Roberts', id:'ST-2845', email:'daniel.roberts@yorkshire.edu', phone:'+94 71 284 5002', program:'Computer Science', year:'Year 2', date:'Nov 18, 2026', status:'Pending' },
        { initials:'SN', name:'Sophie Nguyen', id:'ST-2844', email:'sophie.nguyen@yorkshire.edu', phone:'+94 71 284 4003', program:'Economics', year:'Year 4', date:'Nov 18, 2026', status:'Active' },
        { initials:'JL', name:'James Lewis', id:'ST-2843', email:'james.lewis@yorkshire.edu', phone:'+94 71 284 3004', program:'Leadership Studies', year:'Year 1', date:'Nov 17, 2026', status:'Review' },
        { initials:'OP', name:'Olivia Parker', id:'ST-2842', email:'olivia.parker@yorkshire.edu', phone:'+94 71 284 2005', program:'Business Management', year:'Year 2', date:'Nov 16, 2026', status:'Active' },
        { initials:'EW', name:'Ethan Williams', id:'ST-2841', email:'ethan.williams@yorkshire.edu', phone:'+94 71 284 1006', program:'Computer Science', year:'Year 3', date:'Nov 15, 2026', status:'Inactive' },
        { initials:'IC', name:'Isabella Chen', id:'ST-2840', email:'isabella.chen@yorkshire.edu', phone:'+94 71 284 0007', program:'Economics', year:'Year 1', date:'Nov 14, 2026', status:'Active' },
        { initials:'NB', name:'Noah Bennett', id:'ST-2839', email:'noah.bennett@yorkshire.edu', phone:'+94 71 283 9008', program:'Leadership Studies', year:'Year 2', date:'Nov 13, 2026', status:'Pending' },
        { initials:'MH', name:'Mia Harris', id:'ST-2838', email:'mia.harris@yorkshire.edu', phone:'+94 71 283 8009', program:'Business Management', year:'Year 4', date:'Nov 12, 2026', status:'Active' },
        { initials:'LT', name:'Lucas Turner', id:'ST-2837', email:'lucas.turner@yorkshire.edu', phone:'+94 71 283 7010', program:'Computer Science', year:'Year 1', date:'Nov 11, 2026', status:'Active' },
        { initials:'ZA', name:'Zara Ahmed', id:'ST-2836', email:'zara.ahmed@yorkshire.edu', phone:'+94 71 283 6011', program:'Economics', year:'Year 3', date:'Nov 10, 2026', status:'Active' },
        { initials:'TW', name:'Thomas Walker', id:'ST-2835', email:'thomas.walker@yorkshire.edu', phone:'+94 71 283 5012', program:'Leadership Studies', year:'Year 2', date:'Nov 9, 2026', status:'Inactive' }
    ];
    let students = Array.isArray(window.adminStudentDirectory) ? window.adminStudentDirectory : sampleStudents;

    function escapeHtml(value) {
        const element = document.createElement('span');
        element.textContent = String(value ?? '');
        return element.innerHTML;
    }

    function statusClass(status) {
        return 'status-' + String(status).toLowerCase().replace(/\s+/g, '-');
    }

    function closeStudentMenus(exceptMenu) {
        document.querySelectorAll('.student-action-menu').forEach(function (menu) {
            if (menu !== exceptMenu) menu.classList.add('hidden');
        });
        document.querySelectorAll('.student-row-action').forEach(function (button) {
            if (button.nextElementSibling !== exceptMenu) button.setAttribute('aria-expanded', 'false');
        });
    }

    function getFilteredStudents() {
        const query = (headerSearch?.value || tableSearch?.value || '').trim().toLowerCase();
        const program = programFilter?.value || '';
        const status = statusFilter?.value || '';
        return students.filter(function (student) {
            const matchesSearch = !query || [student.name, student.id, student.email, student.program].join(' ').toLowerCase().includes(query);
            const matchesProgram = !program || student.program === program;
            const matchesStatus = !status || student.status.toLowerCase() === status.toLowerCase();
            return matchesSearch && matchesProgram && matchesStatus;
        });
    }

    function updateStudentStats() {
        const active = students.filter(function (student) { return student.status === 'Active'; }).length;
        const pending = students.filter(function (student) { return student.status === 'Pending' || student.status === 'Review'; }).length;
        document.getElementById('totalStudentsStat').textContent = students.length.toLocaleString();
        document.getElementById('activeStudentsStat').textContent = active.toLocaleString();
        document.getElementById('pendingStudentsStat').textContent = pending.toLocaleString();
        document.getElementById('newStudentsStat').textContent = students.filter(function (student) {
            return student.date.includes('Nov');
        }).length.toLocaleString();
    }

    function loadStudents() {
        if (!studentTableBody) return;
        const filtered = getFilteredStudents();
        const pages = Math.max(1, Math.ceil(filtered.length / perPage));
        studentPage = Math.min(studentPage, pages);
        const start = (studentPage - 1) * perPage;
        const visible = filtered.slice(start, start + perPage);
        studentTableBody.innerHTML = visible.map(function (student) {
            return `<tr data-student-id="${escapeHtml(student.id)}">
                <td><div class="flex items-center gap-2.5"><span class="admin-avatar">${escapeHtml(student.initials)}</span><span><strong>${escapeHtml(student.name)}</strong><small>${escapeHtml(student.email)}</small></span></div></td>
                <td><strong class="admin-id">${escapeHtml(student.id)}</strong></td><td>${escapeHtml(student.program)}</td><td>${escapeHtml(student.year)}</td><td>${escapeHtml(student.date)}</td>
                <td><span class="admin-status ${statusClass(student.status)}">${escapeHtml(student.status)}</span></td>
                <td><div class="student-row-action-wrap"><button class="admin-row-action student-row-action" type="button" data-student-id="${escapeHtml(student.id)}" aria-expanded="false">•••</button><div class="student-action-menu hidden" role="menu"><button type="button" data-action="view" role="menuitem">View Student</button><button type="button" data-action="edit" role="menuitem">Edit Student</button><button type="button" data-action="delete" role="menuitem" class="is-danger">Delete Student</button></div></div></td>
            </tr>`;
        }).join('');

        if (resultCount) {
            resultCount.textContent = filtered.length === 0
                ? 'No students found'
                : `Showing ${start + 1}–${start + visible.length} of ${filtered.length} students`;
        }
        updateStudentStats();
    }

    function filterStudents() {
        studentPage = 1;
        loadStudents();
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

    if (studentTableBody) loadStudents();

    const facultySearch = document.getElementById('facultyTableSearch');
    const headerFacultySearch = document.getElementById('headerFacultySearch');
    const facultyStatusFilter = document.getElementById('facultyStatusFilter');
    const clearFacultyFilters = document.getElementById('clearFacultyFilters');
    const facultyResultCount = document.getElementById('facultyResultCount');
    const facultyTableBody = document.getElementById('facultyTableBody');
    const facultyPagination = document.getElementById('facultyPagination');
    let facultyPage = 1;
    const facultyPerPage = 8;
    let faculty = Array.isArray(window.adminFacultyDirectory) ? window.adminFacultyDirectory : [];

    function closeFacultyMenus(exceptMenu) {
        document.querySelectorAll('.faculty-action-menu').forEach(function (menu) {
            if (menu !== exceptMenu) menu.classList.add('hidden');
        });
        document.querySelectorAll('.faculty-row-action').forEach(function (button) {
            if (button.nextElementSibling !== exceptMenu) button.setAttribute('aria-expanded', 'false');
        });
    }

    function getFilteredFaculty() {
        const query = (headerFacultySearch?.value || facultySearch?.value || '').trim().toLowerCase();
        const status = facultyStatusFilter?.value || '';
        return faculty.filter(function (member) {
            const matchesSearch = !query || [member.name, member.code, member.dean, member.email].join(' ').toLowerCase().includes(query);
            const matchesStatus = !status || member.status === status;
            return matchesSearch && matchesStatus;
        });
    }

    function updateFacultyStats() {
        document.getElementById('totalFacultyStat').textContent = faculty.length.toLocaleString();
        document.getElementById('activeFacultyStat').textContent = faculty.filter(function (member) { return member.status === 'Active'; }).length.toLocaleString();
        document.getElementById('facultyDeanStat').textContent = faculty.filter(function (member) { return member.dean.trim() !== ''; }).length.toLocaleString();
        document.getElementById('facultyDescriptionStat').textContent = faculty.filter(function (member) {
            return member.description.trim() !== '';
        }).length.toLocaleString();
    }

    function loadFaculty() {
        if (!facultyTableBody) return;
        const filtered = getFilteredFaculty();
        const pages = Math.max(1, Math.ceil(filtered.length / facultyPerPage));
        facultyPage = Math.min(facultyPage, pages);
        const start = (facultyPage - 1) * facultyPerPage;
        const visible = filtered.slice(start, start + facultyPerPage);

        facultyTableBody.innerHTML = visible.map(function (member) {
            return `<tr data-faculty-id="${escapeHtml(member.id)}">
                <td><div class="flex items-center gap-2.5"><span class="admin-avatar">${escapeHtml(member.initials)}</span><span><strong>${escapeHtml(member.name)}</strong><small>${escapeHtml(member.description || 'Academic faculty')}</small></span></div></td>
                <td><strong class="admin-id">${escapeHtml(member.code)}</strong></td>
                <td>${escapeHtml(member.dean || '—')}</td>
                <td><span>${escapeHtml(member.email || '—')}</span><small>${escapeHtml(member.phone || '')}</small></td>
                <td><span class="admin-status ${statusClass(member.status)}">${escapeHtml(member.status)}</span></td>
                <td><div class="faculty-row-action-wrap"><button class="admin-row-action faculty-row-action" type="button" data-faculty-id="${escapeHtml(member.id)}" aria-expanded="false">•••</button><div class="faculty-action-menu hidden" role="menu"><button type="button" data-action="view" role="menuitem">View Faculty</button><button type="button" data-action="edit" role="menuitem">Edit Faculty</button><button type="button" data-action="deactivate" role="menuitem" class="is-danger" ${member.status === 'Inactive' ? 'disabled' : ''}>${member.status === 'Inactive' ? 'Already Inactive' : 'Mark Inactive'}</button></div></div></td>
            </tr>`;
        }).join('');

        if (filtered.length === 0) {
            facultyTableBody.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-[#89949b]">No faculties found. Add a faculty such as Business or Engineering.</td></tr>';
        }

        if (facultyResultCount) {
            facultyResultCount.textContent = filtered.length === 0
                ? 'No faculties found'
                : `Showing ${start + 1}–${Math.min(start + facultyPerPage, filtered.length)} of ${filtered.length} faculty members`;
        }

        if (facultyPagination) {
            facultyPagination.innerHTML = '';
            const addButton = function (label, page, active, disabled) {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = label;
                button.disabled = !!disabled;
                if (active) button.className = 'is-active';
                button.addEventListener('click', function () {
                    facultyPage = page;
                    loadFaculty();
                });
                facultyPagination.appendChild(button);
            };
            if (filtered.length > 0) {
                addButton('←', facultyPage - 1, false, facultyPage === 1);
                for (let page = 1; page <= pages; page += 1) addButton(String(page), page, page === facultyPage, false);
                addButton('→', facultyPage + 1, false, facultyPage === pages);
            }
        }
        updateFacultyStats();
    }

    function filterFaculty() {
        facultyPage = 1;
        loadFaculty();
    }

    [facultySearch, headerFacultySearch, facultyStatusFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', filterFaculty);
    });

    if (facultySearch && headerFacultySearch) {
        headerFacultySearch.addEventListener('input', function () { facultySearch.value = headerFacultySearch.value; });
        facultySearch.addEventListener('input', function () { headerFacultySearch.value = facultySearch.value; });
    }
    if (clearFacultyFilters) {
        clearFacultyFilters.addEventListener('click', function () {
            if (facultySearch) facultySearch.value = '';
            if (headerFacultySearch) headerFacultySearch.value = '';
            if (facultyStatusFilter) facultyStatusFilter.value = '';
            filterFaculty();
        });
    }
    if (facultyTableBody) loadFaculty();

    const courseSearch = document.getElementById('courseTableSearch');
    const headerCourseSearch = document.getElementById('headerCourseSearch');
    const courseDepartmentFilter = document.getElementById('departmentFilter');
    const courseStatusFilter = document.getElementById('courseStatusFilter');
    const courseLecturerFilter = document.getElementById('courseLecturerFilter');
    const clearCourseFilters = document.getElementById('clearCourseFilters');
    const courseResultCount = document.getElementById('courseResultCount');
    const courseTableBody = document.getElementById('courseTableBody');
    const coursePagination = document.getElementById('coursePagination');
    let coursePage = 1;
    const coursePerPage = 8;
    let courses = [];
    let courseStats = null;

    function closeCourseMenus(exceptMenu) {
        document.querySelectorAll('.course-action-menu').forEach(function (menu) {
            if (menu !== exceptMenu) menu.classList.add('hidden');
        });
        document.querySelectorAll('.course-row-action').forEach(function (button) {
            if (button.nextElementSibling !== exceptMenu) button.setAttribute('aria-expanded', 'false');
        });
    }

    function getFilteredCourses() {
        const query = (headerCourseSearch?.value || courseSearch?.value || '').trim().toLowerCase();
        const department = courseDepartmentFilter?.value || '';
        const lecturer = courseLecturerFilter?.value || '';
        const status = courseStatusFilter?.value || '';
        return courses.filter(function (course) {
            const matchesSearch = !query || [course.title, course.code, course.department].join(' ').toLowerCase().includes(query);
            const matchesDepartment = !department || course.department === department;
            const matchesLecturer = !lecturer || course.lecturer === lecturer;
            const matchesStatus = !status || course.status === status;
            return matchesSearch && matchesDepartment && matchesLecturer && matchesStatus;
        });
    }

    function updateCourseStats() {
        if (!courseStats) return;
        document.getElementById('totalCourseStat').textContent = Number(courseStats.total_courses).toLocaleString();
        document.getElementById('activeCourseStat').textContent = Number(courseStats.active_courses).toLocaleString();
        document.getElementById('inactiveCourseStat').textContent = Number(courseStats.inactive_courses).toLocaleString();
        document.getElementById('totalEnrollmentStat').textContent = Number(courseStats.programme_students).toLocaleString();
    }

    function renderCourses() {
        if (!courseTableBody) return;
        const filtered = getFilteredCourses();
        const pages = Math.max(1, Math.ceil(filtered.length / coursePerPage));
        coursePage = Math.min(coursePage, pages);
        const start = (coursePage - 1) * coursePerPage;
        const visible = filtered.slice(start, start + coursePerPage);

        courseTableBody.innerHTML = visible.map(function (course) {
            return `<tr data-course-code="${escapeHtml(course.code)}">
                <td><div class="flex items-center gap-2.5"><span class="admin-course-icon">${escapeHtml(course.code.slice(0, 2))}</span><span><strong>${escapeHtml(course.title)}</strong><small>${escapeHtml(course.academicPeriods || course.duration)}</small></span></div></td>
                <td><strong class="admin-id">${escapeHtml(course.code)}</strong></td><td>${escapeHtml(course.department || '—')}</td><td>${escapeHtml(course.lecturer || '—')}</td><td>${Number(course.students) || 0}</td><td>${Number(course.credits) || 0}</td>
                <td><span class="admin-status ${statusClass(course.status)}">${escapeHtml(course.status)}</span></td>
                <td><div class="course-row-action-wrap"><button class="admin-row-action course-row-action" type="button" data-course-code="${escapeHtml(course.code)}" aria-expanded="false">•••</button><div class="course-action-menu hidden" role="menu"><button type="button" data-action="view" role="menuitem">View Course</button><button type="button" data-action="edit" role="menuitem">Edit Course</button><button type="button" data-action="delete" role="menuitem" class="is-danger">Delete Course</button></div></div></td>
            </tr>`;
        }).join('');

        if (courseResultCount) {
            courseResultCount.textContent = filtered.length === 0
                ? 'No courses found'
                : `Showing ${start + 1}–${Math.min(start + coursePerPage, filtered.length)} of ${filtered.length} courses`;
        }

        if (coursePagination) {
            coursePagination.innerHTML = '';
            const addButton = function (label, page, active, disabled) {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = label;
                button.disabled = !!disabled;
                if (active) button.className = 'is-active';
                button.addEventListener('click', function () { coursePage = page; renderCourses(); });
                coursePagination.appendChild(button);
            };
            addButton('←', coursePage - 1, false, coursePage === 1);
            for (let page = 1; page <= pages; page += 1) addButton(String(page), page, page === coursePage, false);
            addButton('→', coursePage + 1, false, coursePage === pages);
        }

        updateCourseStats();
    }

    function setCourseFilterOptions(select, label, values) {
        if (!select) return;
        const selected = select.value;
        select.replaceChildren(new Option(label, ''));
        values.forEach(function (value) {
            select.add(new Option(value, value));
        });
        select.value = values.includes(selected) ? selected : '';
    }

    function setCourseFormOptions(select, label, options) {
        if (!select) return;
        const selected = select.value;
        select.replaceChildren(new Option(label, ''));
        options.forEach(function (option) {
            select.add(new Option(option.name, String(option.id)));
        });
        select.value = options.some(function (option) { return String(option.id) === selected; }) ? selected : '';
    }

    async function loadCourses() {
        if (!courseTableBody) return;
        courseTableBody.innerHTML = '<tr><td colspan="8" class="py-8 text-center text-[#7d8993]">Loading courses…</td></tr>';
        try {
            const response = await fetch('process/course-list-process.php', {
                method: 'GET',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            if (!response.ok || !result.success || !Array.isArray(result.courses) ||
                !Array.isArray(result.departments) || !Array.isArray(result.statuses) || !result.stats ||
                !Array.isArray(result.department_options) || !Array.isArray(result.status_options) ||
                !Array.isArray(result.lecturers)) {
                throw new Error(result.message || 'Course records could not be loaded.');
            }

            courses = result.courses;
            courseStats = result.stats;
            setCourseFilterOptions(courseDepartmentFilter, 'All departments', result.departments);
            setCourseFilterOptions(courseStatusFilter, 'All statuses', result.statuses);
            const lecturers = [...new Set(courses.map(function (course) { return course.lecturer; }).filter(Boolean))].sort();
            setCourseFilterOptions(courseLecturerFilter, 'All lecturers', lecturers);
            setCourseFormOptions(courseForm?.elements.department_id, 'Select department', result.department_options);
            setCourseFormOptions(courseForm?.elements.lecturer_id, 'Select lecturer', result.lecturers);
            setCourseFormOptions(courseForm?.elements.status_id, 'Select status', result.status_options);
            renderCourses();
        } catch (error) {
            console.error('Course dashboard load failed:', error);
            courseTableBody.innerHTML = '<tr><td colspan="8" class="py-8 text-center text-[#a33b43]">Courses could not be loaded. Refresh the page to try again.</td></tr>';
            if (courseResultCount) courseResultCount.textContent = 'Course data is unavailable';
        }
    }

    function filterCourses() {
        coursePage = 1;
        renderCourses();
    }

    [courseSearch, headerCourseSearch, courseDepartmentFilter, courseStatusFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', filterCourses);
    });
    if (courseLecturerFilter) courseLecturerFilter.addEventListener('change', filterCourses);

    if (courseSearch && headerCourseSearch) {
        headerCourseSearch.addEventListener('input', function () { courseSearch.value = headerCourseSearch.value; });
        courseSearch.addEventListener('input', function () { headerCourseSearch.value = courseSearch.value; });
    }
    if (clearCourseFilters) {
        clearCourseFilters.addEventListener('click', function () {
            if (courseSearch) courseSearch.value = '';
            if (headerCourseSearch) headerCourseSearch.value = '';
            if (courseDepartmentFilter) courseDepartmentFilter.value = '';
            if (courseStatusFilter) courseStatusFilter.value = '';
            if (courseLecturerFilter) courseLecturerFilter.value = '';
            filterCourses();
        });
    }
    if (courseTableBody) loadCourses();

    const attendanceSearch = document.getElementById('attendanceTableSearch');
    const headerAttendanceSearch = document.getElementById('headerAttendanceSearch');
    const attendanceStatusFilter = document.getElementById('attendanceStatusFilter');
    const attendanceRegisterFilter = document.getElementById('attendanceRegisterFilter');
    const attendanceDateFilter = document.getElementById('attendanceDateFilter');
    const attendanceCourseSelect = document.getElementById('attendanceCourseSelect');
    const attendanceCoursePreview = document.getElementById('attendanceCoursePreview');
    const startAttendanceForm = document.getElementById('startAttendanceForm');
    const startAttendanceButton = document.getElementById('startAttendanceButton');
    const attendanceFormFeedback = document.getElementById('attendanceFormFeedback');
    const attendanceFormModal = document.getElementById('attendanceFormModal');
    const attendanceLiveSession = document.getElementById('attendanceLiveSession');
    const attendanceSessionStatus = document.getElementById('attendanceSessionStatus');
    const attendanceTimer = document.getElementById('attendanceTimer');
    const liveAttendanceTitle = document.getElementById('liveAttendanceTitle');
    const liveAttendanceMeta = document.getElementById('liveAttendanceMeta');
    const liveAttendanceRows = document.getElementById('liveAttendanceRows');
    const liveMarkedCount = document.getElementById('liveMarkedCount');
    const endAttendanceButton = document.getElementById('endAttendanceButton');
    const clearAttendanceFilters = document.getElementById('clearAttendanceFilters');
    const attendanceResultCount = document.getElementById('attendanceResultCount');
    const attendanceTableBody = document.getElementById('attendanceTableBody');
    const attendancePagination = document.getElementById('attendancePagination');
    let attendancePage = 1;
    const attendancePerPage = 8;
    let attendanceRecords = [];
    let attendanceStudents = [];
    let attendanceOfferings = [];
    let attendanceActiveRegister = null;
    let attendanceEnding = false;
    let attendanceEndsAt = 0;
    let attendanceTimerId = null;
    let attendanceLoadVersion = 0;

    function getFilteredAttendance() {
        const query = (headerAttendanceSearch?.value || attendanceSearch?.value || '').trim().toLowerCase();
        const registerId = attendanceRegisterFilter?.value || '';
        const date = attendanceDateFilter?.value || '';
        const status = attendanceStatusFilter?.value || '';
        return attendanceRecords.filter(function (record) {
            const matchesSearch = !query || [record.student, record.studentId, record.registerId, record.course].join(' ').toLowerCase().includes(query);
            const matchesRegister = !registerId || String(record.registerId) === registerId;
            const matchesDate = !date || record.date === date;
            const matchesStatus = !status || record.status === status;
            return matchesSearch && matchesRegister && matchesDate && matchesStatus;
        });
    }

    function setAttendanceCourseOptions(selectedOfferingId) {
        if (!attendanceCourseSelect) return;
        const selected = attendanceActiveRegister
            ? String(attendanceActiveRegister.offeringId)
            : String(selectedOfferingId || attendanceCourseSelect.value || '');
        attendanceCourseSelect.innerHTML = '<option value="">Select course</option>' +
            attendanceOfferings.map(function (offering) {
                return '<option value="' + escapeHtml(offering.id) + '">' + escapeHtml(offering.label) + '</option>';
            }).join('');
        if (attendanceOfferings.some(function (offering) { return String(offering.id) === selected; })) {
            attendanceCourseSelect.value = selected;
        }
        attendanceCourseSelect.disabled = Boolean(attendanceActiveRegister);
        const offering = attendanceOfferings.find(function (item) {
            return String(item.id) === attendanceCourseSelect.value;
        });
        if (attendanceCoursePreview) {
            attendanceCoursePreview.textContent = offering
                ? offering.programme + ' · ' + attendanceStudents.length + ' active programme students. Session duration: 30 minutes.'
                : 'No course offerings are available for attendance.';
        }
        if (startAttendanceButton) {
            startAttendanceButton.disabled = Boolean(attendanceActiveRegister) || !offering;
        }
        if (markAttendanceButton) {
            markAttendanceButton.disabled = Boolean(attendanceActiveRegister);
            markAttendanceButton.textContent = attendanceActiveRegister ? 'Attendance Active' : 'Start Attendance';
        }
        if (attendanceSessionStatus) {
            attendanceSessionStatus.innerHTML = attendanceActiveRegister
                ? '<i class="size-2 rounded-full bg-[#397050]"></i> Attendance active'
                : '<i class="size-2 rounded-full bg-[#9aa6ac]"></i> Attendance not started';
        }
    }

    function renderLiveAttendance() {
        if (!attendanceLiveSession) return;
        if (!attendanceActiveRegister) {
            attendanceLiveSession.classList.add('hidden');
            if (attendanceTimerId) window.clearInterval(attendanceTimerId);
            attendanceTimerId = null;
            setAttendanceCourseOptions();
            return;
        }

        const offering = attendanceOfferings.find(function (item) {
            return Number(item.id) === Number(attendanceActiveRegister.offeringId);
        });
        attendanceLiveSession.classList.remove('hidden');
        if (liveAttendanceTitle) liveAttendanceTitle.textContent = offering ? offering.course : 'Attendance session';
        if (liveAttendanceMeta) {
            liveAttendanceMeta.textContent = (offering ? offering.programme + ' / ' + offering.academicPeriod : '')
                + ' · Register #' + attendanceActiveRegister.id + ' · Started ' + attendanceActiveRegister.openedAt;
        }

        const markedStudents = new Set(attendanceRecords
            .filter(function (record) { return Number(record.registerId) === Number(attendanceActiveRegister.id); })
            .map(function (record) { return Number(record.studentProfileId); }));
        const markedCount = markedStudents.size;
        if (liveMarkedCount) liveMarkedCount.textContent = markedCount + ' / ' + attendanceStudents.length + ' marked';
        if (liveAttendanceRows) {
            liveAttendanceRows.innerHTML = attendanceStudents.length
                ? attendanceStudents.map(function (student) {
                    const record = attendanceRecords.find(function (item) {
                        return Number(item.registerId) === Number(attendanceActiveRegister.id) &&
                            Number(item.studentProfileId) === Number(student.id);
                    });
                    return '<tr>' +
                        '<td><strong>' + escapeHtml(student.name) + '</strong></td>' +
                        '<td><strong class="admin-id">' + escapeHtml(student.studentNumber) + '</strong></td>' +
                        '<td><select class="attendance-mark-status h-9 rounded-lg border border-[#d6dee4] bg-white px-2 text-[9px]" data-attendance-status="' + escapeHtml(student.id) + '" aria-label="Attendance status for ' + escapeHtml(student.name) + '">' +
                        '<option value="">Select status</option>' +
                        ['Present', 'Absent', 'Late'].map(function (status) {
                            return '<option' + (record && record.status === status ? ' selected' : '') + '>' + status + '</option>';
                        }).join('') +
                        '</select></td>' +
                        '<td><button type="button" class="admin-outline-button px-3" data-mark-student="' + escapeHtml(student.id) + '"' +
                        (record ? '' : ' disabled') + '>' +
                        (record ? 'Update' : 'Mark') + '</button></td>' +
                        '</tr>';
                }).join('')
                : '<tr><td colspan="4" class="px-4 py-6 text-center text-[10px] text-[#89949b]">No active students are attached to this course programme.</td></tr>';
        }

        setAttendanceCourseOptions(attendanceActiveRegister.offeringId);
        startAttendanceTimer();
    }

    function startAttendanceTimer() {
        if (attendanceTimerId) window.clearInterval(attendanceTimerId);
        attendanceEndsAt = Date.now() + Math.max(0, Number(attendanceActiveRegister.remainingSeconds) || 0) * 1000;
        const updateTimer = function () {
            const remaining = Math.max(0, Math.ceil((attendanceEndsAt - Date.now()) / 1000));
            const minutes = Math.floor(remaining / 60);
            const seconds = remaining % 60;
            if (attendanceTimer) {
                attendanceTimer.textContent = String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0') + ' remaining';
            }
            if (remaining === 0) {
                window.clearInterval(attendanceTimerId);
                attendanceTimerId = null;
                endAttendanceSession(true);
            }
        };
        updateTimer();
        if (attendanceActiveRegister && !attendanceTimerId) {
            attendanceTimerId = window.setInterval(updateTimer, 1000);
        }
    }

    function updateAttendanceStats() {
        const present = attendanceRecords.filter(function (record) { return record.status === 'Present'; }).length;
        const absent = attendanceRecords.filter(function (record) { return record.status === 'Absent'; }).length;
        const late = attendanceRecords.filter(function (record) { return record.status === 'Late'; }).length;
        const statusTotal = present + absent + late;
        const attendance = attendanceRecords.length ? ((present + late) / attendanceRecords.length * 100).toFixed(1) : '0.0';
        const presentPercentage = statusTotal ? (present / statusTotal * 100).toFixed(1) : '0.0';
        document.getElementById('totalAttendanceStat').textContent = attendanceRecords.length.toLocaleString();
        document.getElementById('presentAttendanceStat').textContent = present.toLocaleString();
        document.getElementById('absentLateAttendanceStat').textContent = absent + ' / ' + late;
        document.getElementById('overallAttendanceStat').textContent = attendance + '%';
        const presentLegend = document.getElementById('attendancePresentLegend');
        const absentLegend = document.getElementById('attendanceAbsentLegend');
        const lateLegend = document.getElementById('attendanceLateLegend');
        const donutPercent = document.getElementById('attendanceDonutPercent');
        if (presentLegend) presentLegend.textContent = present;
        if (absentLegend) absentLegend.textContent = absent;
        if (lateLegend) lateLegend.textContent = late;
        if (donutPercent) donutPercent.textContent = presentPercentage + '%';
        const donut = document.getElementById('attendanceDonut');
        if (donut) {
            const presentStop = statusTotal ? present / statusTotal * 100 : 0;
            const absentStop = statusTotal ? (present + absent) / statusTotal * 100 : 0;
            donut.style.setProperty('--attendance-present-stop', presentStop + '%');
            donut.style.setProperty('--attendance-absent-stop', absentStop + '%');
            donut.classList.toggle('is-empty', statusTotal === 0);
            donut.setAttribute(
                'aria-label',
                'Attendance status distribution: ' + present + ' present, ' + absent + ' absent, ' + late + ' late.'
            );
        }

        const summary = document.getElementById('attendanceRegisterSummary');
        if (summary) {
            const registerIds = [...new Set(attendanceRecords.map(function (record) { return record.registerId; }))];
            const registerSummary = registerIds.map(function (registerId) {
                const records = attendanceRecords.filter(function (record) { return record.registerId === registerId; });
                const attended = records.filter(function (record) { return record.status === 'Present' || record.status === 'Late'; }).length;
                const percent = records.length ? Math.round(attended / records.length * 100) : 0;
                return '<div class="flex justify-between gap-2"><span>Register #' + escapeHtml(registerId) + ' · ' + records.length + ' marks</span><strong>' + percent + '%</strong></div>';
            }).join('');
            summary.innerHTML = '<p class="mb-1 text-[8px] font-bold tracking-[.35px] text-[#89949b]">ATTENDANCE BY REGISTER</p>' +
                (registerSummary || '<p class="text-[9px] text-[#89949b]">No attendance marks yet.</p>');
        }
    }

    function loadAttendance() {
        if (!attendanceTableBody) return;
        const filtered = getFilteredAttendance();
        const pages = Math.max(1, Math.ceil(filtered.length / attendancePerPage));
        attendancePage = Math.min(attendancePage, pages);
        const start = (attendancePage - 1) * attendancePerPage;
        const visible = filtered.slice(start, start + attendancePerPage);
        attendanceTableBody.innerHTML = visible.length
            ? visible.map(function (record) {
                const initials = record.student.split(' ').map(function (part) { return part[0]; }).join('').slice(0, 2);
                return `<tr>
                    <td><div class="flex items-center gap-2.5"><span class="admin-avatar">${escapeHtml(initials)}</span><span><strong>${escapeHtml(record.student)}</strong></span></div></td>
                    <td><strong class="admin-id">${escapeHtml(record.studentId)}</strong></td>
                    <td><strong>${escapeHtml(record.course || 'Register #' + record.registerId)}</strong></td>
                    <td>${escapeHtml(record.openedAt || '—')}</td>
                    <td><span class="admin-status ${statusClass(record.status)}">${escapeHtml(record.status || 'Unmarked')}</span></td>
                </tr>`;
            }).join('')
            : '<tr><td colspan="5" class="px-4 py-6 text-center text-[10px] text-[#89949b]">No attendance marks found.</td></tr>';
        if (attendanceResultCount) {
            attendanceResultCount.textContent = filtered.length === 0
                ? 'No attendance records found'
                : `Showing ${start + 1}–${Math.min(start + attendancePerPage, filtered.length)} of ${filtered.length} records`;
        }
        if (attendancePagination) {
            attendancePagination.innerHTML = '';
            const addButton = function (label, page, active, disabled) {
                const button = document.createElement('button');
                button.type = 'button'; button.textContent = label; button.disabled = !!disabled;
                if (active) button.className = 'is-active';
                button.addEventListener('click', function () { attendancePage = page; loadAttendance(); });
                attendancePagination.appendChild(button);
            };
            addButton('←', attendancePage - 1, false, attendancePage === 1);
            for (let page = 1; page <= pages; page += 1) addButton(String(page), page, page === attendancePage, false);
            addButton('→', attendancePage + 1, false, attendancePage === pages);
        }
        updateAttendanceStats();
    }

    async function loadAttendanceData(offeringId) {
        if (!attendanceTableBody) return false;
        const requestVersion = ++attendanceLoadVersion;
        try {
            const query = offeringId ? '?offering_id=' + encodeURIComponent(offeringId) : '';
            const response = await fetch('process/attendance-process.php' + query, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            if (requestVersion !== attendanceLoadVersion) return false;
            if (!response.ok || !result.success || !Array.isArray(result.students) ||
                !Array.isArray(result.offerings) || !Array.isArray(result.records) ||
                !Object.prototype.hasOwnProperty.call(result, 'activeRegister')) {
                throw new Error(result.message || 'Attendance data could not be loaded.');
            }
            attendanceStudents = result.students;
            attendanceOfferings = result.offerings;
            attendanceRecords = result.records;
            attendanceActiveRegister = result.activeRegister;
            setAttendanceCourseOptions(result.selectedOfferingId);
            renderLiveAttendance();
            loadAttendance();
            return true;
        } catch (error) {
            if (requestVersion !== attendanceLoadVersion) return false;
            console.error('Attendance load failed:', error);
            attendanceTableBody.innerHTML = '<tr><td colspan="5" class="px-4 py-6 text-center text-[10px] text-[#a94f55]">Attendance data could not be loaded. Refresh the page to try again.</td></tr>';
            if (attendanceResultCount) attendanceResultCount.textContent = error.message || 'Attendance data could not be loaded.';
            return false;
        }
    }

    function filterAttendance() {
        attendancePage = 1;
        loadAttendance();
    }

    [attendanceSearch, headerAttendanceSearch, attendanceStatusFilter, attendanceRegisterFilter, attendanceDateFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' || control.tagName === 'INPUT' && control.type === 'date' ? 'change' : 'input', filterAttendance);
    });
    if (attendanceSearch && headerAttendanceSearch) {
        headerAttendanceSearch.addEventListener('input', function () { attendanceSearch.value = headerAttendanceSearch.value; });
        attendanceSearch.addEventListener('input', function () { headerAttendanceSearch.value = attendanceSearch.value; });
    }
    if (clearAttendanceFilters) {
        clearAttendanceFilters.addEventListener('click', function () {
            if (attendanceSearch) attendanceSearch.value = '';
            if (headerAttendanceSearch) headerAttendanceSearch.value = '';
            if (attendanceStatusFilter) attendanceStatusFilter.value = '';
            if (attendanceRegisterFilter) attendanceRegisterFilter.value = '';
            if (attendanceDateFilter) attendanceDateFilter.value = '';
            filterAttendance();
        });
    }

    if (!document.body.classList.contains('admin-examinations-page')) {
    const examSearch = document.getElementById('examTableSearch');
    const headerExamSearch = document.getElementById('headerExamSearch');
    const examStatusFilter = document.getElementById('examStatusFilter');
    const clearExamFilters = document.getElementById('clearExamFilters');
    const examResultCount = document.getElementById('examResultCount');
    const examTableBody = document.getElementById('examTableBody');
    const examCalendarGrid = document.getElementById('examCalendarGrid');
    const examCalendarTitle = document.getElementById('examCalendarTitle');
    let examCalendarDate = new Date(2026, 10, 1);
    let selectedExamId = '';

    let exams = [
        { id:'EX-2001', code:'MGT401', title:'Management Theory', course:'Management Theory & Organizational Behavior', date:'2026-11-23', start:'09:00', end:'12:00', venue:'Hall A', invigilator:'Dr. Alice Varrow', candidates:286, maxMarks:100, examType:'Written', status:'Scheduled', description:'Management theory and organizational behavior examination.' },
        { id:'EX-2002', code:'ECON202', title:'Macroeconomic Analysis', course:'Macroeconomic Analysis', date:'2026-11-24', start:'09:00', end:'12:00', venue:'Hall B', invigilator:'Prof. Robert Henderson', candidates:218, maxMarks:100, examType:'Written', status:'Scheduled', description:'Macroeconomic policy and analysis examination.' },
        { id:'EX-2003', code:'FIN201', title:'Corporate Finance & Risk', course:'Corporate Finance & Risk', date:'2026-11-25', start:'13:00', end:'16:00', venue:'Exam Centre 1', invigilator:'Dr. Michael Chan', candidates:192, maxMarks:100, examType:'Written', status:'Ready', description:'Corporate finance and risk assessment.' },
        { id:'EX-2004', code:'LEAD305', title:'Leadership Development', course:'Leadership Development', date:'2026-11-26', start:'09:00', end:'12:00', venue:'Hall C', invigilator:'Dr. Marcus Thorne', candidates:164, maxMarks:100, examType:'Open Book', status:'Ready', description:'Leadership theory and applied scenario examination.' },
        { id:'EX-2005', code:'MCS102', title:'Mathematics for Computer Science', course:'Mathematics for Computer Science', date:'2026-11-27', start:'09:00', end:'12:00', venue:'Lab Examination Hall', invigilator:'Prof. Sarah Jenkins', candidates:173, maxMarks:100, examType:'Practical', status:'Draft', description:'Discrete mathematics and computing practical exam.' },
        { id:'EX-2006', code:'COMM110', title:'Business Communication', course:'Business Communication', date:'2026-11-20', start:'13:00', end:'15:00', venue:'Room 205', invigilator:'Emma Thompson', candidates:248, maxMarks:100, examType:'Written', status:'Completed', description:'Business communication examination.' }
    ];

    const studentResultSamples = [
        { name:'Amaya Mitchell', id:'ST-2846', marks:82, status:'Pass' },
        { name:'Daniel Roberts', id:'ST-2845', marks:58, status:'Pass' },
        { name:'Sophie Nguyen', id:'ST-2844', marks:91, status:'Pass' },
        { name:'James Lewis', id:'ST-2843', marks:44, status:'Fail' }
    ];
    let examResults = {};

    function examDateFromKey(key) {
        const parts = key.split('-').map(Number);
        return new Date(parts[0], parts[1] - 1, parts[2]);
    }

    function examKey(date) {
        return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
    }

    function closeExamMenus(exceptMenu) {
        document.querySelectorAll('.exam-action-menu').forEach(function (menu) {
            if (menu !== exceptMenu) menu.classList.add('hidden');
        });
        document.querySelectorAll('.exam-row-action').forEach(function (button) {
            if (button.nextElementSibling !== exceptMenu) button.setAttribute('aria-expanded', 'false');
        });
    }

    function getFilteredExams() {
        const query = (headerExamSearch?.value || examSearch?.value || '').trim().toLowerCase();
        const status = examStatusFilter?.value || '';
        return exams.filter(function (exam) {
            const matchesSearch = !query || [exam.title, exam.code, exam.course].join(' ').toLowerCase().includes(query);
            const matchesStatus = !status || exam.status === status;
            return matchesSearch && matchesStatus;
        });
    }

    function updateExamStats() {
        const nowKey = '2026-11-24';
        const upcoming = exams.filter(function (exam) { return exam.date >= nowKey && exam.status !== 'Completed' && exam.status !== 'Draft'; }).length;
        const ready = exams.filter(function (exam) { return exam.status === 'Ready' || exam.status === 'Completed'; }).length;
        const candidates = exams.reduce(function (total, exam) { return total + Number(exam.candidates || 0); }, 0);
        const drafts = exams.filter(function (exam) { return exam.status === 'Draft'; }).length;
        document.getElementById('upcomingExamStat').textContent = upcoming;
        document.getElementById('readyExamStat').textContent = ready;
        document.getElementById('examCandidatesStat').textContent = candidates.toLocaleString();
        document.getElementById('draftExamStat').textContent = drafts;
    }

    function examGrade(marks, maxMarks) {
        const percentage = maxMarks ? marks / maxMarks * 100 : 0;
        if (percentage >= 70) return 'A';
        if (percentage >= 60) return 'B';
        if (percentage >= 50) return 'C';
        if (percentage >= 40) return 'D';
        return 'F';
    }

    function renderExamNextCard() {
        const nowKey = '2026-11-24';
        const upcoming = exams.filter(function (exam) { return exam.date >= nowKey && exam.status !== 'Completed' && exam.status !== 'Cancelled'; }).sort(function (a, b) {
            return (a.date + ' ' + a.start).localeCompare(b.date + ' ' + b.start);
        });
        const exam = upcoming[0];
        const dateText = document.getElementById('nextExamDateText');
        const card = document.getElementById('nextExamCard');
        const button = document.getElementById('viewNextExam');
        if (!exam) {
            if (dateText) dateText.textContent = 'No upcoming examinations';
            if (card) card.innerHTML = '<p class="text-[9px] text-[#89949b]">No examinations are scheduled.</p>';
            if (button) button.disabled = true;
            return;
        }
        const date = examDateFromKey(exam.date);
        if (dateText) dateText.textContent = date.toLocaleDateString('en-US', { weekday:'long', month:'long', day:'numeric' });
        if (card) card.innerHTML =
            '<div class="admin-event-date"><small>' + date.toLocaleDateString('en-US', { month:'short' }).toUpperCase() + '</small><strong>' + date.getDate() + '</strong></div>' +
            '<div><h4 class="text-[11px] font-semibold">' + escapeHtml(exam.title) + '</h4><p class="mt-1 text-[9px] leading-[1.5] text-[#89949b]">' +
            escapeHtml(exam.start + ' - ' + exam.end + ' • ' + exam.venue) + '<br>' +
            escapeHtml(exam.candidates + ' candidates • ' + exam.invigilator) + '</p></div>';
        if (button) {
            button.disabled = false;
            button.dataset.examId = exam.id;
        }
    }

    function renderExamCalendar() {
        if (!examCalendarGrid) return;
        examCalendarTitle.textContent = examCalendarDate.toLocaleDateString('en-US', { month:'long', year:'numeric' });
        const year = examCalendarDate.getFullYear();
        const month = examCalendarDate.getMonth();
        const first = new Date(year, month, 1);
        const gridStart = new Date(year, month, 1 - first.getDay());
        examCalendarGrid.querySelectorAll('.admin-calendar-day').forEach(function (day) { day.remove(); });
        const todayKey = '2026-11-24';
        for (let index = 0; index < 42; index += 1) {
            const date = new Date(gridStart);
            date.setDate(gridStart.getDate() + index);
            const key = examKey(date);
            const isCurrent = date.getMonth() === month;
            const hasExam = exams.some(function (exam) { return exam.date === key; });
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'admin-calendar-day';
            if (!isCurrent) button.classList.add('is-muted');
            if (hasExam) button.classList.add('has-exam');
            if (key === todayKey) button.classList.add('is-today');
            button.textContent = String(date.getDate());
            button.dataset.date = key;
            button.addEventListener('click', function () {
                if (!isCurrent) return;
                examStatusFilter.value = '';
                examSearch.value = '';
                headerExamSearch.value = '';
                renderExamTable(exams.filter(function (exam) { return exam.date === key; }));
            });
            examCalendarGrid.appendChild(button);
        }
    }

    function renderExamTable(filteredOverride) {
        if (!examTableBody) return;
        const filtered = filteredOverride || getFilteredExams();
        examTableBody.innerHTML = filtered.map(function (exam) {
            const date = examDateFromKey(exam.date);
            return '<tr data-exam-id="' + escapeHtml(exam.id) + '">' +
                '<td><div class="flex items-center gap-2.5"><span class="admin-course-icon">' + escapeHtml(exam.code.slice(0, 2)) + '</span><span><strong>' + escapeHtml(exam.title) + '</strong><small>' + escapeHtml(exam.code) + '</small></span></div></td>' +
                '<td><strong class="block text-[10px] text-[#59666f]">' + date.toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' }) + '</strong><small class="mt-1 block text-[8px] text-[#99a2a7]">' + date.toLocaleDateString('en-US', { weekday:'long' }) + '</small></td>' +
                '<td><strong class="block text-[10px] text-[#59666f]">' + escapeHtml(exam.start + ' - ' + exam.end) + '</strong><small class="mt-1 block text-[8px] text-[#99a2a7]">' + escapeHtml(exam.venue) + '</small></td>' +
                '<td>' + exam.candidates + '</td><td>' + escapeHtml(exam.invigilator) + '</td>' +
                '<td><span class="admin-status ' + statusClass(exam.status) + '">' + escapeHtml(exam.status) + '</span></td>' +
                '<td><div class="exam-row-action-wrap"><button class="admin-row-action exam-row-action" type="button" data-exam-id="' + escapeHtml(exam.id) + '" aria-expanded="false">•••</button>' +
                '<div class="exam-action-menu hidden" role="menu"><button type="button" data-action="view" role="menuitem">View Details</button><button type="button" data-action="edit" role="menuitem">Edit Examination</button><button type="button" data-action="reschedule" role="menuitem">Reschedule</button><button type="button" data-action="results" role="menuitem">Manage Results</button><button type="button" data-action="delete" role="menuitem" class="is-danger">Delete Examination</button></div></div></td></tr>';
        }).join('');
        if (examResultCount) {
            examResultCount.textContent = filtered.length ? 'Showing ' + filtered.length + ' examination' + (filtered.length === 1 ? '' : 's') : 'No examinations found';
        }
        updateExamStats();
        renderExamNextCard();
        renderExamCalendar();
    }

    function filterExams() {
        renderExamTable();
    }

    [examSearch, headerExamSearch, examStatusFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', filterExams);
    });
    if (examSearch && headerExamSearch) {
        headerExamSearch.addEventListener('input', function () { examSearch.value = headerExamSearch.value; });
        examSearch.addEventListener('input', function () { headerExamSearch.value = examSearch.value; });
    }
    if (clearExamFilters) {
        clearExamFilters.addEventListener('click', function () {
            if (examSearch) examSearch.value = '';
            if (headerExamSearch) headerExamSearch.value = '';
            if (examStatusFilter) examStatusFilter.value = '';
            filterExams();
        });
    }

    const examFormModal = document.getElementById('examFormModal');
    const examForm = document.getElementById('examForm');
    const examFormFeedback = document.getElementById('examFormFeedback');
    const examDetailsModal = document.getElementById('examDetailsModal');
    const examDetails = document.getElementById('examDetails');
    const examDeleteModal = document.getElementById('examDeleteModal');
    const examDeleteMessage = document.getElementById('examDeleteMessage');
    const examResultsModal = document.getElementById('examResultsModal');
    const examResultsBody = document.getElementById('examResultsBody');
    const examToast = document.getElementById('examToast');

    function openExamDialog(dialog) {
        if (!dialog) return;
        document.body.classList.add('modal-open');
        dialog.showModal();
    }
    function closeExamDialog(dialog) {
        if (!dialog) return;
        dialog.close();
        document.body.classList.remove('modal-open');
    }
    function showExamToast(message, isError) {
        if (!examToast) return;
        examToast.textContent = message;
        examToast.className = 'schedule-toast' + (isError ? ' is-error' : ' is-success');
        window.setTimeout(function () { examToast.className = 'schedule-toast hidden'; }, 3200);
    }
    function getExam(id) {
        return exams.find(function (exam) { return exam.id === id; }) || null;
    }
    function findExamConflict(candidate, excludedId) {
        return exams.find(function (exam) {
            if (excludedId && exam.id === excludedId) return false;
            if (exam.date !== candidate.date) return false;
            if (exam.venue !== candidate.venue && exam.invigilator !== candidate.invigilator) return false;
            return exam.start < candidate.end && candidate.start < exam.end &&
                (exam.venue === candidate.venue || exam.invigilator === candidate.invigilator);
        });
    }

    function populateExamForm(exam, reschedule) {
        if (!examForm) return;
        examForm.elements.exam_id.value = exam ? exam.id : '';
        examForm.elements.reschedule_mode.value = reschedule ? '1' : '0';
        examForm.elements.title.value = exam ? exam.title : '';
        examForm.elements.code.value = exam ? exam.code : '';
        examForm.elements.course.value = exam ? exam.course : '';
        examForm.elements.date.value = exam ? exam.date : '2026-11-24';
        examForm.elements.start.value = exam ? exam.start : '09:00';
        examForm.elements.end.value = exam ? exam.end : '12:00';
        examForm.elements.venue.value = exam ? exam.venue : '';
        examForm.elements.invigilator.value = exam ? exam.invigilator : '';
        examForm.elements.candidates.value = exam ? exam.candidates : '';
        examForm.elements.maxMarks.value = exam ? exam.maxMarks : 100;
        examForm.elements.examType.value = exam ? exam.examType : '';
        examForm.elements.status.value = exam ? exam.status : 'Scheduled';
        examForm.elements.description.value = exam ? exam.description : '';
    }

    document.getElementById('addExamButton')?.addEventListener('click', function () {
        populateExamForm(null, false);
        document.getElementById('examFormModalTitle').textContent = 'Schedule Examination';
        document.getElementById('examFormModalSubtitle').textContent = 'Create a new examination record.';
        document.getElementById('saveExam').textContent = 'Save Examination';
        examFormFeedback.textContent = '';
        openExamDialog(examFormModal);
    });
    document.getElementById('examFormModalClose')?.addEventListener('click', function () { closeExamDialog(examFormModal); });
    document.getElementById('cancelExamForm')?.addEventListener('click', function () { closeExamDialog(examFormModal); });
    document.getElementById('examDetailsClose')?.addEventListener('click', function () { closeExamDialog(examDetailsModal); });
    document.getElementById('closeExamDetails')?.addEventListener('click', function () { closeExamDialog(examDetailsModal); });
    document.getElementById('examDeleteClose')?.addEventListener('click', function () { closeExamDialog(examDeleteModal); });
    document.getElementById('cancelDeleteExam')?.addEventListener('click', function () { closeExamDialog(examDeleteModal); });
    document.getElementById('examResultsClose')?.addEventListener('click', function () { closeExamDialog(examResultsModal); });
    document.getElementById('closeExamResults')?.addEventListener('click', function () { closeExamDialog(examResultsModal); });

    [examFormModal, examDetailsModal, examDeleteModal, examResultsModal].forEach(function (dialog) {
        dialog?.addEventListener('click', function (event) {
            if (event.target === dialog) closeExamDialog(dialog);
        });
    });

    examForm?.addEventListener('submit', function (event) {
        event.preventDefault();
        if (!examForm.checkValidity()) {
            examForm.reportValidity();
            return;
        }
        const data = new FormData(examForm);
        if (String(data.get('end')) <= String(data.get('start'))) {
            examFormFeedback.textContent = 'End time must be after the start time.';
            examFormFeedback.className = 'schedule-feedback is-error';
            return;
        }
        const candidate = {
            id: String(data.get('exam_id') || ''),
            code: String(data.get('code')).trim().toUpperCase(),
            title: String(data.get('title')).trim(),
            course: String(data.get('course')).trim(),
            date: String(data.get('date')),
            start: String(data.get('start')),
            end: String(data.get('end')),
            venue: String(data.get('venue')).trim(),
            invigilator: String(data.get('invigilator')).trim(),
            candidates: Number(data.get('candidates')),
            maxMarks: Number(data.get('maxMarks')),
            examType: String(data.get('examType')),
            status: String(data.get('status')),
            description: String(data.get('description')).trim()
        };
        const duplicateCode = exams.find(function (exam) {
            return exam.code.toLowerCase() === candidate.code.toLowerCase() &&
                (!candidate.id || exam.id !== candidate.id);
        });
        if (duplicateCode) {
            examFormFeedback.textContent = 'That examination code is already in use.';
            examFormFeedback.className = 'schedule-feedback is-error';
            return;
        }
        const conflict = findExamConflict(candidate, candidate.id || null);
        if (conflict) {
            examFormFeedback.textContent = 'Scheduling conflict: ' + conflict.venue + ' or ' + conflict.invigilator + ' is already booked at that time.';
            examFormFeedback.className = 'schedule-feedback is-error';
            return;
        }
        if (candidate.id) {
            const existing = getExam(candidate.id);
            if (!existing) return;
            Object.assign(existing, candidate);
            showExamToast(String(data.get('reschedule_mode')) === '1' ? 'Examination rescheduled successfully.' : 'Examination updated successfully.', false);
        } else {
            candidate.id = 'EX-' + (2000 + exams.length + 1);
            exams.push(candidate);
            showExamToast('Examination scheduled successfully.', false);
        }
        closeExamDialog(examFormModal);
        renderExamTable();
    });

    document.addEventListener('click', function (event) {
        const rowButton = event.target.closest('.exam-row-action');
        if (rowButton) {
            event.stopPropagation();
            const menu = rowButton.nextElementSibling;
            const opening = menu?.classList.contains('hidden');
            closeExamMenus(opening ? menu : null);
            if (menu) {
                menu.classList.toggle('hidden', !opening);
                rowButton.setAttribute('aria-expanded', String(opening));
            }
            return;
        }

        const menuButton = event.target.closest('.exam-action-menu button');
        if (menuButton) {
            event.stopPropagation();
            const row = menuButton.closest('tr');
            const examId = row?.dataset.examId;
            const action = menuButton.dataset.action;
            closeExamMenus(null);
            if (!examId) return;
            const exam = getExam(examId);
            if (!exam) return;
            selectedExamId = examId;

            if (action === 'view') {
                examDetails.innerHTML = [
                    ['Exam Title', exam.title], ['Exam Code', exam.code], ['Course', exam.course],
                    ['Date', examDateFromKey(exam.date).toLocaleDateString('en-US', { month:'long', day:'numeric', year:'numeric' })],
                    ['Time', exam.start + ' - ' + exam.end], ['Venue', exam.venue], ['Invigilator', exam.invigilator],
                    ['Candidates', exam.candidates], ['Maximum Marks', exam.maxMarks], ['Exam Type', exam.examType],
                    ['Status', exam.status], ['Description', exam.description || '—']
                ].map(function (item) {
                    return '<div><span>' + escapeHtml(item[0]) + '</span><strong>' + escapeHtml(item[1]) + '</strong></div>';
                }).join('');
                openExamDialog(examDetailsModal);
            }

            if (action === 'edit' || action === 'reschedule') {
                populateExamForm(exam, action === 'reschedule');
                document.getElementById('examFormModalTitle').textContent = action === 'reschedule' ? 'Reschedule Examination' : 'Edit Examination';
                document.getElementById('examFormModalSubtitle').textContent = action === 'reschedule'
                    ? 'Choose a new date, time and venue.'
                    : 'Update the selected examination details.';
                document.getElementById('saveExam').textContent = action === 'reschedule' ? 'Apply Reschedule' : 'Save Changes';
                examFormFeedback.textContent = '';
                openExamDialog(examFormModal);
            }

            if (action === 'delete') {
                document.getElementById('examDeleteMessage').textContent = 'Delete "' + exam.title + '" (' + exam.code + ') scheduled for ' + exam.date + '?';
                openExamDialog(examDeleteModal);
            }

            if (action === 'results') openExamResults(exam);
            return;
        }
        closeExamMenus(null);
    });

    document.getElementById('confirmDeleteExam')?.addEventListener('click', function () {
        exams = exams.filter(function (exam) { return exam.id !== selectedExamId; });
        delete examResults[selectedExamId];
        closeExamDialog(examDeleteModal);
        showExamToast('Examination deleted successfully.', false);
        renderExamTable();
    });

    function openExamResults(exam) {
        if (!examResults[exam.id]) {
            examResults[exam.id] = studentResultSamples.map(function (student) {
                const marks = student.marks;
                return {
                    name:student.name,
                    id:student.id,
                    marks:marks,
                    grade:examGrade(marks, exam.maxMarks),
                    status:marks / exam.maxMarks * 100 >= 40 ? 'Pass' : 'Fail'
                };
            });
        }
        document.getElementById('examResultsSubtitle').textContent = exam.title + ' • Maximum marks: ' + exam.maxMarks;
        examResultsBody.innerHTML = examResults[exam.id].map(function (student, index) {
            return '<tr><td>' + escapeHtml(student.name) + '</td><td>' + escapeHtml(student.id) + '</td>' +
                '<td><input type="number" min="0" max="' + exam.maxMarks + '" value="' + student.marks + '" data-result-index="' + index + '" class="exam-mark-input"></td>' +
                '<td class="exam-grade">' + escapeHtml(student.grade) + '</td>' +
                '<td class="exam-result-status">' + escapeHtml(student.status) + '</td></tr>';
        }).join('');
        openExamDialog(examResultsModal);
    }

    examResultsBody?.addEventListener('input', function (event) {
        if (!event.target.matches('.exam-mark-input')) return;
        const exam = getExam(selectedExamId);
        if (!exam) return;
        const row = event.target.closest('tr');
        let marks = Number(event.target.value);
        if (marks > exam.maxMarks) {
            marks = exam.maxMarks;
            event.target.value = String(exam.maxMarks);
        }
        if (marks < 0) {
            marks = 0;
            event.target.value = '0';
        }
        const grade = examGrade(marks, exam.maxMarks);
        const status = marks / exam.maxMarks * 100 >= 40 ? 'Pass' : 'Fail';
        row.querySelector('.exam-grade').textContent = grade;
        row.querySelector('.exam-result-status').textContent = status;
    });

    document.getElementById('saveExamResults')?.addEventListener('click', function () {
        const exam = getExam(selectedExamId);
        if (!exam) return;
        const inputs = examResultsBody.querySelectorAll('.exam-mark-input');
        inputs.forEach(function (input) {
            const index = Number(input.dataset.resultIndex);
            const marks = Number(input.value);
            const grade = examGrade(marks, exam.maxMarks);
            const status = marks / exam.maxMarks * 100 >= 40 ? 'Pass' : 'Fail';
            examResults[selectedExamId][index].marks = marks;
            examResults[selectedExamId][index].grade = grade;
            examResults[selectedExamId][index].status = status;
        });
        showExamToast('Examination results saved successfully.', false);
        closeExamDialog(examResultsModal);
    });

    document.getElementById('printExamResults')?.addEventListener('click', function () { window.print(); });

    document.getElementById('examCalendarPrev')?.addEventListener('click', function () {
        examCalendarDate = new Date(examCalendarDate.getFullYear(), examCalendarDate.getMonth() - 1, 1);
        renderExamCalendar();
    });
    document.getElementById('examCalendarNext')?.addEventListener('click', function () {
        examCalendarDate = new Date(examCalendarDate.getFullYear(), examCalendarDate.getMonth() + 1, 1);
        renderExamCalendar();
    });

    document.getElementById('viewNextExam')?.addEventListener('click', function (event) {
        const exam = getExam(event.currentTarget.dataset.examId);
        if (!exam) return;
        selectedExamId = exam.id;
        document.getElementById('examDetails').innerHTML = [
            ['Exam Title', exam.title], ['Exam Code', exam.code], ['Course', exam.course],
            ['Date', exam.date], ['Time', exam.start + ' - ' + exam.end], ['Venue', exam.venue],
            ['Invigilator', exam.invigilator], ['Candidates', exam.candidates], ['Status', exam.status]
        ].map(function (item) {
            return '<div><span>' + escapeHtml(item[0]) + '</span><strong>' + escapeHtml(item[1]) + '</strong></div>';
        }).join('');
        openExamDialog(examDetailsModal);
    });

    document.getElementById('downloadExamTimetable')?.addEventListener('click', function () {
        const rows = [['Exam Title','Exam Code','Date','Time','Venue','Invigilator']];
        exams.slice().sort(function (a, b) { return (a.date + a.start).localeCompare(b.date + b.start); }).forEach(function (exam) {
            rows.push([exam.title, exam.code, exam.date, exam.start + '-' + exam.end, exam.venue, exam.invigilator]);
        });
        const csv = rows.map(function (row) {
            return row.map(function (value) { return '"' + String(value).replace(/"/g, '""') + '"'; }).join(',');
        }).join('\r\n');
        const blob = new Blob([csv], { type:'text/csv;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'yorkshire-examination-timetable.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
    });

    if (examTableBody) renderExamTable();

    }

    const transactionSearch = document.getElementById('transactionTableSearch');
    const headerTransactionSearch = document.getElementById('headerTransactionSearch');
    const transactionStatusFilter = document.getElementById('transactionStatusFilter');
    const clearTransactionFilters = document.getElementById('clearTransactionFilters');
    const transactionResultCount = document.getElementById('transactionResultCount');
    const transactionTableBody = document.getElementById('transactionTableBody');
    const transactionPagination = document.getElementById('transactionPagination');
    let transactionPage = 1;
    const transactionPerPage = 8;
    let reportingMonth = new Date(2026, 10, 1);

    let transactions = [
        { id:'TX-1001', reference:'PAY-2026-1842', student:'Amaya Mitchell', studentId:'ST-2846', initials:'AM', type:'Tuition Fee', description:'Semester Tuition', date:'2026-11-19', method:'Bank Transfer', amount:1450, status:'Paid', notes:'Tuition payment received.' },
        { id:'TX-1002', reference:'PAY-2026-1841', student:'Daniel Roberts', studentId:'ST-2845', initials:'DR', type:'Examination Fee', description:'Examination Fee', date:'2026-11-18', method:'Credit Card', amount:180, status:'Paid', notes:'' },
        { id:'TX-1003', reference:'INV-2026-0918', student:'Sophie Nguyen', studentId:'ST-2844', initials:'SN', type:'Tuition Fee', description:'Semester Tuition', date:'2026-11-18', method:'Invoice', amount:1450, status:'Pending', notes:'Invoice awaiting payment.' },
        { id:'TX-1004', reference:'PAY-2026-1840', student:'James Lewis', studentId:'ST-2843', initials:'JL', type:'Course Materials', description:'Course Materials', date:'2026-11-17', method:'Debit Card', amount:245, status:'Paid', notes:'' },
        { id:'TX-1005', reference:'REF-2026-0048', student:'Olivia Parker', studentId:'ST-2842', initials:'OP', type:'Refund', description:'Late Fee Refund', date:'2026-11-16', method:'Bank Transfer', amount:75, status:'Refunded', notes:'Late fee refund approved.', originalId:'TX-1001', reason:'Late fee applied incorrectly.' },
        { id:'TX-1006', reference:'INV-2026-0917', student:'Ethan Williams', studentId:'ST-2841', initials:'EW', type:'Tuition Fee', description:'Semester Tuition', date:'2026-11-15', method:'Invoice', amount:1450, status:'Overdue', notes:'Payment overdue.' }
    ];

    function formatMoney(amount) {
        return '$' + Number(amount || 0).toLocaleString('en-US', { minimumFractionDigits:2, maximumFractionDigits:2 });
    }

    function getFilteredTransactions() {
        const query = (headerTransactionSearch?.value || transactionSearch?.value || '').trim().toLowerCase();
        const status = transactionStatusFilter?.value || '';
        return transactions.filter(function (transaction) {
            const matchesSearch = !query || [transaction.student, transaction.studentId, transaction.reference, transaction.description].join(' ').toLowerCase().includes(query);
            const matchesStatus = !status || transaction.status === status;
            return matchesSearch && matchesStatus;
        });
    }

    function updateFinanceStats() {
        const collected = transactions
            .filter(function (transaction) { return transaction.status === 'Paid'; })
            .reduce(function (total, transaction) { return total + Number(transaction.amount || 0); }, 0);
        const outstanding = transactions
            .filter(function (transaction) { return transaction.status === 'Pending' || transaction.status === 'Overdue'; })
            .reduce(function (total, transaction) { return total + Number(transaction.amount || 0); }, 0);
        const refunds = transactions
            .filter(function (transaction) { return transaction.status === 'Refunded'; })
            .reduce(function (total, transaction) { return total + Number(transaction.amount || 0); }, 0);
        const invoiceTotal = transactions.filter(function (transaction) {
            return transaction.method === 'Invoice';
        }).reduce(function (total, transaction) { return total + Number(transaction.amount || 0); }, 0);
        const collectionRate = invoiceTotal + collected
            ? Math.round((collected / (collected + invoiceTotal + outstanding)) * 100)
            : 0;
        const outstandingCount = transactions.filter(function (transaction) {
            return transaction.status === 'Pending' || transaction.status === 'Overdue';
        }).length;
        const refundCount = transactions.filter(function (transaction) { return transaction.status === 'Refunded'; }).length;

        document.getElementById('totalCollectedStat').textContent = formatMoney(collected);
        document.getElementById('outstandingFinanceStat').textContent = formatMoney(outstanding);
        document.getElementById('outstandingFinanceText').textContent = outstandingCount + ' outstanding invoice' + (outstandingCount === 1 ? '' : 's');
        document.getElementById('collectionRateStat').textContent = collectionRate + '%';
        document.getElementById('refundsFinanceStat').textContent = formatMoney(refunds);
        document.getElementById('refundsFinanceText').textContent = refundCount + ' approved refund' + (refundCount === 1 ? '' : 's');

        const monthLabel = reportingMonth.toLocaleDateString('en-US', { month:'long', year:'numeric' });
        const monthKey = String(reportingMonth.getFullYear()) + '-' + String(reportingMonth.getMonth() + 1).padStart(2, '0');
        const monthlyCollected = transactions.filter(function (transaction) {
            return transaction.status === 'Paid' && transaction.date.startsWith(monthKey);
        }).reduce(function (total, transaction) { return total + Number(transaction.amount || 0); }, 0);
        const target = 310000;
        const percent = target ? Math.min(100, Math.round(monthlyCollected / target * 100)) : 0;
        const remaining = Math.max(0, target - monthlyCollected);
        document.getElementById('financeReportingMonth').textContent = monthLabel;
        document.getElementById('collectionMonthLabel').textContent = 'COLLECTED • ' + monthLabel.toUpperCase();
        document.getElementById('monthlyCollectedAmount').textContent = formatMoney(monthlyCollected);
        document.getElementById('monthlyCollectionPercent').textContent = percent + '%';
        document.getElementById('monthlyCollectionProgress').style.width = percent + '%';
        document.getElementById('monthlyCollectionTarget').textContent = 'Target: ' + formatMoney(target);
        document.getElementById('monthlyCollectionRemaining').textContent = formatMoney(remaining) + ' remaining';
        document.getElementById('reconciliationDueText').textContent = monthLabel + ' reconciliation is due on ' + monthLabel.split(' ')[0] + ' 30.';

        const payments = transactions.filter(function (transaction) {
            return transaction.status === 'Paid';
        });
        const paymentTotal = payments.reduce(function (total, transaction) { return total + Number(transaction.amount || 0); }, 0);
        function updateMethod(id, label, total) {
            const percent = paymentTotal ? Math.round(total / paymentTotal * 100) : 0;
            const element = document.getElementByById(id);
            if (!element) return;
            const strong = element.querySelector('strong');
            const bar = element.querySelector('i');
            if (strong) strong.textContent = percent + '%';
            if (bar) bar.style.width = percent + '%';
        }
        updateMethod('bankTransferMethod', 'Bank Transfer', payments.filter(function (transaction) { return transaction.method === 'Bank Transfer'; }).reduce(function (sum, transaction) { return sum + transaction.amount; }, 0));
        updateMethod('cardPaymentMethod', 'Credit / Debit Card', payments.filter(function (transaction) { return transaction.method === 'Credit Card' || transaction.method === 'Debit Card'; }).reduce(function (sum, transaction) { return sum + transaction.amount; }, 0));
        updateMethod('cashPaymentMethod', 'Cash', payments.filter(function (transaction) { return transaction.method === 'Cash'; }).reduce(function (sum, transaction) { return sum + transaction.amount; }, 0));
    }

    function closeTransactionMenus(exceptMenu) {
        document.querySelectorAll('.finance-action-menu').forEach(function (menu) {
            if (menu !== exceptMenu) menu.classList.add('hidden');
        });
        document.querySelectorAll('.finance-row-action').forEach(function (button) {
            if (button.nextElementSibling !== exceptMenu) button.setAttribute('aria-expanded', 'false');
        });
    }

    function renderTransactions() {
        if (!transactionTableBody) return;
        const filtered = getFilteredTransactions();
        const pages = Math.max(1, Math.ceil(filtered.length / transactionPerPage));
        transactionPage = Math.min(transactionPage, pages);
        const start = (transactionPage - 1) * transactionPerPage;
        const visible = filtered.slice(start, start + transactionPerPage);
        transactionTableBody.innerHTML = visible.map(function (transaction) {
            const date = new Date(transaction.date + 'T00:00:00');
            const amountClass = transaction.status === 'Refunded' ? 'text-[#b25e62]' : 'text-[#397050]';
            const displayAmount = (transaction.status === 'Refunded' ? '- ' : '') + formatMoney(transaction.amount);
            return '<tr data-transaction-id="' + escapeHtml(transaction.id) + '">' +
                '<td><div class="flex items-center gap-2.5"><span class="admin-avatar">' + escapeHtml(transaction.initials) + '</span><span><strong>' + escapeHtml(transaction.student) + '</strong><small>' + escapeHtml(transaction.studentId) + '</small></span></div></td>' +
                '<td><strong class="admin-id">' + escapeHtml(transaction.reference) + '</strong></td>' +
                '<td>' + escapeHtml(transaction.description) + '</td>' +
                '<td>' + date.toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' }) + '</td>' +
                '<td>' + escapeHtml(transaction.method) + '</td>' +
                '<td><strong class="' + amountClass + '">' + displayAmount + '</strong></td>' +
                '<td><span class="admin-status ' + statusClass(transaction.status) + '">' + escapeHtml(transaction.status) + '</span></td>' +
                '<td><div class="finance-row-action-wrap"><button class="admin-row-action finance-row-action" type="button" data-transaction-id="' + escapeHtml(transaction.id) + '" aria-expanded="false">•••</button>' +
                '<div class="finance-action-menu hidden" role="menu"><button type="button" data-action="view" role="menuitem">View Details</button><button type="button" data-action="edit" role="menuitem">Edit Transaction</button>' +
                (transaction.status === 'Paid' ? '<button type="button" data-action="refund" role="menuitem">Record Refund</button>' : '') +
                '<button type="button" data-action="invoice" role="menuitem">View / Edit Invoice</button><button type="button" data-action="delete" role="menuitem" class="is-danger">Delete</button></div></div></td></tr>';
        }).join('');
        if (transactionResultCount) {
            transactionResultCount.textContent = filtered.length
                ? 'Showing ' + (start + 1) + '–' + Math.min(start + transactionPerPage, filtered.length) + ' of ' + filtered.length + ' transactions'
                : 'No transactions found';
        }
        if (transactionPagination) {
            transactionPagination.innerHTML = '';
            const addButton = function (label, page, active, disabled) {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = label;
                button.disabled = !!disabled;
                if (active) button.className = 'is-active';
                button.addEventListener('click', function () { transactionPage = page; renderTransactions(); });
                transactionPagination.appendChild(button);
            };
            addButton('←', transactionPage - 1, false, transactionPage === 1);
            for (let page = 1; page <= pages; page += 1) addButton(String(page), page, page === transactionPage, false);
            addButton('→', transactionPage + 1, false, transactionPage === pages);
        }
        updateFinanceStats();
    }

    function filterTransactions() {
        transactionPage = 1;
        renderTransactions();
    }

    [transactionSearch, headerTransactionSearch, transactionStatusFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', filterTransactions);
    });
    if (transactionSearch && headerTransactionSearch) {
        headerTransactionSearch.addEventListener('input', function () { transactionSearch.value = headerTransactionSearch.value; });
        transactionSearch.addEventListener('input', function () { headerTransactionSearch.value = transactionSearch.value; });
    }
    if (clearTransactionFilters) {
        clearTransactionFilters.addEventListener('click', function () {
            if (transactionSearch) transactionSearch.value = '';
            if (headerTransactionSearch) headerTransactionSearch.value = '';
            if (transactionStatusFilter) transactionStatusFilter.value = '';
            filterTransactions();
        });
    }

    const paymentModal = document.getElementById('financePaymentModal');
    const paymentForm = document.getElementById('financePaymentForm');
    const paymentFeedback = document.getElementById('financePaymentFeedback');
    const detailsModal = document.getElementById('financeDetailsModal');
    const detailsElement = document.getElementById('financeDetails');
    const refundModal = document.getElementById('financeRefundModal');
    const refundForm = document.getElementById('financeRefundForm');
    const refundFeedback = document.getElementById('financeRefundFeedback');
    const invoiceModal = document.getElementById('financeInvoiceModal');
    const invoiceForm = document.getElementById('financeInvoiceForm');
    const invoiceFeedback = document.getElementById('financeInvoiceFeedback');
    const deleteModal = document.getElementById('financeDeleteModal');
    const financeToast = document.getElementById('financeToast');
    let selectedTransactionId = '';

    function openFinanceModal(modal) {
        if (!modal) return;
        document.body.classList.add('modal-open');
        modal.showModal();
    }
    function closeFinanceModal(modal) {
        if (!modal) return;
        modal.close();
        document.body.classList.remove('modal-open');
    }
    function showFinanceToast(message) {
        if (!financeToast) return;
        financeToast.textContent = message;
        financeToast.className = 'schedule-toast is-success';
        window.setTimeout(function () { financeToast.className = 'schedule-toast hidden'; }, 3200);
    }
    function getTransaction(id) {
        return transactions.find(function (transaction) { return transaction.id === id; }) || null;
    }
    function nextReference(prefix) {
        const numbers = transactions.map(function (transaction) {
            const match = transaction.reference.match(/(\d+)$/);
            return match ? Number(match[1]) : 0;
        });
        const next = Math.max(0, ...numbers) + 1;
        return prefix + '-' + String(next).padStart(4, '0');
    }

    document.getElementById('addPaymentButton')?.addEventListener('click', function () {
        if (paymentForm) {
            paymentForm.reset();
            paymentForm.elements.transaction_id.value = '';
            paymentForm.elements.reference.value = 'PAY-2026-' + String(1843 + transactions.length).padStart(4, '0');
            paymentForm.elements.date.value = '2026-11-24';
        }
        document.getElementById('financePaymentModalTitle').textContent = 'Record Payment';
        document.getElementById('financePaymentModalSubtitle').textContent = 'Record or update a student transaction.';
        document.getElementById('saveFinancePayment').textContent = 'Save Payment';
        if (paymentFeedback) paymentFeedback.textContent = '';
        openFinanceModal(paymentModal);
    });

    document.getElementById('createFinanceInvoice')?.addEventListener('click', function () {
        if (invoiceForm) {
            invoiceForm.reset();
            invoiceForm.elements.invoice_id.value = '';
            invoiceForm.elements.reference.value = 'INV-2026-' + String(919 + transactions.length).padStart(4, '0');
            invoiceForm.elements.date.value = '2026-11-30';
        }
        document.getElementById('financeInvoiceTitle').textContent = 'Create Invoice';
        if (invoiceFeedback) invoiceFeedback.textContent = '';
        openFinanceModal(invoiceModal);
    });

    [
        ['financePaymentModalClose','cancelFinancePayment',paymentModal],
        ['financeDetailsClose','closeFinanceDetails',detailsModal],
        ['financeRefundClose','cancelFinanceRefund',refundModal],
        ['financeInvoiceClose','cancelFinanceInvoice',invoiceModal],
        ['financeDeleteClose','cancelDeleteFinance',deleteModal]
    ].forEach(function (item) {
        item.slice(0, 2).forEach(function (id) {
            document.getElementById(id)?.addEventListener('click', function () { closeFinanceModal(item[2]); });
        });
    });
    [paymentModal, detailsModal, refundModal, invoiceModal, deleteModal].forEach(function (modal) {
        modal?.addEventListener('click', function (event) {
            if (event.target === modal) closeFinanceModal(modal);
        });
    });

    if (paymentForm) {
        paymentForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!paymentForm.checkValidity()) {
                paymentForm.reportValidity();
                return;
            }
            const data = new FormData(paymentForm);
            const amount = Number(data.get('amount'));
            if (!Number.isFinite(amount) || amount <= 0) {
                paymentFeedback.textContent = 'Amount must be greater than zero.';
                paymentFeedback.className = 'schedule-feedback is-error';
                return;
            }
            const studentParts = String(data.get('student')).split('|');
            const record = {
                student:studentParts[0],
                studentId:studentParts[1],
                initials:studentParts[2],
                reference:String(data.get('reference')).trim(),
                type:String(data.get('type')),
                description:String(data.get('description')).trim(),
                amount:amount,
                date:String(data.get('date')),
                method:String(data.get('method')),
                status:String(data.get('status')),
                notes:String(data.get('notes')).trim()
            };
            const duplicate = transactions.find(function (transaction) {
                return transaction.reference.toLowerCase() === record.reference.toLowerCase() &&
                    transaction.id !== String(data.get('transaction_id'));
            });
            if (duplicate) {
                paymentFeedback.textContent = 'That payment reference is already in use.';
                paymentFeedback.className = 'schedule-feedback is-error';
                return;
            }
            if (String(data.get('transaction_id'))) {
                const existing = getTransaction(String(data.get('transaction_id')));
                if (!existing) return;
                Object.assign(existing, record);
                showFinanceToast('Transaction updated successfully.');
            } else {
                record.id = 'TX-' + (1000 + transactions.length + 1);
                transactions.unshift(record);
                showFinanceToast('Payment recorded successfully.');
            }
            closeFinanceModal(paymentModal);
            transactionPage = 1;
            renderTransactions();
        });
    }

    document.addEventListener('click', function (event) {
        const rowButton = event.target.closest('.finance-row-action');
        if (rowButton) {
            event.stopPropagation();
            const menu = rowButton.nextElementSibling;
            const opening = menu?.classList.contains('hidden');
            closeTransactionMenus(opening ? menu : null);
            if (menu) {
                menu.classList.toggle('hidden', !opening);
                rowButton.setAttribute('aria-expanded', String(opening));
            }
            return;
        }

        const menuButton = event.target.closest('.finance-action-menu button');
        if (menuButton) {
            event.stopPropagation();
            const row = menuButton.closest('tr');
            const transactionId = row?.dataset.transactionId;
            const action = menuButton.dataset.action;
            closeTransactionMenus(null);
            if (!transactionId) return;
            const transaction = getTransaction(transactionId);
            if (!transaction) return;
            selectedTransactionId = transactionId;

            if (action === 'view') {
                detailsElement.innerHTML = [
                    ['Student', transaction.student], ['Student ID', transaction.studentId], ['Reference', transaction.reference],
                    ['Payment Type', transaction.type || '—'], ['Description', transaction.description],
                    ['Amount', formatMoney(transaction.amount)], ['Date', transaction.date], ['Method', transaction.method],
                    ['Status', transaction.status], ['Notes', transaction.notes || '—'], ['Reason', transaction.reason || '—']
                ].map(function (item) {
                    return '<div><span>' + escapeHtml(item[0]) + '</span><strong>' + escapeHtml(item[1]) + '</strong></div>';
                }).join('');
                openFinanceModal(detailsModal);
            }

            if (action === 'edit') {
                if (paymentForm) {
                    paymentForm.elements.transaction_id.value = transaction.id;
                    paymentForm.elements.student.value = transaction.student + '|' + transaction.studentId + '|' + transaction.initials;
                    paymentForm.elements.reference.value = transaction.reference;
                    paymentForm.elements.type.value = transaction.type || 'Other';
                    paymentForm.elements.description.value = transaction.description;
                    paymentForm.elements.amount.value = transaction.amount;
                    paymentForm.elements.date.value = transaction.date;
                    paymentForm.elements.method.value = transaction.method === 'Invoice' ? 'Bank Transfer' : transaction.method;
                    paymentForm.elements.status.value = transaction.status === 'Refunded' ? 'Paid' : transaction.status;
                    paymentForm.elements.notes.value = transaction.notes || '';
                }
                document.getElementById('financePaymentModalTitle').textContent = 'Edit Transaction';
                document.getElementById('financePaymentModalSubtitle').textContent = 'Update the selected transaction.';
                document.getElementById('saveFinancePayment').textContent = 'Save Changes';
                openFinanceModal(paymentModal);
            }

            if (action === 'refund') {
                if (refundForm) {
                    refundForm.reset();
                    refundForm.elements.original_id.value = transaction.id;
                    refundForm.elements.student.value = transaction.student + ' (' + transaction.studentId + ')';
                    refundForm.elements.original.value = transaction.reference + ' • ' + formatMoney(transaction.amount);
                    refundForm.elements.amount.value = transaction.amount;
                    refundForm.elements.date.value = '2026-11-24';
                }
                if (refundFeedback) refundFeedback.textContent = '';
                openFinanceModal(refundModal);
            }

            if (action === 'invoice') {
                if (invoiceForm) {
                    invoiceForm.elements.invoice_id.value = transaction.id;
                    invoiceForm.elements.student.value = transaction.student + '|' + transaction.studentId + '|' + transaction.initials;
                    invoiceForm.elements.reference.value = transaction.reference;
                    invoiceForm.elements.description.value = transaction.description;
                    invoiceForm.elements.date.value = transaction.date;
                    invoiceForm.elements.amount.value = transaction.amount;
                    invoiceForm.elements.status.value = ['Pending','Overdue','Paid'].includes(transaction.status) ? transaction.status : 'Pending';
                }
                document.getElementById('financeInvoiceTitle').textContent = 'View / Edit Invoice';
                openFinanceModal(invoiceModal);
            }

            if (action === 'delete') {
                document.getElementById('financeDeleteMessage').textContent = 'Delete transaction ' + transaction.reference + ' for ' + transaction.student + '?';
                openFinanceModal(deleteModal);
            }
            return;
        }
        closeTransactionMenus(null);
    });

    if (refundForm) {
        refundForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!refundForm.checkValidity()) {
                refundForm.reportValidity();
                return;
            }
            const data = new FormData(refundForm);
            const original = getTransaction(String(data.get('original_id')));
            if (!original) return;
            const originalRefunds = transactions
                .filter(function (transaction) { return transaction.originalId === original.id && transaction.status === 'Refunded'; })
                .reduce(function (total, transaction) { return total + Number(transaction.amount); }, 0);
            const remaining = Math.max(0, original.amount - originalRefunds);
            const refundAmount = Number(data.get('amount'));
            if (refundAmount <= 0 || refundAmount > remaining) {
                refundFeedback.textContent = 'Refund amount must be greater than zero and cannot exceed ' + formatMoney(remaining) + '.';
                refundFeedback.className = 'schedule-feedback is-error';
                return;
            }
            transactions.unshift({
                id:'TX-' + (1000 + transactions.length + 1),
                reference:'REF-2026-' + String(49 + transactions.length).padStart(4, '0'),
                student:original.student,
                studentId:original.studentId,
                initials:original.initials,
                type:'Refund',
                description:'Refund - ' + original.description,
                date:String(data.get('date')),
                method:original.method,
                amount:refundAmount,
                status:String(data.get('status')) === 'Refunded' ? 'Refunded' : 'Pending',
                notes:String(data.get('reason')).trim(),
                originalId:original.id,
                reason:String(data.get('reason')).trim()
            });
            closeFinanceModal(refundModal);
            showFinanceToast('Refund recorded successfully.');
            renderTransactions();
        });
    }

    if (invoiceForm) {
        invoiceForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!invoiceForm.checkValidity()) {
                invoiceForm.reportValidity();
                return;
            }
            const data = new FormData(invoiceForm);
            const amount = Number(data.get('amount'));
            if (!Number.isFinite(amount) || amount <= 0) {
                invoiceFeedback.textContent = 'Invoice amount must be greater than zero.';
                invoiceFeedback.className = 'schedule-feedback is-error';
                return;
            }
            const studentParts = String(data.get('student')).split('|');
            const record = {
                student:studentParts[0],
                studentId:studentParts[1],
                initials:studentParts[2],
                reference:String(data.get('reference')).trim(),
                type:'Invoice',
                description:String(data.get('description')).trim(),
                amount:amount,
                date:String(data.get('date')),
                method:'Invoice',
                status:String(data.get('status')),
                notes:'Frontend sample invoice.'
            };
            const duplicate = transactions.find(function (transaction) {
                return transaction.reference.toLowerCase() === record.reference.toLowerCase() &&
                    transaction.id !== String(data.get('invoice_id'));
            });
            if (duplicate) {
                invoiceFeedback.textContent = 'That invoice number is already in use.';
                invoiceFeedback.className = 'schedule-feedback is-error';
                return;
            }
            if (String(data.get('invoice_id'))) {
                const existing = getTransaction(String(data.get('invoice_id')));
                if (!existing) return;
                Object.assign(existing, record);
                showFinanceToast('Invoice updated successfully.');
            } else {
                record.id = 'TX-' + (1000 + transactions.length + 1);
                transactions.unshift(record);
                showFinanceToast('Invoice created successfully.');
            }
            closeFinanceModal(invoiceModal);
            renderTransactions();
        });
    }

    document.getElementById('printFinanceInvoice')?.addEventListener('click', function () {
        if (!invoiceForm.checkValidity()) {
            invoiceForm.reportValidity();
            return;
        }
        const data = new FormData(invoiceForm);
        const studentParts = String(data.get('student')).split('|');
        const printWindow = window.open('', '_blank');
        if (!printWindow) return;
        printWindow.document.write('<html><head><title>Yorkshire Institute Invoice</title><style>body{font-family:Arial,sans-serif;color:#26323a;padding:40px}h1{color:#063b60}.meta{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:24px 0}.box{border:1px solid #d8e1e6;padding:12px}.total{font-size:22px;font-weight:bold;color:#397050}</style></head><body><h1>Yorkshire Institute of Management</h1><h2>Student Invoice</h2><div class="meta"><div class="box"><strong>Student</strong><br>' + escapeHtml(studentParts[0]) + '<br>' + escapeHtml(studentParts[1]) + '</div><div class="box"><strong>Invoice</strong><br>' + escapeHtml(data.get('reference')) + '<br>Due: ' + escapeHtml(data.get('date')) + '</div></div><p>' + escapeHtml(data.get('description')) + '</p><p class="total">' + formatMoney(Number(data.get('amount'))) + '</p><p>Status: ' + escapeHtml(data.get('status')) + '</p></body></html>');
        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
    });

    document.getElementById('confirmDeleteFinance')?.addEventListener('click', function () {
        transactions = transactions.filter(function (transaction) { return transaction.id !== selectedTransactionId; });
        closeFinanceModal(deleteModal);
        showFinanceToast('Transaction deleted successfully.');
        renderTransactions();
    });

    document.getElementById('exportFinanceStatement')?.addEventListener('click', function () {
        const filtered = getFilteredTransactions();
        const rows = [['Reference','Student','Student ID','Description','Date','Method','Amount','Status']];
        filtered.forEach(function (transaction) {
            rows.push([transaction.reference, transaction.student, transaction.studentId, transaction.description, transaction.date, transaction.method, (transaction.status === 'Refunded' ? '-' : '') + transaction.amount, transaction.status]);
        });
        const csv = rows.map(function (row) {
            return row.map(function (value) { return '"' + String(value).replace(/"/g, '""') + '"'; }).join(',');
        }).join('\r\n');
        const blob = new Blob([csv], { type:'text/csv;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'yorkshire-finance-statement.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
    });

    if (transactionTableBody) renderTransactions();

    if (!document.body.classList.contains('admin-announcements-page')) {
    const announcementSearch = document.getElementById('announcementTableSearch');
    const headerAnnouncementSearch = document.getElementById('headerAnnouncementSearch');
    const announcementStatusFilter = document.getElementById('announcementStatusFilter');
    const announcementCategoryFilter = document.getElementById('announcementCategoryFilter');
    const clearAnnouncementFilters = document.getElementById('clearAnnouncementFilters');
    const announcementResultCount = document.getElementById('announcementResultCount');
    const announcementList = document.getElementById('announcementList');
    const announcementPagination = document.getElementById('announcementPagination');
    let announcementPage = 1;
    const announcementPerPage = 6;
    let announcements = [
        { id:'ANN-1001', title:'Library 24/7 Access Starts Next Week', category:'Campus', audience:'Students', author:'Office of Student Services', content:'The central library will provide 24/7 access to registered students beginning next week.', publishAt:'2026-11-19T08:00', expiryAt:'2026-12-10', views:1842, status:'Published' },
        { id:'ANN-1002', title:'Career and Industry Fair 2026', category:'Event', audience:'Students', author:'Career Development Office', content:'Meet employers, graduate programmes and industry partners at the annual careers fair.', publishAt:'2026-11-18T09:30', expiryAt:'2026-12-01', views:1268, status:'Published' },
        { id:'ANN-1003', title:'Semester Examination Guidelines', category:'Academic', audience:'All Users', author:'Examination Board', content:'Please review the updated examination conduct and submission guidelines.', publishAt:'2026-11-17T10:00', expiryAt:'2026-12-15', views:956, status:'Published' },
        { id:'ANN-1004', title:'November Fee Payment Reminder', category:'Finance', audience:'Students', author:'Finance Department', content:'Students with outstanding November fees are reminded to complete payment.', publishAt:'2026-11-25T08:00', expiryAt:'2026-11-30', views:742, status:'Scheduled' },
        { id:'ANN-1005', title:'Faculty Council Meeting Agenda', category:'Administration', audience:'Faculty', author:'Academic Registry', content:'Review and prepare for the upcoming Faculty Council meeting agenda.', publishAt:'2026-11-26T09:00', expiryAt:'2026-12-01', views:186, status:'Draft' },
        { id:'ANN-1006', title:'Winter Campus Maintenance Notice', category:'Campus', audience:'All Users', author:'Facilities Management', content:'Selected campus buildings will undergo scheduled maintenance.', publishAt:'2026-11-12T07:30', expiryAt:'2026-11-20', views:634, status:'Archived' }
    ];

    function closeAnnouncementMenus(exceptMenu) {
        document.querySelectorAll('.announcement-action-menu').forEach(function (menu) {
            if (menu !== exceptMenu) menu.classList.add('hidden');
        });
        document.querySelectorAll('.announcement-row-action').forEach(function (button) {
            if (button.nextElementSibling !== exceptMenu) button.setAttribute('aria-expanded', 'false');
        });
    }

    function getFilteredAnnouncements() {
        const query = (headerAnnouncementSearch?.value || announcementSearch?.value || '').trim().toLowerCase();
        const status = announcementStatusFilter?.value || '';
        const category = announcementCategoryFilter?.value || '';
        return announcements.filter(function (announcement) {
            const matchesSearch = !query || [announcement.title, announcement.author, announcement.content].join(' ').toLowerCase().includes(query);
            return matchesSearch &&
                (!status || announcement.status === status) &&
                (!category || announcement.category === category);
        });
    }

    function updateAnnouncementStats() {
        const published = announcements.filter(function (announcement) { return announcement.status === 'Published'; }).length;
        const scheduled = announcements.filter(function (announcement) { return announcement.status === 'Scheduled'; }).length;
        const drafts = announcements.filter(function (announcement) { return announcement.status === 'Draft'; }).length;
        const views = announcements.reduce(function (total, announcement) { return total + Number(announcement.views || 0); }, 0);
        document.getElementById('publishedAnnouncementStat').textContent = published;
        document.getElementById('scheduledAnnouncementStat').textContent = scheduled;
        document.getElementById('draftAnnouncementStat').textContent = drafts;
        document.getElementById('viewsAnnouncementStat').textContent = views >= 1000 ? (views / 1000).toFixed(1) + 'K' : String(views);

        const statusTotal = published + scheduled + drafts;
        function overview(prefix, count) {
            const percent = statusTotal ? Math.round(count / statusTotal * 100) : 0;
            const strong = document.getElementById(prefix + 'OverviewPercent');
            const bar = document.getElementById(prefix + 'OverviewBar');
            if (strong) strong.textContent = percent + '%';
            if (bar) bar.style.width = percent + '%';
        }
        overview('published', published);
        overview('scheduled', scheduled);
        overview('draft', drafts);

        const audienceTotals = { Students:0, Faculty:0, General:0 };
        announcements.filter(function (announcement) { return announcement.status === 'Published'; }).forEach(function (announcement) {
            if (announcement.audience === 'Students') audienceTotals.Students += announcement.views;
            else if (announcement.audience === 'Faculty') audienceTotals.Faculty += Math.round(announcement.views * 0.55);
            else audienceTotals.General += Math.round(announcement.views * 0.35);
        });
        const audienceTotal = audienceTotals.Students + audienceTotals.Faculty + audienceTotals.General;
        const studentPercent = audienceTotal ? Math.round(audienceTotals.Students / audienceTotal * 100) : 0;
        const facultyPercent = audienceTotal ? Math.round(audienceTotals.Faculty / audienceTotal * 100) : 0;
        const generalPercent = audienceTotal ? Math.max(0, 100 - studentPercent - facultyPercent) : 0;
        document.getElementById('audienceReachPercent').textContent = studentPercent + '%';
        document.getElementById('audienceStudentsCount').textContent = audienceTotals.Students.toLocaleString();
        document.getElementById('audienceFacultyCount').textContent = audienceTotals.Faculty.toLocaleString();
        document.getElementById('audienceGeneralCount').textContent = audienceTotals.General.toLocaleString();
        const chart = document.getElementById('audienceReachChart');
        if (chart) chart.style.background = 'conic-gradient(#397050 0 ' + studentPercent + '%, #315d78 ' + studentPercent + '% ' + (studentPercent + facultyPercent) + '%, #d8ae4a ' + (studentPercent + facultyPercent) + '% 100%)';

        const upcoming = announcements.filter(function (announcement) {
            return announcement.status === 'Scheduled';
        }).sort(function (a, b) { return a.publishAt.localeCompare(b.publishAt); });
        const nextText = document.getElementById('nextScheduledAnnouncementText');
        if (nextText) {
            if (!upcoming.length) nextText.textContent = 'No announcements scheduled.';
            else {
                const date = new Date(upcoming[0].publishAt);
                nextText.textContent = upcoming[0].title + ' publishes ' + date.toLocaleDateString('en-US', { month:'short', day:'numeric' }) + ' at ' + date.toLocaleTimeString('en-US', { hour:'2-digit', minute:'2-digit' }) + '.';
            }
        }
    }

    function renderAnnouncements() {
        if (!announcementList) return;
        const filtered = getFilteredAnnouncements();
        const pages = Math.max(1, Math.ceil(filtered.length / announcementPerPage));
        announcementPage = Math.min(announcementPage, pages);
        const start = (announcementPage - 1) * announcementPerPage;
        const visible = filtered.slice(start, start + announcementPerPage);
        announcementList.innerHTML = visible.map(function (announcement) {
            const date = new Date(announcement.publishAt);
            const dateLabel = date.toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' }) +
                (announcement.status === 'Scheduled' ? ' • ' + date.toLocaleTimeString('en-US', { hour:'2-digit', minute:'2-digit' }) : '');
            return '<article class="admin-announcement-row" data-announcement-id="' + escapeHtml(announcement.id) + '">' +
                '<span class="admin-announcement-icon"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span>' +
                '<div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-2"><h4 class="truncate text-[12px] font-semibold">' + escapeHtml(announcement.title) + '</h4><span class="admin-status ' + statusClass(announcement.status) + '">' + escapeHtml(announcement.status) + '</span></div>' +
                '<p class="mt-1 text-[9px] text-[#89949b]">' + escapeHtml(announcement.author) + ' • ' + escapeHtml(announcement.audience) + '</p></div>' +
                '<div class="admin-announcement-meta"><span>' + escapeHtml(announcement.category) + '</span><span>' + escapeHtml(dateLabel) + '</span><span>' + Number(announcement.views).toLocaleString() + ' views</span></div>' +
                '<div class="announcement-row-action-wrap"><button class="admin-row-action announcement-row-action" type="button" data-announcement-id="' + escapeHtml(announcement.id) + '" aria-expanded="false">•••</button><div class="announcement-action-menu hidden" role="menu">' +
                '<button type="button" data-action="view" role="menuitem">View Details</button><button type="button" data-action="edit" role="menuitem">Edit Announcement</button>' +
                (announcement.status === 'Scheduled' ? '<button type="button" data-action="reschedule" role="menuitem">Reschedule</button><button type="button" data-action="cancel-schedule" role="menuitem">Cancel Schedule</button>' : '') +
                (announcement.status === 'Published' ? '<button type="button" data-action="archive" role="menuitem">Archive</button>' : '') +
                '<button type="button" data-action="delete" role="menuitem" class="is-danger">Delete</button></div></div></article>';
        }).join('');
        if (announcementResultCount) {
            announcementResultCount.textContent = filtered.length
                ? 'Showing ' + (start + 1) + '–' + Math.min(start + announcementPerPage, filtered.length) + ' of ' + filtered.length + ' announcements'
                : 'No announcements found';
        }
        if (announcementPagination) {
            announcementPagination.innerHTML = '';
            const addButton = function (label, page, active, disabled) {
                const button = document.createElement('button');
                button.type = 'button'; button.textContent = label; button.disabled = !!disabled;
                if (active) button.className = 'is-active';
                button.addEventListener('click', function () { announcementPage = page; renderAnnouncements(); });
                announcementPagination.appendChild(button);
            };
            addButton('←', announcementPage - 1, false, announcementPage === 1);
            for (let page = 1; page <= pages; page += 1) addButton(String(page), page, page === announcementPage, false);
            addButton('→', announcementPage + 1, false, announcementPage === pages);
        }
        updateAnnouncementStats();
    }

    function filterAnnouncements() {
        announcementPage = 1;
        renderAnnouncements();
    }

    [announcementSearch, headerAnnouncementSearch, announcementStatusFilter, announcementCategoryFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', filterAnnouncements);
    });
    if (announcementSearch && headerAnnouncementSearch) {
        headerAnnouncementSearch.addEventListener('input', function () { announcementSearch.value = headerAnnouncementSearch.value; });
        announcementSearch.addEventListener('input', function () { headerAnnouncementSearch.value = announcementSearch.value; });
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

    const announcementFormModal = document.getElementById('announcementFormModal');
    const announcementForm = document.getElementById('announcementForm');
    const announcementFormFeedback = document.getElementById('announcementFormFeedback');
    const announcementDetailsModal = document.getElementById('announcementDetailsModal');
    const announcementDetails = document.getElementById('announcementDetails');
    const announcementDeleteModal = document.getElementById('announcementDeleteModal');
    const announcementDeleteMessage = document.getElementById('announcementDeleteMessage');
    const announcementToast = document.getElementById('announcementToast');
    let selectedAnnouncementId = '';

    function openAnnouncementModal(modal) {
        if (!modal) return;
        document.body.classList.add('modal-open');
        modal.showModal();
    }
    function closeAnnouncementModal(modal) {
        if (!modal) return;
        modal.close();
        document.body.classList.remove('modal-open');
    }
    function showAnnouncementToast(message) {
        if (!announcementToast) return;
        announcementToast.textContent = message;
        announcementToast.className = 'schedule-toast is-success';
        window.setTimeout(function () { announcementToast.className = 'schedule-toast hidden'; }, 3200);
    }
    function getAnnouncement(id) {
        return announcements.find(function (announcement) { return announcement.id === id; }) || null;
    }
    function populateAnnouncementForm(announcement) {
        if (!announcementForm) return;
        announcementForm.elements.announcement_id.value = announcement ? announcement.id : '';
        announcementForm.elements.title.value = announcement ? announcement.title : '';
        announcementForm.elements.category.value = announcement ? announcement.category : '';
        announcementForm.elements.author.value = announcement ? announcement.author : '';
        announcementForm.elements.audience.value = announcement ? announcement.audience : '';
        announcementForm.elements.content.value = announcement ? announcement.content : '';
        announcementForm.elements.publishAt.value = announcement ? announcement.publishAt : '2026-11-24T09:00';
        announcementForm.elements.expiryAt.value = announcement ? announcement.expiryAt : '';
        announcementForm.elements.status.value = announcement ? announcement.status : 'Draft';
    }

    document.getElementById('createAnnouncementButton')?.addEventListener('click', function () {
        populateAnnouncementForm(null);
        document.getElementById('announcementFormModalTitle').textContent = 'New Announcement';
        document.getElementById('announcementFormModalSubtitle').textContent = 'Create a new institute announcement.';
        if (announcementFormFeedback) {
            announcementFormFeedback.textContent = '';
            announcementFormFeedback.className = 'schedule-feedback';
        }
        openAnnouncementModal(announcementFormModal);
    });
    document.getElementById('announcementFormModalClose')?.addEventListener('click', function () { closeAnnouncementModal(announcementFormModal); });
    document.getElementById('cancelAnnouncementForm')?.addEventListener('click', function () { closeAnnouncementModal(announcementFormModal); });
    document.getElementById('announcementDetailsClose')?.addEventListener('click', function () { closeAnnouncementModal(announcementDetailsModal); });
    document.getElementById('closeAnnouncementDetails')?.addEventListener('click', function () { closeAnnouncementModal(announcementDetailsModal); });
    document.getElementById('announcementDeleteClose')?.addEventListener('click', function () { closeAnnouncementModal(announcementDeleteModal); });
    document.getElementById('cancelDeleteAnnouncement')?.addEventListener('click', function () { closeAnnouncementModal(announcementDeleteModal); });
    [announcementFormModal, announcementDetailsModal, announcementDeleteModal].forEach(function (modal) {
        modal?.addEventListener('click', function (event) {
            if (event.target === modal) closeAnnouncementModal(modal);
        });
    });

    function saveAnnouncement(desiredStatus) {
        if (!announcementForm.checkValidity()) {
            announcementForm.reportValidity();
            return;
        }
        const data = new FormData(announcementForm);
        let publishAt = String(data.get('publishAt'));
        if (desiredStatus === 'Published') {
            const now = new Date();
            const localNow = new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
            publishAt = localNow;
        }
        const expiryAt = String(data.get('expiryAt'));
        if (expiryAt && expiryAt + 'T23:59' < publishAt) {
            announcementFormFeedback.textContent = 'Expiry date must not be before the publish date.';
            announcementFormFeedback.className = 'schedule-feedback is-error';
            return;
        }
        const record = {
            title:String(data.get('title')).trim(),
            category:String(data.get('category')),
            audience:String(data.get('audience')),
            author:String(data.get('author')).trim(),
            content:String(data.get('content')).trim(),
            publishAt:publishAt,
            expiryAt:expiryAt,
            status:desiredStatus,
            views:Number(getAnnouncement(String(data.get('announcement_id')))?.views || 0)
        };
        if (desiredStatus === 'Scheduled' && new Date(publishAt).getTime() <= Date.now()) {
            announcementFormFeedback.textContent = 'A scheduled announcement must use a future date and time.';
            announcementFormFeedback.className = 'schedule-feedback is-error';
            return;
        }
        if (String(data.get('announcement_id'))) {
            const existing = getAnnouncement(String(data.get('announcement_id')));
            if (!existing) return;
            Object.assign(existing, record);
            showAnnouncementToast('Announcement updated successfully.');
        } else {
            record.id = 'ANN-' + (1000 + announcements.length + 1);
            record.views = 0;
            announcements.unshift(record);
            showAnnouncementToast(desiredStatus === 'Draft' ? 'Announcement saved as draft.' : desiredStatus === 'Scheduled' ? 'Announcement scheduled successfully.' : 'Announcement published successfully.');
        }
        closeAnnouncementModal(announcementFormModal);
        announcementPage = 1;
        renderAnnouncements();
    }

    document.getElementById('saveAnnouncementDraft')?.addEventListener('click', function () { saveAnnouncement('Draft'); });
    document.getElementById('scheduleAnnouncement')?.addEventListener('click', function () { saveAnnouncement('Scheduled'); });
    document.getElementById('publishAnnouncementNow')?.addEventListener('click', function () { saveAnnouncement('Published'); });

    document.addEventListener('click', function (event) {
        const rowButton = event.target.closest('.announcement-row-action');
        if (rowButton) {
            event.stopPropagation();
            const menu = rowButton.nextElementSibling;
            const opening = menu?.classList.contains('hidden');
            closeAnnouncementMenus(opening ? menu : null);
            if (menu) {
                menu.classList.toggle('hidden', !opening);
                rowButton.setAttribute('aria-expanded', String(opening));
            }
            return;
        }

        const menuButton = event.target.closest('.announcement-action-menu button');
        if (menuButton) {
            event.stopPropagation();
            const row = menuButton.closest('article');
            const announcementId = row?.dataset.announcementId;
            const action = menuButton.dataset.action;
            closeAnnouncementMenus(null);
            if (!announcementId) return;
            const announcement = getAnnouncement(announcementId);
            if (!announcement) return;
            selectedAnnouncementId = announcementId;

            if (action === 'view') {
                const date = new Date(announcement.publishAt);
                announcementDetails.innerHTML = [
                    ['Title', announcement.title],
                    ['Author / Department', announcement.author],
                    ['Category', announcement.category],
                    ['Target Audience', announcement.audience],
                    ['Publish Date and Time', date.toLocaleString('en-US', { dateStyle:'medium', timeStyle:'short' })],
                    ['Expiry Date', announcement.expiryAt || 'No expiry'],
                    ['Status', announcement.status],
                    ['Views', Number(announcement.views).toLocaleString()],
                    ['Content', announcement.content]
                ].map(function (item) {
                    return '<div><span>' + escapeHtml(item[0]) + '</span><strong>' + escapeHtml(item[1]) + '</strong></div>';
                }).join('');
                openAnnouncementModal(announcementDetailsModal);
            }

            if (action === 'edit' || action === 'reschedule') {
                populateAnnouncementForm(announcement);
                document.getElementById('announcementFormModalTitle').textContent = action === 'reschedule' ? 'Reschedule Announcement' : 'Edit Announcement';
                document.getElementById('announcementFormModalSubtitle').textContent = action === 'reschedule' ? 'Choose a new publish date and time.' : 'Update the selected announcement.';
                if (announcementFormFeedback) {
                    announcementFormFeedback.textContent = '';
                    announcementFormFeedback.className = 'schedule-feedback';
                }
                openAnnouncementModal(announcementFormModal);
            }

            if (action === 'cancel-schedule') {
                announcement.status = 'Draft';
                showAnnouncementToast('Announcement schedule cancelled.');
                renderAnnouncements();
            }
            if (action === 'archive') {
                announcement.status = 'Archived';
                showAnnouncementToast('Announcement archived.');
                renderAnnouncements();
            }
            if (action === 'delete') {
                document.getElementById('announcementDeleteMessage').textContent = 'Delete "' + announcement.title + '"?';
                openAnnouncementModal(announcementDeleteModal);
            }
            return;
        }
        closeAnnouncementMenus(null);
    });

    document.getElementById('confirmDeleteAnnouncement')?.addEventListener('click', function () {
        announcements = announcements.filter(function (announcement) { return announcement.id !== selectedAnnouncementId; });
        closeAnnouncementModal(announcementDeleteModal);
        showAnnouncementToast('Announcement deleted successfully.');
        renderAnnouncements();
    });

    window.setInterval(function () {
        const now = Date.now();
        let changed = false;
        announcements.forEach(function (announcement) {
            if (announcement.status === 'Scheduled' && new Date(announcement.publishAt).getTime() <= now) {
                announcement.status = 'Published';
                changed = true;
            }
        });
        if (changed) {
            showAnnouncementToast('Scheduled announcement published.');
            renderAnnouncements();
        }
    }, 30000);

    if (announcementList) renderAnnouncements();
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
    if (saveSettingsButton && !document.body.classList.contains('admin-settings-page')) {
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

    const addStudentButton = document.getElementById('addStudentButton');
    const addStudentModal = document.getElementById('addStudentModal');
    const addStudentForm = document.getElementById('addStudentForm');
    const addStudentClose = document.getElementById('addStudentModalClose');
    const cancelAddStudent = document.getElementById('cancelAddStudent');
    const addStudentFeedback = document.getElementById('addStudentFeedback');
    const saveAddStudent = document.getElementById('saveAddStudent');

    function closeAddStudentModal() {
        if (!addStudentModal) return;
        addStudentModal.close();
        document.body.classList.remove('modal-open');
        if (addStudentForm) addStudentForm.reset();
        if (addStudentFeedback) addStudentFeedback.textContent = '';
    }

    function openAddStudentModal() {
        if (!addStudentModal) return;
        document.body.classList.add('modal-open');
        addStudentModal.showModal();
        const firstInput = addStudentModal.querySelector('input:not([type="hidden"])');
        if (firstInput) window.setTimeout(function () { firstInput.focus(); }, 0);
    }

    if (addStudentButton && addStudentModal) {
        addStudentButton.addEventListener('click', openAddStudentModal);
    }

    if (addStudentModal && addStudentModal.dataset.openOnLoad === 'true') {
        openAddStudentModal();
    }

    if (addStudentClose) addStudentClose.addEventListener('click', closeAddStudentModal);
    if (cancelAddStudent) cancelAddStudent.addEventListener('click', closeAddStudentModal);
    if (addStudentModal) {
        addStudentModal.addEventListener('click', function (event) {
            if (event.target === addStudentModal) closeAddStudentModal();
        });
    }

    if (addStudentForm && addStudentFeedback && saveAddStudent) {
        addStudentForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (!addStudentForm.checkValidity()) {
                addStudentForm.reportValidity();
                return;
            }

            addStudentFeedback.textContent = '';
            addStudentFeedback.className = 'add-student-feedback';
            addStudentFeedback.setAttribute('role', 'status');
            saveAddStudent.disabled = true;
            saveAddStudent.setAttribute('aria-busy', 'true');
            let succeeded = false;

            try {
                const response = await fetch(addStudentForm.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: new FormData(addStudentForm),
                    credentials: 'same-origin'
                });
                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    throw new Error('The server returned an invalid response.');
                }

                const result = await response.json();
                if (!response.ok || !result.success) {
                    addStudentFeedback.textContent = result.message || 'The student account could not be created.';
                    addStudentFeedback.classList.add('is-error');
                    addStudentFeedback.setAttribute('role', 'alert');
                    return;
                }

                if (!result.student || typeof result.student.id !== 'string') {
                    throw new Error('The server response did not include the created student.');
                }

                students.unshift(result.student);
                studentPage = 1;
                if (tableSearch) tableSearch.value = '';
                if (headerSearch) headerSearch.value = '';
                if (programFilter) programFilter.value = '';
                if (statusFilter) statusFilter.value = '';
                loadStudents();
                addStudentForm.reset();
                addStudentFeedback.textContent = result.message || 'Student account created successfully.';
                addStudentFeedback.classList.add('is-success');
                succeeded = true;
                saveAddStudent.disabled = false;
                saveAddStudent.removeAttribute('aria-busy');
                saveAddStudent.textContent = 'Create Student';
            } catch (error) {
                addStudentFeedback.textContent = 'Unable to create the student account. Please try again.';
                addStudentFeedback.classList.add('is-error');
                addStudentFeedback.setAttribute('role', 'alert');
                console.error('Student account creation request failed:', error);
            } finally {
                if (!succeeded) {
                    saveAddStudent.disabled = false;
                    saveAddStudent.removeAttribute('aria-busy');
                    saveAddStudent.textContent = 'Create Student';
                }
            }
        });
    }

    const viewStudentModal = document.getElementById('viewStudentModal');
    const viewStudentModalClose = document.getElementById('viewStudentModalClose');
    const closeViewStudent = document.getElementById('closeViewStudent');
    const studentDetails = document.getElementById('studentDetails');
    const studentViewFeedback = document.getElementById('studentViewFeedback');
    const editStudentModal = document.getElementById('editStudentModal');
    const editStudentModalClose = document.getElementById('editStudentModalClose');
    const cancelEditStudent = document.getElementById('cancelEditStudent');
    const editStudentForm = document.getElementById('editStudentForm');
    const editStudentFeedback = document.getElementById('editStudentFeedback');
    const saveEditStudent = document.getElementById('saveEditStudent');
    const deleteStudentModal = document.getElementById('deleteStudentModal');
    const deleteStudentModalClose = document.getElementById('deleteStudentModalClose');
    const cancelDeleteStudent = document.getElementById('cancelDeleteStudent');
    const deleteStudentForm = document.getElementById('deleteStudentForm');
    const confirmDeleteStudent = document.getElementById('confirmDeleteStudent');
    const deleteStudentMessage = document.getElementById('deleteStudentMessage');
    const deleteStudentFeedback = document.getElementById('deleteStudentFeedback');
    const studentPageToast = document.getElementById('studentPageToast');
    let selectedStudentNumber = '';

    function showStudentToast(message, isError) {
        if (!studentPageToast) return;
        studentPageToast.textContent = message;
        studentPageToast.className = 'student-page-toast' + (isError ? ' is-error' : ' is-success');
        window.setTimeout(function () {
            studentPageToast.className = 'student-page-toast hidden';
        }, 3200);
    }

    function closeDialog(dialog) {
        if (!dialog) return;
        dialog.close();
        document.body.classList.remove('modal-open');
    }

    function getStudent(studentNumber) {
        return students.find(function (student) { return student.id === studentNumber; }) || null;
    }

    function setEditStudentField(fieldName, value) {
        const field = editStudentForm?.elements.namedItem(fieldName);
        if (field) field.value = value === null || value === undefined ? '' : String(value);
    }

    async function loadStudentForView(student) {
        if (!viewStudentModal || !studentDetails || !studentViewFeedback) return;

        studentDetails.innerHTML = '';
        studentViewFeedback.textContent = 'Loading student details...';
        studentViewFeedback.className = 'add-student-feedback';
        studentViewFeedback.setAttribute('role', 'status');
        document.body.classList.add('modal-open');
        viewStudentModal.showModal();

        try {
            const profileId = Number(student?.student_profile_id);
            if (!Number.isInteger(profileId) || profileId < 1) {
                throw new Error('Student profile ID is unavailable.');
            }

            const response = await fetch(
                'process/student-record-process.php?student_profile_id=' + encodeURIComponent(String(profileId)),
                {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                }
            );
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error('The server returned an invalid response.');
            }

            const result = await response.json();
            if (!response.ok || !result.success || !result.student) {
                studentViewFeedback.textContent = result.message || 'Student details could not be loaded.';
                studentViewFeedback.classList.add('is-error');
                studentViewFeedback.setAttribute('role', 'alert');
                return;
            }

            const record = result.student;
            const details = [
                ['Student ID', record.student_number],
                ['Student Name', record.first_name + ' ' + record.last_name],
                ['Email', record.email],
                ['Phone', record.phone],
                ['Date of Birth', record.dob],
                ['Emergency Contact', record.emergency_contact],
                ['Programme', record.programme],
                ['Intake', record.intake],
                ['Academic Status', record.academic_status],
                ['Expected Completion Year', record.expected_Completion_year],
                ['Account Status', record.account_status],
                ['Registered', student.date]
            ];
            studentDetails.innerHTML = details.map(function (item) {
                return `<div><span>${escapeHtml(item[0])}</span><strong>${escapeHtml(item[1] || '—')}</strong></div>`;
            }).join('');
            studentViewFeedback.textContent = '';
        } catch (error) {
            studentViewFeedback.textContent = 'Student details could not be loaded. Please try again.';
            studentViewFeedback.classList.add('is-error');
            studentViewFeedback.setAttribute('role', 'alert');
            console.error('Student detail request failed:', error);
        }
    }

    async function loadStudentForEdit(student) {
        if (!editStudentForm || !editStudentModal || !editStudentFeedback || !saveEditStudent) return;

        editStudentForm.reset();
        editStudentFeedback.textContent = 'Loading student details...';
        editStudentFeedback.className = 'add-student-feedback';
        editStudentFeedback.setAttribute('role', 'status');
        saveEditStudent.disabled = true;
        saveEditStudent.setAttribute('aria-busy', 'true');
        document.body.classList.add('modal-open');
        editStudentModal.showModal();

        try {
            const profileId = Number(student?.student_profile_id);
            if (!Number.isInteger(profileId) || profileId < 1) {
                throw new Error('Student profile ID is unavailable.');
            }

            const response = await fetch(
                editStudentForm.getAttribute('action') + '?student_profile_id=' + encodeURIComponent(String(profileId)),
                {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                }
            );
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error('The server returned an invalid response.');
            }

            const result = await response.json();
            if (!response.ok || !result.success || !result.student) {
                editStudentFeedback.textContent = result.message || 'Student details could not be loaded.';
                editStudentFeedback.classList.add('is-error');
                editStudentFeedback.setAttribute('role', 'alert');
                return;
            }

            const record = result.student;
            setEditStudentField('student_profile_id', record.student_profile_id);
            setEditStudentField('student_number_display', record.student_number);
            setEditStudentField('first_name', record.first_name);
            setEditStudentField('last_name', record.last_name);
            setEditStudentField('email', record.email);
            setEditStudentField('phone', record.phone);
            setEditStudentField('dob', record.dob);
            setEditStudentField('emergency_contact', record.emergency_contact);
            setEditStudentField('programme_id', record.programme_id);
            setEditStudentField('intake_id', record.intake_id);
            setEditStudentField('academic_status_id', record.academic_status_id);
            setEditStudentField('expected_completion_year', record.expected_Completion_year);
            setEditStudentField('account_status', record.account_status);
            editStudentFeedback.textContent = '';
        } catch (error) {
            editStudentFeedback.textContent = 'Student details could not be loaded. Please try again.';
            editStudentFeedback.classList.add('is-error');
            editStudentFeedback.setAttribute('role', 'alert');
            console.error('Student detail request failed:', error);
        } finally {
            saveEditStudent.disabled = false;
            saveEditStudent.removeAttribute('aria-busy');
        }
    }

    document.addEventListener('click', function (event) {
        const rowButton = event.target.closest('.student-row-action');
        if (rowButton) {
            event.stopPropagation();
            const menu = rowButton.nextElementSibling;
            const opening = menu?.classList.contains('hidden');
            closeStudentMenus(opening ? menu : null);
            if (menu) {
                menu.classList.toggle('hidden', !opening);
                rowButton.setAttribute('aria-expanded', String(opening));
            }
            return;
        }

        const menuButton = event.target.closest('.student-action-menu button');
        if (menuButton) {
            event.stopPropagation();
            const row = menuButton.closest('tr');
            const studentNumber = row?.dataset.studentId;
            const action = menuButton.dataset.action;
            closeStudentMenus(null);
            if (!studentNumber) return;
            selectedStudentNumber = studentNumber;

            if (action === 'view') {
                const student = getStudent(studentNumber);
                if (student) loadStudentForView(student);
            }

            if (action === 'edit') {
                const student = getStudent(studentNumber);
                if (student) loadStudentForEdit(student);
            }

            if (action === 'delete') {
                const student = getStudent(studentNumber);
                if (deleteStudentMessage) {
                    deleteStudentMessage.textContent = `Mark student ${studentNumber} inactive? Their record will be retained.`;
                }
                if (deleteStudentFeedback) {
                    deleteStudentFeedback.textContent = '';
                    deleteStudentFeedback.className = 'add-student-feedback';
                    deleteStudentFeedback.setAttribute('role', 'status');
                }
                if (deleteStudentForm) {
                    deleteStudentForm.reset();
                    const profileIdField = deleteStudentForm.elements.namedItem('student_profile_id');
                    if (profileIdField) profileIdField.value = student?.student_profile_id ? String(student.student_profile_id) : '';
                }
                if (confirmDeleteStudent) {
                    const profileId = Number(student?.student_profile_id);
                    confirmDeleteStudent.disabled = !Number.isInteger(profileId) || profileId < 1;
                    confirmDeleteStudent.textContent = 'Mark Inactive';
                }
                document.body.classList.add('modal-open');
                deleteStudentModal?.showModal();
            }
            return;
        }

        closeStudentMenus(null);
    });

    if (viewStudentModalClose) viewStudentModalClose.addEventListener('click', function () { closeDialog(viewStudentModal); });
    if (closeViewStudent) closeViewStudent.addEventListener('click', function () { closeDialog(viewStudentModal); });
    if (editStudentModalClose) editStudentModalClose.addEventListener('click', function () { closeDialog(editStudentModal); });
    if (cancelEditStudent) cancelEditStudent.addEventListener('click', function () { closeDialog(editStudentModal); });
    if (deleteStudentModalClose) deleteStudentModalClose.addEventListener('click', function () { closeDialog(deleteStudentModal); });
    if (cancelDeleteStudent) cancelDeleteStudent.addEventListener('click', function () { closeDialog(deleteStudentModal); });

    [viewStudentModal, editStudentModal, deleteStudentModal].forEach(function (dialog) {
        if (!dialog) return;
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) closeDialog(dialog);
        });
    });

    if (editStudentForm && editStudentFeedback && saveEditStudent) {
        editStudentForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (!editStudentForm.checkValidity()) {
                editStudentForm.reportValidity();
                return;
            }

            saveEditStudent.disabled = true;
            saveEditStudent.setAttribute('aria-busy', 'true');
            saveEditStudent.textContent = 'Saving...';
            editStudentFeedback.textContent = '';
            editStudentFeedback.className = 'add-student-feedback';
            editStudentFeedback.setAttribute('role', 'status');

            try {
                const response = await fetch(editStudentForm.getAttribute('action'), {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: new FormData(editStudentForm),
                    credentials: 'same-origin'
                });
                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    throw new Error('The server returned an invalid response.');
                }

                const result = await response.json();
                if (!response.ok || !result.success || !result.student) {
                    editStudentFeedback.textContent = result.message || 'Student details could not be saved.';
                    editStudentFeedback.classList.add('is-error');
                    editStudentFeedback.setAttribute('role', 'alert');
                    return;
                }

                const updated = result.student;
                const student = getStudent(selectedStudentNumber);
                if (!student) {
                    editStudentFeedback.textContent = 'The updated record is no longer in the directory. Refresh the page and try again.';
                    editStudentFeedback.classList.add('is-error');
                    editStudentFeedback.setAttribute('role', 'alert');
                    return;
                }

                student.id = updated.student_number;
                student.initials = (updated.first_name[0] || '') + (updated.last_name[0] || '');
                student.name = updated.first_name + ' ' + updated.last_name;
                student.email = updated.email;
                student.phone = updated.phone;
                student.program = updated.programme;
                student.year = 'Expected ' + updated.expected_Completion_year;
                student.status = updated.account_status.replace(/^\w/, function (letter) { return letter.toUpperCase(); });
                loadStudents();
                editStudentFeedback.textContent = result.message || 'Student details updated successfully.';
                editStudentFeedback.classList.add('is-success');
                showStudentToast('Student details updated successfully.', false);
            } catch (error) {
                editStudentFeedback.textContent = 'Student details could not be saved. Please try again.';
                editStudentFeedback.classList.add('is-error');
                editStudentFeedback.setAttribute('role', 'alert');
                console.error('Student update request failed:', error);
            } finally {
                saveEditStudent.disabled = false;
                saveEditStudent.removeAttribute('aria-busy');
                saveEditStudent.textContent = 'Save Changes';
            }
        });
    }

    if (deleteStudentForm && deleteStudentFeedback && confirmDeleteStudent) {
        deleteStudentForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            const student = getStudent(selectedStudentNumber);
            const profileId = Number(deleteStudentForm.elements.namedItem('student_profile_id')?.value);
            if (!student || !Number.isInteger(profileId) || profileId < 1) {
                deleteStudentFeedback.textContent = 'Select a valid student record.';
                deleteStudentFeedback.className = 'add-student-feedback is-error';
                deleteStudentFeedback.setAttribute('role', 'alert');
                return;
            }

            confirmDeleteStudent.disabled = true;
            confirmDeleteStudent.setAttribute('aria-busy', 'true');
            confirmDeleteStudent.textContent = 'Marking Inactive...';
            deleteStudentFeedback.textContent = '';
            deleteStudentFeedback.className = 'add-student-feedback';
            deleteStudentFeedback.setAttribute('role', 'status');
            let succeeded = false;

            try {
                const response = await fetch(deleteStudentForm.getAttribute('action'), {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: new FormData(deleteStudentForm),
                    credentials: 'same-origin'
                });
                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    throw new Error('The server returned an invalid response.');
                }

                const result = await response.json();
                if (!response.ok || !result.success || !result.student) {
                    deleteStudentFeedback.textContent = result.message || 'The student account could not be marked inactive.';
                    deleteStudentFeedback.classList.add('is-error');
                    deleteStudentFeedback.setAttribute('role', 'alert');
                    return;
                }

                student.status = String(result.student.account_status).replace(/^\w/, function (letter) { return letter.toUpperCase(); });
                loadStudents();
                deleteStudentFeedback.textContent = result.message || 'Student account marked inactive. The record has been retained.';
                deleteStudentFeedback.classList.add('is-success');
                succeeded = true;
                confirmDeleteStudent.textContent = 'Marked Inactive';
            } catch (error) {
                deleteStudentFeedback.textContent = 'The student account could not be marked inactive. Please try again.';
                deleteStudentFeedback.classList.add('is-error');
                deleteStudentFeedback.setAttribute('role', 'alert');
                console.error('Student deactivation request failed:', error);
            } finally {
                confirmDeleteStudent.removeAttribute('aria-busy');
                if (!succeeded) {
                    confirmDeleteStudent.disabled = false;
                    confirmDeleteStudent.textContent = 'Mark Inactive';
                }
            }
        });
    }

    const addFacultyButton = document.getElementById('addFacultyButton');
    const facultyFormModal = document.getElementById('facultyFormModal');
    const facultyFormModalClose = document.getElementById('facultyFormModalClose');
    const cancelFacultyForm = document.getElementById('cancelFacultyForm');
    const facultyForm = document.getElementById('facultyForm');
    const facultyFormFeedback = document.getElementById('facultyFormFeedback');
    const facultyFormModalTitle = document.getElementById('facultyFormModalTitle');
    const facultyFormModalSubtitle = document.getElementById('facultyFormModalSubtitle');
    const saveFaculty = document.getElementById('saveFaculty');
    const viewFacultyModal = document.getElementById('viewFacultyModal');
    const viewFacultyModalClose = document.getElementById('viewFacultyModalClose');
    const closeViewFaculty = document.getElementById('closeViewFaculty');
    const facultyDetails = document.getElementById('facultyDetails');
    const deleteFacultyModal = document.getElementById('deleteFacultyModal');
    const deleteFacultyModalClose = document.getElementById('deleteFacultyModalClose');
    const cancelDeleteFaculty = document.getElementById('cancelDeleteFaculty');
    const confirmDeleteFaculty = document.getElementById('confirmDeleteFaculty');
    const deleteFacultyMessage = document.getElementById('deleteFacultyMessage');
    const deleteFacultyFeedback = document.getElementById('deleteFacultyFeedback');
    const facultyToast = document.getElementById('facultyToast');
    let facultyEditMode = false;
    let selectedFacultyId = '';

    function openFacultyDialog(dialog) {
        if (!dialog) return;
        document.body.classList.add('modal-open');
        dialog.showModal();
    }

    function closeFacultyDialog(dialog) {
        if (!dialog) return;
        dialog.close();
        document.body.classList.remove('modal-open');
    }

    function showFacultyToast(message, isError) {
        if (!facultyToast) return;
        facultyToast.textContent = message;
        facultyToast.className = 'student-page-toast' + (isError ? ' is-error' : ' is-success');
        window.setTimeout(function () { facultyToast.className = 'student-page-toast hidden'; }, 3200);
    }

    function getFacultyMember(facultyId) {
        return faculty.find(function (member) { return member.id === facultyId; }) || null;
    }

    if (addFacultyButton && facultyFormModal) {
        addFacultyButton.addEventListener('click', function () {
            facultyEditMode = false;
            if (facultyFormModalTitle) facultyFormModalTitle.textContent = 'Add Faculty';
            if (facultyFormModalSubtitle) facultyFormModalSubtitle.textContent = 'Create an academic faculty such as Business or Engineering.';
            if (saveFaculty) saveFaculty.textContent = 'Add Faculty';
            if (facultyForm) facultyForm.reset();
            if (facultyForm?.elements.faculty_code) facultyForm.elements.faculty_code.readOnly = false;
            if (facultyFormFeedback) {
                facultyFormFeedback.textContent = '';
                facultyFormFeedback.className = 'add-student-feedback';
            }
            openFacultyDialog(facultyFormModal);
            const firstInput = facultyForm?.querySelector('input:not([type="hidden"])');
            if (firstInput) window.setTimeout(function () { firstInput.focus(); }, 0);
        });
    }

    if (facultyFormModalClose) facultyFormModalClose.addEventListener('click', function () { closeFacultyDialog(facultyFormModal); });
    if (cancelFacultyForm) cancelFacultyForm.addEventListener('click', function () { closeFacultyDialog(facultyFormModal); });
    if (viewFacultyModalClose) viewFacultyModalClose.addEventListener('click', function () { closeFacultyDialog(viewFacultyModal); });
    if (closeViewFaculty) closeViewFaculty.addEventListener('click', function () { closeFacultyDialog(viewFacultyModal); });
    if (deleteFacultyModalClose) deleteFacultyModalClose.addEventListener('click', function () { closeFacultyDialog(deleteFacultyModal); });
    if (cancelDeleteFaculty) cancelDeleteFaculty.addEventListener('click', function () { closeFacultyDialog(deleteFacultyModal); });

    [facultyFormModal, viewFacultyModal, deleteFacultyModal].forEach(function (dialog) {
        if (!dialog) return;
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) closeFacultyDialog(dialog);
        });
    });

    document.addEventListener('click', function (event) {
        const rowButton = event.target.closest('.faculty-row-action');
        if (rowButton) {
            event.stopPropagation();
            const menu = rowButton.nextElementSibling;
            const opening = menu?.classList.contains('hidden');
            closeFacultyMenus(opening ? menu : null);
            if (menu) {
                menu.classList.toggle('hidden', !opening);
                rowButton.setAttribute('aria-expanded', String(opening));
            }
            return;
        }

        const menuButton = event.target.closest('.faculty-action-menu button');
        if (menuButton) {
            event.stopPropagation();
            const row = menuButton.closest('tr');
            const facultyId = row?.dataset.facultyId;
            const action = menuButton.dataset.action;
            closeFacultyMenus(null);
            if (!facultyId) return;
            const member = getFacultyMember(facultyId);
            if (!member) return;
            selectedFacultyId = facultyId;

            if (action === 'view') {
                if (facultyDetails) {
                    const details = [
                        ['Faculty Name', member.name], ['Faculty Code', member.code], ['Dean / Head', member.dean],
                        ['Contact Email', member.email], ['Contact Phone', member.phone],
                        ['Description', member.description], ['Status', member.status]
                    ];
                    facultyDetails.innerHTML = details.map(function (item) {
                        return `<div><span>${escapeHtml(item[0])}</span><strong>${escapeHtml(item[1] || '—')}</strong></div>`;
                    }).join('');
                }
                openFacultyDialog(viewFacultyModal);
            }

            if (action === 'edit') {
                facultyEditMode = true;
                if (facultyFormModalTitle) facultyFormModalTitle.textContent = 'Edit Faculty';
                if (facultyFormModalSubtitle) facultyFormModalSubtitle.textContent = 'Update the selected academic faculty.';
                if (saveFaculty) saveFaculty.textContent = 'Save Changes';
                if (facultyForm) {
                    facultyForm.reset();
                    facultyForm.elements.faculty_id.value = member.id;
                    facultyForm.elements.faculty_name.value = member.name;
                    facultyForm.elements.faculty_code.value = member.code;
                    facultyForm.elements.faculty_code.readOnly = true;
                    facultyForm.elements.dean.value = String(member.deanId || '');
                    facultyForm.elements.email.value = member.email;
                    facultyForm.elements.phone.value = member.phone;
                    facultyForm.elements.description.value = member.description;
                    facultyForm.elements.status.value = member.status;
                }
                if (facultyFormFeedback) {
                    facultyFormFeedback.textContent = '';
                    facultyFormFeedback.className = 'add-student-feedback';
                }
                openFacultyDialog(facultyFormModal);
            }

            if (action === 'deactivate') {
                if (deleteFacultyMessage) deleteFacultyMessage.textContent = `Mark ${member.name} (${member.code}) inactive? The faculty record will be kept.`;
                if (deleteFacultyFeedback) {
                    deleteFacultyFeedback.textContent = '';
                    deleteFacultyFeedback.className = 'add-student-feedback';
                }
                if (confirmDeleteFaculty) confirmDeleteFaculty.textContent = 'Mark Inactive';
                openFacultyDialog(deleteFacultyModal);
            }
            return;
        }

        closeFacultyMenus(null);
    });

    if (facultyForm) {
        facultyForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (!facultyForm.checkValidity()) {
                facultyForm.reportValidity();
                return;
            }

            const data = new FormData(facultyForm);
            const code = String(data.get('faculty_code')).trim().toUpperCase();
            if (!facultyEditMode) {
                data.set('faculty_code', code);
            }

            if (facultyFormFeedback) {
                facultyFormFeedback.textContent = '';
                facultyFormFeedback.className = 'add-student-feedback';
            }
            saveFaculty.disabled = true;
            saveFaculty.setAttribute('aria-busy', 'true');

            try {
                const endpoint = facultyEditMode
                    ? 'process/update-faculty-process.php'
                    : 'process/add-faculty-process.php';
                const response = await fetch(endpoint, {
                    method: 'POST',
                    body: data,
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                });
                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    throw new Error('The server returned an invalid response.');
                }

                const result = await response.json();
                if (!response.ok || !result.success || !result.faculty) {
                    if (facultyFormFeedback) {
                        facultyFormFeedback.textContent = result.message || 'The faculty could not be added.';
                        facultyFormFeedback.className = 'add-student-feedback is-error';
                    }
                    return;
                }

                if (facultyEditMode) {
                    const existingIndex = faculty.findIndex(function (member) {
                        return member.id === String(data.get('faculty_id'));
                    });
                    if (existingIndex >= 0) faculty[existingIndex] = result.faculty;
                    else faculty.unshift(result.faculty);
                    showFacultyToast(result.message || 'Faculty updated successfully.', false);
                } else {
                    faculty.unshift(result.faculty);
                    facultyPage = 1;
                    showFacultyToast(result.message || 'Faculty added successfully.', false);
                }
                loadFaculty();
                closeFacultyDialog(facultyFormModal);
                facultyForm.reset();
                facultyEditMode = false;
                facultyForm.elements.faculty_code.readOnly = false;
            } catch (error) {
                console.error('Faculty save request failed:', error);
                if (facultyFormFeedback) {
                    facultyFormFeedback.textContent = error instanceof Error
                        ? error.message
                        : 'The faculty could not be saved. Please try again.';
                    facultyFormFeedback.className = 'add-student-feedback is-error';
                }
            } finally {
                saveFaculty.disabled = false;
                saveFaculty.removeAttribute('aria-busy');
            }
        });
    }

    if (confirmDeleteFaculty) {
        confirmDeleteFaculty.addEventListener('click', async function () {
            if (!selectedFacultyId) return;
            if (deleteFacultyFeedback) {
                deleteFacultyFeedback.textContent = '';
                deleteFacultyFeedback.className = 'add-student-feedback';
            }
            confirmDeleteFaculty.disabled = true;
            confirmDeleteFaculty.setAttribute('aria-busy', 'true');

            try {
                const formData = new FormData();
                formData.append('faculty_id', selectedFacultyId);
                formData.append('csrf_token', facultyForm.elements.csrf_token.value);

                const response = await fetch('process/deactivate-faculty-process.php', {
                    method: 'POST',
                    body: formData,
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                });
                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    throw new Error('The server returned an invalid response.');
                }

                const result = await response.json();
                if (!response.ok || !result.success || !result.faculty) {
                    if (deleteFacultyFeedback) {
                        deleteFacultyFeedback.textContent = result.message || 'The faculty could not be marked inactive.';
                        deleteFacultyFeedback.className = 'add-student-feedback is-error';
                        deleteFacultyFeedback.setAttribute('role', 'alert');
                    }
                    return;
                }

                const member = getFacultyMember(selectedFacultyId);
                if (member) member.status = result.faculty.status;
                loadFaculty();
                closeFacultyDialog(deleteFacultyModal);
                showFacultyToast(result.message || 'Faculty marked inactive successfully.', false);
            } catch (error) {
                console.error('Faculty deactivation request failed:', error);
                if (deleteFacultyFeedback) {
                    deleteFacultyFeedback.textContent = error instanceof Error
                        ? error.message
                        : 'The faculty could not be marked inactive. Please try again.';
                    deleteFacultyFeedback.className = 'add-student-feedback is-error';
                    deleteFacultyFeedback.setAttribute('role', 'alert');
                }
            } finally {
                confirmDeleteFaculty.disabled = false;
                confirmDeleteFaculty.removeAttribute('aria-busy');
                confirmDeleteFaculty.textContent = 'Mark Inactive';
            }
        });
    }

    const addCourseButton = document.getElementById('addCourseButton');
    const courseFormModal = document.getElementById('courseFormModal');
    const courseFormModalClose = document.getElementById('courseFormModalClose');
    const cancelCourseForm = document.getElementById('cancelCourseForm');
    const courseForm = document.getElementById('courseForm');
    const courseFormFeedback = document.getElementById('courseFormFeedback');
    const courseFormModalTitle = document.getElementById('courseFormModalTitle');
    const courseFormModalSubtitle = document.getElementById('courseFormModalSubtitle');
    const saveCourse = document.getElementById('saveCourse');
    const viewCourseModal = document.getElementById('viewCourseModal');
    const viewCourseModalClose = document.getElementById('viewCourseModalClose');
    const closeViewCourse = document.getElementById('closeViewCourse');
    const courseDetails = document.getElementById('courseDetails');
    const deleteCourseModal = document.getElementById('deleteCourseModal');
    const deleteCourseModalClose = document.getElementById('deleteCourseModalClose');
    const cancelDeleteCourse = document.getElementById('cancelDeleteCourse');
    const confirmDeleteCourse = document.getElementById('confirmDeleteCourse');
    const deleteCourseMessage = document.getElementById('deleteCourseMessage');
    const courseToast = document.getElementById('courseToast');
    let courseEditMode = false;
    let selectedCourseCode = '';

    function openCourseDialog(dialog) {
        if (!dialog) return;
        document.body.classList.add('modal-open');
        dialog.showModal();
    }

    function closeCourseDialog(dialog) {
        if (!dialog) return;
        dialog.close();
        document.body.classList.remove('modal-open');
    }

    function showCourseToast(message, isError) {
        if (!courseToast) return;
        courseToast.textContent = message;
        courseToast.className = 'student-page-toast' + (isError ? ' is-error' : ' is-success');
        window.setTimeout(function () { courseToast.className = 'student-page-toast hidden'; }, 3200);
    }

    function getCourse(courseCode) {
        return courses.find(function (course) { return course.code.toLowerCase() === courseCode.toLowerCase(); }) || null;
    }

    if (addCourseButton && courseFormModal) {
        addCourseButton.addEventListener('click', function () {
            courseEditMode = false;
            if (courseFormModalTitle) courseFormModalTitle.textContent = 'Add Course';
            if (courseFormModalSubtitle) courseFormModalSubtitle.textContent = 'Create a new course record.';
            if (saveCourse) saveCourse.textContent = 'Save Course';
            if (courseForm) courseForm.reset();
            if (courseFormFeedback) {
                courseFormFeedback.textContent = '';
                courseFormFeedback.className = 'add-student-feedback';
            }
            openCourseDialog(courseFormModal);
            const firstInput = courseForm?.querySelector('input:not([type="hidden"])');
            if (firstInput) window.setTimeout(function () { firstInput.focus(); }, 0);
        });
    }

    if (courseFormModalClose) courseFormModalClose.addEventListener('click', function () { closeCourseDialog(courseFormModal); });
    if (cancelCourseForm) cancelCourseForm.addEventListener('click', function () { closeCourseDialog(courseFormModal); });
    if (viewCourseModalClose) viewCourseModalClose.addEventListener('click', function () { closeCourseDialog(viewCourseModal); });
    if (closeViewCourse) closeViewCourse.addEventListener('click', function () { closeCourseDialog(viewCourseModal); });
    if (deleteCourseModalClose) deleteCourseModalClose.addEventListener('click', function () { closeCourseDialog(deleteCourseModal); });
    if (cancelDeleteCourse) cancelDeleteCourse.addEventListener('click', function () { closeCourseDialog(deleteCourseModal); });

    [courseFormModal, viewCourseModal, deleteCourseModal].forEach(function (dialog) {
        if (!dialog) return;
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) closeCourseDialog(dialog);
        });
    });

    document.addEventListener('click', function (event) {
        const rowButton = event.target.closest('.course-row-action');
        if (rowButton) {
            event.stopPropagation();
            const menu = rowButton.nextElementSibling;
            const opening = menu?.classList.contains('hidden');
            closeCourseMenus(opening ? menu : null);
            if (menu) {
                menu.classList.toggle('hidden', !opening);
                rowButton.setAttribute('aria-expanded', String(opening));
            }
            return;
        }

        const menuButton = event.target.closest('.course-action-menu button');
        if (menuButton) {
            event.stopPropagation();
            const row = menuButton.closest('tr');
            const courseCode = row?.dataset.courseCode;
            const action = menuButton.dataset.action;
            closeCourseMenus(null);
            if (!courseCode) return;
            const course = getCourse(courseCode);
            if (!course) return;
            selectedCourseCode = courseCode;

            if (action === 'view') {
                if (courseDetails) {
                    const details = [
                        ['Course Name', course.title], ['Course ID', course.code], ['Department', course.department],
                        ['Assigned Lecturer', course.lecturer], ['Duration', course.duration], ['Credits', course.credits],
                        ['Academic Periods', course.academicPeriods], ['Status', course.status],
                        ['Programme Students', course.students], ['Description', course.description]
                    ];
                    courseDetails.innerHTML = details.map(function (item) {
                        const value = item[1] === null || item[1] === undefined || item[1] === '' ? '—' : item[1];
                        return `<div><span>${escapeHtml(item[0])}</span><strong>${escapeHtml(value)}</strong></div>`;
                    }).join('');
                }
                openCourseDialog(viewCourseModal);
            }

            if (action === 'edit') {
                courseEditMode = true;
                if (courseFormModalTitle) courseFormModalTitle.textContent = 'Edit Course';
                if (courseFormModalSubtitle) courseFormModalSubtitle.textContent = 'Update the selected course record.';
                if (saveCourse) saveCourse.textContent = 'Save Changes';
                if (courseForm) {
                    courseForm.elements.course_code_original.value = course.code;
                    courseForm.elements.title.value = course.title;
                    courseForm.elements.code.value = course.code;
                    courseForm.elements.description.value = course.description;
                    courseForm.elements.department_id.value = String(course.departmentId);
                    courseForm.elements.lecturer_id.value = String(course.lecturerId);
                    courseForm.elements.duration.value = course.duration;
                    courseForm.elements.credits.value = course.credits;
                    courseForm.elements.status_id.value = String(course.statusId);
                }
                if (courseFormFeedback) {
                    courseFormFeedback.textContent = '';
                    courseFormFeedback.className = 'add-student-feedback';
                }
                openCourseDialog(courseFormModal);
            }

            if (action === 'delete') {
                if (deleteCourseMessage) deleteCourseMessage.textContent = `Remove ${course.title} (${course.code}) from the course list?`;
                openCourseDialog(deleteCourseModal);
            }
            return;
        }

        closeCourseMenus(null);
    });

    if (courseForm) {
        courseForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (!courseForm.checkValidity()) {
                courseForm.reportValidity();
                return;
            }

            const data = new FormData(courseForm);
            const code = String(data.get('code')).trim().toUpperCase();
            const duplicate = courses.find(function (course) {
                return course.code.toLowerCase() === code.toLowerCase() &&
                    (!courseEditMode || course.code !== String(data.get('course_code_original')));
            });
            if (duplicate) {
                if (courseFormFeedback) {
                    courseFormFeedback.textContent = 'That Course ID is already in use.';
                    courseFormFeedback.className = 'add-student-feedback is-error';
                }
                return;
            }

            if (!courseEditMode) {
                try {
                    const response = await fetch('process/add-course-process.php', {
                        method: 'POST',
                        body: data,
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json' }
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success || !result.course) {
                        throw new Error(result.message || 'The course could not be added.');
                    }

                    courses.unshift(result.course);
                    if (courseStats) {
                        courseStats.total_courses += 1;
                        if (result.course.status.toLowerCase() === 'active') {
                            courseStats.active_courses += 1;
                        } else if (result.course.status.toLowerCase() === 'inactive') {
                            courseStats.inactive_courses += 1;
                        }
                    }
                    coursePage = 1;
                    renderCourses();
                    showCourseToast(result.message, false);
                    closeCourseDialog(courseFormModal);
                } catch (error) {
                    console.error('Course creation failed:', error);
                    if (courseFormFeedback) {
                        courseFormFeedback.textContent = error.message || 'The course could not be added. Please try again.';
                        courseFormFeedback.className = 'add-student-feedback is-error';
                    }
                }
                return;
            }

            const originalCode = String(data.get('course_code_original'));
            const course = getCourse(originalCode);
            if (!course) {
                if (courseFormFeedback) {
                    courseFormFeedback.textContent = 'The selected course is no longer available. Reload the page and try again.';
                    courseFormFeedback.className = 'add-student-feedback is-error';
                }
                return;
            }

            try {
                const response = await fetch('process/update-course-process.php', {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' }
                });
                const result = await response.json();
                if (!response.ok || !result.success || !result.course) {
                    throw new Error(result.message || 'The course could not be updated.');
                }

                const oldStatus = course.status.toLowerCase();
                const newStatus = result.course.status.toLowerCase();
                if (courseStats && oldStatus !== newStatus) {
                    if (oldStatus === 'active') courseStats.active_courses -= 1;
                    if (oldStatus === 'inactive') courseStats.inactive_courses -= 1;
                    if (newStatus === 'active') courseStats.active_courses += 1;
                    if (newStatus === 'inactive') courseStats.inactive_courses += 1;
                }
                Object.assign(course, result.course);
                renderCourses();
                showCourseToast(result.message, false);
                closeCourseDialog(courseFormModal);
            } catch (error) {
                console.error('Course update failed:', error);
                if (courseFormFeedback) {
                    courseFormFeedback.textContent = error.message || 'The course could not be updated. Please try again.';
                    courseFormFeedback.className = 'add-student-feedback is-error';
                }
            }
        });
    }

    if (confirmDeleteCourse) {
        confirmDeleteCourse.addEventListener('click', function () {
            courses = courses.filter(function (course) { return course.code !== selectedCourseCode; });
            renderCourses();
            showCourseToast('Course deleted successfully.', false);
            closeCourseDialog(deleteCourseModal);
        });
    }

    const markAttendanceButton = document.getElementById('markAttendanceButton');
    const attendanceFormModalClose = document.getElementById('attendanceFormModalClose');
    const cancelAttendanceForm = document.getElementById('cancelAttendanceForm');
    const attendanceToast = document.getElementById('attendanceToast');

    function openAttendanceDialog() {
        if (!attendanceFormModal) return;
        document.body.classList.add('modal-open');
        attendanceFormModal.showModal();
    }

    function closeAttendanceDialog() {
        if (!attendanceFormModal) return;
        attendanceFormModal.close();
        document.body.classList.remove('modal-open');
    }

    function showAttendanceToast(message, isError) {
        if (!attendanceToast) return;
        attendanceToast.textContent = message;
        attendanceToast.className = 'student-page-toast' + (isError ? ' is-error' : ' is-success');
        window.setTimeout(function () { attendanceToast.className = 'student-page-toast hidden'; }, 3200);
    }

    async function sendAttendanceAction(data) {
        const response = await fetch('process/attendance-process.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            body: data
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Attendance could not be saved.');
        }
        return result;
    }

    if (markAttendanceButton) {
        markAttendanceButton.addEventListener('click', function () {
            if (attendanceFormFeedback) {
                attendanceFormFeedback.textContent = '';
                attendanceFormFeedback.className = 'add-student-feedback';
            }
            setAttendanceCourseOptions();
            openAttendanceDialog();
        });
    }

    if (attendanceFormModalClose) attendanceFormModalClose.addEventListener('click', closeAttendanceDialog);
    if (cancelAttendanceForm) cancelAttendanceForm.addEventListener('click', closeAttendanceDialog);
    if (attendanceFormModal) {
        attendanceFormModal.addEventListener('click', function (event) {
            if (event.target === attendanceFormModal) closeAttendanceDialog();
        });
        attendanceFormModal.addEventListener('close', function () {
            document.body.classList.remove('modal-open');
        });
    }

    if (attendanceCourseSelect) {
        attendanceCourseSelect.addEventListener('change', function () {
            if (!attendanceCourseSelect.value) return;
            if (attendanceFormFeedback) {
                attendanceFormFeedback.textContent = '';
                attendanceFormFeedback.className = 'add-student-feedback';
            }
            loadAttendanceData(attendanceCourseSelect.value);
        });
    }

    if (startAttendanceForm) {
        startAttendanceForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (!startAttendanceForm.checkValidity()) {
                startAttendanceForm.reportValidity();
                return;
            }
            if (startAttendanceButton) startAttendanceButton.disabled = true;
            try {
                const data = new FormData(startAttendanceForm);
                data.set('action', 'start_register');
                const result = await sendAttendanceAction(data);
                closeAttendanceDialog();
                attendanceActiveRegister = result.activeRegister;
                renderLiveAttendance();
                await loadAttendanceData(result.activeRegister.offeringId);
                showAttendanceToast(result.message, false);
            } catch (error) {
                console.error('Attendance session start failed:', error);
                if (attendanceFormFeedback) {
                    attendanceFormFeedback.textContent = error.message || 'Attendance could not be started.';
                    attendanceFormFeedback.className = 'add-student-feedback is-error';
                }
            } finally {
                setAttendanceCourseOptions();
            }
        });
    }

    async function endAttendanceSession(automatic) {
        if (!attendanceActiveRegister || attendanceEnding) return;
        attendanceEnding = true;
        const endingRegister = attendanceActiveRegister;
        const data = new FormData(startAttendanceForm);
        data.set('action', 'close_register');
        data.set('register_id', String(endingRegister.id));
        try {
            const result = await sendAttendanceAction(data);
            attendanceActiveRegister = null;
            await loadAttendanceData();
            showAttendanceToast(automatic ? 'The 30-minute attendance session ended automatically.' : result.message, false);
        } catch (error) {
            console.error('Attendance session close failed:', error);
            showAttendanceToast(error.message || 'The attendance session could not be ended.', true);
            if (automatic) {
                attendanceActiveRegister = null;
                renderLiveAttendance();
            }
        } finally {
            attendanceEnding = false;
        }
    }

    if (endAttendanceButton) {
        endAttendanceButton.addEventListener('click', function () { endAttendanceSession(false); });
    }

    if (liveAttendanceRows) {
        liveAttendanceRows.addEventListener('change', function (event) {
            const select = event.target.closest('[data-attendance-status]');
            if (!select) return;
            const button = select.closest('tr')?.querySelector('[data-mark-student]');
            if (button) button.disabled = !select.value;
        });

        liveAttendanceRows.addEventListener('click', async function (event) {
            const button = event.target.closest('[data-mark-student]');
            if (!button || !attendanceActiveRegister) return;
            const studentId = button.dataset.markStudent;
            const row = button.closest('tr');
            const statusSelect = row?.querySelector('[data-attendance-status]');
            if (!studentId || !statusSelect?.value) {
                showAttendanceToast('Choose an attendance status first.', true);
                return;
            }

            button.disabled = true;
            const offeringId = attendanceActiveRegister.offeringId;
            const data = new FormData(startAttendanceForm);
            data.set('action', 'mark');
            data.set('register_id', String(attendanceActiveRegister.id));
            data.set('offering_id', String(offeringId));
            data.set('student_profile_id', studentId);
            data.set('status', statusSelect.value);
            try {
                const result = await sendAttendanceAction(data);
                await loadAttendanceData(offeringId);
                showAttendanceToast(result.message, false);
            } catch (error) {
                console.error('Attendance mark failed:', error);
                showAttendanceToast(error.message || 'Attendance could not be marked.', true);
                button.disabled = false;
            }
        });
    }

    const printAttendanceButton = document.getElementById('printAttendanceButton');
    if (printAttendanceButton) {
        printAttendanceButton.addEventListener('click', function () { window.print(); });
    }
    loadAttendanceData();

    const pageAction = new URLSearchParams(window.location.search).get('action');
    if (pageAction) {
        const actionButtonMap = {
            add: {
                students: 'addStudentButton',
                faculty: 'addFacultyButton',
                courses: 'addCourseButton',
                schedule: 'scheduleClassButton',
                class_schedule: 'scheduleClassButton',
                examinations: 'addExamButton',
                finance: 'addPaymentButton',
                announcements: 'createAnnouncementButton'
            }
        };
        const pageName = window.location.pathname.split('/').pop().replace('.php', '');
        const buttonId = actionButtonMap.add[pageName];
        if (buttonId) window.setTimeout(function () {
            document.getElementById(buttonId)?.click();
        }, 180);

        const recordId = new URLSearchParams(window.location.search).get('id');
        if (recordId && pageName === 'students') window.setTimeout(function () {
            const rowButton = document.querySelector('.student-row-action[data-student-id="' + recordId + '"]');
            if (!rowButton) return;
            rowButton.click();
            window.setTimeout(function () {
                const actionName = pageAction === 'edit' ? 'edit' : 'view';
                document.querySelector('.student-action-menu button[data-action="' + actionName + '"]')?.click();
            }, 50);
        }, 250);

        if (recordId && pageName === 'faculty') window.setTimeout(function () {
            const rowButton = document.querySelector('.faculty-row-action[data-faculty-id="' + recordId + '"]');
            if (!rowButton) return;
            rowButton.click();
            window.setTimeout(function () {
                document.querySelector('.faculty-action-menu button[data-action="view"]')?.click();
            }, 50);
        }, 250);

        if (recordId && pageName === 'courses') window.setTimeout(function () {
            const rowButton = document.querySelector('.course-row-action[data-course-code="' + recordId + '"]');
            if (!rowButton) return;
            rowButton.click();
            window.setTimeout(function () {
                document.querySelector('.course-action-menu button[data-action="view"]')?.click();
            }, 50);
        }, 250);
    }

    if (document.getElementById('dashboardGreeting')) {
        const now = new Date();
        const hour = now.getHours();
        const greeting = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';
        document.getElementById('dashboardGreeting').textContent = greeting + ', Administrator';
        document.getElementById('dashboardDateGreeting').textContent =
            now.toLocaleDateString('en-US', { weekday:'long', month:'long', day:'numeric', year:'numeric' }).toUpperCase();

        const dashboardCollected = 284650;
        const dashboardTarget = 310000;
        const dashboardPercent = Math.round(dashboardCollected / dashboardTarget * 100);
        const dashboardRemaining = dashboardTarget - dashboardCollected;
        const dashboardMonth = now.toLocaleDateString('en-US', { month:'long', year:'numeric' });
        if (document.getElementById('dashboardFeeCollected')) {
            document.getElementById('dashboardFeeCollected').textContent = '$' + dashboardCollected.toLocaleString();
            document.getElementById('dashboardFeePercent').textContent = dashboardPercent + '%';
            document.getElementById('dashboardFeeProgress').style.width = dashboardPercent + '%';
            document.getElementById('dashboardFeeTarget').textContent = 'Target: $' + dashboardTarget.toLocaleString();
            document.getElementById('dashboardFeeRemaining').textContent = '$' + dashboardRemaining.toLocaleString() + ' remaining';
            document.getElementById('dashboardFeeMonth').textContent = dashboardMonth;
        }

        const quickActionButton = document.getElementById('adminQuickAction');
        const quickActionMenu = document.getElementById('dashboardQuickActions');
        if (quickActionButton && quickActionMenu) {
            quickActionButton.addEventListener('click', function (event) {
                event.stopPropagation();
                const opening = quickActionMenu.classList.contains('hidden');
                quickActionMenu.classList.toggle('hidden', !opening);
                quickActionButton.setAttribute('aria-expanded', String(opening));
            });
            quickActionMenu.querySelectorAll('[data-action]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const destinations = {
                        student:'students.php?action=add',
                        faculty:'faculty.php?action=add',
                        course:'courses.php?action=add',
                        schedule:'class_schedule.php?action=add',
                        exam:'examinations.php?action=add',
                        payment:'finance.php?action=add',
                        announcement:'announcements.php?action=add'
                    };
                    window.location.href = destinations[button.dataset.action];
                });
            });
        }

        document.querySelectorAll('[data-dashboard-card]').forEach(function (card) {
            card.addEventListener('click', function () {
                const destinations = {
                    student:'students.php?action=add',
                    faculty:'faculty.php?action=add',
                    announcement:'announcements.php?action=add'
                };
                window.location.href = destinations[card.dataset.dashboardCard];
            });
        });

        const growthSelect = document.getElementById('growthRange');
        const growthLabels = document.getElementById('growthChartLabels');
        const studentLine = document.getElementById('growthStudentLine');
        const studentFill = document.getElementById('growthStudentFill');
        const retentionLine = document.getElementById('growthRetentionLine');
        const chartDatasets = {
            3:{ labels:['Sep','Oct','Nov'], students:'M0 176 C120 150 240 118 360 112 C480 106 600 72 720 54', retention:'M0 190 C120 178 240 160 360 154 C480 148 600 136 720 120', fill:'M0 176 C120 150 240 118 360 112 C480 106 600 72 720 54 L720 210 L0 210 Z' },
            6:{ labels:['Jun','Jul','Aug','Sep','Oct','Nov'], students:'M0 176 C60 168 120 132 180 128 C300 120 360 116 420 96 C540 86 630 72 720 54', retention:'M0 190 C90 182 180 170 270 158 C360 150 450 146 540 132 C630 128 680 120 720 120', fill:'M0 176 C60 168 120 132 180 128 C300 120 360 116 420 96 C540 86 630 72 720 54 L720 210 L0 210 Z' },
            12:{ labels:['Dec','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov'], students:'M0 176 C55 168 85 150 120 154 C165 158 180 118 240 128 C300 138 315 108 360 112 C405 116 430 84 480 92 C530 100 555 72 600 78 C650 84 675 48 720 54', retention:'M0 190 C70 184 100 170 150 174 C210 178 250 146 310 154 C370 162 410 138 470 142 C530 146 580 126 630 132 C675 136 700 118 720 120', fill:'M0 176 C55 168 85 150 120 154 C165 158 180 118 240 128 C300 138 315 108 360 112 C405 116 430 84 480 92 C530 100 555 72 600 78 C650 84 675 48 720 54 L720 210 L0 210 Z' }
        };
        if (growthSelect) growthSelect.addEventListener('change', function () {
            const dataset = chartDatasets[growthSelect.value];
            if (!dataset) return;
            studentLine.setAttribute('d', dataset.students);
            studentFill.setAttribute('d', dataset.fill);
            retentionLine.setAttribute('d', dataset.retention);
            growthLabels.innerHTML = dataset.labels.map(function (label) { return '<span>' + label + '</span>'; }).join('');
        });

        const globalSearch = document.getElementById('dashboardGlobalSearch');
        const searchResults = document.getElementById('dashboardSearchResults');
        const searchData = [
            { type:'Student', name:'Amaya Mitchell', id:'ST-2846', page:'students.php?action=view&id=ST-2846' },
            { type:'Student', name:'Daniel Roberts', id:'ST-2845', page:'students.php?action=view&id=ST-2845' },
            { type:'Faculty', name:'Dr. Alice Varrow', id:'FC-0186', page:'faculty.php?action=view&id=FC-0186' },
            { type:'Faculty', name:'Prof. Robert Henderson', id:'FC-0185', page:'faculty.php?action=view&id=FC-0185' },
            { type:'Course', name:'Management Theory & Organizational Behavior', id:'MGT401', page:'courses.php?action=view&id=MGT401' },
            { type:'Course', name:'Macroeconomic Analysis', id:'ECON202', page:'courses.php?action=view&id=ECON202' }
        ];
        if (globalSearch && searchResults) {
            globalSearch.addEventListener('input', function () {
                const query = globalSearch.value.trim().toLowerCase();
                if (!query) {
                    searchResults.classList.add('hidden');
                    searchResults.innerHTML = '';
                    return;
                }
                const matches = searchData.filter(function (item) {
                    return (item.name + ' ' + item.id + ' ' + item.type).toLowerCase().includes(query);
                }).slice(0, 8);
                searchResults.innerHTML = matches.length
                    ? matches.map(function (item) {
                        return '<a href="' + item.page + '"><span>' + escapeHtml(item.type) + '</span><strong>' + escapeHtml(item.name) + '</strong><small>' + escapeHtml(item.id) + '</small></a>';
                    }).join('')
                    : '<div class="dashboard-search-empty">No matching records found.</div>';
                searchResults.classList.remove('hidden');
            });
        }

        document.querySelectorAll('.dashboard-admission-menu-button').forEach(function (button) {
            button.addEventListener('click', function (event) {
                event.stopPropagation();
                const menu = button.nextElementSibling;
                const opening = menu.classList.contains('hidden');
                document.querySelectorAll('.dashboard-admission-menu').forEach(function (other) {
                    if (other !== menu) other.classList.add('hidden');
                });
                menu.classList.toggle('hidden', !opening);
                button.setAttribute('aria-expanded', String(opening));
            });
        });
        document.querySelectorAll('.dashboard-admission-menu [data-action]').forEach(function (button) {
            button.addEventListener('click', function () {
                const id = button.closest('.dashboard-admission-action').querySelector('.dashboard-admission-menu-button').dataset.studentId;
                window.location.href = 'students.php?action=' + button.dataset.action + '&id=' + encodeURIComponent(id);
            });
        });

        document.querySelectorAll('[href="#"]').forEach(function (link) {
            if (link.textContent.trim() === 'Account Profile') link.setAttribute('href', 'settings.php');
            if (link.textContent.trim() === 'System Settings') link.setAttribute('href', 'settings.php');
        });

        document.addEventListener('click', function (event) {
            if (quickActionMenu && !quickActionButton.contains(event.target) && !quickActionMenu.contains(event.target)) {
                quickActionMenu.classList.add('hidden');
                quickActionButton.setAttribute('aria-expanded', 'false');
            }
            if (searchResults && globalSearch && !globalSearch.contains(event.target) && !searchResults.contains(event.target)) {
                searchResults.classList.add('hidden');
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                if (quickActionMenu) quickActionMenu.classList.add('hidden');
                if (quickActionButton) quickActionButton.setAttribute('aria-expanded', 'false');
                if (searchResults) searchResults.classList.add('hidden');
            }
        });
    }
});
