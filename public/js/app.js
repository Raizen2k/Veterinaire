(function () {
    'use strict';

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
