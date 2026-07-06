(function () {
    'use strict';

    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const sidebarClose = document.getElementById('sidebarClose');

    function openSidebar() {
        if (sidebar) {
            sidebar.classList.add('open');
        }
    }

    function closeSidebar() {
        if (sidebar) {
            sidebar.classList.remove('open');
        }
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', openSidebar);
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', closeSidebar);
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function (event) {
        if (!sidebar || !menuToggle) {
            return;
        }

        const isClickInsideSidebar = sidebar.contains(event.target);
        const isClickOnToggle = menuToggle.contains(event.target);

        if (window.innerWidth <= 768 && !isClickInsideSidebar && !isClickOnToggle) {
            closeSidebar();
        }
    });
})();
