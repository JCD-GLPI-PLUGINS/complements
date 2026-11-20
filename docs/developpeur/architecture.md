---
title: Architecture
parent: Documentation développeur
nav_order: 1
---

# Architecture

## Les fichiers

| Fichier | Rôle |
|---|---|
| `setup.php` | Version, bornes GLPI, crochets (`plugin_init_formrequester`). |
| `hook.php` | Installation (table) et désinstallation (choix « Obligatoire » rendus à GLPI). |
| `inc/requester.class.php` | `PluginFormrequesterRequester` : lecture de la configuration d'un formulaire (questions, destinations), recherche des demandeurs par entité (entité choisie et ses sous-entités : `entityScope()`), entité d'un demandeur, options de l'éditeur (case E-mails, liste par entité, Obligatoire), feuille de style, journal. |
| `public/js/formrequester.js` | Le script de la page du formulaire et de l'éditeur : remplace la liste de la question Demandeur, relie Demandeur et Entité, accepte l'adresse mail, contrôle « Obligatoire », s'efface en cas d'erreur. |
| `ajax/config.php` | Configuration d'un formulaire pour la page (questions pilotées). |
| `ajax/search.php` | Recherche des demandeurs, limitée à l'entité (et ses sous-entités). |
| `ajax/entity.php` | Entité d'un demandeur (règle du ticket). |
| `ajax/editor.php` | État et actions de l'éditeur (`enable`, `disable`, `entity_on`, `entity_off`, `mandatory_on`, `mandatory_off`). |
| `ajax/style.php` | Feuille de style chargée dans l'en-tête : masque d'emblée la question E-mail gérée et la liste de GLPI. |
| `ajax/log.php` | Erreurs remontées par le navigateur vers le journal. |

Chaque appel exige une session ; la page du formulaire vérifie que l'utilisateur peut répondre au formulaire
(`getAnswerableForm`), l'éditeur qu'il peut le modifier (`getEditableForm`).

## Le parcours d'une page de formulaire

```mermaid
sequenceDiagram
    participant U as Utilisateur
    participant P as Page du formulaire (formrequester.js)
    participant A as ajax/*.php
    participant G as GLPI
    P->>A: style.php (en-tête) puis config.php
    A-->>P: questions Demandeur / Entité / E-mail pilotées
    U->>P: choisit l'entité
    P->>A: search.php (entité, texte)
    A-->>P: utilisateurs et groupes de l'entité
    U->>P: choisit un demandeur ou tape une adresse
    P->>A: entity.php (si demandeur choisi)
    U->>G: envoi : réponses natives (Demandeur, Entité, E-mail cachée)
    G->>G: destination : ticket, demandeurs = Demandeur + E-mail
```

## Données

| Table | Contenu |
|---|---|
| `glpi_plugin_formrequester_requesters` | Une ligne par question *Demandeur* réglée : options cochées (liste par entité, e-mails) et choix « Obligatoire » mémorisé pendant que la case de GLPI reste décochée. |

La question *E-mail du demandeur* est une question GLPI ordinaire, reliée aux demandeurs par la configuration de la
destination : sans le plugin, elle redevient visible.

Piège rencontré : un objet `Form` de GLPI garde ses sections et questions en mémoire mais relit ses destinations ;
après avoir créé une question, relire le formulaire (`Form::getById`) avant d'en déduire quoi que ce soit.
