document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('studentSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const openButton = document.getElementById('openSidebar');
    const closeButton = document.getElementById('closeSidebar');
    const profileButton = document.getElementById('profileButton');
    const profileMenu = document.getElementById('profileMenu');
    const notificationButton = document.getElementById('notificationButton');
    const notificationPanel = document.getElementById('notificationPanel');
    const siteModal = document.getElementById('siteModal');
    const siteModalTitle = document.getElementById('siteModalTitle');
    const siteModalContent = document.getElementById('siteModalContent');
    const modalLinks = document.querySelectorAll('[data-modal]');
    const profilePhotoStorageKey = 'yorkshire-student-profile-photo';

    const modalDetails = {
        'portal-help': {
            title: 'Portal Help',
            content: '<p>Need help using the student portal? Our support team can help with account access, assignments, payments, and technical issues.</p><div class="site-modal-contact"><strong>Email</strong><a href="mailto:support@yorkshire-institute.example">support@yorkshire-institute.example</a><strong>Phone</strong><a href="tel:+94721234567">+94 72 123 4567</a><small>Monday to Friday, 9:00 AM - 5:00 PM.</small></div>'
        },
        'academic-regulations': {
            title: 'Academic Regulations',
            content: '<p>Academic regulations explain the standards and responsibilities that apply to every student at Yorkshire Institute of Management.</p><ul><li>Attend scheduled teaching and assessment sessions.</li><li>Submit original work by the published deadlines.</li><li>Follow assessment, conduct, and progression requirements.</li></ul>'
        },
        'privacy-policy': {
            title: 'Privacy Policy',
            content: '<p>The institute uses your personal information to provide teaching, assessment, student support, and secure portal access.</p><ul><li>Your information is accessed only for legitimate institute services.</li><li>Records are protected using appropriate technical and organisational safeguards.</li><li>Contact Portal Help with questions about your account information.</li></ul>'
        },
        'session-materials': {
            title: 'Session Materials',
            content: '<p>Materials for Mathematics For Computer Science will be available here before the session begins.</p><ul><li>Lecture slides</li><li>Reading list</li><li>Practice exercises</li></ul><p>Room 111, Building ABC. Session starts at 14:00.</p>'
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
            && (/^data:image\/(?:jpeg|png|webp);base64,/i.test(photoUrl) || /^blob:/i.test(photoUrl));
        if (isSupportedPhoto) {
            image.src = photoUrl;
            image.hidden = false;
        } else {
            image.removeAttribute('src');
            image.hidden = true;
        }
    }

    if (profileButton) {
        let savedProfilePhoto = '';
        try {
            savedProfilePhoto = localStorage.getItem(profilePhotoStorageKey) || '';
        } catch (error) {
            savedProfilePhoto = '';
        }
        updateStudentHeaderPhoto(savedProfilePhoto);

        window.addEventListener('yorkshire-student-profile-photo-change', function (event) {
            updateStudentHeaderPhoto(event.detail && event.detail.photoUrl);
        });
        window.addEventListener('storage', function (event) {
            if (event.key === profilePhotoStorageKey) updateStudentHeaderPhoto(event.newValue || '');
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
