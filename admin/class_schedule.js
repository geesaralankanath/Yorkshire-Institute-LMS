document.addEventListener('DOMContentLoaded', function () {
    const calendarElement = document.getElementById('scheduleCalendar');
    if (!calendarElement) return;

    const pad = function (value) { return String(value).padStart(2, '0'); };
    const toDateKey = function (date) {
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
    };
    const addDays = function (date, amount) {
        const copy = new Date(date);
        copy.setDate(copy.getDate() + amount);
        return copy;
    };
    const fromDateKey = function (key) {
        const parts = key.split('-').map(Number);
        return new Date(parts[0], parts[1] - 1, parts[2]);
    };
    const escapeHtml = function (value) {
        const element = document.createElement('span');
        element.textContent = String(value ?? '');
        return element.innerHTML;
    };
    const courseNames = [
        'Management Theory & Organizational Behavior',
        'Macroeconomic Analysis',
        'Leadership Development',
        'Corporate Finance & Risk',
        'Business Communication',
        'Strategic Marketing',
        'Mathematics for Computer Science',
        'Human Resource Management'
    ];
    const lecturers = [
        'Dr. Alice Varrow',
        'Prof. Robert Henderson',
        'Dr. Marcus Thorne',
        'Prof. Sarah Jenkins',
        'James Worthington',
        'Dr. Michael Chan',
        'Emma Thompson',
        'Dr. Robert Vance'
    ];

    const today = new Date();
    today.setHours(0, 0, 0, 0);
    let displayDate = new Date(today);
    let currentView = 'month';
    let selectedEventId = '';

    let events = [
        { id:'CLS-1001', title:'Organizational Behavior', course:courseNames[0], lecturer:lecturers[0], date:toDateKey(today), start:'09:00', end:'10:30', location:'Room 111', classType:'Physical', meetingLink:'', status:'Scheduled', notes:'Week 8 seminar and case study discussion.' },
        { id:'CLS-1002', title:'Macroeconomic Policy', course:courseNames[1], lecturer:lecturers[1], date:toDateKey(today), start:'11:00', end:'12:30', location:'Room 204', classType:'Hybrid', meetingLink:'https://meet.example.com/econ202', status:'Scheduled', notes:'Lecture on fiscal and monetary policy.' },
        { id:'CLS-1003', title:'Leadership Workshop', course:courseNames[2], lecturer:lecturers[2], date:toDateKey(addDays(today, 1)), start:'13:00', end:'14:30', location:'Room 302', classType:'Physical', meetingLink:'', status:'Scheduled', notes:'Group leadership simulation.' },
        { id:'CLS-1004', title:'Corporate Finance Lab', course:courseNames[3], lecturer:lecturers[5], date:toDateKey(addDays(today, 2)), start:'14:00', end:'15:30', location:'Lab 118', classType:'Physical', meetingLink:'', status:'Scheduled', notes:'Financial risk modelling practical.' },
        { id:'CLS-1005', title:'Business Communication', course:courseNames[4], lecturer:lecturers[6], date:toDateKey(addDays(today, 3)), start:'08:30', end:'10:00', location:'Online', classType:'Online', meetingLink:'https://meet.example.com/comm110', status:'Scheduled', notes:'Presentation and professional writing workshop.' },
        { id:'CLS-1006', title:'Marketing Strategy Review', course:courseNames[5], lecturer:lecturers[7], date:toDateKey(addDays(today, 5)), start:'10:00', end:'11:30', location:'Room 220', classType:'Physical', meetingLink:'', status:'Scheduled', notes:'Review of campaign proposals.' },
        { id:'CLS-1007', title:'Discrete Mathematics', course:courseNames[6], lecturer:lecturers[3], date:toDateKey(addDays(today, -2)), start:'09:30', end:'11:00', location:'Lab 2', classType:'Hybrid', meetingLink:'https://meet.example.com/mcs102', status:'Completed', notes:'Graph theory assessment.' },
        { id:'CLS-1008', title:'Human Resource Planning', course:courseNames[7], lecturer:lecturers[4], date:toDateKey(addDays(today, 7)), start:'13:30', end:'15:00', location:'Room 205', classType:'Physical', meetingLink:'', status:'Scheduled', notes:'Workforce planning exercise.' },
        { id:'CLS-1009', title:'Finance Revision Session', course:courseNames[3], lecturer:lecturers[5], date:toDateKey(addDays(today, 9)), start:'15:30', end:'17:00', location:'Online', classType:'Online', meetingLink:'https://meet.example.com/fin201', status:'Scheduled', notes:'Open revision session.' },
        { id:'CLS-1010', title:'Economics Seminar', course:courseNames[1], lecturer:lecturers[1], date:toDateKey(addDays(today, -5)), start:'11:00', end:'12:30', location:'Room 204', classType:'Physical', meetingLink:'', status:'Completed', notes:'Seminar completed.' }
    ];

    const search = document.getElementById('scheduleSearch');
    const headerSearch = document.getElementById('scheduleHeaderSearch');
    const courseFilter = document.getElementById('scheduleCourseFilter');
    const lecturerFilter = document.getElementById('scheduleLecturerFilter');
    const typeFilter = document.getElementById('scheduleTypeFilter');
    const statusFilter = document.getElementById('scheduleStatusFilter');
    const titleElement = document.getElementById('scheduleTitle');

    function getFilteredEvents() {
        const query = (headerSearch?.value || search?.value || '').trim().toLowerCase();
        const course = courseFilter?.value || '';
        const lecturer = lecturerFilter?.value || '';
        const type = typeFilter?.value || '';
        const status = statusFilter?.value || '';
        return events.filter(function (event) {
            const matchesSearch = !query || [event.title, event.course, event.lecturer].join(' ').toLowerCase().includes(query);
            return matchesSearch &&
                (!course || event.course === course) &&
                (!lecturer || event.lecturer === lecturer) &&
                (!type || event.classType === type) &&
                (!status || event.status === status);
        });
    }

    function updateFilters() {
        if (courseFilter) {
            const selected = courseFilter.value;
            courseFilter.innerHTML = '<option value="">All courses</option>' +
                [...new Set(events.map(function (event) { return event.course; }))].sort().map(function (course) {
                    return '<option>' + escapeHtml(course) + '</option>';
                }).join('');
            courseFilter.value = selected;
        }
        if (lecturerFilter) {
            const selected = lecturerFilter.value;
            lecturerFilter.innerHTML = '<option value="">All lecturers</option>' +
                [...new Set(events.map(function (event) { return event.lecturer; }))].sort().map(function (lecturer) {
                    return '<option>' + escapeHtml(lecturer) + '</option>';
                }).join('');
            lecturerFilter.value = selected;
        }
    }

    function updateStats() {
        const todayKey = toDateKey(today);
        const total = events.filter(function (event) { return event.status !== 'Cancelled'; }).length;
        const todayCount = events.filter(function (event) { return event.date === todayKey && event.status !== 'Cancelled'; }).length;
        const upcoming = events.filter(function (event) { return event.date > todayKey && event.status === 'Scheduled'; }).length;
        const completed = events.filter(function (event) { return event.status === 'Completed'; }).length;
        document.getElementById('totalScheduleStat').textContent = total;
        document.getElementById('todayScheduleStat').textContent = todayCount;
        document.getElementById('upcomingScheduleStat').textContent = upcoming;
        document.getElementById('completedScheduleStat').textContent = completed;
    }

    function eventClass(event) {
        const status = event.status.toLowerCase();
        if (status === 'cancelled') return 'schedule-event is-cancelled';
        if (status === 'completed') return 'schedule-event is-completed';
        const type = event.classType.toLowerCase();
        return 'schedule-event is-' + type;
    }

    function showTitle() {
        if (!titleElement) return;
        if (currentView === 'month') {
            titleElement.textContent = displayDate.toLocaleDateString('en-US', { month:'long', year:'numeric' });
        } else if (currentView === 'day') {
            titleElement.textContent = displayDate.toLocaleDateString('en-US', { weekday:'long', month:'long', day:'numeric', year:'numeric' });
        } else if (currentView === 'week') {
            const start = addDays(displayDate, -displayDate.getDay());
            const end = addDays(start, 6);
            titleElement.textContent = start.toLocaleDateString('en-US', { month:'short', day:'numeric' }) + ' – ' + end.toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' });
        } else {
            titleElement.textContent = 'Upcoming Classes';
        }
    }

    function eventButton(event) {
        return '<button type="button" class="' + eventClass(event) + '" draggable="true" data-event-id="' + escapeHtml(event.id) + '"><strong>' + escapeHtml(event.start) + ' ' + escapeHtml(event.title) + '</strong><small>' + escapeHtml(event.location) + '</small></button>';
    }

    function renderMonth() {
        const year = displayDate.getFullYear();
        const month = displayDate.getMonth();
        const first = new Date(year, month, 1);
        const start = addDays(first, -first.getDay());
        const visibleEvents = getFilteredEvents();
        let html = '<div class="schedule-month-head">' + ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].map(function (day) { return '<div>' + day + '</div>'; }).join('') + '</div>';
        html += '<div class="schedule-month-grid">';
        for (let index = 0; index < 42; index += 1) {
            const date = addDays(start, index);
            const dateKey = toDateKey(date);
            const dayEvents = visibleEvents.filter(function (event) { return event.date === dateKey; }).sort(function (a, b) { return a.start.localeCompare(b.start); });
            const outside = date.getMonth() !== month ? ' is-outside' : '';
            const current = dateKey === toDateKey(today) ? ' is-today' : '';
            html += '<div class="schedule-month-cell' + outside + current + '" data-date="' + dateKey + '" title="Drop class here"><span class="schedule-day-number">' + date.getDate() + '</span>' +
                dayEvents.map(eventButton).join('') + '</div>';
        }
        html += '</div>';
        calendarElement.innerHTML = html;
    }

    function renderWeek() {
        const start = addDays(displayDate, -displayDate.getDay());
        const visibleEvents = getFilteredEvents();
        let html = '<div class="schedule-week-grid"><div class="schedule-time-spacer"></div>';
        for (let dayIndex = 0; dayIndex < 7; dayIndex += 1) {
            const date = addDays(start, dayIndex);
            html += '<div class="schedule-week-head' + (toDateKey(date) === toDateKey(today) ? ' is-today' : '') + '">' + date.toLocaleDateString('en-US', { weekday:'short', day:'numeric' }) + '</div>';
        }
        for (let hour = 8; hour <= 18; hour += 1) {
            html += '<div class="schedule-time-label">' + pad(hour) + ':00</div>';
            for (let dayIndex = 0; dayIndex < 7; dayIndex += 1) {
                const date = addDays(start, dayIndex);
                const dateKey = toDateKey(date);
                const hourEvents = visibleEvents.filter(function (event) {
                    return event.date === dateKey && Number(event.start.slice(0, 2)) === hour;
                });
                html += '<div class="schedule-week-cell" data-date="' + dateKey + '">' + hourEvents.map(eventButton).join('') + '</div>';
            }
        }
        html += '</div>';
        calendarElement.innerHTML = html;
    }

    function renderDay() {
        const dateKey = toDateKey(displayDate);
        const visibleEvents = getFilteredEvents().filter(function (event) { return event.date === dateKey; }).sort(function (a, b) { return a.start.localeCompare(b.start); });
        let html = '<div class="schedule-day-list">';
        if (!visibleEvents.length) html += '<div class="schedule-empty">No scheduled classes for this day.</div>';
        visibleEvents.forEach(function (event) {
            html += '<article class="schedule-day-card"><div><strong>' + escapeHtml(event.start) + ' – ' + escapeHtml(event.end) + '</strong><span>' + escapeHtml(event.location) + '</span></div><button type="button" class="' + eventClass(event) + '" draggable="true" data-event-id="' + escapeHtml(event.id) + '"><strong>' + escapeHtml(event.title) + '</strong><small>' + escapeHtml(event.course) + ' • ' + escapeHtml(event.lecturer) + '</small></button></article>';
        });
        html += '</div>';
        calendarElement.innerHTML = html;
    }

    function renderList() {
        const visibleEvents = getFilteredEvents().sort(function (a, b) {
            return (a.date + ' ' + a.start).localeCompare(b.date + ' ' + b.start);
        });
        let html = '<div class="schedule-list">';
        if (!visibleEvents.length) html += '<div class="schedule-empty">No matching classes found.</div>';
        visibleEvents.forEach(function (event) {
            html += '<article class="schedule-list-row"><button type="button" class="' + eventClass(event) + '" data-event-id="' + escapeHtml(event.id) + '"><strong>' + escapeHtml(event.title) + '</strong><small>' + escapeHtml(event.course) + '</small></button><div><strong>' + fromDateKey(event.date).toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' }) + '</strong><small>' + escapeHtml(event.start) + ' – ' + escapeHtml(event.end) + '</small></div><div><strong>' + escapeHtml(event.lecturer) + '</strong><small>' + escapeHtml(event.location) + '</small></div><span class="schedule-status">' + escapeHtml(event.status) + '</span></article>';
        });
        html += '</div>';
        calendarElement.innerHTML = html;
    }

    function renderCalendar() {
        showTitle();
        if (currentView === 'week') renderWeek();
        else if (currentView === 'day') renderDay();
        else if (currentView === 'list') renderList();
        else renderMonth();
        updateStats();
        updateFilters();
    }

    const formModal = document.getElementById('scheduleFormModal');
    const form = document.getElementById('scheduleForm');
    const formFeedback = document.getElementById('scheduleFormFeedback');
    const detailsModal = document.getElementById('scheduleDetailsModal');
    const detailsElement = document.getElementById('scheduleDetails');
    const deleteModal = document.getElementById('scheduleDeleteModal');
    const deleteMessage = document.getElementById('scheduleDeleteMessage');
    const toast = document.getElementById('scheduleToast');

    function openModal(modal) {
        if (!modal) return;
        document.body.classList.add('modal-open');
        modal.showModal();
    }
    function closeModal(modal) {
        if (!modal) return;
        modal.close();
        document.body.classList.remove('modal-open');
    }
    function showToast(message, isError) {
        if (!toast) return;
        toast.textContent = message;
        toast.className = 'schedule-toast' + (isError ? ' is-error' : ' is-success');
        window.setTimeout(function () { toast.className = 'schedule-toast hidden'; }, 3200);
    }

    function getEvent(id) {
        return events.find(function (event) { return event.id === id; }) || null;
    }

    function findConflict(candidate, excludedId) {
        return events.find(function (event) {
            if (excludedId && event.id === excludedId) return false;
            if (event.status === 'Cancelled' || event.date !== candidate.date) return false;
            if (event.lecturer !== candidate.lecturer && event.location !== candidate.location) return false;
            return event.start < candidate.end && candidate.start < event.end &&
                (event.lecturer === candidate.lecturer || event.location === candidate.location);
        });
    }

    function populateForm(event) {
        if (!form) return;
        form.elements.event_id.value = event ? event.id : '';
        form.elements.title.value = event ? event.title : '';
        form.elements.course.value = event ? event.course : '';
        form.elements.lecturer.value = event ? event.lecturer : '';
        form.elements.date.value = event ? event.date : toDateKey(displayDate);
        form.elements.start.value = event ? event.start : '09:00';
        form.elements.end.value = event ? event.end : '10:30';
        form.elements.location.value = event ? event.location : '';
        form.elements.classType.value = event ? event.classType : '';
        form.elements.meetingLink.value = event ? event.meetingLink : '';
        form.elements.status.value = event ? event.status : 'Scheduled';
        form.elements.notes.value = event ? event.notes : '';
    }

    document.getElementById('scheduleClassButton')?.addEventListener('click', function () {
        populateForm(null);
        document.getElementById('scheduleFormModalTitle').textContent = 'Schedule Class';
        document.getElementById('scheduleFormModalSubtitle').textContent = 'Create a new class session.';
        document.getElementById('saveSchedule').textContent = 'Save Class';
        formFeedback.textContent = '';
        openModal(formModal);
    });

    document.getElementById('scheduleFormModalClose')?.addEventListener('click', function () { closeModal(formModal); });
    document.getElementById('cancelScheduleForm')?.addEventListener('click', function () { closeModal(formModal); });
    document.getElementById('scheduleDetailsClose')?.addEventListener('click', function () { closeModal(detailsModal); });
    document.getElementById('closeScheduleDetails')?.addEventListener('click', function () { closeModal(detailsModal); });
    document.getElementById('scheduleDeleteClose')?.addEventListener('click', function () { closeModal(deleteModal); });
    document.getElementById('cancelDeleteSchedule')?.addEventListener('click', function () { closeModal(deleteModal); });

    [formModal, detailsModal, deleteModal].forEach(function (modal) {
        modal?.addEventListener('click', function (event) {
            if (event.target === modal) closeModal(modal);
        });
    });

    form?.addEventListener('submit', function (event) {
        event.preventDefault();
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }
        const data = new FormData(form);
        if (String(data.get('end')) <= String(data.get('start'))) {
            formFeedback.textContent = 'End time must be after the start time.';
            formFeedback.className = 'schedule-feedback is-error';
            return;
        }
        if ((String(data.get('classType')) === 'Online' || String(data.get('classType')) === 'Hybrid') &&
            String(data.get('meetingLink')).trim() === '') {
            formFeedback.textContent = 'A meeting link is required for Online or Hybrid classes.';
            formFeedback.className = 'schedule-feedback is-error';
            return;
        }
        const candidate = {
            id: String(data.get('event_id') || ''),
            title: String(data.get('title')).trim(),
            course: String(data.get('course')),
            lecturer: String(data.get('lecturer')),
            date: String(data.get('date')),
            start: String(data.get('start')),
            end: String(data.get('end')),
            location: String(data.get('location')).trim(),
            classType: String(data.get('classType')),
            meetingLink: String(data.get('meetingLink')).trim(),
            status: String(data.get('status')),
            notes: String(data.get('notes')).trim()
        };
        const conflict = findConflict(candidate, candidate.id || null);
        if (conflict) {
            formFeedback.textContent = 'Schedule conflict: ' + conflict.lecturer + ' or ' + conflict.location + ' is already booked at that time.';
            formFeedback.className = 'schedule-feedback is-error';
            return;
        }
        if (candidate.id) {
            const existing = getEvent(candidate.id);
            if (!existing) return;
            Object.assign(existing, candidate);
            showToast('Class updated successfully.', false);
        } else {
            candidate.id = 'CLS-' + (1000 + events.length + 1);
            events.push(candidate);
            showToast('Class scheduled successfully.', false);
        }
        closeModal(formModal);
        renderCalendar();
    });

    function showDetails(id) {
        selectedEventId = id;
        const event = getEvent(id);
        if (!event) return;
        detailsElement.innerHTML = [
            ['Class Title', event.title], ['Course / Programme', event.course], ['Assigned Lecturer', event.lecturer],
            ['Class Date', fromDateKey(event.date).toLocaleDateString('en-US', { weekday:'short', month:'long', day:'numeric', year:'numeric' })],
            ['Time', event.start + ' – ' + event.end], ['Location', event.location], ['Class Type', event.classType],
            ['Meeting Link', event.meetingLink || '—'], ['Status', event.status], ['Notes', event.notes || '—']
        ].map(function (item) {
            return '<div><span>' + escapeHtml(item[0]) + '</span><strong>' + escapeHtml(item[1]) + '</strong></div>';
        }).join('');
        openModal(detailsModal);
    }

    calendarElement.addEventListener('click', function (event) {
        const button = event.target.closest('[data-event-id]');
        if (button) showDetails(button.dataset.eventId);
    });

    calendarElement.addEventListener('dragstart', function (event) {
        const button = event.target.closest('[data-event-id]');
        if (button) event.dataTransfer.setData('text/plain', button.dataset.eventId);
    });
    calendarElement.addEventListener('dragover', function (event) {
        const cell = event.target.closest('[data-date]');
        if (cell) event.preventDefault();
    });
    calendarElement.addEventListener('drop', function (event) {
        const cell = event.target.closest('[data-date]');
        if (!cell) return;
        event.preventDefault();
        const id = event.dataTransfer.getData('text/plain');
        const scheduled = getEvent(id);
        if (!scheduled) return;
        const candidate = Object.assign({}, scheduled, { date: cell.dataset.date });
        const conflict = findConflict(candidate, id);
        if (conflict) {
            showToast('Cannot move class: conflict with ' + conflict.lecturer + ' at ' + conflict.location + '.', true);
            return;
        }
        if (window.confirm('Move "' + scheduled.title + '" to ' + fromDateKey(candidate.date).toLocaleDateString() + ' at ' + scheduled.start + '?')) {
            scheduled.date = candidate.date;
            showToast('Class rescheduled successfully.', false);
            renderCalendar();
        }
    });

    document.getElementById('editScheduleClass')?.addEventListener('click', function () {
        const event = getEvent(selectedEventId);
        if (!event) return;
        closeModal(detailsModal);
        populateForm(event);
        document.getElementById('scheduleFormModalTitle').textContent = 'Edit Class';
        document.getElementById('scheduleFormModalSubtitle').textContent = 'Update the selected class details.';
        document.getElementById('saveSchedule').textContent = 'Save Changes';
        formFeedback.textContent = '';
        openModal(formModal);
    });
    document.getElementById('rescheduleClass')?.addEventListener('click', function () {
        const event = getEvent(selectedEventId);
        if (!event) return;
        closeModal(detailsModal);
        populateForm(event);
        document.getElementById('scheduleFormModalTitle').textContent = 'Reschedule Class';
        document.getElementById('scheduleFormModalSubtitle').textContent = 'Choose a new date and time.';
        document.getElementById('saveSchedule').textContent = 'Apply Reschedule';
        formFeedback.textContent = '';
        openModal(formModal);
    });
    document.getElementById('deleteScheduleClass')?.addEventListener('click', function () {
        const event = getEvent(selectedEventId);
        if (!event) return;
        closeModal(detailsModal);
        document.getElementById('scheduleDeleteMessage').textContent = 'Delete "' + event.title + '" scheduled for ' + event.date + '?';
        openModal(deleteModal);
    });
    document.getElementById('confirmDeleteSchedule')?.addEventListener('click', function () {
        events = events.filter(function (event) { return event.id !== selectedEventId; });
        closeModal(deleteModal);
        showToast('Class deleted successfully.', false);
        renderCalendar();
    });

    document.getElementById('schedulePrev')?.addEventListener('click', function () {
        if (currentView === 'month') displayDate = new Date(displayDate.getFullYear(), displayDate.getMonth() - 1, 1);
        else if (currentView === 'week') displayDate = addDays(displayDate, -7);
        else if (currentView === 'day') displayDate = addDays(displayDate, -1);
        renderCalendar();
    });
    document.getElementById('scheduleNext')?.addEventListener('click', function () {
        if (currentView === 'month') displayDate = new Date(displayDate.getFullYear(), displayDate.getMonth() + 1, 1);
        else if (currentView === 'week') displayDate = addDays(displayDate, 7);
        else if (currentView === 'day') displayDate = addDays(displayDate, 1);
        renderCalendar();
    });
    document.getElementById('scheduleToday')?.addEventListener('click', function () {
        displayDate = new Date(today);
        renderCalendar();
    });
    document.querySelectorAll('[data-view]').forEach(function (button) {
        button.addEventListener('click', function () {
            currentView = button.dataset.view;
            document.querySelectorAll('[data-view]').forEach(function (item) { item.classList.toggle('is-active', item === button); });
            renderCalendar();
        });
    });

    [search, headerSearch, courseFilter, lecturerFilter, typeFilter, statusFilter].forEach(function (control) {
        if (!control) return;
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', renderCalendar);
    });
    if (search && headerSearch) {
        search.addEventListener('input', function () { headerSearch.value = search.value; });
        headerSearch.addEventListener('input', function () { search.value = headerSearch.value; });
    }
    document.getElementById('clearScheduleFilters')?.addEventListener('click', function () {
        if (search) search.value = '';
        if (headerSearch) headerSearch.value = '';
        if (courseFilter) courseFilter.value = '';
        if (lecturerFilter) lecturerFilter.value = '';
        if (typeFilter) typeFilter.value = '';
        if (statusFilter) statusFilter.value = '';
        renderCalendar();
    });

    renderCalendar();
});
