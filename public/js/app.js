(function () {
    'use strict';
        // État de la connexion réseau
    var networkStatus = document.createElement('div');
    networkStatus.className = 'alert alert--error';
    networkStatus.setAttribute('role', 'status');
    networkStatus.setAttribute('aria-live', 'polite');
    networkStatus.hidden = true;
    networkStatus.textContent = 'Connexion réseau perdue. Vérifiez votre connexion Internet.';
    document.body.prepend(networkStatus);

    window.addEventListener('offline', function () {
        networkStatus.hidden = false;
    });

    window.addEventListener('online', function () {
        networkStatus.hidden = true;
    });

    var sidebar = document.querySelector('[data-sidebar]');
    var sidebarToggle = document.querySelector('[data-sidebar-toggle]');

    if (sidebar && sidebarToggle) {
        function isMobileSidebar() {
            return window.matchMedia('(max-width: 900px)').matches;
        }

        function closeSidebar(returnFocus) {
            sidebar.hidden = true;
            sidebar.setAttribute('aria-hidden', 'true');
            sidebarToggle.setAttribute('aria-expanded', 'false');
            sidebarToggle.setAttribute('aria-label', 'Ouvrir la navigation');

            if (returnFocus) {
                sidebarToggle.focus();
            }
        }

        function syncSidebarToViewport() {
            if (isMobileSidebar()) {
                sidebarToggle.hidden = false;
                closeSidebar(false);
            } else {
                sidebar.hidden = false;
                sidebarToggle.hidden = true;
                sidebarToggle.setAttribute('aria-expanded', 'false');
                sidebarToggle.setAttribute('aria-label', 'Ouvrir la navigation');
            }
        }

        sidebarToggle.addEventListener('click', function () {
            var isOpen = sidebarToggle.getAttribute('aria-expanded') === 'true';
            sidebar.hidden = isOpen;
            sidebar.setAttribute('aria-hidden', isOpen ? 'true' : 'false');
            sidebarToggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            sidebarToggle.setAttribute('aria-label', isOpen ? 'Ouvrir la navigation' : 'Fermer la navigation');
        });

        if (isMobileSidebar()) {
            sidebarToggle.hidden = false;
            sidebar.hidden = true;
            sidebar.setAttribute('aria-hidden', 'true');
        }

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

    document.querySelectorAll('[data-search-delay]').forEach(function (input) {
        var timer;

        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
                if (input.form) {
                    input.form.requestSubmit();
                }
            }, 400);
        });
    });

    document.querySelectorAll('form[data-submit-feedback]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) {
                return;
            }
           if (!navigator.onLine) {
    event.preventDefault();

    var networkError = form.querySelector('[data-network-error]');

    if (!networkError) {
        networkError = document.createElement('div');
        networkError.className = 'alert alert--error';
        networkError.setAttribute('role', 'alert');
        networkError.setAttribute('data-network-error', '');
        form.prepend(networkError);
    }

    networkError.textContent =
        'Connexion Internet indisponible. Vos données sont conservées.';

    var retryButton = document.createElement('button');
    retryButton.type = 'button';
    retryButton.className = 'btn btn--secondary btn--sm';
    retryButton.textContent = 'Réessayer';
    retryButton.disabled = true;

    networkError.appendChild(document.createElement('br'));
    networkError.appendChild(retryButton);

    function updateRetryButton() {
        retryButton.disabled = !navigator.onLine;
    }

    window.addEventListener('online', updateRetryButton);

    retryButton.addEventListener('click', function () {
        if (!navigator.onLine) {
            return;
        }

        window.removeEventListener('online', updateRetryButton);
        networkError.remove();
        form.requestSubmit();
    });

    updateRetryButton();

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
                submitter.disabled = true;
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

    // Formulaire de facture : lignes dynamiques et animaux filtrés par client
    document.querySelectorAll('form[data-facture-form]').forEach(function (form) {
        var conteneur = form.querySelector('[data-lignes]');
        var modele = form.querySelector('template[data-ligne-modele]');
        var bouton = form.querySelector('[data-ajouter-ligne]');
        var clientSelect = form.querySelector('[data-client-select]');

        function filtrerAnimaux() {
            var clientId = clientSelect ? clientSelect.value : '';
            form.querySelectorAll('[data-animal-select]').forEach(function (select) {
                Array.prototype.forEach.call(select.options, function (option) {
                    var id = option.getAttribute('data-client-id');
                    var visible = !id || !clientId || id === clientId;
                    option.hidden = !visible;
                    option.disabled = !visible;
                    if (!visible && option.selected) {
                        select.value = '';
                    }
                });
            });
        }

        if (bouton && modele && conteneur) {
            bouton.hidden = false;
            bouton.addEventListener('click', function () {
                var index = conteneur.querySelectorAll('[data-ligne]').length;
                if (index >= 50) {
                    return;
                }
                var html = modele.innerHTML.replace(/__INDEX__/g, String(index));
                var wrapper = document.createElement('div');
                wrapper.innerHTML = html.trim();
                var ligne = wrapper.firstElementChild;
                if (ligne) {
                    conteneur.appendChild(ligne);
                    filtrerAnimaux();
                }
            });
        }

        if (clientSelect) {
            clientSelect.addEventListener('change', filtrerAnimaux);
            filtrerAnimaux();
        }

        var totalBloc = form.querySelector('[data-facture-total]');
        var totalValeur = form.querySelector('[data-facture-total-valeur]');

        function calculerTotal() {
            if (!conteneur || !totalBloc || !totalValeur) {
                return;
            }
            var total = 0;
            conteneur.querySelectorAll('[data-ligne]').forEach(function (ligne) {
                var produitSelect = ligne.querySelector('[data-produit-select]');
                var quantiteInput = ligne.querySelector('[data-quantite-input]');
                if (!produitSelect || !quantiteInput || !produitSelect.value) {
                    return;
                }
                var option = produitSelect.options[produitSelect.selectedIndex];
                var prix = parseFloat(option ? option.getAttribute('data-prix') || '0' : '0');
                var quantite = parseInt(quantiteInput.value || '0', 10);
                if (!isNaN(prix) && !isNaN(quantite) && quantite > 0) {
                    total += prix * quantite;
                }
            });
            totalValeur.textContent = new Intl.NumberFormat('fr-FR').format(total);
            totalBloc.hidden = false;
        }

        if (conteneur && totalBloc && totalValeur) {
            conteneur.addEventListener('change', calculerTotal);
            conteneur.addEventListener('input', calculerTotal);
            calculerTotal();
        }
    });

    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-submit-feedback][data-submitting="true"]').forEach(function (form) {
            delete form.dataset.submitting;
            form.removeAttribute('aria-busy');
            form.querySelectorAll('[aria-busy="true"]').forEach(function (element) {
                element.removeAttribute('aria-busy');
            });
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (button) {
                button.disabled = false;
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
