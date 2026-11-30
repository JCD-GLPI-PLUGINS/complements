/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * -------------------------------------------------------------------------
 * Fenêtre « Ajouter un demandeur », commune aux tickets (tickets.js) et aux formulaires (forms.js).
 *
 * GlpiComplements.newRequester({entity, onSelect, notice}) : ouvre la fenêtre ; onSelect reçoit la personne créée ou
 * choisie parmi celles qui existent déjà ({id, text, title, email, entity}) ; notice complète le message affiché.
 */
(function () {
    'use strict';

    const api = window.GlpiComplements = window.GlpiComplements || {};
    const DIALOG_ID = 'complements-new-requester';

    function ajaxUrl(script) {
        return `${CFG_GLPI.root_doc}/plugins/complements/ajax/${script}`;
    }

    /** Message de GLPI, en bas de l'écran. Ses fonctions sont des constantes globales : pas des propriétés de window. */
    function toast(kind, message) {
        const shows = {
            success: typeof glpi_toast_success === 'function' ? glpi_toast_success : null,
            info: typeof glpi_toast_info === 'function' ? glpi_toast_info : null,
            warning: typeof glpi_toast_warning === 'function' ? glpi_toast_warning : null,
            error: typeof glpi_toast_error === 'function' ? glpi_toast_error : null,
        };
        // Les messages de GLPI sont du HTML : le texte est échappé ici.
        const div = document.createElement('div');
        div.textContent = message;
        shows[kind]?.(div.innerHTML, undefined, {delay: 6000});
    }

    function icon(name, extra = '') {
        const node = document.createElement('i');
        node.className = `ti ${name} ${extra}`.trim();
        node.setAttribute('aria-hidden', 'true');
        return node;
    }

    // Ouverture en cours (réponse du serveur attendue), et moment de la dernière ouverture.
    let loading = false;
    let opened_at = 0;

    /** Boutons « Ajouter » occupés le temps que la fenêtre arrive : un clic de plus n'a pas d'effet. */
    function setLoading(value) {
        loading = value;
        document.querySelectorAll('[data-complements-add]').forEach((button) => {
            button.setAttribute('aria-busy', value ? 'true' : 'false');
            const node = button.querySelector('i');
            if (node) {
                node.className = value ? 'spinner-border spinner-border-sm me-1' : 'ti ti-plus me-1';
            }
        });
    }

    /**
     * Fenêtre déjà là ? Affichée, ou en train d'apparaître : on la garde. Restée dans la page sans être affichée (ouverture
     * interrompue par une autre fenêtre) : elle est retirée, avec le fond qu'elle aurait laissé par-dessus la page.
     */
    function isAlreadyOpen() {
        const dialog = document.getElementById(DIALOG_ID);
        if (dialog && (dialog.classList.contains('show') || Date.now() - opened_at < 1500)) {
            return true;
        }
        if (dialog) {
            window.bootstrap?.Modal?.getInstance(dialog)?.dispose();
            dialog.remove();
        }
        if (!document.querySelector('.modal.show')) {
            document.querySelectorAll('.modal-backdrop').forEach((node) => node.remove());
        }
        return false;
    }

    /** Bouton « Ajouter » à poser à côté d'un champ Demandeur. */
    api.createButton = function (onClick) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-sm btn-outline-secondary';
        button.dataset.complementsAdd = '';
        button.append(icon('ti-plus', 'me-1'), document.createTextNode('Ajouter'));
        button.title = 'Créer le compte d\'une personne et la choisir';
        button.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            onClick();
        });
        return button;
    };

    api.newRequester = function ({entity = -1, onSelect, notice = ''}) {
        // Double-clic, ou clic pendant l'ouverture : deux fenêtres qui se croisent laissent le fond de la première par-dessus
        // la page, qui ne répond plus.
        if (loading || isAlreadyOpen()) {
            return;
        }
        setLoading(true);
        $.ajax({url: ajaxUrl('newrequester.php'), type: 'GET', dataType: 'html', data: {entity: entity}, timeout: 60000})
            // En premier : le bouton est libéré quoi qu'il arrive ensuite.
            .always(() => setLoading(false))
            .done((html) => {
                opened_at = Date.now();
                glpi_html_dialog({
                    id: DIALOG_ID,
                    title: 'Ajouter un demandeur',
                    body: html,
                    dialogclass: 'modal-lg',
                    // Sans cela, la recherche de la liste des entités ne reçoit pas le clavier.
                    bs_focus: false,
                    show: () => bind(document.getElementById(DIALOG_ID), onSelect, notice),
                });
            })
            .fail((xhr) => toast('error', xhr.status === 403
                ? 'Vous n\'avez pas le droit d\'ajouter un demandeur.'
                : 'La fenêtre n\'a pas pu s\'ouvrir.'));
    };

    function bind(dialog, onSelect, notice) {
        const form = dialog?.querySelector('form');
        if (!form || form.dataset.complementsBound) {
            return;
        }
        form.dataset.complementsBound = '1';

        const error_box = form.querySelector('[data-complements-error]');
        const match_box = form.querySelector('[data-complements-matches]');
        const submit = form.querySelector('button[type="submit"]');
        form.querySelector('input[name="lastname"]')?.focus();

        const showError = (message) => {
            error_box.textContent = message;
            error_box.classList.toggle('d-none', message === '');
        };
        const clearMatches = () => {
            match_box.replaceChildren();
            match_box.classList.add('d-none');
        };
        let chosen = false;
        const choose = (user) => {
            // Double-clic sur une personne proposée : choisie une seule fois.
            if (chosen) {
                return;
            }
            chosen = true;
            window.bootstrap?.Modal?.getInstance(dialog)?.hide();
            onSelect(user);
        };

        // La personne existe déjà : la choisir, ou (homonyme seulement) créer quand même un nouveau compte.
        const showMatches = (response) => {
            const content = document.createElement('div');
            const title = document.createElement('div');
            title.className = 'fw-bold mb-2';
            title.textContent = response.message;
            const list = document.createElement('div');
            list.className = 'd-flex flex-column gap-2 align-items-start';
            for (const user of response.users) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-sm btn-outline-secondary text-start';
                const details = [user.email, user.entity].filter((text) => text).join(' · ');
                button.append(icon('ti-user-check', 'me-1'), document.createTextNode(`Choisir ${user.text}${details ? ` (${details})` : ''}`));
                button.addEventListener('click', () => {
                    if (!chosen) {
                        toast('info', `${user.text} est choisi comme demandeur. ${notice}`.trim());
                    }
                    choose(user);
                });
                list.append(button);
            }
            if (response.can_create) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-sm btn-link px-0';
                button.textContent = 'C\'est une autre personne : créer quand même un compte';
                button.addEventListener('click', () => send(true));
                list.append(button);
            }
            content.append(title, list);
            match_box.replaceChildren(content);
            match_box.classList.remove('d-none');
            match_box.scrollIntoView({block: 'nearest'});
        };

        let sending = false;
        const send = (force) => {
            if (sending) {
                return;
            }
            showError('');
            clearMatches();

            const data = Object.fromEntries(new FormData(form).entries());
            if (data.entities_id === undefined || parseInt(data.entities_id, 10) < 0) {
                showError('Choisissez l\'entité de la personne.');
                return;
            }
            if (!form.reportValidity()) {
                return;
            }
            if (force) {
                data.force = 1;
            }

            sending = true;
            submit.disabled = true;
            $.ajax({url: ajaxUrl('newrequester.php'), type: 'POST', dataType: 'json', data: data})
                .done((response) => {
                    if (response?.status === 'exists') {
                        showMatches(response);
                    } else if (response?.status === 'created') {
                        toast('success', `${response.message} ${notice}`.trim());
                        if (response.warning) {
                            toast('warning', response.warning);
                        }
                        choose(response.user);
                    } else {
                        showError('Réponse inattendue, voir files/_log/complements.log.');
                    }
                })
                .fail((xhr) => {
                    showError(xhr.responseJSON?.error ?? 'Erreur inattendue, voir files/_log/complements.log.');
                })
                .always(() => {
                    sending = false;
                    submit.disabled = false;
                });
        };

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            event.stopPropagation();
            send(false);
        });
        // Un champ modifié : les personnes proposées ne valent plus.
        form.addEventListener('input', clearMatches);
    }
})();
