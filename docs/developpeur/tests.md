---
title: Tests et CI
parent: Documentation développeur
nav_order: 2
---

# Tests et CI

Le workflow `.github/workflows/ci.yml` tourne à chaque poussée sur la branche (`GLPI_11` ou `GLPI_12`), sur les
demandes de fusion, et à la demande (*workflow_dispatch*).

| Tâche | Ce qu'elle vérifie |
|---|---|
| **Syntaxe** | `php -l` sur chaque fichier, PHP 8.2 à 8.5 (GLPI 11) ou 8.3 à 8.5 (GLPI 12). |
| **GLPI — installation** | Vrai GLPI (11.0.12 ou 12.0.1) sur MariaDB, plugin installé et activé. |
| **GLPI — mise à jour** | Même chose en partant de la dernière release de la branche, puis `plugin:install --force`. |
| **Chargement des classes** | `.github/ci/load_classes.php`. |
| **Parcours des pages** | `.github/ci/smoke.py` : pages de GLPI ; échoue sur une erreur 500 ou une ligne nouvelle dans `php-errors.log`. |

Le comportement se vérifie à la main sur le GLPI 12 de test, sur un formulaire avec une question *Entité* et une
question *Demandeur* : liste par entité, entité remplie par le demandeur, adresse mail, « Obligatoire » avec et sans
e-mails, puis options décochées (formulaire rendu à l'état d'origine).

## Avant de pousser

- `php -l` sur les fichiers touchés ;
- les fichiers sont en LF : contrôler avec `git ls-files --eol` ;
- appliquer d'abord sur `GLPI_12`, puis sur `GLPI_11` ;
- les dossiers du plugin sur le serveur n'ont pas de dépôt git : travailler dans un clone, y recopier les fichiers.

## Publier une version

1. Pendant la bêta : même numéro, release et tag refaits sur le nouveau commit (préversion). Après : monter
   `PLUGIN_FORMREQUESTER_VERSION` et écrire la section du `CHANGELOG.md`.
2. Pousser, attendre la CI verte, publier la release (`formrequester-x.y.z_glpi11` et `_glpi12`, même numéro sur les deux branches).
