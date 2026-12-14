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
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    let displayDate = new Date(today);
    let currentView = 'month';
    let events = [];
    let offerings = [];
    let courses = [];
    let scheduleLoadFailed = false;
    let selectedEventId = '';
    let scheduleEditMode = false;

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
        return '<button type="button" class="' + eventClass(event) + '" data-event-id="' + escapeHtml(event.id) + '"><strong>' + escapeHtml(event.start) + ' ' + escapeHtml(event.title) + '</strong><small>' + escapeHtml(event.location) + '</small></button>';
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
            html += '<div class="schedule-month-cell' + outside + current + '"><span class="schedule-day-number">' + date.getDate() + '</span>' +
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
            html += '<article class="schedule-day-card"><div><strong>' + escapeHtml(event.start) + ' – ' + escapeHtml(event.end) + '</strong><span>' + escapeHtml(event.location) + '</span></div><button type="button" class="' + eventClass(event) + '" data-event-id="' + escapeHtml(event.id) + '"><strong>' + escapeHtml(event.title) + '</strong><small>' + escapeHtml(event.course) + ' • ' + escapeHtml(event.lecturer) + '</small></button></article>';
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
    const offeringNotice = document.getElementById('scheduleOfferingNotice');
    const offeringBanner = document.getElementById('scheduleOfferingBanner');
    const scheduleButton = document.getElementById('scheduleClassButton');
    const saveButton = document.getElementById('saveSchedule');
    const toast = document.getElementById('scheduleToast');
    let scheduleLoading = false;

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

    function findConflict(candidate, excludedId) {
        if (candidate.status === 'Cancelled') return null;
        return events.find(function (event) {
            if (excludedId && event.id === String(excludedId)) return false;
            if (event.status === 'Cancelled' || event.date !== candidate.date) return false;
            if (event.lecturer !== candidate.lecturer && event.location !== candidate.location) return false;
            return event.start < candidate.end && candidate.start < event.end &&
                (event.lecturer === candidate.lecturer || event.location === candidate.location);
        });
    }

    function populateForm(event) {
        if (!form) return;
        form.reset();
        form.elements.session_id.value = event ? event.id : '';
        form.elements.date.value = event ? event.date : toDateKey(displayDate);
        form.elements.date.removeAttribute('min');
        form.elements.date.removeAttribute('max');
        form.elements.start.value = event ? event.start : '09:00';
        form.elements.end.value = event ? event.end : '10:30';
        form.elements.title.value = event ? event.title : '';
        form.elements.offering_id.value = event ? String(event.offeringId) : '';
        form.elements.location.value = event ? event.location : '';
        form.elements.classType.value = event ? event.classType : '';
        form.elements.link.value = event ? event.meetingLink : '';
        form.elements.status.value = event ? event.status : 'Scheduled';
        const offering = event ? offerings.find(function (item) { return item.id === event.offeringId; }) : null;
        if (offering) {
            form.elements.date.min = offering.startDate;
            form.elements.date.max = offering.endDate;
        }
        updateMeetingLinkRequirement();
    }

    function updateMeetingLinkRequirement() {
        if (!form) return;
        const category = form.elements.classType.value;
        form.elements.link.required = category === 'Online' || category === 'Hybrid';
    }

    function getEvent(id) {
        return events.find(function (event) { return event.id === String(id); }) || null;
    }

    function setOfferingOptions() {
        const select = form?.elements.offering_id;
        if (!select) return;
        select.replaceChildren(new Option('Select course', ''));
        courses.forEach(function (course) {
            const group = document.createElement('optgroup');
            group.label = course.name + ' (' + course.id + ')';
            if (course.offerings.length === 0) {
                const unavailable = new Option('No course offering configured', '');
                unavailable.disabled = true;
                group.appendChild(unavailable);
            } else {
                course.offerings.forEach(function (offering) {
                    group.appendChild(new Option(offering.label, String(offering.id)));
                });
            }
            select.appendChild(group);
        });
    }

    form?.elements.offering_id.addEventListener('change', function () {
        const offering = offerings.find(function (item) { return String(item.id) === form.elements.offering_id.value; });
        const dateField = form.elements.date;
        if (!offering) {
            dateField.removeAttribute('min');
            dateField.removeAttribute('max');
            return;
        }
        dateField.min = offering.startDate;
        dateField.max = offering.endDate;
        if (dateField.value < offering.startDate || dateField.value > offering.endDate) {
            dateField.value = offering.startDate;
        }
    });
    form?.elements.classType.addEventListener('change', updateMeetingLinkRequirement);

    scheduleButton?.addEventListener('click', function () {
        scheduleEditMode = false;
        populateForm(null);
        document.getElementById('scheduleFormModalTitle').textContent = 'Schedule Class';
        document.getElementById('scheduleFormModalSubtitle').textContent = 'Create a new class session.';
        document.getElementById('saveSchedule').textContent = 'Save Class';
        formFeedback.textContent = '';
        formFeedback.className = 'schedule-feedback';
        if (offeringNotice) {
            offeringNotice.textContent = scheduleLoadFailed
                ? 'Course offerings could not be loaded. Refresh the page before scheduling a class.'
                : (offerings.length
                    ? 'Choose a course and its programme offering. The class date must be within the offering dates.'
                    : 'Courses are listed, but no course offerings are configured. Create an offering before scheduling a class.');
            offeringNotice.className = scheduleLoadFailed
                ? 'schedule-feedback is-error'
                : 'schedule-feedback is-info';
        }
        if (saveButton) saveButton.disabled = scheduleLoadFailed || offerings.length === 0;
        openModal(formModal);
    });

    document.getElementById('scheduleFormModalClose')?.addEventListener('click', function () { closeModal(formModal); });
    document.getElementById('cancelScheduleForm')?.addEventListener('click', function () { closeModal(formModal); });
    document.getElementById('scheduleDetailsClose')?.addEventListener('click', function () { closeModal(detailsModal); });
    document.getElementById('closeScheduleDetails')?.addEventListener('click', function () { closeModal(detailsModal); });

    [formModal, detailsModal].forEach(function (modal) {
        modal?.addEventListener('click', function (event) {
            if (event.target === modal) closeModal(modal);
        });
    });

    form?.addEventListener('submit', async function (event) {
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
        const offering = offerings.find(function (item) { return String(item.id) === String(data.get('offering_id')); });
        if (!offering) {
            formFeedback.textContent = 'Choose a valid course offering before scheduling the class.';
            formFeedback.className = 'schedule-feedback is-error';
            return;
        }
        const candidate = {
            title: String(data.get('title')).trim(),
            offeringId: offering.id,
            course: offering.course,
            programme: offering.programme,
            lecturer: offering.lecturer,
            date: String(data.get('date')),
            start: String(data.get('start')),
            end: String(data.get('end')),
            location: String(data.get('location')).trim(),
            classType: String(data.get('classType')),
            meetingLink: String(data.get('link')).trim(),
            status: String(data.get('status'))
        };
        const sessionId = String(data.get('session_id') || '');
        const conflict = findConflict(candidate, sessionId);
        if (conflict) {
            formFeedback.textContent = 'Schedule conflict: ' + conflict.lecturer + ' or ' + conflict.location + ' is already booked at that time.';
            formFeedback.className = 'schedule-feedback is-error';
            return;
        }

        if (saveButton) saveButton.disabled = true;
        try {
            const response = await fetch(scheduleEditMode
                ? 'process/update-class-session-process.php'
                : 'process/class-schedule-process.php', {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            if (!response.ok || !result.success || !result.session) {
                throw new Error(result.message || (scheduleEditMode ? 'The class could not be updated.' : 'The class could not be scheduled.'));
            }

            if (scheduleEditMode) {
                events = events.map(function (item) {
                    return item.id === result.session.id ? result.session : item;
                });
            } else {
                events.push(result.session);
            }
            closeModal(formModal);
            showToast(result.message, false);
            renderCalendar();
        } catch (error) {
            console.error(scheduleEditMode ? 'Class update failed:' : 'Class scheduling failed:', error);
            formFeedback.textContent = error.message || (scheduleEditMode ? 'The class could not be updated. Please try again.' : 'The class could not be scheduled. Please try again.');
            formFeedback.className = 'schedule-feedback is-error';
        } finally {
            if (saveButton) saveButton.disabled = scheduleLoadFailed || offerings.length === 0;
        }
    });

    function showDetails(id) {
        const event = getEvent(id);
        if (!event) return;
        selectedEventId = event.id;
        detailsElement.innerHTML = [
            ['Class Title', event.title], ['Course', event.course], ['Programme', event.programme],
            ['Assigned Lecturer', event.lecturer],
            ['Class Date', fromDateKey(event.date).toLocaleDateString('en-US', { weekday:'short', month:'long', day:'numeric', year:'numeric' })],
            ['Time', event.start + ' – ' + event.end], ['Location', event.location],
            ['Class Category', event.classType], ['Zoom / Meeting Link', event.meetingLink || '—'],
            ['Status', event.status]
        ].map(function (item) {
            if (item[0] === 'Zoom / Meeting Link' && item[1] !== '—') {
                try {
                    const url = new URL(item[1]);
                    if (url.protocol === 'http:' || url.protocol === 'https:') {
                        return '<div><span>' + escapeHtml(item[0]) + '</span><strong><a href="' + escapeHtml(url.href) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(item[1]) + '</a></strong></div>';
                    }
                } catch (error) {
                    console.warn('Class meeting link is invalid.');
                }
            }
            return '<div><span>' + escapeHtml(item[0]) + '</span><strong>' + escapeHtml(item[1]) + '</strong></div>';
        }).join('');
        openModal(detailsModal);
    }

    document.getElementById('editScheduleClass')?.addEventListener('click', function () {
        const event = getEvent(selectedEventId);
        if (!event) return;
        scheduleEditMode = true;
        populateForm(event);
        document.getElementById('scheduleFormModalTitle').textContent = 'Edit Class';
        document.getElementById('scheduleFormModalSubtitle').textContent = 'Update the selected class session.';
        document.getElementById('saveSchedule').textContent = 'Save Changes';
        formFeedback.textContent = '';
        formFeedback.className = 'schedule-feedback';
        if (offeringNotice) {
            offeringNotice.textContent = 'The class ID is retained. The class date must remain within its course offering dates.';
            offeringNotice.className = 'schedule-feedback is-info';
        }
        if (saveButton) saveButton.disabled = scheduleLoadFailed;
        closeModal(detailsModal);
        openModal(formModal);
    });

    calendarElement.addEventListener('click', function (event) {
        const button = event.target.closest('[data-event-id]');
        if (button) showDetails(button.dataset.eventId);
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

    async function loadSchedule(silent) {
        if (scheduleLoading) return;
        scheduleLoading = true;
        if (!silent) {
            calendarElement.innerHTML = '<div class="schedule-empty">Loading class schedule…</div>';
            if (saveButton) saveButton.disabled = true;
        }

        try {
            const response = await fetch('process/class-schedule-process.php', {
                method: 'GET',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            if (!response.ok || !result.success || !Array.isArray(result.sessions) ||
                !Array.isArray(result.offerings) || !Array.isArray(result.courses)) {
                throw new Error(result.message || 'Class schedule could not be loaded.');
            }

            events = result.sessions;
            offerings = result.offerings;
            courses = result.courses;
            setOfferingOptions();
            scheduleLoadFailed = false;
            if (offeringBanner) {
                offeringBanner.textContent = offerings.length
                    ? ''
                    : 'Courses are available, but no course offerings are configured. Create an offering before scheduling classes.';
                offeringBanner.classList.toggle('hidden', offerings.length > 0);
            }
            if (saveButton) saveButton.disabled = offerings.length === 0;
            renderCalendar();
        } catch (error) {
            if (silent) {
                console.error('Class schedule refresh failed:', error);
                return;
            }
            scheduleLoadFailed = true;
            console.error('Class schedule load failed:', error);
            if (offeringBanner) {
                offeringBanner.textContent = error.message || 'Class schedule could not be loaded. Refresh the page to try again.';
                offeringBanner.classList.remove('hidden');
            }
            if (scheduleButton) scheduleButton.disabled = true;
            calendarElement.innerHTML = '<div class="schedule-empty">Class schedule could not be loaded. Refresh the page to try again.</div>';
            updateStats();
        } finally {
            scheduleLoading = false;
        }
    }

    loadSchedule();
    window.setInterval(function () { loadSchedule(true); }, 60000);
});
