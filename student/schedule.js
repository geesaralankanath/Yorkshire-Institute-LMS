document.addEventListener('DOMContentLoaded', function () {
    const calendar = document.getElementById('studentScheduleCalendar');
    if (!calendar) return;

    const search = document.getElementById('scheduleSearch');
    const headerSearch = document.getElementById('scheduleHeaderSearch');
    const courseFilter = document.getElementById('scheduleCourseFilter');
    const lecturerFilter = document.getElementById('scheduleLecturerFilter');
    const typeFilter = document.getElementById('scheduleTypeFilter');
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

    function dateAtOffset(days, hour, minute) {
        const date = new Date();
        date.setDate(date.getDate() + days);
        date.setHours(hour, minute || 0, 0, 0);
        return date;
    }

    function makeClass(id, title, course, lecturer, dayOffset, startHour, startMinute, endHour, endMinute, location, classType, meetingCode, notes, statusOverride) {
        const startAt = dateAtOffset(dayOffset, startHour, startMinute);
        const endAt = dateAtOffset(dayOffset, endHour, endMinute);
        return {
            id: id,
            title: title,
            course: course,
            lecturer: lecturer,
            date: dateKey(startAt),
            startAt: startAt,
            endAt: endAt,
            start: pad(startHour) + ':' + pad(startMinute || 0),
            end: pad(endHour) + ':' + pad(endMinute || 0),
            location: location,
            classType: classType,
            meetingLink: meetingCode ? 'https://meet.example.com/' + meetingCode : '',
            notes: notes,
            statusOverride: statusOverride || ''
        };
    }

    const classes = [
        makeClass('sch-1001', 'Organizational Behavior Seminar', 'Management Theory & Organizational Behavior', 'Dr. Alice Varrow', 0, 9, 0, 10, 30, 'Room 111, Main Campus', 'Physical', '', 'Week 8 seminar and case study discussion.'),
        makeClass('sch-1002', 'Macroeconomic Policy Lecture', 'Macroeconomic Analysis', 'Prof. Robert Henderson', 0, 11, 0, 12, 30, 'Room 204 / Online', 'Hybrid', 'yorkshire-demo-econ202', 'Lecture on fiscal and monetary policy with a live online option.'),
        makeClass('sch-1003', 'Mathematics For Computer Science', 'Mathematics For Computer Science', 'Prof. Lecturer Name', 0, 14, 0, 15, 30, 'Room 111, Building ABC (Main Campus)', 'Physical', '', 'Problem-solving lecture and guided practice.'),
        makeClass('sch-1004', 'Professional Writing Workshop', 'Business Communication', 'Emma Thompson', 1, 8, 30, 10, 0, 'Online', 'Online', 'yorkshire-demo-comm210', 'Presentation practice and professional writing workshop.'),
        makeClass('sch-1005', 'Marketing Strategy Studio', 'Strategic Marketing', 'Dr. Robert Vance', 1, 11, 0, 12, 30, 'Room 220, Main Campus', 'Physical', '', 'Review campaign proposals and audience research.'),
        makeClass('sch-1006', 'Leadership Workshop', 'Leadership Development', 'Dr. Marcus Thorne', 2, 10, 0, 11, 30, 'Room 302 / Online', 'Hybrid', 'yorkshire-demo-lead305', 'Group leadership simulation and feedback session.'),
        makeClass('sch-1007', 'Corporate Finance Lab', 'Corporate Finance & Risk', 'Dr. Michael Chan', 3, 13, 30, 15, 0, 'Lab 118, Main Campus', 'Physical', '', 'Financial risk modelling practical.'),
        makeClass('sch-1008', 'Macroeconomics Revision', 'Macroeconomic Analysis', 'Prof. Robert Henderson', 4, 15, 0, 16, 0, 'Online', 'Online', 'yorkshire-demo-econ-review', 'Open revision and question session.'),
        makeClass('sch-1009', 'Strategic Marketing Seminar', 'Strategic Marketing', 'Dr. Robert Vance', 5, 10, 0, 11, 30, 'Room 220, Main Campus', 'Physical', '', 'Seminar on campaign evaluation and planning.'),
        makeClass('sch-1010', 'Management Theory Lecture', 'Management Theory & Organizational Behavior', 'Dr. Alice Varrow', 7, 9, 0, 10, 30, 'Room 105, Main Campus', 'Physical', '', 'Lecture and discussion on organizational design.'),
        makeClass('sch-1011', 'Finance Revision Session', 'Corporate Finance & Risk', 'Dr. Michael Chan', 9, 15, 30, 17, 0, 'Online', 'Online', 'yorkshire-demo-finance', 'Optional revision session for the investment decisions unit.'),
        makeClass('sch-1012', 'Business Communication Tutorial', 'Business Communication', 'Emma Thompson', 11, 14, 0, 15, 0, 'Room 208 / Online', 'Hybrid', 'yorkshire-demo-buscomms', 'Small-group tutorial and assignment questions.'),
        makeClass('sch-1013', 'Campus Study Skills Session', 'Business Communication', 'Emma Thompson', 2, 16, 0, 17, 0, 'Room 110, Main Campus', 'Physical', '', 'This sample session has been cancelled.', 'Cancelled'),
        makeClass('sch-1014', 'Discrete Mathematics', 'Mathematics For Computer Science', 'Prof. Lecturer Name', -2, 9, 30, 11, 0, 'Lab 2, Main Campus', 'Hybrid', 'yorkshire-demo-math', 'Graph theory and discrete structures.')
    ];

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

    function getStatus(classItem, referenceTime) {
        if (classItem.statusOverride === 'Cancelled') return 'Cancelled';
        if (classItem.startAt.getTime() <= referenceTime.getTime() && classItem.endAt.getTime() > referenceTime.getTime()) return 'Ongoing';
        if (classItem.endAt.getTime() <= referenceTime.getTime()) return 'Completed';
        if (classItem.classType === 'Online') return 'Online';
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
        return 'is-' + status.toLowerCase().replace(/\s+/g, '-');
    }

    function statusBadge(classItem, referenceTime) {
        const status = getStatus(classItem, referenceTime);
        return '<span class="student-class-status ' + statusClass(status) + '">' + escapeHtml(status) + '</span>';
    }

    function filteredClasses() {
        const query = (search ? search.value : '').trim().toLowerCase();
        const course = courseFilter.value;
        const lecturer = lecturerFilter.value;
        const type = typeFilter.value;
        const status = statusFilter.value;
        const referenceTime = new Date();

        return classes.filter(function (classItem) {
            const matchesSearch = !query ||
                [classItem.course, classItem.title, classItem.lecturer].join(' ').toLowerCase().includes(query);
            return matchesSearch &&
                (!course || classItem.course === course) &&
                (!lecturer || classItem.lecturer === lecturer) &&
                (!type || classItem.classType === type) &&
                (!status || getStatus(classItem, referenceTime) === status);
        }).sort(function (left, right) {
            return left.startAt.getTime() - right.startAt.getTime();
        });
    }

    function populateFilters() {
        const courseValue = courseFilter.value;
        const lecturerValue = lecturerFilter.value;
        const courses = Array.from(new Set(classes.map(function (classItem) {
            return classItem.course;
        }))).sort();
        const lecturers = Array.from(new Set(classes.map(function (classItem) {
            return classItem.lecturer;
        }))).sort();

        courseFilter.innerHTML = '<option value="">All courses</option>';
        lecturerFilter.innerHTML = '<option value="">All lecturers</option>';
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
        courseFilter.value = courseValue;
        lecturerFilter.value = lecturerValue;
    }

    function updateSummary() {
        const referenceTime = new Date();
        const todayKey = dateKey(referenceTime);
        const weekStartKey = dateKey(startOfWeek(referenceTime));
        const weekEndKey = dateKey(addDays(startOfWeek(referenceTime), 6));
        const notCancelled = classes.filter(function (classItem) {
            return getStatus(classItem, referenceTime) !== 'Cancelled';
        });
        const todayCount = notCancelled.filter(function (classItem) {
            return classItem.date === todayKey;
        }).length;
        const weekCount = notCancelled.filter(function (classItem) {
            return classItem.date >= weekStartKey && classItem.date <= weekEndKey;
        }).length;
        const onlineCount = notCancelled.filter(function (classItem) {
            return classItem.classType === 'Online' || classItem.classType === 'Hybrid';
        }).length;
        const upcomingCount = notCancelled.filter(function (classItem) {
            return classItem.startAt.getTime() > referenceTime.getTime();
        }).length;

        document.getElementById('classesTodayStat').textContent = String(todayCount);
        document.getElementById('classesWeekStat').textContent = String(weekCount);
        document.getElementById('onlineClassesStat').textContent = String(onlineCount);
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
        if (classItem.classType === 'Online') return 'schedule-event is-online';
        if (classItem.classType === 'Hybrid') return 'schedule-event is-hybrid';
        return 'schedule-event is-physical';
    }

    function eventButton(classItem, referenceTime) {
        return '<button type="button" class="' + eventClass(classItem, referenceTime) +
            '" data-class-id="' + escapeHtml(classItem.id) + '" aria-label="' + escapeHtml(classItem.title + ', ' + classItem.course + ', ' + formatTime(classItem.startAt)) + '">' +
            '<strong>' + escapeHtml(classItem.start) + ' ' + escapeHtml(classItem.title) + '</strong>' +
            '<small>' + escapeHtml(classItem.location) + '</small></button>';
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
        for (let hour = 8; hour <= 18; hour += 1) {
            html += '<div class="schedule-time-label">' + pad(hour) + ':00</div>';
            for (let dayIndex = 0; dayIndex < 7; dayIndex += 1) {
                const dayKey = dateKey(addDays(start, dayIndex));
                const hourClasses = visible.filter(function (classItem) {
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
        let html = '<div class="student-schedule-table-wrap"><table class="student-schedule-table"><thead><tr>' +
            '<th scope="col">Day</th><th scope="col">Time</th><th scope="col">Course / Class</th>' +
            '<th scope="col">Lecturer</th><th scope="col">Location</th><th scope="col">Type</th><th scope="col">Status</th>' +
            '</tr></thead><tbody>';
        if (visible.length === 0) {
            html += '<tr><td class="student-schedule-empty" colspan="7">No matching classes found.</td></tr>';
        } else {
            visible.forEach(function (classItem) {
                html += '<tr>' +
                    '<td>' + escapeHtml(formatDate(classItem.startAt, { weekday: 'short', month: 'short', day: 'numeric' })) + '</td>' +
                    '<td>' + escapeHtml(formatTime(classItem.startAt) + ' – ' + formatTime(classItem.endAt)) + '</td>' +
                    '<td><button class="student-schedule-table-title" type="button" data-class-id="' + escapeHtml(classItem.id) + '">' +
                        escapeHtml(classItem.title) + '<small class="block font-normal text-[#89949b]">' + escapeHtml(classItem.course) + '</small></button></td>' +
                    '<td>' + escapeHtml(classItem.lecturer) + '</td>' +
                    '<td>' + escapeHtml(classItem.location) + '</td>' +
                    '<td>' + escapeHtml(classItem.classType) + '</td>' +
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
                getStatus(classItem, referenceTime) !== 'Cancelled';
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
        const visible = filteredClasses();
        if (currentView === 'month') renderMonth(visible);
        else if (currentView === 'day') renderDay(visible);
        else if (currentView === 'list') renderTimetable(visible);
        else renderWeek(visible);
        updateSummary();
        renderUpcoming();
    }

    function findClass(id) {
        return classes.find(function (classItem) {
            return classItem.id === id;
        }) || null;
    }

    function openDetails(id) {
        const classItem = findClass(id);
        if (!classItem) return;
        const status = getStatus(classItem, new Date());
        detailsTitle.textContent = classItem.title;
        detailsSubtitle.textContent = classItem.course + ' · ' + classItem.lecturer;
        const meetingLink = classItem.meetingLink
            ? '<a href="' + escapeHtml(classItem.meetingLink) + '" target="_blank" rel="noopener noreferrer">Demo meeting link</a>'
            : '—';
        const details = [
            ['Class Title', classItem.title],
            ['Course / Module', classItem.course],
            ['Lecturer', classItem.lecturer],
            ['Date', formatDate(classItem.startAt, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' })],
            ['Start Time', formatTime(classItem.startAt)],
            ['End Time', formatTime(classItem.endAt)],
            ['Classroom / Location', classItem.location],
            ['Class Type', classItem.classType],
            ['Class Status', status]
        ];
        detailsContent.innerHTML = details.map(function (item) {
            const value = item[0] === 'Class Status'
                ? statusBadge(classItem, new Date())
                : escapeHtml(item[1]);
            return '<div><span>' + escapeHtml(item[0]) + '</span><strong>' + value + '</strong></div>';
        }).join('') +
            '<div class="student-class-meeting"><span>Meeting Link</span><strong>' + meetingLink + '</strong></div>' +
            '<div class="student-class-notes"><span>Notes / Description</span><strong>' + escapeHtml(classItem.notes || 'No additional notes.') + '</strong></div>';

        const joinable = (classItem.classType === 'Online' || classItem.classType === 'Hybrid') &&
            classItem.meetingLink &&
            status !== 'Cancelled' &&
            classItem.endAt.getTime() > Date.now();
        joinAction.innerHTML = joinable
            ? '<a href="' + escapeHtml(classItem.meetingLink) + '" target="_blank" rel="noopener noreferrer">Join Class</a>' +
                '<small>Demo placeholder only. Opening this link does not record attendance or confirm that you joined.</small>'
            : '';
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
                escapeHtml(getStatus(classItem, new Date())) + '</td></tr>';
        }).join('');
        printArea.innerHTML = '<header class="schedule-print-heading"><h1>Student Schedule</h1><p>' +
            escapeHtml(name) + ' · ' + escapeHtml(dateKey(week.start) + ' – ' + dateKey(week.end)) +
            '</p></header><table class="schedule-print-table"><thead><tr><th>Date</th><th>Course / Class</th><th>Time</th>' +
            '<th>Lecturer</th><th>Location</th><th>Status</th></tr></thead><tbody>' +
            (rows || '<tr><td colspan="6" class="schedule-print-empty">No matching sessions this week.</td></tr>') +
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
            currentView = button.dataset.scheduleView;
            document.querySelectorAll('[data-schedule-view]').forEach(function (viewButton) {
                const selected = viewButton === button;
                viewButton.classList.toggle('is-active', selected);
                viewButton.setAttribute('aria-selected', String(selected));
            });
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
    [courseFilter, lecturerFilter, typeFilter, statusFilter].forEach(function (filter) {
        filter.addEventListener('change', renderCalendar);
    });
    document.getElementById('clearScheduleFilters').addEventListener('click', function () {
        search.value = '';
        if (headerSearch) headerSearch.value = '';
        courseFilter.value = '';
        lecturerFilter.value = '';
        typeFilter.value = '';
        statusFilter.value = '';
        renderCalendar();
        search.focus();
    });

    calendar.addEventListener('click', function (event) {
        const eventButton = event.target.closest('[data-class-id]');
        if (eventButton) openDetails(eventButton.dataset.classId);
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
        renderCalendar();
    }, 60000);
});
