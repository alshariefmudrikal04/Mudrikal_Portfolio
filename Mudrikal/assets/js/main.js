/*
 * Small vanilla JavaScript for the public site:
 *   1. Light/dark theme toggle (saved in localStorage)
 *   2. Mobile hamburger menu
 *   3. Subtle fade-in when sections scroll into view
 */
(function () {
    'use strict';

    /* 1. Theme toggle ------------------------------------------------------ */

    var THEME_KEY = 'portfolio-theme';
    var root = document.documentElement;
    var themeToggle = document.getElementById('theme-toggle');

    function updateThemeButton() {
        if (!themeToggle) {
            return;
        }
        var isLight = root.getAttribute('data-theme') === 'light';
        themeToggle.setAttribute('aria-label', isLight ? 'Switch to dark theme' : 'Switch to light theme');
        themeToggle.setAttribute('aria-pressed', isLight ? 'true' : 'false');
    }

    if (themeToggle) {
        updateThemeButton();

        themeToggle.addEventListener('click', function () {
            var nextTheme = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            root.setAttribute('data-theme', nextTheme);

            try {
                localStorage.setItem(THEME_KEY, nextTheme);
            } catch (error) {
                // Storage may be blocked; the toggle still works for this page view.
            }

            updateThemeButton();
        });
    }

    /* 2. Mobile menu ------------------------------------------------------- */

    var navToggle = document.getElementById('nav-toggle');
    var navMenu = document.getElementById('nav-menu');

    function setMenuOpen(open) {
        if (!navToggle || !navMenu) {
            return;
        }
        navMenu.classList.toggle('is-open', open);
        navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        navToggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    }

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            setMenuOpen(!navMenu.classList.contains('is-open'));
        });

        // Close the menu after choosing a link.
        navMenu.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                setMenuOpen(false);
            }
        });

        // Close with Escape and return focus to the menu button.
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && navMenu.classList.contains('is-open')) {
                setMenuOpen(false);
                navToggle.focus();
            }
        });

        // Close when clicking outside the header.
        document.addEventListener('click', function (event) {
            if (navMenu.classList.contains('is-open') && !event.target.closest('.nav')) {
                setMenuOpen(false);
            }
        });
    }

    /* 3. Scroll fade-in ---------------------------------------------------- */

    var revealItems = document.querySelectorAll('.reveal');
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (revealItems.length > 0) {
        if (reduceMotion || !('IntersectionObserver' in window)) {
            // Show everything right away when motion is reduced or unsupported.
            revealItems.forEach(function (item) {
                item.classList.add('is-visible');
            });
        } else {
            var observer = new IntersectionObserver(function (entries, currentObserver) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        currentObserver.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -40px 0px'
            });

            revealItems.forEach(function (item) {
                observer.observe(item);
            });
        }
    }
})();
