document.addEventListener('DOMContentLoaded', function () {
    const storageKey = 'yorkshire-student-announcement-read-v1';
    const pageSize = 6;
    const searchInput = document.getElementById('announcementSearch');
    const headerSearchInput = document.getElementById('announcementHeaderSearch');
    const categoryFilter = document.getElementById('announcementCategoryFilter');
    const readFilter = document.getElementById('announcementReadFilter');
    const monthFilter = document.getElementById('announcementMonthFilter');
    const list = document.getElementById('announcementList');
    const importantList = document.getElementById('importantAnnouncementList');
    const upcomingList = document.getElementById('upcomingAnnouncementList');
    const resultCount = document.getElementById('announcementResultCount');
    const pagination = document.getElementById('announcementPagination');
    const detailsDialog = document.getElementById('announcementDetailsModal');
    const detailsTitle = document.getElementById('announcementDetailsTitle');
    const detailsSubtitle = document.getElementById('announcementDetailsSubtitle');
    const details = document.getElementById('announcementDetails');
    const toast = document.getElementById('announcementToast');
    let currentPage = 1;
    let toastTimer;

    const announcements = [
        {
            id: 'ANN-1001',
            title: 'Library 24/7 Access Starts Next Week',
            category: 'Campus',
            department: 'Office of Student Services',
            audience: 'Students',
            publishedAt: '2026-11-19T08:00:00',
            expiryAt: '2026-12-10',
            eventAt: '2026-12-01T08:00:00',
            content: 'The central library will provide 24/7 access to registered students beginning next week. Keep your student ID with you for after-hours entry and follow the quiet-study and safety guidance posted at the entrance.',
            attachments: [{ name: 'Library extended hours notice.pdf', type: 'PDF' }],
            important: true,
            pinned: true,
            initialRead: false
        },
        {
            id: 'ANN-1002',
            title: 'Career and Industry Fair 2026',
            category: 'Event',
            department: 'Career Development Office',
            audience: 'Students',
            publishedAt: '2026-11-18T09:30:00',
            expiryAt: '2026-12-01',
            eventAt: '2026-11-30T09:00:00',
            content: 'Meet employers, graduate programmes and industry partners at the annual careers fair. Bring your student ID and an up-to-date CV. The event will take place in the Main Hall from 9:00 AM to 3:00 PM.',
            attachments: [{ name: 'Career fair programme.pdf', type: 'PDF' }],
            important: false,
            pinned: false,
            initialRead: false
        },
        {
            id: 'ANN-1003',
            title: 'Semester Examination Guidelines',
            category: 'Academic',
            department: 'Examination Board',
            audience: 'All Users',
            publishedAt: '2026-11-17T10:00:00',
            expiryAt: '2026-12-15',
            eventAt: '2026-12-08T08:30:00',
            content: 'Please review the examination conduct and submission guidelines before the assessment period. Arrive at your examination venue at least 30 minutes early, bring your student ID, and follow the instructions provided by invigilators. The final timetable will be shared through the Student Panel.',
            attachments: [
                { name: 'Semester examination guidelines.pdf', type: 'PDF' },
                { name: 'Permitted materials list.docx', type: 'DOCX' }
            ],
            important: true,
            pinned: true,
            initialRead: false
        },
        {
            id: 'ANN-1004',
            title: 'November Fee Payment Reminder',
            category: 'Finance',
            department: 'Finance Department',
            audience: 'Students',
            publishedAt: '2026-11-25T08:00:00',
            expiryAt: '2026-11-30',
            eventAt: '2026-11-30T17:00:00',
            content: 'Students with an outstanding November balance are reminded to complete payment by November 30. Please allow time for payment processing and retain your receipt for your records. Contact the Finance Department if you need help reviewing your account.',
            attachments: [{ name: 'November payment instructions.pdf', type: 'PDF' }],
            important: true,
            pinned: false,
            initialRead: false
        },
        {
            id: 'ANN-1006',
            title: 'Winter Campus Maintenance Notice',
            category: 'Campus',
            department: 'Facilities Management',
            audience: 'All Users',
            publishedAt: '2026-11-12T07:30:00',
            expiryAt: '2026-11-20',
            eventAt: null,
            content: 'Scheduled maintenance took place in selected campus buildings. The work is now complete. Thank you for your patience while the facilities team completed the improvements.',
            attachments: [{ name: 'Maintenance areas map.png', type: 'Image' }],
            important: false,
            pinned: false,
            initialRead: true
        },
        {
            id: 'ANN-1007',
            title: 'Management Theory Room Change – November 26',
            category: 'Academic',
            department: 'Academic Registry',
            audience: 'Students enrolled in MGT401',
            publishedAt: '2026-11-24T11:00:00',
            expiryAt: '2026-11-27',
            eventAt: '2026-11-26T10:00:00',
            content: 'The November 26 Management Theory session will be held in Room 204 instead of Room 111. The class time is unchanged. Please check the Student Schedule before travelling to campus.',
            attachments: [],
            important: true,
            pinned: true,
            initialRead: false
        },
        {
            id: 'ANN-1008',
            title: 'Student Services Appointment Hours',
            category: 'General',
            department: 'Office of Student Services',
            audience: 'Students',
            publishedAt: '2026-11-21T09:15:00',
            expiryAt: '2026-12-05',
            eventAt: null,
            content: 'Student Services appointments are available Monday to Friday, 9:00 AM to 4:00 PM. Book in advance for academic guidance, wellbeing support, or help navigating institute services.',
            attachments: [{ name: 'Student support contacts.pdf', type: 'PDF' }],
            important: false,
            pinned: false,
            initialRead: true
        },
        {
            id: 'ANN-1009',
            title: 'Academic Registry Holiday Hours',
            category: 'Administration',
            department: 'Academic Registry',
            audience: 'All Users',
            publishedAt: '2026-11-20T13:00:00',
            expiryAt: '2026-12-12',
            eventAt: '2026-12-12T09:00:00',
            content: 'The Academic Registry counter will operate from 9:00 AM to 1:00 PM on December 12. Online student services will remain available as usual.',
            attachments: [],
            important: false,
            pinned: false,
            initialRead: true
        },
        {
            id: 'ANN-1010',
            title: 'Student ID Card Renewal Window',
            category: 'Administration',
            department: 'Student Services',
            audience: 'Students',
            publishedAt: '2026-10-28T09:00:00',
            expiryAt: '2026-11-05',
            eventAt: null,
            content: 'Students whose ID cards are damaged or expiring may request a replacement through Student Services. Bring your current card when visiting the counter.',
            attachments: [],
            important: false,
            pinned: false,
            initialRead: true
        }
    ];

    let readState = loadReadState();
    let activeAnnouncementId = null;

    function loadReadState() {
        let saved = {};
        try {
            saved = JSON.parse(localStorage.getItem(storageKey) || '{}');
        } catch (error) {
            saved = {};
        }
        announcements.forEach(function (announcement) {
            if (typeof saved[announcement.id] !== 'boolean') saved[announcement.id] = announcement.initialRead;
        });
        return saved;
    }

    function saveReadState() {
        try {
            localStorage.setItem(storageKey, JSON.stringify(readState));
        } catch (error) {
            showToast('Read status is active for this page but could not be saved in this browser.');
        }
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

    function announcementIsRead(announcement) {
        return readState[announcement.id] === true;
    }

    function monthKey(dateValue) {
        const date = new Date(dateValue);
        return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0');
    }

    function formatDate(dateValue, options) {
        const value = String(dateValue);
        const date = new Date(/^\d{4}-\d{2}-\d{2}$/.test(value) ? value + 'T12:00:00' : value);
        return date.toLocaleDateString(undefined, options || { month: 'short', day: 'numeric', year: 'numeric' });
    }

    function formatDateTime(dateValue) {
        const date = new Date(dateValue);
        return date.toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }) +
            ' · ' + date.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
    }

    function isExpired(announcement) {
        if (!announcement.expiryAt) return false;
        const expiry = new Date(announcement.expiryAt + 'T23:59:59');
        return expiry.getTime() < Date.now();
    }

    function getUnreadAnnouncements() {
        return announcements.filter(function (announcement) {
            return !announcementIsRead(announcement);
        }).sort(function (a, b) {
            return Number(b.pinned) - Number(a.pinned) || b.publishedAt.localeCompare(a.publishedAt);
        });
    }

    function fillFilters() {
        if (!categoryFilter || !monthFilter) return;
        const categories = Array.from(new Set(announcements.map(function (announcement) {
            return announcement.category;
        }))).sort();
        categories.forEach(function (category) {
            const option = document.createElement('option');
            option.value = category;
            option.textContent = category;
            categoryFilter.appendChild(option);
        });

        const months = Array.from(new Set(announcements.map(function (announcement) {
            return monthKey(announcement.publishedAt);
        }))).sort().reverse();
        months.forEach(function (key) {
            const date = new Date(key + '-01T12:00:00');
            const option = document.createElement('option');
            option.value = key;
            option.textContent = date.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
            monthFilter.appendChild(option);
        });
    }

    function getFilteredAnnouncements() {
        const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const category = categoryFilter.value;
        const read = readFilter.value;
        const month = monthFilter.value;

        return announcements.filter(function (announcement) {
            const searchable = [
                announcement.title,
                announcement.category,
                announcement.department,
                announcement.audience,
                announcement.content
            ].join(' ').toLowerCase();
            const searchTermsMatch = !query || query.split(/\s+/).every(function (term) {
                return searchable.includes(term);
            });
            return searchTermsMatch &&
                (!category || announcement.category === category) &&
                (!read || (read === 'read' ? announcementIsRead(announcement) : !announcementIsRead(announcement))) &&
                (!month || monthKey(announcement.publishedAt) === month);
        }).sort(function (a, b) {
            return Number(b.pinned) - Number(a.pinned) || b.publishedAt.localeCompare(a.publishedAt);
        });
    }

    function renderSummary() {
        const now = new Date();
        const weekStart = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 7);
        const newCount = announcements.filter(function (announcement) {
            return new Date(announcement.publishedAt) >= weekStart && !isExpired(announcement);
        }).length;
        const academicCount = announcements.filter(function (announcement) {
            return announcement.category === 'Academic';
        }).length;
        const upcomingCount = announcements.filter(function (announcement) {
            return announcement.eventAt && new Date(announcement.eventAt) > now && !isExpired(announcement);
        }).length;
        document.getElementById('newAnnouncementStat').textContent = String(newCount);
        document.getElementById('academicAnnouncementStat').textContent = String(academicCount);
        document.getElementById('upcomingAnnouncementStat').textContent = String(upcomingCount);
        document.getElementById('unreadAnnouncementStat').textContent = String(getUnreadAnnouncements().length);
    }

    function renderImportantNotices() {
        if (!importantList) return;
        const important = announcements.filter(function (announcement) {
            return announcement.important && !isExpired(announcement);
        }).sort(function (a, b) {
            return Number(b.pinned) - Number(a.pinned) || b.publishedAt.localeCompare(a.publishedAt);
        });

        importantList.innerHTML = important.map(function (announcement) {
            const state = announcementIsRead(announcement) ? 'Read' : 'Unread';
            return '<button class="student-announcement-priority-card" type="button" data-open-announcement="' + escapeHtml(announcement.id) + '">' +
                '<span class="student-announcement-priority-icon"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span>' +
                '<span class="student-announcement-priority-copy"><span><strong>' + escapeHtml(announcement.title) + '</strong>' +
                (announcement.pinned ? '<em>Pinned</em>' : '') + '</span><small>' + escapeHtml(announcement.category) + ' · ' + escapeHtml(announcement.department) + '</small></span>' +
                '<span class="student-announcement-priority-state ' + (state === 'Unread' ? 'is-unread' : '') + '">' + state + '</span></button>';
        }).join('');
    }

    function renderAnnouncements() {
        if (!list) return;
        const filtered = getFilteredAnnouncements();
        const pageCount = Math.max(1, Math.ceil(filtered.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const start = (currentPage - 1) * pageSize;
        const visible = filtered.slice(start, start + pageSize);

        list.innerHTML = visible.map(function (announcement) {
            const isRead = announcementIsRead(announcement);
            const expired = isExpired(announcement);
            const statusLabel = isRead ? 'Read' : 'Unread';
            const publishedDate = formatDate(announcement.publishedAt);
            return '<article class="admin-announcement-row student-announcement-row ' + (isRead ? 'is-read' : 'is-unread') + '">' +
                '<button class="student-announcement-main" type="button" data-open-announcement="' + escapeHtml(announcement.id) + '" aria-label="Open announcement: ' + escapeHtml(announcement.title) + '">' +
                '<span class="admin-announcement-icon"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span>' +
                '<span class="student-announcement-copy"><span class="student-announcement-title-line"><strong>' + escapeHtml(announcement.title) + '</strong>' +
                (announcement.pinned ? '<em class="student-announcement-pin">Pinned</em>' : '') +
                (announcement.important ? '<em class="student-announcement-important-tag">Important</em>' : '') +
                '</span><small>' + escapeHtml(announcement.department) + ' · ' + escapeHtml(announcement.audience) + '</small>' +
                '<span class="student-announcement-excerpt">' + escapeHtml(announcement.content) + '</span></span></button>' +
                '<div class="admin-announcement-meta"><span class="student-announcement-category">' + escapeHtml(announcement.category) + '</span><span>' + escapeHtml(publishedDate) + '</span>' +
                '<span class="student-announcement-state ' + (isRead ? 'is-read' : 'is-unread') + '">' + statusLabel + '</span>' +
                (expired ? '<span class="student-announcement-expired-tag">Expired</span>' : '') + '</div>' +
                '<button class="student-announcement-read-toggle" type="button" data-toggle-read="' + escapeHtml(announcement.id) + '" aria-label="' + (isRead ? 'Mark unread: ' : 'Mark read: ') + escapeHtml(announcement.title) + '">' +
                (isRead ? 'Mark Unread' : 'Mark Read') + '</button></article>';
        }).join('');

        if (!visible.length) {
            list.innerHTML = '<div class="student-announcement-empty"><strong>No announcements match these filters.</strong><span>Clear filters or try a different search.</span></div>';
        }

        resultCount.textContent = filtered.length
            ? 'Showing ' + (start + 1) + '–' + Math.min(start + pageSize, filtered.length) + ' of ' + filtered.length + ' announcements'
            : 'No announcements found';
        renderPagination(pageCount);
        renderSummary();
    }

    function renderPagination(pageCount) {
        pagination.innerHTML = '';
        if (pageCount <= 1) return;

        function addPageButton(label, page, active, disabled) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.disabled = disabled;
            if (active) button.className = 'is-active';
            button.setAttribute('aria-label', label === '←' ? 'Previous page' : (label === '→' ? 'Next page' : 'Page ' + label));
            if (active) button.setAttribute('aria-current', 'page');
            button.addEventListener('click', function () {
                currentPage = page;
                renderAnnouncements();
            });
            pagination.appendChild(button);
        }

        addPageButton('←', currentPage - 1, false, currentPage === 1);
        for (let page = 1; page <= pageCount; page += 1) addPageButton(String(page), page, page === currentPage, false);
        addPageButton('→', currentPage + 1, false, currentPage === pageCount);
    }

    function renderUpcoming() {
        if (!upcomingList) return;
        const upcoming = announcements.filter(function (announcement) {
            return announcement.eventAt && new Date(announcement.eventAt) > new Date() && !isExpired(announcement);
        }).sort(function (a, b) {
            return new Date(a.eventAt) - new Date(b.eventAt);
        }).slice(0, 5);

        upcomingList.innerHTML = upcoming.length ? upcoming.map(function (announcement) {
            return '<button class="student-announcement-upcoming-item" type="button" data-open-announcement="' + escapeHtml(announcement.id) + '">' +
                '<span class="student-announcement-upcoming-date"><strong>' + escapeHtml(formatDate(announcement.eventAt, { day: 'numeric' })) + '</strong><small>' + escapeHtml(formatDate(announcement.eventAt, { month: 'short' })) + '</small></span>' +
                '<span class="student-announcement-upcoming-copy"><strong>' + escapeHtml(announcement.title) + '</strong><small>' + escapeHtml(announcement.category) + ' · ' + escapeHtml(announcement.department) + '</small></span>' +
                '<span class="student-announcement-upcoming-arrow" aria-hidden="true">›</span></button>';
        }).join('') : '<p class="student-announcement-upcoming-empty">There are no upcoming notice dates.</p>';
    }

    function renderNotifications() {
        const notificationButton = document.getElementById('notificationButton');
        const notificationPanel = document.getElementById('notificationPanel');
        if (!notificationButton || !notificationPanel) return;

        const panelHeader = notificationPanel.querySelector('.notification-panel-header');
        let notificationList = notificationPanel.querySelector('.notification-list');
        let footer = notificationPanel.querySelector('.notification-panel-footer');
        if (!notificationList) {
            notificationList = document.createElement('div');
            notificationList.className = 'notification-list max-h-60 overflow-y-auto';
            Array.from(notificationPanel.children).forEach(function (child) {
                if (child === panelHeader || child === footer) return;
                if (child.tagName === 'A') notificationList.appendChild(child);
            });
            notificationPanel.insertBefore(notificationList, footer || (panelHeader && panelHeader.nextSibling));
        }
        if (!footer) {
            footer = document.createElement('a');
            footer.className = 'notification-panel-footer block border-t border-[#d9e1e6] px-3 py-2.5 text-center text-[9px] font-semibold text-[#35536a] transition hover:bg-[#f4f7f9]';
            footer.textContent = 'View all announcements';
            notificationPanel.appendChild(footer);
        }

        notificationList.querySelectorAll('[data-student-announcement-notice]').forEach(function (item) {
            item.remove();
        });
        notificationList.querySelectorAll('a[href="#announcements"]').forEach(function (item) {
            item.remove();
        });

        const unread = getUnreadAnnouncements();
        let badge = Array.from(notificationButton.children).find(function (child) {
            return child.classList && (child.classList.contains('student-announcement-bell-badge') || child.tagName === 'SPAN');
        });
        if (!badge) {
            badge = document.createElement('span');
            notificationButton.appendChild(badge);
        }
        badge.className = 'student-announcement-bell-badge';
        badge.textContent = unread.length > 9 ? '9+' : String(unread.length);
        badge.hidden = unread.length === 0;
        badge.setAttribute('aria-hidden', 'true');
        notificationButton.setAttribute('aria-label', unread.length ? 'Notifications, ' + unread.length + ' unread announcements' : 'Notifications, no unread announcements');

        const countLabel = notificationPanel.querySelector('.notification-panel-header span');
        if (countLabel) countLabel.textContent = unread.length + ' unread announcement' + (unread.length === 1 ? '' : 's');
        footer.href = 'announcements.php';

        unread.slice(0, 3).reverse().forEach(function (announcement) {
            const item = document.createElement('a');
            item.href = 'announcements.php?open=' + encodeURIComponent(announcement.id);
            item.className = 'notification-item student-announcement-notification-item flex gap-2.5 px-3 py-3';
            item.setAttribute('role', 'menuitem');
            item.setAttribute('data-student-announcement-notice', announcement.id);
            const icon = document.createElement('span');
            icon.className = 'student-announcement-notification-icon';
            const image = document.createElement('img');
            image.src = '../icons/announcement-megaphone.svg';
            image.alt = '';
            image.setAttribute('aria-hidden', 'true');
            icon.appendChild(image);
            const copy = document.createElement('span');
            copy.className = 'min-w-0';
            const title = document.createElement('strong');
            title.className = 'block text-[10px] font-semibold';
            title.textContent = announcement.title;
            const summary = document.createElement('span');
            summary.className = 'mt-0.5 block text-[9px] leading-[1.4] text-[#7b8790]';
            summary.textContent = announcement.category + ' · ' + announcement.department;
            const date = document.createElement('small');
            date.className = 'mt-1 block text-[8px] text-[#a0a9af]';
            date.textContent = formatDate(announcement.publishedAt);
            copy.append(title, summary, date);
            item.append(icon, copy);
            notificationList.insertBefore(item, notificationList.firstChild);
        });
    }

    function updateAll() {
        renderNotifications();
        if (!list) return;
        renderAnnouncements();
        renderImportantNotices();
        renderUpcoming();
    }

    function markRead(announcement, isRead) {
        readState[announcement.id] = isRead;
        saveReadState();
        updateAll();
    }

    function openAnnouncement(id) {
        const announcement = announcements.find(function (item) {
            return item.id === id;
        });
        if (!announcement || !detailsDialog) return;

        activeAnnouncementId = id;
        if (!announcementIsRead(announcement)) markRead(announcement, true);

        detailsTitle.textContent = announcement.title;
        detailsSubtitle.textContent = announcement.category + ' notice · ' + announcement.department;
        const attachmentMarkup = announcement.attachments.length
            ? announcement.attachments.map(function (attachment, index) {
                return '<button type="button" class="student-announcement-attachment" data-attachment-index="' + index + '" data-announcement-id="' + escapeHtml(announcement.id) + '">' +
                    '<span class="student-announcement-file-type">' + escapeHtml(attachment.type) + '</span><span>' + escapeHtml(attachment.name) + '</span><small>Demo</small></button>';
            }).join('')
            : '<span class="student-announcement-no-attachments">No attachments provided.</span>';
        const expiryMarkup = announcement.expiryAt
            ? '<div><span>Expiry Date</span><strong>' + escapeHtml(formatDate(announcement.expiryAt)) + (isExpired(announcement) ? ' · Expired' : '') + '</strong></div>'
            : '';

        details.innerHTML =
            '<div><span>Category</span><strong>' + escapeHtml(announcement.category) + '</strong></div>' +
            '<div><span>Department / Author</span><strong>' + escapeHtml(announcement.department) + '</strong></div>' +
            '<div><span>Published</span><strong>' + escapeHtml(formatDateTime(announcement.publishedAt)) + '</strong></div>' +
            '<div><span>Target Audience</span><strong>' + escapeHtml(announcement.audience) + '</strong></div>' +
            expiryMarkup +
            '<div class="student-announcement-detail-content"><span>Announcement</span><p>' + escapeHtml(announcement.content) + '</p></div>' +
            '<div class="student-announcement-detail-attachments"><span>Attachments</span><div>' + attachmentMarkup + '</div></div>' +
            '<p class="student-announcement-attachment-note">Attachment controls are previews only; no file is hosted or downloaded.</p>';
        if (!detailsDialog.open) detailsDialog.showModal();
    }

    function showToast(message) {
        if (!toast) return;
        toast.textContent = message;
        toast.classList.remove('hidden');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () {
            toast.classList.add('hidden');
        }, 3800);
    }

    function resetPage() {
        currentPage = 1;
        renderAnnouncements();
    }

    if (list) fillFilters();
    updateAll();

    if (list && headerSearchInput && searchInput) {
        headerSearchInput.addEventListener('input', function () {
            searchInput.value = headerSearchInput.value;
            resetPage();
        });
        searchInput.addEventListener('input', function () {
            headerSearchInput.value = searchInput.value;
            resetPage();
        });
    }
    if (list) {
        [categoryFilter, readFilter, monthFilter].forEach(function (filter) {
            filter.addEventListener('change', resetPage);
        });

        document.getElementById('clearAnnouncementFilters').addEventListener('click', function () {
            searchInput.value = '';
            if (headerSearchInput) headerSearchInput.value = '';
            categoryFilter.value = '';
            readFilter.value = '';
            monthFilter.value = '';
            resetPage();
        });

        list.addEventListener('click', function (event) {
            const toggle = event.target.closest('[data-toggle-read]');
            if (toggle) {
                const announcement = announcements.find(function (item) {
                    return item.id === toggle.dataset.toggleRead;
                });
                if (announcement) markRead(announcement, !announcementIsRead(announcement));
                return;
            }
            const openButton = event.target.closest('[data-open-announcement]');
            if (openButton) openAnnouncement(openButton.dataset.openAnnouncement);
        });
        importantList.addEventListener('click', function (event) {
            const button = event.target.closest('[data-open-announcement]');
            if (button) openAnnouncement(button.dataset.openAnnouncement);
        });
        upcomingList.addEventListener('click', function (event) {
            const button = event.target.closest('[data-open-announcement]');
            if (button) openAnnouncement(button.dataset.openAnnouncement);
        });
        details.addEventListener('click', function (event) {
            const attachment = event.target.closest('[data-attachment-index]');
            if (!attachment) return;
            const announcement = announcements.find(function (item) {
                return item.id === attachment.dataset.announcementId;
            });
            const file = announcement && announcement.attachments[Number(attachment.dataset.attachmentIndex)];
            if (file) showToast('Demo preview: ' + file.name + '. No file was downloaded.');
        });

        function closeDetails() {
            if (detailsDialog.open) detailsDialog.close();
            activeAnnouncementId = null;
        }
        document.getElementById('announcementDetailsClose').addEventListener('click', closeDetails);
        document.getElementById('closeAnnouncementDetails').addEventListener('click', closeDetails);
        detailsDialog.addEventListener('click', function (event) {
            if (event.target === detailsDialog) closeDetails();
        });
    }

    window.addEventListener('storage', function (event) {
        if (event.key !== storageKey) return;
        readState = loadReadState();
        updateAll();
        if (activeAnnouncementId && detailsDialog) openAnnouncement(activeAnnouncementId);
    });

    const openId = new URLSearchParams(window.location.search).get('open');
    if (detailsDialog && openId && announcements.some(function (announcement) { return announcement.id === openId; })) {
        openAnnouncement(openId);
        const cleanUrl = new URL(window.location.href);
        cleanUrl.searchParams.delete('open');
        window.history.replaceState({}, '', cleanUrl.pathname + cleanUrl.search + cleanUrl.hash);
    }
});
