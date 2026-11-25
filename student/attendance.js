document.addEventListener('DOMContentLoaded', function () {
    const activeStudentId = document.getElementById('attendanceStudentId').textContent.trim();
    const search = document.getElementById('attendanceCourseSearch');
    const courseFilter = document.getElementById('attendanceCourseFilter');
    const lecturerFilter = document.getElementById('attendanceLecturerFilter');
    const statusFilter = document.getElementById('attendanceStatusFilter');
    const courseMonthFilter = document.getElementById('courseMonthFilter');
    const monthlyMonthFilter = document.getElementById('monthlyAttendanceMonth');
    const courseCards = document.getElementById('attendanceCourseCards');
    const courseEmpty = document.getElementById('attendanceCourseEmpty');
    const availabilityList = document.getElementById('attendanceAvailabilityList');
    const detailsDialog = document.getElementById('viewAttendanceModal');
    const markDialog = document.getElementById('markAttendanceModal');
    const detailsContent = document.getElementById('attendanceDetails');
    const historyContent = document.getElementById('attendanceHistory');
    const markDetails = document.getElementById('markAttendanceDetails');
    const attendanceTarget = 80;
    let pendingSessionId = null;

    function pad(value) {
        return String(value).padStart(2, '0');
    }

    function dateKey(date) {
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
    }

    function dateAtOffset(days) {
        const date = new Date();
        date.setDate(date.getDate() + days);
        date.setHours(0, 0, 0, 0);
        return date;
    }

    function dateFromKey(key) {
        const parts = key.split('-').map(Number);
        return new Date(parts[0], parts[1] - 1, parts[2]);
    }

    function formatDate(key, options) {
        return dateFromKey(key).toLocaleDateString(undefined, options || {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    }

    function formatTime(date) {
        return date.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
    }

    function timeKey(date) {
        return pad(date.getHours()) + ':' + pad(date.getMinutes());
    }

    function formatRecordedTime(startTime, minuteOffset) {
        const parts = startTime.split(':').map(Number);
        const recordedAt = new Date(2000, 0, 1, parts[0], parts[1]);
        recordedAt.setMinutes(recordedAt.getMinutes() + minuteOffset);
        return recordedAt.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
    }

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

    const courses = [
        {
            code: 'MGT401',
            course: 'Management Theory',
            lecturer: 'Dr. Alice Varrow',
            sessionTitle: 'Organizational Behavior Seminar',
            start: '09:00',
            end: '10:30',
            location: 'Room 111, Main Campus',
            sessionType: 'Physical',
            offsets: [-51, -43, -35, -27, -19, -11],
            statuses: ['Present', 'Present', 'Late', 'Present', 'Present', 'Present']
        },
        {
            code: 'ECON202',
            course: 'Macroeconomic Analysis',
            lecturer: 'Prof. Robert Henderson',
            sessionTitle: 'Macroeconomic Policy Lecture',
            start: '11:00',
            end: '12:30',
            location: 'Room 204 / Online',
            sessionType: 'Hybrid',
            offsets: [-48, -36, -24, -12],
            statuses: ['Present', 'Present', 'Absent', 'Present']
        },
        {
            code: 'LEAD305',
            course: 'Leadership Development',
            lecturer: 'Dr. Marcus Thorne',
            sessionTitle: 'Leadership Workshop',
            start: '10:00',
            end: '11:30',
            location: 'Room 302 / Online',
            sessionType: 'Hybrid',
            offsets: [-45, -33, -21, -9],
            statuses: ['Present', 'Present', 'Present', 'Present']
        },
        {
            code: 'MCS102',
            course: 'Mathematics for Computer Science',
            lecturer: 'Prof. Sarah Jenkins',
            sessionTitle: 'Mathematics for Computer Science',
            start: '14:00',
            end: '15:30',
            location: 'Room 111, Building ABC',
            sessionType: 'Physical',
            offsets: [-42, -30, -18, -6, -2],
            statuses: ['Present', 'Present', 'Late', 'Present', 'Present']
        },
        {
            code: 'FIN201',
            course: 'Corporate Finance & Risk',
            lecturer: 'Dr. Michael Chan',
            sessionTitle: 'Corporate Finance Lab',
            start: '13:30',
            end: '15:00',
            location: 'Lab 118, Main Campus',
            sessionType: 'Physical',
            offsets: [-39, -27, -15, -3],
            statuses: ['Present', 'Present', 'Absent', 'Present']
        },
        {
            code: 'COMM110',
            course: 'Business Communication',
            lecturer: 'Emma Thompson',
            sessionTitle: 'Professional Writing Workshop',
            start: '08:30',
            end: '10:00',
            location: 'Online',
            sessionType: 'Online',
            offsets: [-37, -25, -13, -1],
            statuses: ['Present', 'Excused', 'Present', 'Present']
        }
    ];

    const attendanceRecords = [];
    let recordSequence = 1;
    courses.forEach(function (course) {
        course.offsets.forEach(function (offset, index) {
            const date = dateAtOffset(offset);
            const status = course.statuses[index];
            attendanceRecords.push({
                id: 'ATT-STU-' + String(recordSequence++).padStart(3, '0'),
                studentId: activeStudentId,
                courseCode: course.code,
                course: course.course,
                lecturer: course.lecturer,
                sessionTitle: course.sessionTitle,
                date: dateKey(date),
                start: course.start,
                end: course.end,
                location: course.location,
                sessionType: course.sessionType,
                status: status,
                recordedTime: status === 'Late'
                    ? formatRecordedTime(course.start, 12)
                    : (status === 'Absent' ? 'No check-in recorded' : (status === 'Excused' ? 'Approved before session' : formatRecordedTime(course.start, -4))),
                notes: status === 'Excused'
                    ? 'Absence excused following prior notice to the lecturer.'
                    : (status === 'Absent' ? 'No attendance was recorded for this session.' : '')
            });
        });
    });

    attendanceRecords.sort(function (a, b) {
        return b.date.localeCompare(a.date) || b.start.localeCompare(a.start);
    });

    const now = new Date();
    const openClassStart = new Date(now.getTime() - 15 * 60 * 1000);
    const openClassEnd = new Date(now.getTime() + 45 * 60 * 1000);
    const attendanceSessions = [
        {
            id: 'SESSION-MGT401-CURRENT',
            courseCode: 'MGT401',
            date: dateKey(openClassStart),
            start: timeKey(openClassStart),
            end: timeKey(openClassEnd),
            location: 'Room 111, Main Campus',
            attendanceOpen: true,
            studentId: activeStudentId,
            windowStart: new Date(now.getTime() - 30 * 60 * 1000),
            windowEnd: new Date(now.getTime() + 30 * 60 * 1000)
        },
        {
            id: 'SESSION-ECON202-CLOSED',
            courseCode: 'ECON202',
            date: dateKey(dateAtOffset(1)),
            start: '11:00',
            end: '12:30',
            location: 'Room 204 / Online',
            attendanceOpen: false,
            studentId: activeStudentId,
            windowStart: new Date(dateAtOffset(1).setHours(10, 45, 0, 0)),
            windowEnd: new Date(dateAtOffset(1).setHours(11, 30, 0, 0))
        }
    ];

    function getCounts(records) {
        const counts = { Present: 0, Absent: 0, Late: 0, Excused: 0 };
        records.forEach(function (record) {
            if (Object.prototype.hasOwnProperty.call(counts, record.status)) counts[record.status] += 1;
        });
        const eligible = counts.Present + counts.Absent + counts.Late;
        return {
            counts: counts,
            eligible: eligible,
            attended: counts.Present + counts.Late,
            percentage: eligible ? ((counts.Present + counts.Late) / eligible) * 100 : 0
        };
    }

    function formatPercentage(value) {
        return value.toFixed(1) + '%';
    }

    function statusBadge(status) {
        const className = 'status-' + status.toLowerCase().replace(/\s+/g, '-');
        return '<span class="admin-status ' + className + '">' + escapeHtml(status) + '</span>';
    }

    function getCourse(code) {
        return courses.find(function (course) {
            return course.code === code;
        });
    }

    function getCourseRecords(courseCode, month) {
        return attendanceRecords.filter(function (record) {
            return record.courseCode === courseCode && (!month || record.date.slice(0, 7) === month);
        });
    }

    function getCourseStats(courseCode, month) {
        const records = getCourseRecords(courseCode, month);
        const stats = getCounts(records);
        return {
            records: records,
            total: records.length,
            counts: stats.counts,
            percentage: stats.percentage
        };
    }

    function fillFilters() {
        courseFilter.innerHTML = '<option value="">All courses</option>';
        courses.forEach(function (course) {
            const option = document.createElement('option');
            option.value = course.code;
            option.textContent = course.course;
            courseFilter.appendChild(option);
        });

        lecturerFilter.innerHTML = '<option value="">All lecturers</option>';
        Array.from(new Set(courses.map(function (course) {
            return course.lecturer;
        }))).sort().forEach(function (lecturer) {
            const option = document.createElement('option');
            option.value = lecturer;
            option.textContent = lecturer;
            lecturerFilter.appendChild(option);
        });

        const monthKeys = Array.from(new Set(attendanceRecords.map(function (record) {
            return record.date.slice(0, 7);
        }))).sort().reverse();
        const monthOptions = monthKeys.map(function (key) {
            const date = dateFromKey(key + '-01');
            return '<option value="' + key + '">' + escapeHtml(date.toLocaleDateString(undefined, { month: 'long', year: 'numeric' })) + '</option>';
        }).join('');
        courseMonthFilter.innerHTML = '<option value="">All months</option>' + monthOptions;
        monthlyMonthFilter.innerHTML = monthOptions;

        const currentMonth = dateKey(new Date()).slice(0, 7);
        monthlyMonthFilter.value = monthKeys.includes(currentMonth) ? currentMonth : monthKeys[0] || '';
    }

    function updateSummary() {
        const stats = getCounts(attendanceRecords);
        const overall = stats.percentage;
        document.getElementById('overallAttendanceStat').textContent = formatPercentage(overall);
        document.getElementById('presentAttendanceStat').textContent = String(stats.counts.Present);
        document.getElementById('absentAttendanceStat').textContent = String(stats.counts.Absent);
        document.getElementById('lateAttendanceStat').textContent = String(stats.counts.Late);
        document.getElementById('attendanceTargetPercent').textContent = formatPercentage(overall);
        document.getElementById('attendanceDonutPercent').textContent = formatPercentage(overall);

        const standing = document.getElementById('attendanceStanding');
        let standingText = 'Below Required Attendance';
        let standingClassName = 'is-below';
        if (overall >= 95) {
            standingText = 'Excellent';
            standingClassName = 'is-excellent';
        } else if (overall >= attendanceTarget) {
            standingText = 'Good Standing';
            standingClassName = 'is-good';
        } else if (overall >= 75) {
            standingText = 'Warning';
            standingClassName = 'is-warning';
        }
        standing.textContent = standingText;
        standing.className = 'attendance-standing ' + standingClassName;

        const progress = document.querySelector('.student-attendance-progress');
        const progressFill = document.getElementById('attendanceProgressFill');
        progressFill.style.width = Math.min(100, overall) + '%';
        progress.setAttribute('aria-valuenow', String(Math.round(overall)));
        document.getElementById('attendanceTargetMessage').textContent = overall < attendanceTarget
            ? 'Your overall attendance is below the required 80% target. Attend upcoming classes to improve your standing.'
            : 'You are meeting the required 80% attendance target. Excused sessions are excluded from this calculation.';

        document.getElementById('attendancePresentLegend').textContent = String(stats.counts.Present);
        document.getElementById('attendanceAbsentLegend').textContent = String(stats.counts.Absent);
        document.getElementById('attendanceLateLegend').textContent = String(stats.counts.Late);

        const chartTotal = stats.counts.Present + stats.counts.Absent + stats.counts.Late;
        const presentEnd = chartTotal ? (stats.counts.Present / chartTotal) * 100 : 0;
        const absentEnd = chartTotal ? ((stats.counts.Present + stats.counts.Absent) / chartTotal) * 100 : 0;
        const donut = document.getElementById('attendanceDonut');
        donut.style.setProperty('--present-end', presentEnd + '%');
        donut.style.setProperty('--absent-end', absentEnd + '%');
        donut.setAttribute('aria-label', 'Attendance status distribution: ' + stats.counts.Present + ' present, ' + stats.counts.Absent + ' absent, ' + stats.counts.Late + ' late. Overall attendance ' + formatPercentage(overall) + '.');

        renderCourseCards();
        renderWarnings(overall);
    }

    function getVisibleCourses() {
        const query = search.value.trim().toLowerCase();
        const selectedCourse = courseFilter.value;
        const selectedLecturer = lecturerFilter.value;
        const selectedStatus = statusFilter.value;
        const selectedMonth = courseMonthFilter.value;

        return courses.filter(function (course) {
            const searchText = [course.course, course.code, course.lecturer].join(' ').toLowerCase();
            const records = getCourseRecords(course.code, selectedMonth);
            const hasStatus = !selectedStatus || records.some(function (record) {
                return record.status === selectedStatus;
            });
            return (!query || searchText.includes(query)) &&
                (!selectedCourse || course.code === selectedCourse) &&
                (!selectedLecturer || course.lecturer === selectedLecturer) &&
                records.length > 0 &&
                hasStatus;
        });
    }

    function renderCourseCards() {
        const visibleCourses = getVisibleCourses();
        courseCards.innerHTML = visibleCourses.map(function (course) {
            const stats = getCourseStats(course.code, courseMonthFilter.value);
            const percentage = Math.min(100, stats.percentage);
            const standing = stats.percentage >= attendanceTarget ? 'On track' : 'Needs attention';
            const standingClass = stats.percentage >= attendanceTarget ? 'is-on-track' : 'is-below-target';
            return '<article class="student-attendance-course-card">' +
                '<header><div><span class="student-attendance-course-code">' + escapeHtml(course.code) + '</span><h4>' + escapeHtml(course.course) + '</h4><p>' + escapeHtml(course.lecturer) + '</p></div>' +
                '<span class="student-attendance-course-standing ' + standingClass + '">' + standing + '</span></header>' +
                '<div class="student-attendance-course-stats">' +
                '<div><span>Total Classes</span><strong>' + stats.total + '</strong></div>' +
                '<div><span>Present</span><strong>' + stats.counts.Present + '</strong></div>' +
                '<div><span>Absent</span><strong>' + stats.counts.Absent + '</strong></div>' +
                '<div><span>Late</span><strong>' + stats.counts.Late + '</strong></div>' +
                '</div>' +
                '<div class="student-attendance-course-progress"><div><span>Attendance</span><strong>' + formatPercentage(stats.percentage) + '</strong></div>' +
                '<div class="student-attendance-progress" role="progressbar" aria-label="' + escapeHtml(course.course) + ' attendance" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + Math.round(percentage) + '"><span style="width:' + percentage + '%"></span></div></div>' +
                '<footer><small>' + (stats.counts.Excused ? stats.counts.Excused + ' excused session' + (stats.counts.Excused === 1 ? '' : 's') : 'Excused sessions excluded') + '</small>' +
                '<button class="attendance-view-button" type="button" data-course-code="' + escapeHtml(course.code) + '">View Details</button></footer>' +
                '</article>';
        }).join('');
        courseEmpty.classList.toggle('hidden', visibleCourses.length > 0);
        document.getElementById('attendanceCourseCount').textContent = 'Showing ' + visibleCourses.length + ' of ' + courses.length + ' courses';
    }

    function renderWarnings(overall) {
        const warningContainer = document.getElementById('attendanceWarnings');
        const lowCourses = courses.filter(function (course) {
            return getCourseStats(course.code).percentage < attendanceTarget;
        });
        if (lowCourses.length) {
            warningContainer.innerHTML = '<div class="student-attendance-warning"><span class="student-attendance-warning-icon" aria-hidden="true">!</span><div><strong>Attendance needs attention</strong>' +
                lowCourses.map(function (course) {
                    return '<p>Your ' + escapeHtml(course.course) + ' attendance is ' + formatPercentage(getCourseStats(course.code).percentage) + ', below the required ' + attendanceTarget + '%.</p>';
                }).join('') + '</div></div>';
        } else if (overall >= attendanceTarget) {
            warningContainer.innerHTML = '<div class="student-attendance-good-standing"><strong>Your attendance is in good standing.</strong><span>You are meeting the required ' + attendanceTarget + '% target across your courses.</span></div>';
        } else {
            warningContainer.innerHTML = '<div class="student-attendance-warning"><span class="student-attendance-warning-icon" aria-hidden="true">!</span><div><strong>Attendance below target</strong><p>Your overall attendance is currently ' + formatPercentage(overall) + ', below the required ' + attendanceTarget + '%.</p></div></div>';
        }
    }

    function updateMonthlySummary() {
        const month = monthlyMonthFilter.value;
        const records = attendanceRecords.filter(function (record) {
            return record.date.slice(0, 7) === month;
        });
        const stats = getCounts(records);
        const percentage = stats.percentage;
        document.getElementById('attendanceMonthCaption').textContent = month
            ? 'Your session summary for ' + dateFromKey(month + '-01').toLocaleDateString(undefined, { month: 'long', year: 'numeric' }) + '.'
            : 'Your session summary for the selected month.';
        document.getElementById('monthlyAttendancePercent').textContent = formatPercentage(percentage);
        document.getElementById('monthlyClassesHeld').textContent = String(records.length);
        document.getElementById('monthlyPresent').textContent = String(stats.counts.Present);
        document.getElementById('monthlyAbsent').textContent = String(stats.counts.Absent);
        document.getElementById('monthlyLate').textContent = String(stats.counts.Late);
        document.getElementById('monthlyAttendanceFill').style.width = Math.min(100, percentage) + '%';
        document.querySelector('.student-attendance-month-progress').setAttribute('aria-valuenow', String(Math.round(percentage)));
    }

    function getSessionRecord(sessionId) {
        return attendanceRecords.find(function (record) {
            return record.sessionId === sessionId && record.studentId === activeStudentId;
        });
    }

    function isWithinWindow(session, currentTime) {
        return currentTime >= session.windowStart && currentTime <= session.windowEnd;
    }

    function canMarkSession(session) {
        return Boolean(session &&
            session.attendanceOpen === true &&
            session.studentId === activeStudentId &&
            isWithinWindow(session, new Date()) &&
            !getSessionRecord(session.id));
    }

    function renderAvailability() {
        const currentTime = new Date();
        let availableCount = 0;
        let markedOpenCount = 0;
        const html = attendanceSessions.map(function (session) {
            const course = getCourse(session.courseCode);
            const existingRecord = getSessionRecord(session.id);
            const inWindow = isWithinWindow(session, currentTime);
            let action;
            if (existingRecord) {
                markedOpenCount += 1;
                action = '<span class="student-attendance-session-state is-marked">Attendance Marked</span>';
            } else if (session.attendanceOpen && inWindow && session.studentId === activeStudentId) {
                availableCount += 1;
                action = '<button class="student-attendance-mark-button" type="button" data-session-id="' + escapeHtml(session.id) + '">Mark Attendance</button>';
            } else if (!session.attendanceOpen) {
                action = '<span class="student-attendance-session-state is-closed">Attendance not opened by lecturer</span>';
            } else if (!inWindow) {
                action = '<span class="student-attendance-session-state is-closed">Attendance window is closed</span>';
            } else {
                action = '<span class="student-attendance-session-state is-closed">Session is not available for this student</span>';
            }

            return '<article class="student-attendance-session-card">' +
                '<div class="student-attendance-session-icon"><img src="../icons/schedule.svg" alt="" aria-hidden="true"></div>' +
                '<div class="student-attendance-session-info"><div><h4>' + escapeHtml(course.course) + '</h4><span class="student-attendance-course-code">' + escapeHtml(course.code) + '</span></div>' +
                '<p>' + escapeHtml(course.lecturer) + '</p><small>' + escapeHtml(formatDate(session.date, { weekday: 'short', month: 'short', day: 'numeric' })) + ' · ' + escapeHtml(session.start) + '–' + escapeHtml(session.end) + ' · ' + escapeHtml(session.location) + '</small>' +
                '<small class="student-attendance-window">Attendance window: ' + escapeHtml(formatTime(session.windowStart)) + '–' + escapeHtml(formatTime(session.windowEnd)) + '</small></div>' +
                '<div class="student-attendance-session-action">' + action + '</div>' +
                '</article>';
        }).join('');

        availabilityList.innerHTML = html + (availableCount === 0
            ? '<p class="student-attendance-no-session">' + (markedOpenCount ? 'Attendance is marked for the currently available session.' : 'No attendance sessions are currently open.') + '</p>'
            : '');
    }

    function openMarkConfirmation(sessionId) {
        const session = attendanceSessions.find(function (item) {
            return item.id === sessionId;
        });
        if (!canMarkSession(session)) {
            showToast('This attendance session is no longer available to mark.');
            renderAvailability();
            return;
        }
        const course = getCourse(session.courseCode);
        pendingSessionId = session.id;
        const fields = [
            ['Course', course.course + ' · ' + course.code],
            ['Lecturer', course.lecturer],
            ['Class Date', formatDate(session.date, { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })],
            ['Class Time', session.start + ' – ' + session.end],
            ['Location', session.location],
            ['Attendance Window', formatTime(session.windowStart) + ' – ' + formatTime(session.windowEnd)]
        ];
        markDetails.innerHTML = fields.map(function (field) {
            return '<div><span>' + escapeHtml(field[0]) + '</span><strong>' + escapeHtml(field[1]) + '</strong></div>';
        }).join('');
        document.body.classList.add('modal-open');
        markDialog.showModal();
    }

    function confirmAttendance() {
        const session = attendanceSessions.find(function (item) {
            return item.id === pendingSessionId;
        });
        if (!canMarkSession(session)) {
            markDialog.close();
            pendingSessionId = null;
            showToast('Attendance could not be marked. The session is closed or already marked.');
            renderAvailability();
            return;
        }

        const course = getCourse(session.courseCode);
        const markedAt = new Date();
        attendanceRecords.push({
            id: 'ATT-STU-' + session.id,
            sessionId: session.id,
            studentId: activeStudentId,
            courseCode: course.code,
            course: course.course,
            lecturer: course.lecturer,
            sessionTitle: course.sessionTitle,
            date: session.date,
            start: session.start,
            end: session.end,
            location: session.location,
            sessionType: course.sessionType,
            status: 'Present',
            recordedTime: formatTime(markedAt),
            notes: 'Marked in the frontend attendance simulation.'
        });
        attendanceRecords.sort(function (a, b) {
            return b.date.localeCompare(a.date) || b.start.localeCompare(a.start);
        });

        markDialog.close();
        pendingSessionId = null;
        updateSummary();
        updateMonthlySummary();
        renderAvailability();
        showToast('Attendance Marked. This frontend simulation is not permanently stored.');
    }

    function openCourseDetails(courseCode) {
        const course = getCourse(courseCode);
        if (!course) return;
        const stats = getCourseStats(courseCode);
        const fields = [
            ['Course', course.course + ' · ' + course.code],
            ['Lecturer', course.lecturer],
            ['Total Classes', String(stats.total)],
            ['Attendance', formatPercentage(stats.percentage)]
        ];
        detailsContent.innerHTML = fields.map(function (field) {
            return '<div><span>' + escapeHtml(field[0]) + '</span><strong>' + escapeHtml(field[1]) + '</strong></div>';
        }).join('');

        const rows = stats.records.map(function (record) {
            return '<tr><td>' + escapeHtml(formatDate(record.date)) + '</td><td>' +
                escapeHtml(record.start + ' – ' + record.end) + '</td><td>' + statusBadge(record.status) + '</td><td>' +
                escapeHtml(record.recordedTime) + '</td><td>' + escapeHtml(record.notes || '—') + '</td></tr>';
        }).join('');
        historyContent.innerHTML = '<div class="student-attendance-history-heading"><strong>Course Attendance History</strong><span>' + stats.records.length + ' sessions</span></div>' +
            '<div class="student-attendance-history-scroll"><table><thead><tr><th>Date</th><th>Class Time</th><th>Status</th><th>Recorded Time</th><th>Notes</th></tr></thead><tbody>' + rows + '</tbody></table></div>';
        document.body.classList.add('modal-open');
        detailsDialog.showModal();
    }

    function renderNextClass() {
        const candidates = [
            { offset: 1, hour: 8, minute: 30, course: 'Business Communication', lecturer: 'Emma Thompson', location: 'Online' },
            { offset: 1, hour: 11, minute: 0, course: 'Macroeconomic Analysis', lecturer: 'Prof. Robert Henderson', location: 'Room 204 / Online' },
            { offset: 2, hour: 10, minute: 0, course: 'Leadership Development', lecturer: 'Dr. Marcus Thorne', location: 'Room 302 / Online' }
        ].map(function (candidate) {
            const startsAt = dateAtOffset(candidate.offset);
            startsAt.setHours(candidate.hour, candidate.minute, 0, 0);
            return Object.assign({}, candidate, { startsAt: startsAt });
        }).sort(function (a, b) {
            return a.startsAt - b.startsAt;
        });
        const nextClass = candidates[0];
        document.getElementById('nextClassCourse').textContent = nextClass.course;
        document.getElementById('nextClassDetails').textContent = nextClass.startsAt.toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' }) + ' · ' +
            formatTime(nextClass.startsAt) + ' · ' + nextClass.lecturer + ' · ' + nextClass.location;
    }

    function renderPrintReport() {
        const stats = getCounts(attendanceRecords);
        const printArea = document.getElementById('attendancePrintArea');
        const studentName = document.getElementById('attendanceStudentName').textContent.trim();
        const studentId = activeStudentId;
        const courseRows = courses.map(function (course) {
            const courseStats = getCourseStats(course.code);
            return '<tr><td>' + escapeHtml(course.course) + '</td><td>' + escapeHtml(course.code) + '</td><td>' +
                courseStats.total + '</td><td>' + courseStats.counts.Present + '</td><td>' + courseStats.counts.Absent +
                '</td><td>' + courseStats.counts.Late + '</td><td>' + formatPercentage(courseStats.percentage) + '</td></tr>';
        }).join('');
        const recordRows = attendanceRecords.map(function (record) {
            return '<tr><td>' + escapeHtml(record.course) + '</td><td>' + escapeHtml(record.lecturer) + '</td><td>' +
                escapeHtml(formatDate(record.date)) + '</td><td>' + escapeHtml(record.start + ' – ' + record.end) +
                '</td><td>' + escapeHtml(record.status) + '</td></tr>';
        }).join('');
        printArea.innerHTML = '<header><p>YORKSHIRE INSTITUTE OF MANAGEMENT</p><h1>Student Attendance Report</h1><p>Frontend demonstration report · ' +
            escapeHtml(new Date().toLocaleDateString()) + '</p></header>' +
            '<section class="print-student-summary"><div><span>Student Name</span><strong>' + escapeHtml(studentName) +
            '</strong></div><div><span>Student ID</span><strong>' + escapeHtml(studentId) +
            '</strong></div><div><span>Overall Attendance</span><strong>' + formatPercentage(stats.percentage) +
            '</strong></div><div><span>Present / Absent / Late</span><strong>' + stats.counts.Present + ' / ' +
            stats.counts.Absent + ' / ' + stats.counts.Late + '</strong></div></section>' +
            '<h2>Course Attendance</h2><table><thead><tr><th>Course</th><th>Code</th><th>Total</th><th>Present</th><th>Absent</th><th>Late</th><th>Attendance</th></tr></thead><tbody>' +
            courseRows + '</tbody></table><h2>Attendance History</h2><table><thead><tr><th>Course</th><th>Lecturer</th><th>Date</th><th>Class Time</th><th>Status</th></tr></thead><tbody>' +
            recordRows + '</tbody></table><p class="print-disclaimer">Sample frontend data only; this report is not an official or server-verified record.</p>';
        window.print();
    }

    function showToast(message) {
        const existingToast = document.getElementById('attendanceToast');
        if (existingToast) existingToast.remove();
        const toast = document.createElement('div');
        toast.id = 'attendanceToast';
        toast.className = 'student-page-toast';
        toast.setAttribute('role', 'status');
        toast.textContent = message;
        document.body.appendChild(toast);
        window.setTimeout(function () {
            if (toast.parentNode) toast.remove();
        }, 4000);
    }

    function closeDialog(dialog) {
        dialog.close();
    }

    search.addEventListener('input', renderCourseCards);
    [courseFilter, lecturerFilter, statusFilter, courseMonthFilter].forEach(function (filter) {
        filter.addEventListener('change', renderCourseCards);
    });
    monthlyMonthFilter.addEventListener('change', updateMonthlySummary);
    document.getElementById('clearAttendanceFilters').addEventListener('click', function () {
        search.value = '';
        courseFilter.value = '';
        lecturerFilter.value = '';
        statusFilter.value = '';
        courseMonthFilter.value = '';
        renderCourseCards();
    });

    courseCards.addEventListener('click', function (event) {
        const button = event.target.closest('[data-course-code]');
        if (button) openCourseDetails(button.dataset.courseCode);
    });
    availabilityList.addEventListener('click', function (event) {
        const button = event.target.closest('[data-session-id]');
        if (button) openMarkConfirmation(button.dataset.sessionId);
    });

    document.getElementById('confirmAttendanceButton').addEventListener('click', confirmAttendance);
    document.getElementById('cancelMarkAttendance').addEventListener('click', function () {
        closeDialog(markDialog);
        pendingSessionId = null;
    });
    document.getElementById('markAttendanceModalClose').addEventListener('click', function () {
        closeDialog(markDialog);
        pendingSessionId = null;
    });
    document.getElementById('viewAttendanceModalClose').addEventListener('click', function () {
        closeDialog(detailsDialog);
    });
    document.getElementById('closeViewAttendance').addEventListener('click', function () {
        closeDialog(detailsDialog);
    });
    [detailsDialog, markDialog].forEach(function (dialog) {
        dialog.addEventListener('close', function () {
            document.body.classList.remove('modal-open');
        });
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) dialog.close();
        });
    });
    document.getElementById('printAttendanceButton').addEventListener('click', renderPrintReport);

    fillFilters();
    renderCourseCards();
    updateSummary();
    updateMonthlySummary();
    renderAvailability();
    renderNextClass();
    const currentlyOpenSession = attendanceSessions.find(function (session) {
        return session.attendanceOpen;
    });
    if (currentlyOpenSession) {
        window.setTimeout(renderAvailability, Math.max(0, currentlyOpenSession.windowEnd.getTime() - Date.now() + 50));
    }
});
