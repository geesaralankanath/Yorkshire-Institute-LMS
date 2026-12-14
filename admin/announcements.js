(function () {
    if (!document.body.classList.contains('admin-announcements-page')) return;

    const endpoint = 'process/announcements-process.php';
    const form = document.getElementById('announcementForm');
    const formFeedback = document.getElementById('announcementFormFeedback');
    const formModal = document.getElementById('announcementFormModal');
    const detailsModal = document.getElementById('announcementDetailsModal');
    const deleteModal = document.getElementById('announcementDeleteModal');
    const list = document.getElementById('announcementList');
    const categorySelect = form.elements.category;
    const categoryFilter = document.getElementById('announcementCategoryFilter');
    const statusFilter = document.getElementById('announcementStatusFilter');
    const searchInput = document.getElementById('announcementTableSearch');
    const headerSearchInput = document.getElementById('headerAnnouncementSearch');
    const pagination = document.getElementById('announcementPagination');
    const toast = document.getElementById('announcementToast');
    const perPage = 6;

    let announcements = [];
    let categories = [];
    let csrfToken = form.elements.csrf_token.value;
    let currentPage = 1;
    let selectedAnnouncementId = '';
    let refreshTimer;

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

    function showToast(message, isError) {
        toast.textContent = message;
        toast.className = 'schedule-toast' + (isError ? ' is-error' : ' is-success');
        window.setTimeout(function () {
            toast.className = 'schedule-toast hidden';
        }, 3200);
    }

    function setFeedback(message, isError) {
        formFeedback.textContent = message;
        formFeedback.className = 'schedule-feedback' + (isError ? ' is-error' : '');
    }

    async function request(method, values) {
        const options = {
            method: method,
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        };
        if (method === 'POST') {
            options.headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
            options.body = new URLSearchParams(values).toString();
        }

        const response = await fetch(endpoint, options);
        let payload;
        try {
            payload = await response.json();
        } catch (error) {
            throw new Error('The server returned an invalid response.');
        }
        if (!response.ok || !payload.success) {
            throw new Error(payload.message || 'The request could not be completed.');
        }
        if (payload.csrfToken) {
            csrfToken = payload.csrfToken;
            form.elements.csrf_token.value = csrfToken;
        }
        return payload;
    }

    function formatDateTime(value, includeTime) {
        if (!value) return 'Not set';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return 'Not set';
        return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) +
            (includeTime ? ' at ' + date.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' }) : '');
    }

    function updateCategoryOptions() {
        const selectedCategory = categorySelect.value;
        const selectedFilter = categoryFilter.value;

        categorySelect.replaceChildren(new Option('Select category', ''));
        categoryFilter.replaceChildren(new Option('All categories', ''));
        categories.forEach(function (category) {
            categorySelect.add(new Option(category, category));
            categoryFilter.add(new Option(category, category));
        });

        if (categories.includes(selectedCategory)) categorySelect.value = selectedCategory;
        if (categories.includes(selectedFilter)) categoryFilter.value = selectedFilter;
    }

    function filteredAnnouncements() {
        const query = (searchInput.value || headerSearchInput.value || '').trim().toLowerCase();
        const status = statusFilter.value;
        const category = categoryFilter.value;
        return announcements.filter(function (announcement) {
            const text = [announcement.title, announcement.author, announcement.content, announcement.category]
                .join(' ')
                .toLowerCase();
            return (!query || text.includes(query)) &&
                (!status || announcement.status === status) &&
                (!category || announcement.category === category);
        });
    }

    function updateStats() {
        const published = announcements.filter(function (item) { return item.status === 'Published'; }).length;
        const scheduled = announcements.filter(function (item) { return item.status === 'Scheduled'; }).length;
        const expired = announcements.filter(function (item) { return item.status === 'Expired'; }).length;
        const total = announcements.length;

        document.getElementById('publishedAnnouncementStat').textContent = published;
        document.getElementById('scheduledAnnouncementStat').textContent = scheduled;
        document.getElementById('expiredAnnouncementStat').textContent = expired;
        document.getElementById('totalAnnouncementStat').textContent = total;

        function setOverview(name, count) {
            const percent = total ? Math.round(count / total * 100) : 0;
            document.getElementById(name + 'OverviewPercent').textContent = percent + '%';
            document.getElementById(name + 'OverviewBar').style.width = percent + '%';
        }
        setOverview('published', published);
        setOverview('scheduled', scheduled);
        setOverview('expired', expired);

        const categoryCounts = {};
        announcements.forEach(function (item) {
            const name = item.category || 'Uncategorized';
            categoryCounts[name] = (categoryCounts[name] || 0) + 1;
        });
        const categoryContainer = document.getElementById('announcementCategoryOverview');
        const categoryNames = Object.keys(categoryCounts).sort(function (left, right) {
            return categoryCounts[right] - categoryCounts[left] || left.localeCompare(right);
        });
        categoryContainer.innerHTML = categoryNames.length
            ? categoryNames.map(function (name) {
                const percent = Math.round(categoryCounts[name] / total * 100);
                return '<div class="admin-announcement-stat"><div class="flex justify-between"><span>' +
                    escapeHtml(name) + '</span><strong>' + categoryCounts[name] +
                    '</strong></div><span><i style="width:' + percent + '%"></i></span></div>';
            }).join('')
            : '<p class="text-[9px] text-[#89949b]">No announcements yet.</p>';

        const nextAnnouncement = announcements
            .filter(function (item) { return item.status === 'Scheduled'; })
            .sort(function (left, right) { return left.publishAt.localeCompare(right.publishAt); })[0];
        document.getElementById('nextScheduledAnnouncementText').textContent = nextAnnouncement
            ? nextAnnouncement.title + ' publishes ' + formatDateTime(nextAnnouncement.publishAt, true) + '.'
            : 'No announcements scheduled.';
    }

    function renderList() {
        const filtered = filteredAnnouncements();
        const pageCount = Math.max(1, Math.ceil(filtered.length / perPage));
        currentPage = Math.min(currentPage, pageCount);
        const start = (currentPage - 1) * perPage;
        const visible = filtered.slice(start, start + perPage);

        list.innerHTML = visible.length
            ? visible.map(function (announcement) {
                const publishDate = formatDateTime(announcement.publishAt, announcement.status === 'Scheduled');
                return '<article class="admin-announcement-row" data-announcement-id="' + announcement.id + '">' +
                    '<span class="admin-announcement-icon"><img src="../icons/announcement-megaphone.svg" alt="" aria-hidden="true"></span>' +
                    '<div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-2"><h4 class="truncate text-[12px] font-semibold">' +
                    escapeHtml(announcement.title) + '</h4><span class="admin-status status-' +
                    escapeHtml(announcement.status.toLowerCase()) + '">' + escapeHtml(announcement.status) + '</span></div>' +
                    '<p class="mt-1 text-[9px] text-[#89949b]">By ' + escapeHtml(announcement.author || 'Administrator') + '</p></div>' +
                    '<div class="admin-announcement-meta"><span>' + escapeHtml(announcement.category || 'Uncategorized') +
                    '</span><span>' + escapeHtml(publishDate) + '</span></div>' +
                    '<div class="announcement-row-action-wrap"><button class="admin-row-action announcement-row-action" type="button" aria-expanded="false" aria-label="Actions for ' +
                    escapeHtml(announcement.title) + '">•••</button><div class="announcement-action-menu hidden" role="menu">' +
                    '<button type="button" data-action="view" role="menuitem">View Details</button>' +
                    '<button type="button" data-action="edit" role="menuitem">Edit Announcement</button>' +
                    (announcement.status === 'Scheduled' ? '<button type="button" data-action="publish" role="menuitem">Publish Now</button>' : '') +
                    '<button type="button" data-action="delete" role="menuitem" class="is-danger">Delete</button></div></div></article>';
            }).join('')
            : '<p class="px-4 py-8 text-center text-[10px] text-[#89949b]">No announcements match your filters.</p>';

        document.getElementById('announcementResultCount').textContent = filtered.length
            ? 'Showing ' + (start + 1) + '–' + Math.min(start + perPage, filtered.length) + ' of ' + filtered.length + ' announcements'
            : 'No announcements found';

        pagination.replaceChildren();
        function addPageButton(label, page, active, disabled) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.disabled = disabled;
            if (active) button.className = 'is-active';
            button.addEventListener('click', function () {
                currentPage = page;
                renderList();
            });
            pagination.appendChild(button);
        }
        addPageButton('←', currentPage - 1, false, currentPage === 1);
        for (let page = 1; page <= pageCount; page += 1) {
            addPageButton(String(page), page, page === currentPage, false);
        }
        addPageButton('→', currentPage + 1, false, currentPage === pageCount);
        updateStats();
    }

    async function loadAnnouncements(showError) {
        try {
            const payload = await request('GET');
            announcements = payload.announcements || [];
            categories = payload.categories || [];
            updateCategoryOptions();
            renderList();
        } catch (error) {
            list.innerHTML = '<p class="px-4 py-8 text-center text-[10px] text-[#a94f55]">' + escapeHtml(error.message) + '</p>';
            document.getElementById('announcementResultCount').textContent = 'Could not load announcements';
            if (showError) showToast(error.message, true);
        }
    }

    function closeModal(modal) {
        if (!modal.open) return;
        modal.close();
        document.body.classList.remove('modal-open');
    }

    function openModal(modal) {
        document.body.classList.add('modal-open');
        modal.showModal();
    }

    function defaultScheduleDate() {
        const date = new Date(Date.now() + 60 * 60 * 1000);
        date.setMinutes(Math.ceil(date.getMinutes() / 15) * 15, 0, 0);
        return new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
    }

    function populateForm(announcement) {
        form.elements.announcement_id.value = announcement ? announcement.id : '';
        form.elements.title.value = announcement ? announcement.title : '';
        form.elements.category.value = announcement ? announcement.category : '';
        form.elements.content.value = announcement ? announcement.content : '';
        form.elements.publish_at.value = announcement && announcement.publishAt
            ? announcement.publishAt
            : defaultScheduleDate();
        form.elements.expiry_at.value = announcement ? announcement.expiryAt : '';
        setFeedback('', false);
    }

    document.getElementById('createAnnouncementButton').addEventListener('click', function () {
        populateForm(null);
        document.getElementById('announcementFormModalTitle').textContent = 'New Announcement';
        document.getElementById('announcementFormModalSubtitle').textContent = 'Create an institute announcement.';
        openModal(formModal);
    });

    document.getElementById('announcementFormModalClose').addEventListener('click', function () { closeModal(formModal); });
    document.getElementById('cancelAnnouncementForm').addEventListener('click', function () { closeModal(formModal); });
    document.getElementById('announcementDetailsClose').addEventListener('click', function () { closeModal(detailsModal); });
    document.getElementById('closeAnnouncementDetails').addEventListener('click', function () { closeModal(detailsModal); });
    document.getElementById('announcementDeleteClose').addEventListener('click', function () { closeModal(deleteModal); });
    document.getElementById('cancelDeleteAnnouncement').addEventListener('click', function () { closeModal(deleteModal); });
    [formModal, detailsModal, deleteModal].forEach(function (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeModal(modal);
        });
    });

    async function saveAnnouncement(mode, button) {
        const publishInput = form.elements.publish_at;
        publishInput.required = mode === 'schedule';
        const isValid = form.checkValidity();
        publishInput.required = true;
        if (!isValid) {
            form.reportValidity();
            return;
        }

        const formData = new FormData(form);
        const announcementId = String(formData.get('announcement_id') || '');
        const values = {
            action: announcementId ? 'update' : 'create',
            announcement_id: announcementId,
            csrf_token: csrfToken,
            title: String(formData.get('title') || '').trim(),
            category: String(formData.get('category') || '').trim(),
            content: String(formData.get('content') || '').trim(),
            publish_mode: mode,
            publish_at: String(formData.get('publish_at') || ''),
            expiry_at: String(formData.get('expiry_at') || '')
        };

        button.disabled = true;
        try {
            const payload = await request('POST', values);
            closeModal(formModal);
            showToast(payload.message, false);
            currentPage = 1;
            await loadAnnouncements(true);
        } catch (error) {
            setFeedback(error.message, true);
        } finally {
            button.disabled = false;
        }
    }

    document.getElementById('scheduleAnnouncement').addEventListener('click', function (event) {
        saveAnnouncement('schedule', event.currentTarget);
    });
    document.getElementById('publishAnnouncementNow').addEventListener('click', function (event) {
        saveAnnouncement('publish', event.currentTarget);
    });

    function closeMenus(exceptMenu) {
        document.querySelectorAll('.announcement-action-menu').forEach(function (menu) {
            if (menu !== exceptMenu) menu.classList.add('hidden');
        });
        document.querySelectorAll('.announcement-row-action').forEach(function (button) {
            if (button.nextElementSibling !== exceptMenu) button.setAttribute('aria-expanded', 'false');
        });
    }

    list.addEventListener('click', function (event) {
        const rowButton = event.target.closest('.announcement-row-action');
        if (rowButton) {
            event.stopPropagation();
            const menu = rowButton.nextElementSibling;
            const opening = menu.classList.contains('hidden');
            closeMenus(opening ? menu : null);
            menu.classList.toggle('hidden', !opening);
            rowButton.setAttribute('aria-expanded', String(opening));
            return;
        }

        const actionButton = event.target.closest('[data-action]');
        if (!actionButton) return;
        const row = actionButton.closest('[data-announcement-id]');
        const announcement = announcements.find(function (item) {
            return String(item.id) === row.dataset.announcementId;
        });
        if (!announcement) return;

        closeMenus(null);
        selectedAnnouncementId = String(announcement.id);
        const action = actionButton.dataset.action;

        if (action === 'view') {
            document.getElementById('announcementDetails').innerHTML = [
                ['Category', announcement.category || 'Uncategorized'],
                ['Status', announcement.status],
                ['Author', announcement.author || 'Administrator'],
                ['Publish date', formatDateTime(announcement.publishAt, true)],
                ['Expiry date', announcement.expiryAt ? formatDateTime(announcement.expiryAt, false) : 'No expiry'],
                ['Content', announcement.content]
            ].map(function (item) {
                const contentClass = item[0] === 'Content' ? ' class="whitespace-pre-wrap"' : '';
                return '<div><span>' + escapeHtml(item[0]) + '</span><strong' + contentClass + '>' + escapeHtml(item[1]) + '</strong></div>';
            }).join('');
            openModal(detailsModal);
        } else if (action === 'edit') {
            populateForm(announcement);
            document.getElementById('announcementFormModalTitle').textContent = 'Edit Announcement';
            document.getElementById('announcementFormModalSubtitle').textContent = 'Update the selected announcement.';
            openModal(formModal);
        } else if (action === 'publish') {
            publishScheduledAnnouncement(announcement);
        } else if (action === 'delete') {
            document.getElementById('announcementDeleteMessage').textContent =
                'Delete "' + announcement.title + '"? This cannot be undone.';
            openModal(deleteModal);
        }
    });

    async function publishScheduledAnnouncement(announcement) {
        try {
            const payload = await request('POST', {
                action: 'publish_now',
                announcement_id: String(announcement.id),
                csrf_token: csrfToken
            });
            showToast(payload.message, false);
            await loadAnnouncements(true);
        } catch (error) {
            showToast(error.message, true);
        }
    }

    document.getElementById('confirmDeleteAnnouncement').addEventListener('click', async function (event) {
        const button = event.currentTarget;
        button.disabled = true;
        try {
            const payload = await request('POST', {
                action: 'delete',
                announcement_id: selectedAnnouncementId,
                csrf_token: csrfToken
            });
            closeModal(deleteModal);
            showToast(payload.message, false);
            await loadAnnouncements(true);
        } catch (error) {
            showToast(error.message, true);
        } finally {
            button.disabled = false;
        }
    });

    function filterAnnouncements() {
        currentPage = 1;
        renderList();
    }

    [searchInput, headerSearchInput].forEach(function (input) {
        input.addEventListener('input', function () {
            const otherInput = input === searchInput ? headerSearchInput : searchInput;
            otherInput.value = input.value;
            filterAnnouncements();
        });
    });
    [statusFilter, categoryFilter].forEach(function (select) {
        select.addEventListener('change', filterAnnouncements);
    });
    document.getElementById('clearAnnouncementFilters').addEventListener('click', function () {
        searchInput.value = '';
        headerSearchInput.value = '';
        statusFilter.value = '';
        categoryFilter.value = '';
        filterAnnouncements();
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.announcement-row-action-wrap')) closeMenus(null);
    });

    loadAnnouncements(true);
    refreshTimer = window.setInterval(function () {
        if (!formModal.open && !deleteModal.open) loadAnnouncements(false);
    }, 60000);

    window.addEventListener('beforeunload', function () {
        window.clearInterval(refreshTimer);
    });
})();
