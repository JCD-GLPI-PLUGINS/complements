/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * -------------------------------------------------------------------------
 * Page d'un ticket : bouton « Ajouter » à côté du Demandeur, chronomètre en haut de la page.
 * Le serveur dit quoi afficher (PluginComplementsTicket::postItemForm) ; sans cet appel, ce script ne fait rien.
 */
(function () {
    'use strict';

    const api = window.GlpiComplements = window.GlpiComplements || {};

    api.ticket = function (settings) {
        // Le formulaire d'un ticket peut aussi s'ouvrir ailleurs (planning, aperçu d'un gabarit) : seulement sur sa page.
        if (!window.location.pathname.endsWith('/front/ticket.form.php')) {
            return;
        }
        if (settings.requester) {
            addRequesterButton(settings.requester);
        }
        if (settings.chrono) {
            startChrono(settings.chrono);
        }
    };

    // ============================================================================================================
    // Bouton « Ajouter » un demandeur
    // ============================================================================================================

    function addRequesterButton(settings) {
        const select = document.querySelector('select[data-actor-type="requester"]');
        const field = select?.closest('.form-field');
        const label = field?.querySelector('label');
        // Champ absent (masqué par le gabarit) ou en lecture seule : pas de bouton.
        if (!label || select.disabled || field.querySelector('[data-complements-add]')) {
            return;
        }

        const button = api.createButton(() => {
            api.newRequester({
                entity: settings.entity,
                onSelect: (user) => selectRequester(select, user),
                // Nouveau ticket : GLPI recharge la page avec la personne choisie.
                notice: settings.new ? '' : 'Enregistrez le ticket pour le garder.',
            });
        });
        button.classList.add('ms-2', 'py-0');

        // À droite du libellé, sur sa ligne.
        let row = label.parentElement;
        if (!row.classList.contains('d-flex')) {
            row = document.createElement('div');
            row.className = 'd-flex align-items-center';
            label.before(row);
            row.append(label);
        }
        row.append(button);
    }

    /**
     * Choisit la personne comme si elle avait été prise dans la liste : mêmes attributs que les options de GLPI, et le même
     * événement (sur un nouveau ticket, GLPI recharge alors la page pour en déduire l'entité).
     */
    function selectRequester(select, user) {
        const value = `User_${user.id}`;
        let option = Array.from(select.options).find((candidate) => candidate.value === value);
        if (!option) {
            option = new Option(user.title, value, true, true);
            option.dataset.itemtype = 'User';
            option.dataset.itemsId = String(user.id);
            option.dataset.useNotification = user.email ? '1' : '0';
            option.dataset.defaultEmail = user.email || '';
            option.dataset.alternativeEmail = '';
            option.dataset.text = user.text;
            option.dataset.title = user.title;
            select.append(option);
        }
        option.selected = true;
        $(select).trigger('change').trigger({type: 'select2:select', params: {data: {id: value, text: user.text, element: option}}});
    }

    // ============================================================================================================
    // Chronomètre
    // ============================================================================================================

    function startChrono(settings) {
        // Retour sur l'onglet du ticket : le chronomètre déjà affiché continue.
        if (document.querySelector('[data-complements-chrono]')) {
            return;
        }

        const box = document.createElement('span');
        box.className = 'input-group-text gap-2 py-0';
        box.dataset.complementsChrono = '';
        box.title = 'Temps passé sur ce ticket depuis l\'ouverture de la page (rien n\'est enregistré)';
        // « important » : le style de la barre de recherche de GLPI l'emporte sinon.
        box.style.setProperty('color', settings.color, 'important');
        box.style.setProperty('background', settings.background, 'important');
        box.style.setProperty('padding', '0 .75rem', 'important');

        const time = document.createElement('span');
        time.style.fontVariantNumeric = 'tabular-nums';
        time.textContent = '0:00:00';
        box.append(time);

        let elapsed = 0;       // millisecondes des périodes terminées
        let started = null;    // début de la période en cours
        let timer = null;
        const total = () => elapsed + (started === null ? 0 : Date.now() - started);
        const show = () => {
            const seconds = Math.floor(total() / 1000);
            const two = (n) => String(n).padStart(2, '0');
            time.textContent = `${Math.floor(seconds / 3600)}:${two(Math.floor(seconds / 60) % 60)}:${two(seconds % 60)}`;
        };

        let toggle_icon = null;
        const run = (running) => {
            if (running && started === null) {
                started = Date.now();
                timer = window.setInterval(show, 1000);
            } else if (!running && started !== null) {
                elapsed = total();
                started = null;
                window.clearInterval(timer);
            }
            if (toggle_icon) {
                toggle_icon.className = `ti ${running ? 'ti-player-pause' : 'ti-player-play'}`;
                toggle_icon.parentElement.title = running ? 'Pause' : 'Démarrer';
                toggle_icon.parentElement.setAttribute('aria-label', toggle_icon.parentElement.title);
            }
            show();
        };

        if (settings.buttons) {
            const button = (icon_class, title, onClick) => {
                const node = document.createElement('button');
                node.type = 'button';
                node.className = 'btn btn-sm p-0 border-0 bg-transparent shadow-none';
                node.style.color = 'inherit';
                node.title = title;
                node.setAttribute('aria-label', title);
                const icon = document.createElement('i');
                icon.className = `ti ${icon_class}`;
                icon.setAttribute('aria-hidden', 'true');
                node.append(icon);
                node.addEventListener('click', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    onClick();
                });
                box.append(node);
                return icon;
            };
            toggle_icon = button('ti-player-play', 'Démarrer', () => run(started === null));
            button('ti-refresh', 'Remettre à zéro', () => {
                elapsed = 0;
                if (started !== null) {
                    started = Date.now();
                }
                show();
            });
        }

        // À côté de la recherche ; à défaut (recherche générale coupée, interface simplifiée), dans l'en-tête du ticket.
        const search = document.querySelector('header form .input-group.input-group-flat, .navbar form .input-group.input-group-flat');
        if (search) {
            search.prepend(box);
        } else {
            const header = document.getElementById('navigationheader');
            if (!header) {
                return;
            }
            box.classList.add('rounded', 'd-inline-flex', 'ms-2');
            box.style.setProperty('padding', '.25rem .75rem', 'important');
            (header.querySelector('.pagination-left') ?? header).append(box);
        }

        run(Boolean(settings.autostart));
    }
})();
