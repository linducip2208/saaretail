/*
 * SAARetail Documentation (/docs) — progressive enhancements:
 * mobile sidebar drawer, screenshot lightbox, TOC scroll spy, "/" search shortcut.
 */
(function () {
    'use strict';

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    ready(function () {
        var sidebar = document.getElementById('docsSidebar');
        var backdrop = document.getElementById('docsBackdrop');
        var toggle = document.getElementById('docsMenuToggle');
        var closeBtn = document.getElementById('docsSidebarClose');

        function setMenu(open) {
            if (!sidebar) return;
            sidebar.classList.toggle('open', open);
            if (backdrop) backdrop.classList.toggle('show', open);
            if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            document.body.style.overflow = open && window.innerWidth <= 920 ? 'hidden' : '';
        }

        if (toggle) {
            toggle.addEventListener('click', function () {
                setMenu(!sidebar.classList.contains('open'));
            });
        }
        if (closeBtn) closeBtn.addEventListener('click', function () { setMenu(false); });
        if (backdrop) backdrop.addEventListener('click', function () { setMenu(false); });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setMenu(false);
                closeLightbox();
            }
            if (event.key === '/' && !isTyping(event.target)) {
                var search = document.getElementById('docsTopSearch') || document.getElementById('docsHeroSearch');
                if (search) {
                    event.preventDefault();
                    search.focus();
                }
            }
        });

        function isTyping(el) {
            if (!el) return false;
            var tag = (el.tagName || '').toLowerCase();
            return tag === 'input' || tag === 'textarea' || tag === 'select' || el.isContentEditable;
        }

        // Lightbox
        var lightbox = document.getElementById('docsLightbox');
        var lightboxImg = document.getElementById('docsLightboxImg');
        var lightboxClose = document.getElementById('docsLightboxClose');

        function openLightbox(src, alt) {
            if (!lightbox || !lightboxImg) return;
            lightboxImg.src = src;
            lightboxImg.alt = alt || '';
            lightbox.hidden = false;
            document.body.style.overflow = 'hidden';
            if (lightboxClose) lightboxClose.focus();
        }

        function closeLightbox() {
            if (!lightbox || lightbox.hidden) return;
            lightbox.hidden = true;
            if (lightboxImg) lightboxImg.src = '';
            document.body.style.overflow = '';
        }

        window.closeLightbox = closeLightbox;

        document.querySelectorAll('[data-zoom-src]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openLightbox(btn.getAttribute('data-zoom-src'), btn.getAttribute('data-zoom-alt'));
            });
        });

        if (lightbox) {
            lightbox.addEventListener('click', function (event) {
                if (event.target === lightbox) closeLightbox();
            });
        }
        if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);

        // TOC scroll spy
        var tocLinks = Array.prototype.slice.call(document.querySelectorAll('.docs-toc-link'));
        if (tocLinks.length) {
            var targets = tocLinks.map(function (link) {
                var id = link.getAttribute('href').slice(1);
                return document.getElementById(id);
            }).filter(Boolean);

            function setActive(id) {
                tocLinks.forEach(function (link) {
                    link.classList.toggle('active', link.getAttribute('href') === '#' + id);
                });
            }

            if ('IntersectionObserver' in window && targets.length) {
                var observer = new IntersectionObserver(function (entries) {
                    var visible = entries.filter(function (entry) { return entry.isIntersecting; });
                    if (visible.length) {
                        setActive(visible[0].target.id);
                    }
                }, { rootMargin: '-90px 0px -70% 70%', threshold: 0 });
                targets.forEach(function (target) { observer.observe(target); });
            }
        }
    });
})();
