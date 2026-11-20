(function () {
    'use strict';

    function openDrawer(id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.add('is-open');
        el.removeAttribute('aria-hidden');
        document.body.style.overflow = 'hidden';
        var focusable = el.querySelector('button, [href], input, select, textarea');
        if (focusable) focusable.focus();
    }

    function closeDrawer(el) {
        el.classList.remove('is-open');
        el.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    // Delegated events so Pjax reloads keep working
    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-toggle="offcanvas"]');
        if (trigger) {
            e.preventDefault();
            openDrawer(trigger.getAttribute('data-target').replace('#', ''));
            return;
        }
        var closer = e.target.closest('[data-close-drawer]');
        if (closer) {
            var drawer = closer.closest('.offcanvas-drawer');
            if (drawer) closeDrawer(drawer);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.offcanvas-drawer.is-open').forEach(closeDrawer);
        }
    });
})();