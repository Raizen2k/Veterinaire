(function () {
    'use strict';

    var sidebar = document.querySelector('[data-sidebar]');
    var sidebarToggle = document.querySelector('[data-sidebar-toggle]');

    if (sidebar && sidebarToggle) {
        function isMobileSidebar() {
            return window.matchMedia('(max-width: 900px)').matches;
        }

        function closeSidebar(returnFocus) {
            sidebar.hidden = true;
            sidebarToggle.setAttribute('aria-expanded', 'false');
            sidebarToggle.setAttribute('aria-label', 'Ouvrir la navigation');

            if (returnFocus) {
                sidebarToggle.focus();
            }
        }

        function syncSidebarToViewport() {
            if (isMobileSidebar()) {
                closeSidebar(false);
            } else {
                sidebar.hidden = false;
                sidebarToggle.setAttribute('aria-expanded', 'false');
                sidebarToggle.setAttribute('aria-label', 'Ouvrir la navigation');
            }
        }

        sidebarToggle.addEventListener('click', function () {
            var isOpen = sidebarToggle.getAttribute('aria-expanded') === 'true';
            sidebar.hidden = isOpen;
            sidebarToggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            sidebarToggle.setAttribute('aria-label', isOpen ? 'Ouvrir la navigation' : 'Fermer la navigation');
        });

        document.addEventListener('click', function (event) {
            if (isMobileSidebar() && !sidebar.hidden && !sidebar.contains(event.target) && !sidebarToggle.contains(event.target)) {
                closeSidebar(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && isMobileSidebar() && !sidebar.hidden) {
                closeSidebar(true);
            }
        });

        sidebar.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (isMobileSidebar()) {
                    closeSidebar(false);
                }
            });
        });

        window.addEventListener('resize', syncSidebarToViewport);
        syncSidebarToViewport();
    }

    document.querySelectorAll('[data-account-dropdown]').forEach(function (account) {
        var trigger = account.querySelector('summary[data-account-trigger]');
        var menu = account.querySelector('[data-account-menu]');

        if (!trigger || !menu) {
            return;
        }

        function closeMenu(returnFocus) {
            account.open = false;
            trigger.setAttribute('aria-expanded', 'false');

            if (returnFocus) {
                trigger.focus();
            }
        }

        account.addEventListener('toggle', function () {
            trigger.setAttribute('aria-expanded', account.open ? 'true' : 'false');
        });

        document.addEventListener('click', function (event) {
            if (!account.contains(event.target)) {
                closeMenu(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !menu.hidden) {
                closeMenu(true);
            }
        });

        menu.querySelectorAll('a, button').forEach(function (item) {
            item.addEventListener('click', function () {
                closeMenu(false);
            });
        });
    });

    document.querySelectorAll('form[data-submit-feedback]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) {
                return;
            }

            if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
                event.preventDefault();
                return;
            }

            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            form.dataset.submitting = 'true';
            form.setAttribute('aria-busy', 'true');

            var submitter = event.submitter;
            if (submitter && submitter.matches('button[type="submit"], input[type="submit"]')) {
                submitter.setAttribute('aria-busy', 'true');

                var spinner = document.createElement('span');
                spinner.className = 'spinner';
                spinner.setAttribute('aria-hidden', 'true');
                submitter.prepend(spinner);
            }

            var status = document.createElement('p');
            status.className = 'submit-status';
            status.setAttribute('role', 'status');
            status.textContent = 'Traitement en cours…';
            form.appendChild(status);
        });
    });

    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-submit-feedback][data-submitting="true"]').forEach(function (form) {
            delete form.dataset.submitting;
            form.removeAttribute('aria-busy');
            form.querySelectorAll('[aria-busy="true"]').forEach(function (element) {
                element.removeAttribute('aria-busy');
            });
            form.querySelectorAll('.submit-status').forEach(function (status) {
                status.remove();
            });
            form.querySelectorAll('.spinner').forEach(function (spinner) {
                spinner.remove();
            });
        });
    });
})();
