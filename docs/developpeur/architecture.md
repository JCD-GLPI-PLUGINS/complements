---
title: Architecture
parent: Documentation développeur
nav_order: 1
---

# Architecture

## Les fichiers

| Fichier | Rôle |
|---|---|
| `setup.php` | Version, bornes GLPI, ancien nom (`oldname`), crochets (`plugin_init_complements`). |
| `hook.php` | Installation (table, reprise de formrequester et de RT, droits, réglages) et désinstallation. |
| `inc/config.class.php` | `PluginComplementsConfig` : réglages (contexte `plugin:complements` de la configuration de GLPI), page de réglages, détection d'un RT trop ancien. |
| `inc/profile.class.php` | `PluginComplementsProfile` : lignes de droits, onglet du profil, reprise des droits de RT. |
| `inc/ticket.class.php` | `PluginComplementsTicket` : crochet `post_item_form` d'un ticket, qui dit au script quoi afficher. |
| `inc/newrequester.class.php` | `PluginComplementsNewrequester` : fenêtre « Ajouter un demandeur » et création du compte (`User::add`), recherche des personnes déjà connues, lien de mot de passe (`User::forgetPassword`). |
| `inc/requester.class.php` | `PluginComplementsRequester` : lecture de la configuration d'un formulaire, recherche des demandeurs par entité, entité d'un demandeur, options de l'éditeur, feuille de style, journal. |
| `public/js/requester.js` | La fenêtre, commune aux tickets et aux formulaires (`window.GlpiComplements.newRequester`). |
| `public/js/tickets.js` | Bouton et chronomètre d'un ticket (`window.GlpiComplements.ticket`). |
| `public/js/forms.js` | Page d'un formulaire et son éditeur. |
| `front/config.form.php` | Enregistrement des réglages. |
| `ajax/newrequester.php` | Fenêtre (GET, HTML) et création (POST, JSON). |
| `ajax/config.php`, `search.php`, `entity.php` | Page d'un formulaire : questions pilotées, demandeurs d'une entité, entité d'un demandeur. |
| `ajax/editor.php` | Éditeur : état et actions (`enable`, `disable`, `entity_on`, `entity_off`, `create_on`, `create_off`, `mandatory_on`, `mandatory_off`). |
| `ajax/style.php` | Feuille de style chargée dans l'en-tête : masque d'emblée la question E-mail gérée. |
| `ajax/log.php` | Erreurs remontées par le navigateur vers le journal. |

Chaque appel exige une session. La page d'un formulaire vérifie que l'utilisateur peut y répondre (`getAnswerableForm`),
l'éditeur qu'il peut le modifier (`getEditableForm`), la fenêtre que la fonction est allumée et le droit donné
(`checkAccess`).

## Ajouter un demandeur

```mermaid
sequenceDiagram
    participant U as Utilisateur
    participant P as Page (tickets.js ou forms.js)
    participant A as ajax/newrequester.php
    participant G as GLPI
    U->>P: Ajouter
    P->>A: GET entity (celle du ticket ou du formulaire)
    A-->>P: fenêtre
    U->>P: remplit, Ajouter
    P->>A: POST
    alt adresse ou nom déjà connus
        A-->>P: personnes à proposer
    else
        A->>G: User::add, droit dans l'entité, lien de mot de passe si coché
        A-->>P: personne créée
    end
    P->>P: choisit la personne comme si elle avait été prise dans la liste
```

- Entité contrôlée par `Session::haveAccessToEntity`, racine comprise ; jamais de droit récursif posé sur la racine.
- Une adresse déjà portée n'est jamais recréée : GLPI ne saurait plus à qui envoyer le lien. Les comptes hors des entités de
  l'utilisateur ne sont pas dévoilés.
- Identifiant `prenom.nom` translittéré (`Any-Latin; Latin-ASCII`), suffixe numérique s'il est pris.
- `_init_password` n'est pas utilisé : le plugin appelle `forgetPassword()` lui-même pour connaître le résultat.

## Données

| Où | Contenu |
|---|---|
| `glpi_plugin_complements_requesters` | Une ligne par question *Demandeur* réglée : options cochées (`use_email`, `use_entity`, `use_create`) et choix « Obligatoire » mémorisé pendant que la case de GLPI reste décochée. Les options y restent quand leur fonction est désactivée dans les réglages. |
| `glpi_configs`, contexte `plugin:complements` | Réglages (`PluginComplementsConfig::DEFAULTS`). |
| `glpi_profilerights` | `plugin_complements_requester` (Créer), `plugin_complements_chrono` (Lecture). |

La question *E-mail du demandeur* est une question GLPI ordinaire, reliée aux demandeurs par la configuration de la
destination : sans le plugin, elle redevient visible.

## Reprise des anciens plugins

- **formrequester** : `oldname` fait passer l'ancien plugin à l'état *Remplacé* ; l'installation renomme sa table
  (`RENAME TABLE`, pas `Migration::renameTable()` qui suppose une classe `CommonDBTM`) et ajoute `use_create`.
- **RT** : première installation seulement ; les réglages viennent de `glpi_plugin_rt_configs`, les droits de
  `plugin_rt_add` et `plugin_rt_chrono`. RT 1.6.5 retire les siens une fois que Compléments est installé.
  `PluginComplementsConfig::isOldRtActive()` évite le doublon d'ici là.

## Pièges rencontrés

- Un objet `Form` de GLPI garde ses sections et questions en mémoire mais relit ses destinations ; après avoir créé une
  question, relire le formulaire (`Form::getById`) avant d'en déduire quoi que ce soit.
- Le crochet `post_item_form` d'un ticket est rendu **avant** la section *Acteurs* : le script attend que la page soit prête.
- L'entité racine et le choix vide d'une liste d'entités valent tous deux 0 : la fenêtre propose `-1` pour « pas choisie ».
- Deux fenêtres de GLPI (`glpi_ajax_dialog`, `glpi_html_dialog`) qui se croisent (double-clic, clic pendant l'attente) laissent le fond de la première fenêtre
  par-dessus la page, qui ne répond plus : `newRequester()` n'ouvre qu'une fenêtre à la fois et retire un fond resté seul.
- Les fonctions `glpi_toast_*` sont des constantes globales : les appeler par leur nom, jamais par `window`.
- `.input-group-text` de GLPI impose ses couleurs : celles du chronomètre sont posées en `important`.
