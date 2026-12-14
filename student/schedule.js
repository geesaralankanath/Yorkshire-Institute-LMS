document.addEventListener('DOMContentLoaded', function () {
    const calendar = document.getElementById('studentScheduleCalendar');
    if (!calendar) return;

    const search = document.getElementById('scheduleSearch');
    const headerSearch = document.getElementById('scheduleHeaderSearch');
    const courseFilter = document.getElementById('scheduleCourseFilter');
    const lecturerFilter = document.getElementById('scheduleLecturerFilter');
    const categoryFilter = document.getElementById('scheduleCategoryFilter');
    const statusFilter = document.getElementById('scheduleStatusFilter');
    const titleElement = document.getElementById('scheduleTitle');
    const upcomingList = document.getElementById('upcomingClassList');
    const detailsDialog = document.getElementById('classDetailsModal');
    const detailsTitle = document.getElementById('classDetailsTitle');
    const detailsSubtitle = document.getElementById('classDetailsSubtitle');
    const detailsContent = document.getElementById('classDetails');
    const joinAction = document.getElementById('classJoinAction');
    const printArea = document.getElementById('schedulePrintArea');
    const pageSize = 5;

    function pad(value) {
        return String(value).padStart(2, '0');
    }

    function dateKey(date) {
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
    }

    function dateFromKey(key) {
        const parts = key.split('-').map(Number);
        return new Date(parts[0], parts[1] - 1, parts[2]);
    }

    function addDays(date, amount) {
        const result = new Date(date);
        result.setDate(result.getDate() + amount);
        return result;
    }

    function startOfDay(date) {
        const result = new Date(date);
        result.setHours(0, 0, 0, 0);
        return result;
    }

    function startOfWeek(date) {
        return addDays(startOfDay(date), -date.getDay());
    }

    const schedulePayloadElement = document.getElementById('studentScheduleData');
    const scheduleData = JSON.parse(schedulePayloadElement ? schedulePayloadElement.textContent : '{}');
    const classes = (Array.isArray(scheduleData.sessions) ? scheduleData.sessions : []).map(function (item) {
        const dateParts = String(item.date).split('-').map(Number);
        const startParts = String(item.start).split(':').map(Number);
        const endParts = String(item.end).split(':').map(Number);
        const startAt = new Date(dateParts[0], dateParts[1] - 1, dateParts[2], startParts[0], startParts[1] || 0);
        const endAt = new Date(dateParts[0], dateParts[1] - 1, dateParts[2], endParts[0], endParts[1] || 0);
        return Object.assign({}, item, {
            date: String(item.date),
            startAt: startAt,
            endAt: endAt,
            start: pad(startAt.getHours()) + ':' + pad(startAt.getMinutes()),
            end: pad(endAt.getHours()) + ':' + pad(endAt.getMinutes()),
            categories: Array.isArray(item.categories) ? item.categories : [],
            recordings: Array.isArray(item.recordings) ? item.recordings : []
        });
    });

    let displayDate = new Date();
    let currentView = 'week';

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

    function normalizeStatus(status) {
        const normalized = String(status || '').trim().toLowerCase().replace(/[_-]+/g, ' ').replace(/\s+/g, ' ')
            .replace(/\b[a-z]/g, function (letter) { return letter.toUpperCase(); });
        return normalized === 'Canceled' ? 'Cancelled' : normalized;
    }

    function getStatus(classItem, referenceTime) {
        const recordedStatus = normalizeStatus(classItem.status);
        if (recordedStatus) return recordedStatus;
        if (classItem.startAt.getTime() <= referenceTime.getTime() && classItem.endAt.getTime() > referenceTime.getTime()) return 'Ongoing';
        if (classItem.endAt.getTime() <= referenceTime.getTime()) return 'Completed';
        return 'Scheduled';
    }

    function formatDate(date, options) {
        return new Intl.DateTimeFormat(undefined, options || {
            weekday: 'short',
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        }).format(date);
    }

    function formatTime(date) {
        return new Intl.DateTimeFormat(undefined, {
            hour: 'numeric',
            minute: '2-digit'
        }).format(date);
    }

    function statusClass(status) {
        return 'is-' + status.toLowerCase().replace(/[^a-z0-9-]+/g, '-').replace(/^-|-$/g, '');
    }

    function statusBadge(classItem, referenceTime) {
        const status = getStatus(classItem, referenceTime);
        return '<span class="student-class-status ' + statusClass(status) + '">' + escapeHtml(status) + '</span>';
    }

    function filteredClasses() {
        const query = (search ? search.value : '').trim().toLowerCase();
        const course = courseFilter.value;
        const lecturer = lecturerFilter.value;
        const status = statusFilter.value;
        const referenceTime = new Date();

        return classes.filter(function (classItem) {
            const matchesSearch = !query ||
                [classItem.course, classItem.courseCode, classItem.title, classItem.lecturer,
                    classItem.location, classItem.period].concat(classItem.categories).join(' ').toLowerCase().includes(query);
            return matchesSearch &&
                (!course || classItem.course === course) &&
                (!lecturer || classItem.lecturer === lecturer) &&
                (!categoryFilter.value || classItem.categories.indexOf(categoryFilter.value) !== -1) &&
                (!status || getStatus(classItem, referenceTime) === status);
        }).sort(function (left, right) {
            return left.startAt.getTime() - right.startAt.getTime();
        });
    }

    function populateFilters() {
        const courseValue = courseFilter.value;
        const lecturerValue = lecturerFilter.value;
        const categoryValue = categoryFilter.value;
        const statusValue = statusFilter.value;
        const courses = Array.from(new Set(classes.map(function (classItem) {
            return classItem.course;
        }))).sort();
        const lecturers = Array.from(new Set(classes.map(function (classItem) {
            return classItem.lecturer;
        }))).sort();
        const categories = Array.from(new Set(classes.reduce(function (all, classItem) {
            return all.concat(classItem.categories);
        }, []))).sort();
        const statuses = Array.from(new Set(classes.map(function (classItem) {
            return getStatus(classItem, new Date());
        }))).sort();

        courseFilter.innerHTML = '<option value="">All courses</option>';
        lecturerFilter.innerHTML = '<option value="">All lecturers</option>';
        categoryFilter.innerHTML = '<option value="">All categories</option>';
        statusFilter.innerHTML = '<option value="">All statuses</option>';
        courses.forEach(function (course) {
            const option = document.createElement('option');
            option.value = course;
            option.textContent = course;
            courseFilter.appendChild(option);
        });
        lecturers.forEach(function (lecturer) {
            const option = document.createElement('option');
            option.value = lecturer;
            option.textContent = lecturer;
            lecturerFilter.appendChild(option);
        });
        categories.forEach(function (category) {
            const option = document.createElement('option');
            option.value = category;
            option.textContent = category;
            categoryFilter.appendChild(option);
        });
        statuses.forEach(function (status) {
            const option = document.createElement('option');
            option.value = status;
            option.textContent = status;
            statusFilter.appendChild(option);
        });
        courseFilter.value = courseValue;
        lecturerFilter.value = lecturerValue;
        categoryFilter.value = categoryValue;
        statusFilter.value = statusValue;
    }

    function updateSummary() {
        const referenceTime = new Date();
        const todayKey = dateKey(referenceTime);
        const weekStartKey = dateKey(startOfWeek(referenceTime));
        const weekEndKey = dateKey(addDays(startOfWeek(referenceTime), 6));
        const notCancelled = classes.filter(function (classItem) {
            return !['cancelled', 'canceled'].includes(getStatus(classItem, referenceTime).toLowerCase());
        });
        const todayCount = notCancelled.filter(function (classItem) {
            return classItem.date === todayKey;
        }).length;
        const weekCount = notCancelled.filter(function (classItem) {
            return classItem.date >= weekStartKey && classItem.date <= weekEndKey;
        }).length;
        const categoryCount = new Set(notCancelled.reduce(function (all, classItem) {
            return all.concat(classItem.categories);
        }, [])).size;
        const upcomingCount = notCancelled.filter(function (classItem) {
            return classItem.startAt.getTime() > referenceTime.getTime();
        }).length;

        document.getElementById('classesTodayStat').textContent = String(todayCount);
        document.getElementById('classesWeekStat').textContent = String(weekCount);
        document.getElementById('sessionCategoriesStat').textContent = String(categoryCount);
        document.getElementById('upcomingSessionsStat').textContent = String(upcomingCount);
    }

    function getVisibleWeek() {
        const start = startOfWeek(displayDate);
        return { start: start, end: addDays(start, 6) };
    }

    function showTitle() {
        if (currentView === 'month') {
            titleElement.textContent = formatDate(displayDate, { month: 'long', year: 'numeric' });
        } else if (currentView === 'day') {
            titleElement.textContent = formatDate(displayDate, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
        } else if (currentView === 'list') {
            const week = getVisibleWeek();
            titleElement.textContent = 'Timetable · ' + formatDate(week.start, { month: 'short', day: 'numeric' }) +
                ' – ' + formatDate(week.end, { month: 'short', day: 'numeric', year: 'numeric' });
        } else {
            const week = getVisibleWeek();
            titleElement.textContent = formatDate(week.start, { month: 'short', day: 'numeric' }) +
                ' – ' + formatDate(week.end, { month: 'short', day: 'numeric', year: 'numeric' });
        }
    }

    function eventClass(classItem, referenceTime) {
        const status = getStatus(classItem, referenceTime);
        if (status === 'Cancelled') return 'schedule-event is-cancelled';
        if (status === 'Completed') return 'schedule-event is-completed';
        if (status === 'Ongoing') return 'schedule-event is-ongoing';
        return 'schedule-event is-scheduled';
    }

    function eventButton(classItem, referenceTime) {
        const categoryText = classItem.categories.length ? ' · ' + classItem.categories.join(', ') : '';
        return '<button type="button" class="' + eventClass(classItem, referenceTime) +
            '" data-class-id="' + escapeHtml(classItem.id) + '" aria-label="' + escapeHtml(classItem.title + ', ' + classItem.course + ', ' + formatTime(classItem.startAt)) + '">' +
            '<strong>' + escapeHtml(classItem.start) + ' ' + escapeHtml(classItem.title) + '</strong>' +
            '<small>' + escapeHtml(classItem.location + categoryText) + '</small></button>';
    }

    function renderMonth(visible) {
        const year = displayDate.getFullYear();
        const month = displayDate.getMonth();
        const first = new Date(year, month, 1);
        const start = addDays(first, -first.getDay());
        const monthStartKey = dateKey(first);
        const monthEndKey = dateKey(new Date(year, month + 1, 0));
        const monthClasses = visible.filter(function (classItem) {
            return classItem.date >= monthStartKey && classItem.date <= monthEndKey;
        });
        const todayKey = dateKey(new Date());
        let html = '<div class="schedule-month-head">' +
            ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].map(function (day) {
                return '<div>' + day + '</div>';
            }).join('') + '</div><div class="schedule-month-grid">';
        for (let index = 0; index < 42; index += 1) {
            const date = addDays(start, index);
            const key = dateKey(date);
            const dayClasses = visible.filter(function (classItem) {
                return classItem.date === key;
            });
            const outside = date.getMonth() !== month ? ' is-outside' : '';
            const today = key === todayKey ? ' is-today' : '';
            html += '<div class="schedule-month-cell' + outside + today + '" data-date="' + key + '">' +
                '<span class="schedule-day-number">' + date.getDate() + '</span>' +
                dayClasses.map(function (classItem) {
                    return eventButton(classItem, new Date());
                }).join('') + '</div>';
        }
        html += '</div>';
        if (monthClasses.length === 0) html += '<div class="schedule-empty student-schedule-empty">No matching classes in this month.</div>';
        calendar.innerHTML = html;
    }

    function renderWeek(visible) {
        const start = startOfWeek(displayDate);
        const weekStartKey = dateKey(start);
        const weekEndKey = dateKey(addDays(start, 6));
        const weekClasses = visible.filter(function (classItem) {
            return classItem.date >= weekStartKey && classItem.date <= weekEndKey;
        });
        const todayKey = dateKey(new Date());
        const referenceTime = new Date();
        let html = '<div class="schedule-week-grid"><div class="schedule-time-spacer"></div>';
        for (let dayIndex = 0; dayIndex < 7; dayIndex += 1) {
            const day = addDays(start, dayIndex);
            html += '<div class="schedule-week-head' + (dateKey(day) === todayKey ? ' is-today' : '') + '">' +
                escapeHtml(formatDate(day, { weekday: 'short', day: 'numeric' })) + '</div>';
        }
        const startHour = weekClasses.length
            ? Math.min(8, ...weekClasses.map(function (classItem) { return classItem.startAt.getHours(); }))
            : 8;
        const endHour = weekClasses.length
            ? Math.max(18, ...weekClasses.map(function (classItem) { return classItem.startAt.getHours(); }))
            : 18;
        for (let hour = startHour; hour <= endHour; hour += 1) {
            html += '<div class="schedule-time-label">' + pad(hour) + ':00</div>';
            for (let dayIndex = 0; dayIndex < 7; dayIndex += 1) {
                const dayKey = dateKey(addDays(start, dayIndex));
                const hourClasses = weekClasses.filter(function (classItem) {
                    return classItem.date === dayKey && classItem.startAt.getHours() === hour;
                });
                html += '<div class="schedule-week-cell" data-date="' + dayKey + '">' +
                    hourClasses.map(function (classItem) {
                        return eventButton(classItem, referenceTime);
                    }).join('') + '</div>';
            }
        }
        html += '</div>';
        if (weekClasses.length === 0) html += '<div class="schedule-empty student-schedule-empty">No matching classes in this week.</div>';
        calendar.innerHTML = html;
    }

    function renderDay(visible) {
        const selectedDateKey = dateKey(displayDate);
        const dayClasses = visible.filter(function (classItem) {
            return classItem.date === selectedDateKey;
        }).sort(function (left, right) {
            return left.startAt.getTime() - right.startAt.getTime();
        });
        let html = '<div class="schedule-day-list">';
        if (dayClasses.length === 0) html += '<div class="schedule-empty">No matching classes for this day.</div>';
        dayClasses.forEach(function (classItem) {
            html += '<article class="schedule-day-card"><div><strong>' +
                escapeHtml(formatTime(classItem.startAt) + ' – ' + formatTime(classItem.endAt)) +
                '</strong><span>' + escapeHtml(classItem.location) + '</span></div>' +
                '<button type="button" class="' + eventClass(classItem, new Date()) +
                '" data-class-id="' + escapeHtml(classItem.id) + '"><strong>' + escapeHtml(classItem.title) +
                '</strong><small>' + escapeHtml(classItem.course + ' · ' + classItem.lecturer) + '</small></button></article>';
        });
        html += '</div>';
        calendar.innerHTML = html;
    }

    function renderTimetable(visible) {
        const week = getVisibleWeek();
        const weekStartKey = dateKey(week.start);
        const weekEndKey = dateKey(week.end);
        const weekClasses = visible.filter(function (classItem) {
            return classItem.date >= weekStartKey && classItem.date <= weekEndKey;
        });
        let html = '<div class="student-schedule-table-wrap"><table class="student-schedule-table"><thead><tr>' +
            '<th scope="col">Day</th><th scope="col">Time</th><th scope="col">Course / Class</th>' +
            '<th scope="col">Lecturer</th><th scope="col">Location</th><th scope="col">Category</th><th scope="col">Status</th>' +
            '</tr></thead><tbody>';
        if (weekClasses.length === 0) {
            html += '<tr><td class="student-schedule-empty" colspan="7">No matching classes found.</td></tr>';
        } else {
            weekClasses.forEach(function (classItem) {
                html += '<tr>' +
                    '<td>' + escapeHtml(formatDate(classItem.startAt, { weekday: 'short', month: 'short', day: 'numeric' })) + '</td>' +
                    '<td>' + escapeHtml(formatTime(classItem.startAt) + ' – ' + formatTime(classItem.endAt)) + '</td>' +
                    '<td><button class="student-schedule-table-title" type="button" data-class-id="' + escapeHtml(classItem.id) + '">' +
                        escapeHtml(classItem.title) + '<small class="block font-normal text-[#89949b]">' + escapeHtml(classItem.course) + '</small></button></td>' +
                    '<td>' + escapeHtml(classItem.lecturer) + '</td>' +
                    '<td>' + escapeHtml(classItem.location) + '</td>' +
                    '<td>' + escapeHtml(classItem.categories.join(', ') || 'Not listed') + '</td>' +
                    '<td>' + statusBadge(classItem, new Date()) + '</td>' +
                '</tr>';
            });
        }
        html += '</tbody></table></div>';
        calendar.innerHTML = html;
    }

    function renderUpcoming() {
        const referenceTime = new Date();
        const upcoming = filteredClasses().filter(function (classItem) {
            return classItem.startAt.getTime() > referenceTime.getTime() &&
                !['cancelled', 'canceled'].includes(getStatus(classItem, referenceTime).toLowerCase());
        }).slice(0, pageSize);

        if (upcoming.length === 0) {
            upcomingList.innerHTML = '<p class="student-upcoming-empty">No matching upcoming classes.</p>';
            return;
        }

        upcomingList.innerHTML = upcoming.map(function (classItem) {
            const hoursUntil = (classItem.startAt.getTime() - referenceTime.getTime()) / (60 * 60 * 1000);
            const soonClass = hoursUntil <= 24 ? ' is-soon' : '';
            const day = classItem.startAt;
            return '<button type="button" class="student-upcoming-item' + soonClass + '" data-class-id="' + escapeHtml(classItem.id) + '">' +
                '<span class="student-upcoming-date"><strong>' + day.getDate() + '</strong><small>' +
                    escapeHtml(new Intl.DateTimeFormat(undefined, { month: 'short' }).format(day)) + '</small></span>' +
                '<span class="student-upcoming-copy"><strong>' + escapeHtml(classItem.title) + '</strong>' +
                    '<small>' + escapeHtml(classItem.course + ' · ' + classItem.lecturer) + '</small>' +
                    '<span>' + escapeHtml(formatTime(classItem.startAt) + ' · ' + classItem.location) + '</span>' +
                    statusBadge(classItem, referenceTime) + '</span></button>';
        }).join('');
    }

    function renderCalendar() {
        showTitle();
        if (scheduleData.loadError || scheduleData.programmeUnavailable) {
            const message = scheduleData.programmeUnavailable
                ? 'Your programme is not linked to your student profile, so the schedule cannot be loaded.'
                : 'Schedule information is temporarily unavailable. Please try again later.';
            calendar.innerHTML = '<div class="schedule-empty student-schedule-empty" role="alert">' + escapeHtml(message) + '</div>';
            upcomingList.innerHTML = '<p class="student-upcoming-empty">' + escapeHtml(message) + '</p>';
            updateSummary();
            return;
        }
        const visible = filteredClasses();
        if (currentView === 'month') renderMonth(visible);
        else if (currentView === 'day') renderDay(visible);
        else if (currentView === 'list') renderTimetable(visible);
        else renderWeek(visible);
        updateSummary();
        renderUpcoming();
    }

    function selectView(view) {
        currentView = view;
        document.querySelectorAll('[data-schedule-view]').forEach(function (button) {
            const selected = button.dataset.scheduleView === view;
            button.classList.toggle('is-active', selected);
            button.setAttribute('aria-selected', String(selected));
        });
    }

    function findClass(id) {
        return classes.find(function (classItem) {
            return classItem.id === id;
        }) || null;
    }

    function openDetails(id) {
        const classItem = findClass(id);
        if (!classItem) return;
        detailsTitle.textContent = classItem.title;
        detailsSubtitle.textContent = classItem.course + ' · ' + classItem.lecturer;
        const details = [
            ['Class Title', classItem.title],
            ['Course / Module', classItem.course],
            ['Course Code', classItem.courseCode],
            ['Academic Period', classItem.period],
            ['Lecturer', classItem.lecturer],
            ['Date', formatDate(classItem.startAt, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' })],
            ['Start Time', formatTime(classItem.startAt)],
            ['End Time', formatTime(classItem.endAt)],
            ['Classroom / Location', classItem.location],
            ['Category', classItem.categories.join(', ') || 'Not listed'],
            ['Class Status', getStatus(classItem, new Date())]
        ];
        if (classItem.designation) details.splice(5, 0, ['Lecturer Position', classItem.designation]);
        if (classItem.lecturerEmail) details.splice(classItem.designation ? 6 : 5, 0, ['Lecturer Email', classItem.lecturerEmail]);
        detailsContent.innerHTML = details.map(function (item) {
            const value = item[0] === 'Class Status'
                ? statusBadge(classItem, new Date())
                : escapeHtml(item[1]);
            return '<div><span>' + escapeHtml(item[0]) + '</span><strong>' + value + '</strong></div>';
        }).join('');
        joinAction.innerHTML = classItem.recordings.map(function (recording) {
            return '<a href="' + escapeHtml(recording.url) + '" target="_blank" rel="noopener noreferrer">' +
                escapeHtml(recording.title) + '</a><small>Published ' +
                escapeHtml(recording.publishedAt) + '</small>';
        }).join('');
        document.body.classList.add('modal-open');
        if (!detailsDialog.open) detailsDialog.showModal();
    }

    function renderPrintTimetable() {
        const week = getVisibleWeek();
        const startKey = dateKey(week.start);
        const endKey = dateKey(week.end);
        const weeklyClasses = filteredClasses().filter(function (classItem) {
            return classItem.date >= startKey && classItem.date <= endKey;
        });
        const studentName = document.getElementById('studentSchedulePrintName');
        const name = studentName ? studentName.textContent.trim() : 'Student';
        const rows = weeklyClasses.map(function (classItem) {
            return '<tr><td>' + escapeHtml(formatDate(classItem.startAt, { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' })) +
                '</td><td>' + escapeHtml(classItem.course + ' — ' + classItem.title) + '</td><td>' +
                escapeHtml(formatTime(classItem.startAt) + ' – ' + formatTime(classItem.endAt)) + '</td><td>' +
                escapeHtml(classItem.lecturer) + '</td><td>' + escapeHtml(classItem.location) + '</td><td>' +
                escapeHtml(classItem.categories.join(', ') || 'Not listed') + '</td><td>' +
                escapeHtml(getStatus(classItem, new Date())) + '</td></tr>';
        }).join('');
        printArea.innerHTML = '<header class="schedule-print-heading"><h1>Student Schedule</h1><p>' +
            escapeHtml(name) + ' · ' + escapeHtml(dateKey(week.start) + ' – ' + dateKey(week.end)) +
            '</p></header><table class="schedule-print-table"><thead><tr><th>Date</th><th>Course / Class</th><th>Time</th>' +
            '<th>Lecturer</th><th>Location</th><th>Category</th><th>Status</th></tr></thead><tbody>' +
            (rows || '<tr><td colspan="7" class="schedule-print-empty">No matching sessions this week.</td></tr>') +
            '</tbody></table>';
        window.print();
    }

    function navigatePeriod(amount) {
        if (currentView === 'month') {
            displayDate = new Date(displayDate.getFullYear(), displayDate.getMonth() + amount, 1);
        } else if (currentView === 'day') {
            displayDate = addDays(displayDate, amount);
        } else {
            displayDate = addDays(displayDate, amount * 7);
        }
        renderCalendar();
    }

    const dataNotice = document.getElementById('scheduleDataNotice');
    if (scheduleData.loadError) {
        dataNotice.textContent = 'Schedule information could not be loaded. Please try again later.';
        dataNotice.hidden = false;
    } else if (scheduleData.programmeUnavailable) {
        dataNotice.textContent = 'Your programme is not linked to your student profile, so the schedule cannot be loaded.';
        dataNotice.hidden = false;
    } else if (scheduleData.incompleteCount > 0) {
        const incompleteCount = Number(scheduleData.incompleteCount);
        dataNotice.textContent = incompleteCount + ' session record' + (incompleteCount === 1 ? ' has' : 's have') +
            ' missing a date or time and cannot be placed on the calendar.';
        dataNotice.hidden = false;
    }

    populateFilters();
    renderCalendar();

    document.getElementById('schedulePrev').addEventListener('click', function () {
        navigatePeriod(-1);
    });
    document.getElementById('scheduleNext').addEventListener('click', function () {
        navigatePeriod(1);
    });
    document.getElementById('scheduleToday').addEventListener('click', function () {
        displayDate = new Date();
        renderCalendar();
    });
    document.querySelectorAll('[data-schedule-view]').forEach(function (button) {
        button.addEventListener('click', function () {
            selectView(button.dataset.scheduleView);
            renderCalendar();
        });
    });

    search.addEventListener('input', function () {
        if (headerSearch) headerSearch.value = search.value;
        renderCalendar();
    });
    if (headerSearch) {
        headerSearch.addEventListener('input', function () {
            search.value = headerSearch.value;
            renderCalendar();
        });
    }
    [courseFilter, lecturerFilter, categoryFilter, statusFilter].forEach(function (filter) {
        filter.addEventListener('change', renderCalendar);
    });
    document.getElementById('clearScheduleFilters').addEventListener('click', function () {
        search.value = '';
        if (headerSearch) headerSearch.value = '';
        courseFilter.value = '';
        lecturerFilter.value = '';
        categoryFilter.value = '';
        statusFilter.value = '';
        renderCalendar();
        search.focus();
    });

    calendar.addEventListener('click', function (event) {
        const eventButton = event.target.closest('[data-class-id]');
        if (eventButton) {
            openDetails(eventButton.dataset.classId);
            return;
        }
        const dateCell = event.target.closest('[data-date]');
        if (dateCell) {
            displayDate = dateFromKey(dateCell.dataset.date);
            selectView('day');
            renderCalendar();
        }
    });
    upcomingList.addEventListener('click', function (event) {
        const eventButton = event.target.closest('[data-class-id]');
        if (eventButton) openDetails(eventButton.dataset.classId);
    });
    document.getElementById('printScheduleButton').addEventListener('click', renderPrintTimetable);

    function closeDetails() {
        if (detailsDialog.open) detailsDialog.close();
    }
    document.getElementById('classDetailsClose').addEventListener('click', closeDetails);
    document.getElementById('closeClassDetails').addEventListener('click', closeDetails);
    detailsDialog.addEventListener('click', function (event) {
        if (event.target === detailsDialog) closeDetails();
    });
    detailsDialog.addEventListener('close', function () {
        document.body.classList.remove('modal-open');
    });

    window.setInterval(function () {
        populateFilters();
        renderCalendar();
    }, 60000);
});
