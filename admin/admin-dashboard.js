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

    const addStudentButton = document.getElementById('addStudentButton');
    const addStudentDialog = document.getElementById('addStudentDialog');
    const closeAddStudentDialog = document.getElementById('closeAddStudentDialog');
    const cancelAddStudentDialog = document.getElementById('cancelAddStudentDialog');

    function closeStudentDialog() {
        if (addStudentDialog && addStudentDialog.open) addStudentDialog.close();
    }

    if (addStudentButton && addStudentDialog) {
        addStudentButton.addEventListener('click', function () {
            addStudentDialog.showModal();
            const firstNameInput = addStudentDialog.querySelector('[name="first_name"]');
            if (firstNameInput) firstNameInput.focus();
        });

        if (addStudentDialog.dataset.open === 'true') {
            addStudentDialog.showModal();
            const firstInvalidInput = addStudentDialog.querySelector(':invalid');
            if (firstInvalidInput) firstInvalidInput.focus();
        }

        addStudentDialog.addEventListener('click', function (event) {
            if (event.target === addStudentDialog) closeStudentDialog();
        });
    }

    if (closeAddStudentDialog) closeAddStudentDialog.addEventListener('click', closeStudentDialog);
    if (cancelAddStudentDialog) cancelAddStudentDialog.addEventListener('click', closeStudentDialog);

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
                ? `Showing ${visible} listed student record${visible === 1 ? '' : 's'}`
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

    const studentDetailsDialog = document.getElementById('studentDetailsDialog');
    const studentDetailsSubtitle = document.getElementById('studentDetailsSubtitle');
    const studentDetailsFeedback = document.getElementById('studentDetailsFeedback');
    const studentDetailsView = document.getElementById('studentDetailsView');
    const studentDetailsActions = document.getElementById('studentDetailsActions');
    const editStudentForm = document.getElementById('editStudentForm');
    const editStudentButton = document.getElementById('editStudentDetails');
    const resetStudentPasswordButton = document.getElementById('resetStudentPassword');
    const generatedPasswordPanel = document.getElementById('generatedPasswordPanel');
    const generatedStudentPassword = document.getElementById('generatedStudentPassword');
    let activeStudentProfileId = '';
    let activeStudentRecord = null;

    function setStudentDetailsFeedback(message, isError) {
        if (!studentDetailsFeedback) return;
        studentDetailsFeedback.textContent = message;
        studentDetailsFeedback.classList.toggle('text-[#9a3e45]', Boolean(isError));
        studentDetailsFeedback.classList.toggle('text-[#456778]', !isError);
    }

    function setStudentEditMode(isEditing) {
        if (!studentDetailsView || !studentDetailsActions || !editStudentForm) return;
        studentDetailsView.classList.toggle('hidden', isEditing);
        editStudentForm.classList.toggle('hidden', !isEditing);
        studentDetailsActions.classList.toggle('hidden', isEditing);
        if (!isEditing && activeStudentRecord) renderStudentRecord(activeStudentRecord);
    }

    function renderStudentRecord(student) {
        activeStudentRecord = student;
        const accountStatusLabel = student.account_status.charAt(0).toUpperCase() + student.account_status.slice(1);
        if (studentDetailsSubtitle) {
            studentDetailsSubtitle.textContent = `${student.first_name} ${student.last_name} · ${student.student_number}`;
        }

        const detailValues = {
            detailStudentNumber: student.student_number,
            detailAccountStatus: accountStatusLabel,
            detailEmail: student.email,
            detailPhone: student.phone,
            detailDob: student.dob,
            detailEmergencyContact: student.emergency_contact,
            detailProgramme: student.programme,
            detailIntake: student.intake,
            detailAcademicStatus: student.academic_status,
            detailCompletionYear: student.expected_Completion_year
        };
        Object.keys(detailValues).forEach(function (id) {
            const element = document.getElementById(id);
            if (element) element.textContent = detailValues[id] || 'Not provided';
        });

        if (editStudentForm) {
            editStudentForm.elements.first_name.value = student.first_name;
            editStudentForm.elements.last_name.value = student.last_name;
            editStudentForm.elements.email.value = student.email;
            editStudentForm.elements.phone.value = student.phone;
            editStudentForm.elements.dob.value = student.dob;
            editStudentForm.elements.emergency_contact.value = student.emergency_contact;
            editStudentForm.elements.programme_id.value = student.programme_id;
            editStudentForm.elements.intake_id.value = student.intake_id;
            editStudentForm.elements.academic_status_id.value = student.academic_status_id;
            editStudentForm.elements.expected_completion_year.value = student.expected_Completion_year;
            editStudentForm.elements.account_status.value = student.account_status;
        }

        if (editStudentButton) editStudentButton.disabled = false;
        if (resetStudentPasswordButton) resetStudentPasswordButton.disabled = false;
    }

    function updateStudentDirectoryRow(student) {
        const row = tableRows.find(function (item) {
            return item.dataset.studentId === String(student.student_profile_id);
        });
        if (!row) return;

        const name = `${student.first_name} ${student.last_name}`;
        const initials = `${student.first_name.charAt(0)}${student.last_name.charAt(0)}`.toUpperCase();
        const studentCell = row.cells[0];
        const avatar = studentCell.querySelector('.admin-avatar');
        const nameElement = studentCell.querySelector('strong');
        const emailElement = studentCell.querySelector('small');
        const idElement = row.cells[1].querySelector('.admin-id');
        const statusElement = row.cells[5].querySelector('.admin-status');

        if (avatar) avatar.textContent = initials;
        if (nameElement) nameElement.textContent = name;
        if (emailElement) emailElement.textContent = student.email;
        if (idElement) idElement.textContent = student.student_number;
        row.cells[2].textContent = student.programme;
        row.cells[3].textContent = `Expected ${student.expected_Completion_year}`;
        if (statusElement) {
            statusElement.textContent = accountStatusLabel;
            statusElement.className = `admin-status status-${student.account_status.toLowerCase()}`;
        }
        row.dataset.search = `${name} ${student.student_number} ${student.email} ${student.programme}`.toLowerCase();
        row.dataset.program = student.programme;
        row.dataset.status = accountStatusLabel;
        filterStudents();
    }

    async function readStudentRecordResponse(response) {
        const contentType = response.headers.get('content-type') || '';
        if (!contentType.includes('application/json')) {
            throw new Error('The server returned an invalid response.');
        }
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'The student request could not be completed.');
        }
        return result;
    }

    async function loadStudentRecord(studentProfileId) {
        const response = await fetch(
            `process/student-record-process.php?student_profile_id=${encodeURIComponent(studentProfileId)}`,
            { headers: { Accept: 'application/json' }, cache: 'no-store' }
        );
        const result = await readStudentRecordResponse(response);
        if (activeStudentProfileId === String(studentProfileId)) {
            renderStudentRecord(result.student);
        }
    }

    if (studentDetailsDialog) {
        document.querySelectorAll('.view-student-details').forEach(function (button) {
            button.addEventListener('click', async function () {
                activeStudentProfileId = button.dataset.studentId || '';
                activeStudentRecord = null;
                if (studentDetailsSubtitle) studentDetailsSubtitle.textContent = 'Loading student information...';
                if (generatedPasswordPanel) generatedPasswordPanel.classList.add('hidden');
                if (generatedStudentPassword) generatedStudentPassword.textContent = '';
                if (editStudentButton) editStudentButton.disabled = true;
                if (resetStudentPasswordButton) resetStudentPasswordButton.disabled = true;
                setStudentEditMode(false);
                setStudentDetailsFeedback('', false);
                if (!studentDetailsDialog.open) studentDetailsDialog.showModal();

                try {
                    await loadStudentRecord(activeStudentProfileId);
                } catch (error) {
                    setStudentDetailsFeedback(error.message, true);
                }
            });
        });

        studentDetailsDialog.addEventListener('click', function (event) {
            if (event.target === studentDetailsDialog) studentDetailsDialog.close();
        });

        studentDetailsDialog.addEventListener('close', function () {
            activeStudentProfileId = '';
            activeStudentRecord = null;
            if (generatedPasswordPanel) generatedPasswordPanel.classList.add('hidden');
            if (generatedStudentPassword) generatedStudentPassword.textContent = '';
            setStudentEditMode(false);
        });
    }

    const closeStudentDetailsButton = document.getElementById('closeStudentDetailsDialog');
    const doneStudentDetailsButton = document.getElementById('doneStudentDetails');
    const cancelEditStudentButton = document.getElementById('cancelEditStudent');

    if (closeStudentDetailsButton && studentDetailsDialog) {
        closeStudentDetailsButton.addEventListener('click', function () {
            studentDetailsDialog.close();
        });
    }
    if (doneStudentDetailsButton && studentDetailsDialog) {
        doneStudentDetailsButton.addEventListener('click', function () {
            studentDetailsDialog.close();
        });
    }
    if (editStudentButton) {
        editStudentButton.addEventListener('click', function () {
            if (activeStudentRecord) {
                setStudentEditMode(true);
                setStudentDetailsFeedback('', false);
                editStudentForm.elements.first_name.focus();
            }
        });
    }
    if (cancelEditStudentButton) {
        cancelEditStudentButton.addEventListener('click', function () {
            setStudentEditMode(false);
            setStudentDetailsFeedback('', false);
        });
    }

    if (editStudentForm) {
        editStudentForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (!editStudentForm.checkValidity()) {
                editStudentForm.reportValidity();
                return;
            }

            const saveButton = document.getElementById('saveStudentDetails');
            const body = new URLSearchParams(new FormData(editStudentForm));
            body.set('action', 'update');
            body.set('student_profile_id', activeStudentProfileId);
            if (saveButton) saveButton.disabled = true;
            setStudentDetailsFeedback('Saving student details...', false);

            try {
                const response = await fetch('process/student-record-process.php', {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: body
                });
                const result = await readStudentRecordResponse(response);
                renderStudentRecord(result.student);
                updateStudentDirectoryRow(result.student);
                setStudentEditMode(false);
                setStudentDetailsFeedback(result.message, false);
            } catch (error) {
                setStudentDetailsFeedback(error.message, true);
            } finally {
                if (saveButton) saveButton.disabled = false;
            }
        });
    }

    if (resetStudentPasswordButton) {
        resetStudentPasswordButton.addEventListener('click', async function () {
            if (!activeStudentProfileId || !window.confirm('Generate a new password and replace the student’s current password?')) return;

            const formToken = editStudentForm.elements.csrf_token.value;
            const body = new URLSearchParams({
                action: 'reset_password',
                student_profile_id: activeStudentProfileId,
                csrf_token: formToken
            });
            resetStudentPasswordButton.disabled = true;
            setStudentDetailsFeedback('Generating a new password...', false);

            try {
                const response = await fetch('process/student-record-process.php', {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: body
                });
                const result = await readStudentRecordResponse(response);
                generatedStudentPassword.textContent = result.password;
                generatedPasswordPanel.classList.remove('hidden');
                setStudentDetailsFeedback('Password reset successfully. Copy it now; it will not be shown again after closing this dialog.', false);
            } catch (error) {
                setStudentDetailsFeedback(error.message, true);
            } finally {
                resetStudentPasswordButton.disabled = false;
            }
        });
    }

    const copyGeneratedStudentPassword = document.getElementById('copyGeneratedStudentPassword');
    if (copyGeneratedStudentPassword) {
        copyGeneratedStudentPassword.addEventListener('click', async function () {
            try {
                await navigator.clipboard.writeText(generatedStudentPassword.textContent);
                setStudentDetailsFeedback('Generated password copied to clipboard.', false);
            } catch (error) {
                setStudentDetailsFeedback('Clipboard access was unavailable. Select and copy the password manually.', true);
            }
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
