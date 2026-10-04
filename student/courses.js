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
        const query = (courseSearch.value || '').trim().toLowerCase();
        let visibleCount = 0;

        cards.forEach(function (card) {
            const matchesTab = activeTab === 'all' || card.dataset.courseType === activeTab;
            const matchesSearch = !query || card.dataset.courseName.includes(query);
            const visible = matchesTab && matchesSearch;
            card.classList.toggle('hidden', !visible);
            if (visible) visibleCount += 1;
        });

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

    courseSearch.addEventListener('input', updateCourses);
    if (headerSearch) {
        headerSearch.addEventListener('input', function () {
            courseSearch.value = headerSearch.value;
            updateCourses();
        });
    }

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
});
