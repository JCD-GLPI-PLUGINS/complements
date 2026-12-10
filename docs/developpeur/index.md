---
title: Documentation développeur
nav_order: 4
has_children: true
permalink: /developpeur/
---

# Documentation développeur

Pour qui reprend le code du plugin. Clé technique : `complements` (dossier, table, classes `PluginComplements…`) ; nom
affiché : « Compléments ». Ancienne clé : `formrequester`, déclarée à GLPI par `oldname`.

| Page | Contenu |
|---|---|
| [Architecture](architecture.md) | Fichiers, crochets, appels AJAX, parcours, données, reprise des anciens plugins |
| [Tests et CI](tests.md) | Ce que vérifie la CI, publier une version |

## Deux branches, deux versions de GLPI

| Branche | GLPI | Version | Particularités |
|---|---|---|---|
| `GLPI_11` | 11.0.x | 1.1.0 | Branche par défaut. Pages `ajax/` et `front/` chargées directement (`include('../../../inc/includes.php')`), `csrf_compliant`. Les appels AJAX passent par jQuery : GLPI y ajoute lui-même le jeton CSRF. |
| `GLPI_12` | 12.0.x | 1.1.0 | Pas de jeton CSRF (contrôle d'origine du noyau). |

Toute correction se fait sur les **deux** branches, avec le même numéro de version. Les écarts de code se limitent à
`setup.php` et à l'en-tête des pages `ajax/` et `front/`.

## Règle du plugin

Ici vont les champs, options et outils ajoutés aux tickets et aux formulaires qui **n'ont pas de rapport avec le sujet
d'un autre plugin**. Ce qui sert le sujet d'un plugin reste chez lui (bons de livraison dans Gestion, temps de trajet et
*Info entité* dans RT…). Toute fonction nouvelle a sa carte et sa case d’activation dans les réglages, et sa ligne de droit si
elle en demande un.
