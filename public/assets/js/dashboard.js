/*
 * TulongGIS — Dashboard shell & mobile drawer behavior.
 */
(function () {
    'use strict';

    var body = document.body;
    var sidebar = document.getElementById('appSidebar');
    var toggle = document.querySelector('.sidebar-toggle');
    var closeBtn = document.getElementById('sidebarClose');
    var backdrop = document.getElementById('sidebarBackdrop');

    function setSidebar(open) {
        body.classList.toggle('sidebar-open', open);
        if (toggle) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
        }
        if (open && closeBtn) {
            closeBtn.focus();
        }
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            setSidebar(!body.classList.contains('sidebar-open'));
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            setSidebar(false);
            if (toggle) {
                toggle.focus();
            }
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            setSidebar(false);
            if (toggle) {
                toggle.focus();
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (!body.classList.contains('sidebar-open')) {
            return;
        }

        if (event.key === 'Escape') {
            setSidebar(false);
            if (toggle) {
                toggle.focus();
            }
            return;
        }

        if (event.key === 'Tab' && sidebar) {
            var focusables = sidebar.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])');
            if (focusables.length === 0) {
                return;
            }
            var first = focusables[0];
            var last = focusables[focusables.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 991.98) {
            setSidebar(false);
        }
    });
})();
