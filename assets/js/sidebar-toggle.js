(function () {
    var KEY = 'nexshop_sidebar_hidden';
    var root = document.documentElement;
    var mq = window.matchMedia('(max-width: 900px)');
    var backdrop = document.getElementById('app_sidebar_backdrop');
    var headerToggle = document.getElementById('app_header_menu_toggle');
    var sidebar = document.getElementById('app_sidebar');

    function isMobile() {
        return mq.matches;
    }

    function isHidden() {
        return root.classList.contains('app-sidebar-hidden');
    }

    function isMobileOpen() {
        return root.classList.contains('app-sidebar-mobile-open');
    }

    function setHidden(hidden) {
        root.classList.toggle('app-sidebar-hidden', !!hidden);
        if (!isMobile()) {
            try {
                localStorage.setItem(KEY, hidden ? '1' : '0');
            } catch (e) {}
        }
    }

    function closeSidebarMenu() {
        document.querySelectorAll('details.app-sidebar-menu').forEach(function (d) {
            d.open = false;
        });
    }

    function setMobileOpen(open) {
        root.classList.toggle('app-sidebar-mobile-open', !!open);
        if (headerToggle) {
            headerToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            headerToggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
        }
        if (backdrop) {
            if (open) {
                backdrop.hidden = false;
                backdrop.removeAttribute('hidden');
            } else {
                backdrop.hidden = true;
                backdrop.setAttribute('hidden', '');
            }
        }
        if (!open) {
            closeSidebarMenu();
        }
    }

    function syncForViewport() {
        if (isMobile()) {
            setHidden(true);
            setMobileOpen(false);
        } else {
            setMobileOpen(false);
            try {
                if (localStorage.getItem(KEY) === '1') {
                    setHidden(true);
                }
            } catch (e) {}
        }
    }

    document.querySelectorAll('.js-app-sidebar-collapse').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (isMobile()) {
                setMobileOpen(false);
            } else {
                setHidden(true);
            }
            closeSidebarMenu();
        });
    });

    var reopen = document.getElementById('app_sidebar_reopen');
    if (reopen) {
        reopen.addEventListener('click', function () {
            if (isMobile()) {
                setMobileOpen(true);
            } else {
                setHidden(false);
            }
        });
    }

    if (headerToggle) {
        headerToggle.addEventListener('click', function () {
            if (!isMobile()) {
                return;
            }
            setMobileOpen(!isMobileOpen());
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            setMobileOpen(false);
        });
    }

    if (sidebar) {
        sidebar.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (isMobile()) {
                    setMobileOpen(false);
                }
            });
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isMobileOpen()) {
            setMobileOpen(false);
        }
    });

    if (typeof mq.addEventListener === 'function') {
        mq.addEventListener('change', syncForViewport);
    } else if (typeof mq.addListener === 'function') {
        mq.addListener(syncForViewport);
    }

    syncForViewport();
})();
