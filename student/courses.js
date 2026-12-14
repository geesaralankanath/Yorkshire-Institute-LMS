document.addEventListener('DOMContentLoaded', function () {
    const tabs = Array.from(document.querySelectorAll('[data-course-tab]'));
    const cards = Array.from(document.querySelectorAll('.course-card'));
    const courseGrid = document.getElementById('courseGrid');
    const courseSearch = document.getElementById('courseSearch');
    const headerSearch = document.getElementById('headerCourseSearch');
    const emptyState = document.getElementById('courseEmptyState');
    const gridButton = document.getElementById('gridViewButton');
    const listButton = document.getElementById('listViewButton');
    let activeTab = 'all';

    function updateCourses() {
        if (!courseSearch || !emptyState) return;
        const query = (courseSearch.value || '').trim().toLowerCase();
        let visibleCount = 0;

        cards.forEach(function (card) {
            const matchesTab = activeTab === 'all' || card.dataset.courseType === activeTab;
            const matchesSearch = !query || card.dataset.courseName.includes(query);
            const visible = matchesTab && matchesSearch;
            card.classList.toggle('hidden', !visible);
            if (visible) visibleCount += 1;
        });

        emptyState.textContent = cards.length === 0
            ? 'No current or upcoming course offerings are available for this programme.'
            : 'No offerings match your current search or filter.';
        emptyState.classList.toggle('hidden', visibleCount !== 0);
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            activeTab = tab.dataset.courseTab;
            tabs.forEach(function (item) {
                const selected = item === tab;
                item.setAttribute('aria-selected', String(selected));
                item.classList.toggle('bg-white', selected);
                item.classList.toggle('font-semibold', selected);
                item.classList.toggle('text-[#1e425c]', selected);
                item.classList.toggle('shadow-sm', selected);
                item.classList.toggle('text-[#68747d]', !selected);
            });
            updateCourses();
        });
    });

    if (courseSearch) {
        courseSearch.addEventListener('input', function () {
            if (headerSearch) headerSearch.value = courseSearch.value;
            updateCourses();
        });
    }

    if (headerSearch) {
        headerSearch.addEventListener('input', function () {
            if (courseSearch) courseSearch.value = headerSearch.value;
            updateCourses();
        });
    }

    if (courseGrid && gridButton && listButton) {
        gridButton.addEventListener('click', function () {
            courseGrid.classList.remove('course-list-view');
            gridButton.setAttribute('aria-pressed', 'true');
            listButton.setAttribute('aria-pressed', 'false');
        });

        listButton.addEventListener('click', function () {
            courseGrid.classList.add('course-list-view');
            listButton.setAttribute('aria-pressed', 'true');
            gridButton.setAttribute('aria-pressed', 'false');
        });
    }

    updateCourses();

    const siteModal = document.getElementById('siteModal');
    function clearOfferingQuery() {
        const url = new URL(window.location.href);
        if (!url.searchParams.has('offering')) return;
        url.searchParams.delete('offering');
        window.history.replaceState(null, '', url.pathname + (url.search ? url.search : '') + url.hash);
    }

    if (siteModal && !siteModal.classList.contains('hidden')) {
        const closeButton = siteModal.querySelector('.site-modal-close');
        if (closeButton) closeButton.focus();
        siteModal.querySelectorAll('[data-modal-close]').forEach(function (control) {
            control.addEventListener('click', clearOfferingQuery);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') clearOfferingQuery();
        });
    }
});
