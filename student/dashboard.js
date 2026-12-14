document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('studentSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const openButton = document.getElementById('openSidebar');
    const closeButton = document.getElementById('closeSidebar');
    const profileButton = document.getElementById('profileButton');
    const profileMenu = document.getElementById('profileMenu');
    const notificationButton = document.getElementById('notificationButton');
    const notificationPanel = document.getElementById('notificationPanel');
    const dashboardSearch = document.getElementById('dashboardSearch');
    const dashboardSearchStatus = document.getElementById('dashboardSearchStatus');
    const siteModal = document.getElementById('siteModal');
    const siteModalTitle = document.getElementById('siteModalTitle');
    const siteModalContent = document.getElementById('siteModalContent');
    const modalLinks = document.querySelectorAll('[data-modal]');
    const dashboardSearchItems = Array.from(document.querySelectorAll('[data-dashboard-searchable]'));

    if (dashboardSearch) {
        dashboardSearch.addEventListener('input', function () {
            const query = dashboardSearch.value.trim().toLocaleLowerCase();
            let visibleCount = 0;
            dashboardSearchItems.forEach(function (item) {
                const matches = !query || item.textContent.toLocaleLowerCase().includes(query);
                item.classList.toggle('hidden', !matches);
                if (matches) visibleCount += 1;
            });

            if (dashboardSearchStatus) {
                dashboardSearchStatus.hidden = !query || visibleCount > 0;
                dashboardSearchStatus.textContent = query && visibleCount === 0
                    ? 'No course offerings or recent assignments match your search.'
                    : '';
            }
        });
    }

    document.querySelectorAll('form[action$="process/sign-out-process.php"]').forEach(function (form) {
        form.addEventListener('submit', function () {
            const submitButton = form.querySelector('button[type="submit"]');
            if (!submitButton) return;
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
            submitButton.textContent = 'Signing out...';
        });
    });

    const modalDetails = {
        'portal-help': {
            title: 'Portal Help',
            content: '<p>Support contact details are not configured for this portal. Please use the institute\'s official support channel.</p>'
        },
        'academic-regulations': {
            title: 'Academic Regulations',
            content: '<p>An approved academic regulations document is not available in this portal. Please refer to the institute\'s official regulations for current requirements.</p>'
        },
        'privacy-policy': {
            title: 'Privacy Policy',
            content: '<p>An approved privacy policy document is not configured in this portal. Please refer to the institute\'s official privacy notice.</p>'
        }
    };

    function updateStudentHeaderPhoto(photoUrl) {
        if (!profileButton) return;
        const avatar = profileButton.querySelector('span');
        if (!avatar) return;

        avatar.classList.add('student-profile-shared-avatar');
        let image = avatar.querySelector('.student-profile-shared-avatar-image');
        if (!image) {
            image = document.createElement('img');
            image.className = 'student-profile-shared-avatar-image';
            image.alt = '';
            image.setAttribute('aria-hidden', 'true');
            image.hidden = true;
            avatar.appendChild(image);
        }

        const isSupportedPhoto = typeof photoUrl === 'string'
            && (/^uploads\/profile-photos\/[a-f0-9]{40}\.(?:jpg|png|webp)$/i.test(photoUrl)
                || /^blob:/i.test(photoUrl));
        if (isSupportedPhoto) {
            image.src = photoUrl;
            image.hidden = false;
        } else {
            image.removeAttribute('src');
            image.hidden = true;
        }
    }

    if (profileButton) {
        updateStudentHeaderPhoto(document.body.dataset.studentPhotoUrl || '');

        window.addEventListener('yorkshire-student-profile-photo-change', function (event) {
            updateStudentHeaderPhoto(event.detail && event.detail.photoUrl);
        });
    }

    function closeProfileMenu() {
        if (!profileButton || !profileMenu) return;
        profileButton.setAttribute('aria-expanded', 'false');
        profileMenu.classList.add('hidden');
    }

    function toggleProfileMenu() {
        if (!profileButton || !profileMenu) return;
        const isOpen = profileButton.getAttribute('aria-expanded') === 'true';
        profileButton.setAttribute('aria-expanded', String(!isOpen));
        profileMenu.classList.toggle('hidden', isOpen);
        if (!isOpen) closeNotificationPanel();
    }

    function closeNotificationPanel() {
        if (!notificationButton || !notificationPanel) return;
        notificationButton.setAttribute('aria-expanded', 'false');
        notificationPanel.classList.add('hidden');
    }

    function toggleNotificationPanel() {
        if (!notificationButton || !notificationPanel) return;
        const isOpen = notificationButton.getAttribute('aria-expanded') === 'true';
        notificationButton.setAttribute('aria-expanded', String(!isOpen));
        notificationPanel.classList.toggle('hidden', isOpen);
        if (!isOpen) closeProfileMenu();
    }

    function closeSiteModal() {
        if (!siteModal) return;
        siteModal.classList.add('hidden');
        document.body.classList.remove('modal-open');
    }

    function openSiteModal(modalKey) {
        if (!siteModal || !siteModalTitle || !siteModalContent || !modalDetails[modalKey]) return;
        siteModalTitle.textContent = modalDetails[modalKey].title;
        siteModalContent.innerHTML = modalDetails[modalKey].content;
        siteModal.classList.remove('hidden');
        document.body.classList.add('modal-open');
        siteModal.querySelector('.site-modal-close').focus();
    }

    modalLinks.forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            openSiteModal(link.dataset.modal);
        });
    });

    if (siteModal) {
        siteModal.querySelectorAll('[data-modal-close]').forEach(function (closeControl) {
            closeControl.addEventListener('click', closeSiteModal);
        });
    }

    if (profileButton && profileMenu) {
        profileButton.addEventListener('click', toggleProfileMenu);
        profileMenu.addEventListener('click', function (event) {
            if (event.target.closest('a')) closeProfileMenu();
        });
        document.addEventListener('click', function (event) {
            if (!profileButton.parentElement.contains(event.target)) closeProfileMenu();
        });
    }

    if (notificationButton && notificationPanel) {
        notificationButton.addEventListener('click', toggleNotificationPanel);
        notificationPanel.addEventListener('click', function (event) {
            if (event.target.closest('a')) closeNotificationPanel();
        });
        document.addEventListener('click', function (event) {
            if (!notificationButton.parentElement.contains(event.target)) closeNotificationPanel();
        });
    }

    if (!sidebar || !backdrop) return;

    function openSidebar() {
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        sidebar.classList.add('is-open');
        backdrop.classList.remove('hidden');
        document.body.classList.add('sidebar-open');
        if (closeButton) closeButton.focus();
    }

    function closeSidebar() {
        sidebar.classList.remove('translate-x-0');
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('is-open');
        backdrop.classList.add('hidden');
        document.body.classList.remove('sidebar-open');
        if (openButton) openButton.focus();
    }

    if (openButton) openButton.addEventListener('click', openSidebar);
    if (closeButton) closeButton.addEventListener('click', closeSidebar);
    backdrop.addEventListener('click', closeSidebar);

    sidebar.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth < 768) closeSidebar();
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) closeSidebar();
        if (event.key === 'Escape') closeProfileMenu();
        if (event.key === 'Escape') closeNotificationPanel();
        if (event.key === 'Escape') closeSiteModal();
    });
});
