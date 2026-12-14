document.addEventListener('DOMContentLoaded', function () {
    if (!document.body.classList.contains('admin-examinations-page')) return;

    const apiUrl = 'process/examinations-process.php';
    const examForm = document.getElementById('examForm');
    const examFormModal = document.getElementById('examFormModal');
    const examFormFeedback = document.getElementById('examFormFeedback');
    const examTableBody = document.getElementById('examTableBody');
    const examSearch = document.getElementById('examTableSearch');
    const headerExamSearch = document.getElementById('headerExamSearch');
    const examStatusFilter = document.getElementById('examStatusFilter');
    const examTypeFilter = document.getElementById('examTypeFilter');
    const examCalendarGrid = document.getElementById('examCalendarGrid');
    const examCalendarTitle = document.getElementById('examCalendarTitle');
    const examDetailsModal = document.getElementById('examDetailsModal');
    const examDetails = document.getElementById('examDetails');
    const examDeleteModal = document.getElementById('examDeleteModal');
    const examDeleteMessage = document.getElementById('examDeleteMessage');
    const examToast = document.getElementById('examToast');
    const offeringSelect = document.getElementById('examOfferingSelect');
    const categorySelect = document.getElementById('examCategorySelect');
    const saveExamButton = document.getElementById('saveExam');

    let assessments = [];
    let offerings = [];
    let categories = [];
    let todayKey = new Date().toISOString().slice(0, 10);
    let calendarDate = new Date();
    calendarDate = new Date(calendarDate.getFullYear(), calendarDate.getMonth(), 1);
    let selectedAssessmentId = '';
    let selectedCalendarDay = '';
    let toastTimer = null;

    function escapeHtml(value) {
        const element = document.createElement('span');
        element.textContent = String(value == null ? '' : value);
        return element.innerHTML;
    }

    function formatDate(key, options) {
        if (!key) return 'No due date';
        const parts = key.split('-').map(Number);
        if (parts.length !== 3 || !parts[0] || !parts[1] || !parts[2]) return 'No due date';
        return new Date(parts[0], parts[1] - 1, parts[2]).toLocaleDateString(
            'en-US',
            options || { month: 'short', day: 'numeric', year: 'numeric' }
        );
    }

    function assessmentStatus(assessment) {
        if (!assessment.dueDate) return 'No due date';
        return assessment.dueDate < todayKey ? 'Past due' : 'Upcoming';
    }

    function statusClass(status) {
        if (status === 'Past due') return 'status-overdue';
        if (status === 'No due date') return 'status-inactive';
        return 'status-scheduled';
    }

    function offeringLabel(offering) {
        return [
            offering.course,
            offering.courseId,
            offering.programme,
            offering.academicPeriod
        ].filter(Boolean).join(' · ');
    }

    function populateOfferings(selectedId) {
        if (!offeringSelect) return;
        const currentValue = selectedId == null ? offeringSelect.value : String(selectedId);
        offeringSelect.innerHTML = '<option value="">Select course offering</option>' +
            offerings.map(function (offering) {
                return '<option value="' + escapeHtml(offering.id) + '">' +
                    escapeHtml(offeringLabel(offering)) + '</option>';
            }).join('');
        offeringSelect.value = offerings.some(function (offering) {
            return String(offering.id) === currentValue;
        }) ? currentValue : '';
        updateSaveAvailability();
    }

    function populateCategories(selectedId) {
        if (!categorySelect) return;
        const currentValue = selectedId == null ? categorySelect.value : String(selectedId);
        categorySelect.innerHTML = '<option value="">Select exam type</option>' +
            categories.map(function (category) {
                return '<option value="' + escapeHtml(category.id) + '">' +
                    escapeHtml(category.name) + '</option>';
            }).join('');
        categorySelect.value = categories.some(function (category) {
            return String(category.id) === currentValue;
        }) ? currentValue : '';

        if (examTypeFilter) {
            const filterValue = examTypeFilter.value;
            examTypeFilter.innerHTML = '<option value="">All exam types</option>' +
                categories.map(function (category) {
                    return '<option value="' + escapeHtml(category.id) + '">' +
                        escapeHtml(category.name) + '</option>';
                }).join('');
            examTypeFilter.value = categories.some(function (category) {
                return String(category.id) === filterValue;
            }) ? filterValue : '';
        }
        updateSaveAvailability();
    }

    function updateSaveAvailability() {
        if (saveExamButton) {
            saveExamButton.disabled = offerings.length === 0 || categories.length === 0;
        }
    }

    function showToast(message, isError) {
        if (!examToast) return;
        window.clearTimeout(toastTimer);
        examToast.textContent = message;
        examToast.className = 'schedule-toast' + (isError ? ' is-error' : ' is-success');
        toastTimer = window.setTimeout(function () {
            examToast.className = 'schedule-toast hidden';
        }, 3500);
    }

    async function readResponse(response) {
        let result;
        try {
            result = await response.json();
        } catch (error) {
            throw new Error('The server returned an invalid response.');
        }
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'The examination request failed.');
        }
        return result;
    }

    async function loadAssessments() {
        if (examTableBody) {
            examTableBody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-[10px] text-[#7b8790]">Loading examination assessments…</td></tr>';
        }

        try {
            const response = await fetch(apiUrl, {
                method: 'GET',
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });
            const result = await readResponse(response);
            if (
                !Array.isArray(result.assessments)
                || !Array.isArray(result.offerings)
                || !Array.isArray(result.categories)
            ) {
                throw new Error('The examination response is incomplete.');
            }
            assessments = result.assessments;
            offerings = result.offerings;
            categories = result.categories;
            todayKey = result.today || todayKey;
            const csrfInput = examForm.elements.namedItem('csrf_token');
            if (csrfInput && result.csrfToken) csrfInput.value = result.csrfToken;
            populateOfferings();
            populateCategories();
            renderAll();
            return true;
        } catch (error) {
            console.error('Examination load failed:', error);
            if (examTableBody) {
                examTableBody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-[10px] text-[#a33b43]">Examinations could not be loaded. Refresh the page to try again.</td></tr>';
            }
            showToast(error.message || 'Examinations could not be loaded.', true);
            return false;
        }
    }

    function filteredAssessments() {
        const query = String((headerExamSearch && headerExamSearch.value) || (examSearch && examSearch.value) || '')
            .trim()
            .toLowerCase();
        const dueFilter = examStatusFilter ? examStatusFilter.value : '';
        return assessments.filter(function (assessment) {
            const matchesQuery = !query || [
                assessment.title,
                assessment.course,
                assessment.courseId,
                assessment.programme,
                assessment.academicPeriod,
                assessment.category,
                'EX-' + assessment.id
            ].join(' ').toLowerCase().includes(query);
            const matchesStatus = !dueFilter || assessmentStatus(assessment) === dueFilter;
            const matchesType = !examTypeFilter || !examTypeFilter.value ||
                String(assessment.categoryId) === examTypeFilter.value;
            const matchesDay = !selectedCalendarDay || assessment.dueDate === selectedCalendarDay;
            return matchesQuery && matchesStatus && matchesType && matchesDay;
        });
    }

    function updateSummary() {
        const upcoming = assessments.filter(function (assessment) {
            return assessment.dueDate && assessment.dueDate >= todayKey;
        }).length;
        const pastDue = assessments.filter(function (assessment) {
            return assessment.dueDate && assessment.dueDate < todayKey;
        }).length;
        const marks = assessments.reduce(function (sum, assessment) {
            return sum + Number(assessment.totalMarks || 0);
        }, 0);
        const setText = function (id, value) {
            const element = document.getElementById(id);
            if (element) element.textContent = Number(value).toLocaleString();
        };
        setText('examTotalStat', assessments.length);
        setText('upcomingExamStat', upcoming);
        setText('pastDueExamStat', pastDue);
        setText('examMarksStat', marks);
    }

    function getAssessment(id) {
        return assessments.find(function (assessment) {
            return String(assessment.id) === String(id);
        }) || null;
    }

    function renderTable() {
        if (!examTableBody) return;
        const visible = filteredAssessments();
        if (visible.length === 0) {
            examTableBody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-[10px] text-[#7b8790]">No examination assessments match your filters.</td></tr>';
        } else {
            examTableBody.innerHTML = visible.map(function (assessment) {
                const status = assessmentStatus(assessment);
                return '<tr data-exam-id="' + escapeHtml(assessment.id) + '">' +
                    '<td><div class="flex items-center gap-2.5"><span class="admin-course-icon">EX</span><span><strong>' +
                    escapeHtml(assessment.title) + '</strong><small>EX-' + escapeHtml(assessment.id) + '</small></span></div></td>' +
                    '<td>' + escapeHtml(assessment.category) + '</td>' +
                    '<td><strong class="admin-id">' + escapeHtml(assessment.courseId) + '</strong>' +
                    '<small class="mt-1 block max-w-48 truncate text-[8px] text-[#99a2a7]">' +
                    escapeHtml(assessment.course + ' · ' + assessment.programme + ' · ' + assessment.academicPeriod) +
                    '</small></td>' +
                    '<td><strong class="block text-[10px] text-[#59666f]">' + escapeHtml(formatDate(assessment.dueDate)) + '</strong></td>' +
                    '<td>' + Number(assessment.totalMarks).toLocaleString() + '</td>' +
                    '<td><span class="admin-status ' + statusClass(status) + '">' + escapeHtml(status) + '</span></td>' +
                    '<td><div class="exam-row-action-wrap"><button class="admin-row-action exam-row-action" type="button" aria-label="Actions for ' +
                    escapeHtml(assessment.title) + '" aria-expanded="false">•••</button>' +
                    '<div class="exam-action-menu hidden" role="menu">' +
                    '<button type="button" data-exam-action="view" role="menuitem">View Details</button>' +
                    '<button type="button" data-exam-action="edit" role="menuitem">Edit Assessment</button>' +
                    '<button type="button" data-exam-action="delete" role="menuitem" class="is-danger">Delete Assessment</button>' +
                    '</div></div></td></tr>';
            }).join('');
        }
        const count = document.getElementById('examResultCount');
        if (count) {
            count.textContent = visible.length
                ? 'Showing ' + visible.length + ' assessment' + (visible.length === 1 ? '' : 's')
                : 'No examinations found';
        }
        updateSummary();
        renderNextAssessment();
    }

    function renderCalendar() {
        if (!examCalendarGrid || !examCalendarTitle) return;
        examCalendarTitle.textContent = calendarDate.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
        examCalendarGrid.querySelectorAll('.admin-calendar-day').forEach(function (day) { day.remove(); });

        const year = calendarDate.getFullYear();
        const month = calendarDate.getMonth();
        const firstDay = new Date(year, month, 1);
        const gridStart = new Date(year, month, 1 - firstDay.getDay());
        for (let index = 0; index < 42; index += 1) {
            const date = new Date(gridStart);
            date.setDate(gridStart.getDate() + index);
            const dateKey = [
                date.getFullYear(),
                String(date.getMonth() + 1).padStart(2, '0'),
                String(date.getDate()).padStart(2, '0')
            ].join('-');
            const isCurrentMonth = date.getMonth() === month;
            const hasAssessment = assessments.some(function (assessment) {
                return assessment.dueDate === dateKey;
            });
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'admin-calendar-day';
            if (!isCurrentMonth) button.classList.add('is-muted');
            if (hasAssessment) button.classList.add('has-exam');
            if (dateKey === todayKey) button.classList.add('is-today');
            if (dateKey === selectedCalendarDay) button.setAttribute('aria-pressed', 'true');
            button.textContent = String(date.getDate());
            button.setAttribute('aria-label', formatDate(dateKey, { month: 'long', day: 'numeric', year: 'numeric' }));
            button.addEventListener('click', function () {
                if (!isCurrentMonth) return;
                selectedCalendarDay = selectedCalendarDay === dateKey ? '' : dateKey;
                renderCalendar();
                renderTable();
            });
            examCalendarGrid.appendChild(button);
        }
    }

    function renderNextAssessment() {
        const dateText = document.getElementById('nextExamDateText');
        const card = document.getElementById('nextExamCard');
        const button = document.getElementById('viewNextExam');
        const nextAssessment = assessments
            .filter(function (assessment) {
                return assessment.dueDate && assessment.dueDate >= todayKey;
            })
            .sort(function (left, right) {
                return left.dueDate.localeCompare(right.dueDate) || left.title.localeCompare(right.title);
            })[0];

        if (!nextAssessment) {
            if (dateText) dateText.textContent = 'No upcoming assessments';
            if (card) card.innerHTML = '<p class="text-[9px] text-[#89949b]">No assessments are due today or later.</p>';
            if (button) button.disabled = true;
            return;
        }

        if (dateText) dateText.textContent = formatDate(nextAssessment.dueDate, { weekday: 'long', month: 'long', day: 'numeric' });
        if (card) {
            const due = new Date(nextAssessment.dueDate + 'T00:00:00');
            card.innerHTML =
                '<div class="admin-event-date"><small>' + escapeHtml(due.toLocaleDateString('en-US', { month: 'short' }).toUpperCase()) +
                '</small><strong>' + due.getDate() + '</strong></div>' +
                '<div><h4 class="text-[11px] font-semibold">' + escapeHtml(nextAssessment.title) +
                '</h4><p class="mt-1 text-[9px] leading-[1.5] text-[#89949b]">' +
                escapeHtml(nextAssessment.course + ' (' + nextAssessment.courseId + ')') + '<br>' +
                escapeHtml(Number(nextAssessment.totalMarks).toLocaleString() + ' maximum marks') + '</p></div>';
        }
        if (button) {
            button.disabled = false;
            button.dataset.examId = String(nextAssessment.id);
        }
    }

    function renderAll() {
        renderCalendar();
        renderTable();
    }

    function openDialog(dialog) {
        if (!dialog) return;
        document.body.classList.add('modal-open');
        dialog.showModal();
    }

    function closeDialog(dialog) {
        if (!dialog) return;
        dialog.close();
        if (!document.querySelector('dialog[open]')) document.body.classList.remove('modal-open');
    }

    function setFormFeedback(message, isError) {
        if (!examFormFeedback) return;
        examFormFeedback.textContent = message;
        examFormFeedback.className = 'schedule-feedback' + (message ? (isError ? ' is-error' : ' is-info') : '');
    }

    function openCreateForm() {
        examForm.reset();
        examForm.elements.namedItem('id').value = '';
        examForm.elements.namedItem('due_date').value = todayKey;
        examForm.elements.namedItem('total_marks').value = '100';
        populateOfferings('');
        populateCategories('');
        const formIssue = !offerings.length
            ? 'Create a course offering before scheduling an examination.'
            : (!categories.length ? 'Add an exam type in the assignment category table before scheduling.' : '');
        setFormFeedback(formIssue, Boolean(formIssue));
        document.getElementById('examFormModalTitle').textContent = 'Schedule Examination';
        document.getElementById('examFormModalSubtitle').textContent = 'Save an examination assessment for a course offering.';
        saveExamButton.textContent = 'Save Examination';
        openDialog(examFormModal);
    }

    function openEditForm(assessment) {
        examForm.reset();
        examForm.elements.namedItem('id').value = String(assessment.id);
        examForm.elements.namedItem('title').value = assessment.title;
        examForm.elements.namedItem('due_date').value = assessment.dueDate;
        examForm.elements.namedItem('total_marks').value = String(assessment.totalMarks);
        examForm.elements.namedItem('description').value = assessment.description;
        populateOfferings(assessment.offeringId);
        populateCategories(assessment.categoryId);
        setFormFeedback('', false);
        document.getElementById('examFormModalTitle').textContent = 'Edit Examination';
        document.getElementById('examFormModalSubtitle').textContent = 'Update the selected examination assessment.';
        saveExamButton.textContent = 'Save Changes';
        openDialog(examFormModal);
    }

    function showDetails(assessment) {
        const details = [
            ['Examination', assessment.title],
            ['Reference', 'EX-' + assessment.id],
            ['Exam Type', assessment.category],
            ['Course', assessment.course + ' (' + assessment.courseId + ')'],
            ['Programme', assessment.programme],
            ['Academic Period', assessment.academicPeriod],
            ['Due Date', formatDate(assessment.dueDate, { month: 'long', day: 'numeric', year: 'numeric' })],
            ['Maximum Marks', Number(assessment.totalMarks).toLocaleString()],
            ['Status', assessmentStatus(assessment)],
            ['Description', assessment.description || '—']
        ];
        examDetails.innerHTML = details.map(function (item) {
            return '<div><span>' + escapeHtml(item[0]) + '</span><strong>' + escapeHtml(item[1]) + '</strong></div>';
        }).join('');
        openDialog(examDetailsModal);
    }

    document.getElementById('addExamButton')?.addEventListener('click', openCreateForm);
    document.getElementById('examFormModalClose')?.addEventListener('click', function () { closeDialog(examFormModal); });
    document.getElementById('cancelExamForm')?.addEventListener('click', function () { closeDialog(examFormModal); });
    document.getElementById('examDetailsClose')?.addEventListener('click', function () { closeDialog(examDetailsModal); });
    document.getElementById('closeExamDetails')?.addEventListener('click', function () { closeDialog(examDetailsModal); });
    document.getElementById('examDeleteClose')?.addEventListener('click', function () { closeDialog(examDeleteModal); });
    document.getElementById('cancelDeleteExam')?.addEventListener('click', function () { closeDialog(examDeleteModal); });

    [examFormModal, examDetailsModal, examDeleteModal].forEach(function (dialog) {
        dialog?.addEventListener('click', function (event) {
            if (event.target === dialog) closeDialog(dialog);
        });
        dialog?.addEventListener('close', function () {
            if (!document.querySelector('dialog[open]')) document.body.classList.remove('modal-open');
        });
    });

    document.getElementById('clearExamFilters')?.addEventListener('click', function () {
        if (examSearch) examSearch.value = '';
        if (headerExamSearch) headerExamSearch.value = '';
        if (examStatusFilter) examStatusFilter.value = '';
        if (examTypeFilter) examTypeFilter.value = '';
        selectedCalendarDay = '';
        renderAll();
    });

    [examSearch, headerExamSearch].forEach(function (input) {
        input?.addEventListener('input', function () {
            if (examSearch && headerExamSearch) {
                if (input === examSearch) headerExamSearch.value = examSearch.value;
                else examSearch.value = headerExamSearch.value;
            }
            selectedCalendarDay = '';
            renderAll();
        });
    });
    examStatusFilter?.addEventListener('change', function () {
        selectedCalendarDay = '';
        renderAll();
    });
    examTypeFilter?.addEventListener('change', function () {
        selectedCalendarDay = '';
        renderAll();
    });

    examTableBody?.addEventListener('click', function (event) {
        const actionButton = event.target.closest('[data-exam-action]');
        if (actionButton) {
            document.querySelectorAll('.exam-action-menu').forEach(function (menu) { menu.classList.add('hidden'); });
            document.querySelectorAll('.exam-row-action').forEach(function (button) { button.setAttribute('aria-expanded', 'false'); });
            const row = actionButton.closest('tr');
            const assessment = getAssessment(row && row.dataset.examId);
            if (!assessment) return;
            const action = actionButton.dataset.examAction;
            if (action === 'view') showDetails(assessment);
            if (action === 'edit') openEditForm(assessment);
            if (action === 'delete') {
                selectedAssessmentId = String(assessment.id);
                examDeleteMessage.textContent = 'Delete "' + assessment.title + '"? Student submission records, if any, will not be removed.';
                openDialog(examDeleteModal);
            }
            return;
        }

        const rowButton = event.target.closest('.exam-row-action');
        if (!rowButton) return;
        const menu = rowButton.nextElementSibling;
        const opening = menu && menu.classList.contains('hidden');
        document.querySelectorAll('.exam-action-menu').forEach(function (otherMenu) {
            otherMenu.classList.add('hidden');
            const otherButton = otherMenu.previousElementSibling;
            if (otherButton) otherButton.setAttribute('aria-expanded', 'false');
        });
        if (menu) {
            menu.classList.toggle('hidden', !opening);
            rowButton.setAttribute('aria-expanded', String(Boolean(opening)));
        }
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.exam-row-action, .exam-action-menu')) {
            document.querySelectorAll('.exam-action-menu').forEach(function (menu) { menu.classList.add('hidden'); });
            document.querySelectorAll('.exam-row-action').forEach(function (button) { button.setAttribute('aria-expanded', 'false'); });
        }
    });

    examForm?.addEventListener('submit', async function (event) {
        event.preventDefault();
        setFormFeedback('', false);
        if (!examForm.reportValidity()) return;

        const formData = new FormData(examForm);
        formData.set('action', formData.get('id') ? 'update' : 'create');
        saveExamButton.disabled = true;
        try {
            const response = await fetch(apiUrl, { method: 'POST', body: formData, headers: { Accept: 'application/json' } });
            const result = await readResponse(response);
            closeDialog(examFormModal);
            showToast(result.message, false);
            await loadAssessments();
        } catch (error) {
            console.error('Examination save failed:', error);
            setFormFeedback(error.message || 'Examination could not be saved.', true);
            showToast(error.message || 'Examination could not be saved.', true);
        } finally {
            updateSaveAvailability();
        }
    });

    document.getElementById('confirmDeleteExam')?.addEventListener('click', async function (event) {
        const button = event.currentTarget;
        button.disabled = true;
        const formData = new FormData(examForm);
        formData.set('action', 'delete');
        formData.set('id', selectedAssessmentId);
        try {
            const response = await fetch(apiUrl, { method: 'POST', body: formData, headers: { Accept: 'application/json' } });
            const result = await readResponse(response);
            closeDialog(examDeleteModal);
            showToast(result.message, false);
            await loadAssessments();
        } catch (error) {
            console.error('Examination delete failed:', error);
            closeDialog(examDeleteModal);
            showToast(error.message || 'Examination could not be deleted.', true);
        } finally {
            button.disabled = false;
        }
    });

    document.getElementById('examCalendarPrev')?.addEventListener('click', function () {
        calendarDate = new Date(calendarDate.getFullYear(), calendarDate.getMonth() - 1, 1);
        renderCalendar();
    });
    document.getElementById('examCalendarNext')?.addEventListener('click', function () {
        calendarDate = new Date(calendarDate.getFullYear(), calendarDate.getMonth() + 1, 1);
        renderCalendar();
    });
    document.getElementById('viewNextExam')?.addEventListener('click', function (event) {
        const assessment = getAssessment(event.currentTarget.dataset.examId);
        if (assessment) showDetails(assessment);
    });

    document.getElementById('downloadExamTimetable')?.addEventListener('click', function () {
        const rows = [['Assessment', 'Reference', 'Exam Type', 'Course', 'Programme', 'Academic Period', 'Due Date', 'Maximum Marks', 'Status']];
        assessments.slice().sort(function (left, right) {
            return left.dueDate.localeCompare(right.dueDate) || left.title.localeCompare(right.title);
        }).forEach(function (assessment) {
            rows.push([
                assessment.title,
                'EX-' + assessment.id,
                assessment.category,
                assessment.course + ' (' + assessment.courseId + ')',
                assessment.programme,
                assessment.academicPeriod,
                assessment.dueDate,
                assessment.totalMarks,
                assessmentStatus(assessment)
            ]);
        });
        const csv = rows.map(function (row) {
            return row.map(function (value) {
                return '"' + String(value == null ? '' : value).replace(/"/g, '""') + '"';
            }).join(',');
        }).join('\r\n');
        const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = 'yorkshire-examination-assessments.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
    });

    loadAssessments();
});
