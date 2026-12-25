/* Aramnegar theme interactions */
(function () {
    'use strict';

    var body = document.body;
    var nav = document.getElementById('primary-nav');
    var toggle = document.querySelector('.nav-toggle');
    var header = document.getElementById('site-header');
    var desktopQuery = window.matchMedia('(min-width: 1025px)');

    function navFocusable() {
        if (!nav) {
            return [];
        }
        return Array.prototype.slice.call(nav.querySelectorAll('a[href], button:not([disabled])')).filter(function (el) {
            return el.offsetParent !== null;
        });
    }

    function openNav() {
        if (!nav || !toggle) {
            return;
        }
        body.classList.add('nav-open');
        toggle.setAttribute('aria-expanded', 'true');
        var items = navFocusable();
        if (items.length) {
            items[0].focus();
        }
    }

    function closeNav(restoreFocus) {
        if (!toggle || !body.classList.contains('nav-open')) {
            return;
        }
        body.classList.remove('nav-open');
        toggle.setAttribute('aria-expanded', 'false');
        if (restoreFocus) {
            toggle.focus();
        }
    }

    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            if (body.classList.contains('nav-open')) {
                closeNav(true);
            } else {
                openNav();
            }
        });

        document.querySelectorAll('[data-psy-nav-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                closeNav(true);
            });
        });

        document.addEventListener('keydown', function (event) {
            if (!body.classList.contains('nav-open')) {
                return;
            }
            if (event.key === 'Escape') {
                closeNav(true);
                return;
            }
            if (event.key === 'Tab') {
                var items = navFocusable();
                if (!items.length) {
                    return;
                }
                var first = items[0];
                var last = items[items.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });

        var onBreakpoint = function (event) {
            if (event.matches) {
                closeNav(false);
            }
        };
        if (desktopQuery.addEventListener) {
            desktopQuery.addEventListener('change', onBreakpoint);
        } else if (desktopQuery.addListener) {
            desktopQuery.addListener(onBreakpoint);
        }
    }

    // Subtle header elevation after scrolling.
    var ticking = false;
    function onScroll() {
        if (ticking || !header) {
            return;
        }
        ticking = true;
        window.requestAnimationFrame(function () {
            header.classList.toggle('is-scrolled', window.scrollY > 8);
            ticking = false;
        });
    }
    if (header) {
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // Password visibility toggles.
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-psy-toggle-password]');
        if (!button) {
            return;
        }
        event.preventDefault();
        var target = document.getElementById(button.getAttribute('data-target') || '');
        if (!target) {
            return;
        }
        var show = target.type === 'password';
        target.type = show ? 'text' : 'password';
        button.textContent = show ? 'پنهان' : 'نمایش';
        button.setAttribute('aria-pressed', show ? 'true' : 'false');
    });

    // Confirmation prompts for destructive or revoking actions.
    document.addEventListener('click', function (event) {
        var confirmEl = event.target.closest('[data-confirm]');
        if (!confirmEl) {
            return;
        }
        if (!window.confirm(confirmEl.getAttribute('data-confirm'))) {
            event.preventDefault();
            event.stopPropagation();
            event.stopImmediatePropagation();
        }
    }, true);
})();
