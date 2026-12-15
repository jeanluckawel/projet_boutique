(function () {
    var root = document.documentElement;
    var toggle = document.getElementById('admin_nav_toggle');
    var backdrop = document.getElementById('admin_sidebar_backdrop');
    var sidebar = document.getElementById('admin_sidebar');

    if (!toggle || !sidebar) {
        return;
    }

    function isOpen() {
        return root.classList.contains('admin-sidebar-open');
    }

    function setOpen(open) {
        root.classList.toggle('admin-sidebar-open', !!open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
        if (backdrop) {
            if (open) {
                backdrop.hidden = false;
            } else {
                backdrop.hidden = true;
            }
        }
        document.body.style.overflow = open ? 'hidden' : '';
    }

    toggle.addEventListener('click', function () {
        setOpen(!isOpen());
    });

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            setOpen(false);
        });
    }

    sidebar.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.matchMedia('(max-width: 900px)').matches) {
                setOpen(false);
            }
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isOpen()) {
            setOpen(false);
        }
    });

    window.addEventListener('resize', function () {
        if (window.matchMedia('(min-width: 901px)').matches && isOpen()) {
            setOpen(false);
        }
    });
})();
