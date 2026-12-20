/*
 * SAAS CORE — small admin shell interactions on top of Metronic (KTUI).
 * Keeps the mobile sidebar toggle IDs/behavior expected by browser QA
 * (#sidebarToggle, #saasSidebar.open, #sidebarBackdrop) and the existing
 * data-tab tabs used across /saas views.
 */
(function () {
    'use strict';

    function initMobileSidebar() {
        var sidebar = document.getElementById('saasSidebar');
        var backdrop = document.getElementById('sidebarBackdrop');
        var toggle = document.getElementById('sidebarToggle');

        if (!sidebar || !toggle) {
            return;
        }

        function setOpen(open) {
            sidebar.classList.toggle('open', open);
            if (backdrop) {
                backdrop.classList.toggle('show', open);
            }
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        toggle.addEventListener('click', function () {
            setOpen(!sidebar.classList.contains('open'));
        });

        if (backdrop) {
            backdrop.addEventListener('click', function () {
                setOpen(false);
            });
        }

        var closeButton = document.getElementById('sidebarClose');
        if (closeButton) {
            closeButton.addEventListener('click', function () {
                setOpen(false);
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && sidebar.classList.contains('open')) {
                setOpen(false);
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 1024 && sidebar.classList.contains('open')) {
                setOpen(false);
            }
        });
    }

    function initSidebarCollapse() {
        var button = document.getElementById('sidebar_collapse_toggle');
        if (!button) {
            return;
        }

        // KTUI toggle handles data-kt-toggle="body"; add a safety fallback only
        // if the Metronic toggle component is unavailable.
        if (typeof window.KTToggle === 'undefined') {
            button.addEventListener('click', function () {
                document.body.classList.toggle('kt-sidebar-collapse');
            });
        }
    }

    function initTabs() {
        document.querySelectorAll('[data-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = btn.getAttribute('data-tab');
                document.querySelectorAll('[data-tab]').forEach(function (b) {
                    b.classList.remove('active');
                });
                document.querySelectorAll('.tab-pane').forEach(function (p) {
                    p.classList.remove('active');
                });
                btn.classList.add('active');
                var pane = document.getElementById(target);
                if (pane) {
                    pane.classList.add('active');
                }
            });
        });
    }

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    ready(function () {
        initMobileSidebar();
        initSidebarCollapse();
        initTabs();
    });
})();
