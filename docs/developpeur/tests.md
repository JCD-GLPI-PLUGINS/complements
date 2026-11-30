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
| **GLPI — mise à jour** | Même chose en partant de la dernière release de la branche (sous son ancien nom, `formrequester`, s'il le faut), puis `plugin:install --force`. |
| **Chargement des classes** | `.github/ci/load_classes.php`. |
| **Parcours des pages** | `.github/ci/smoke.py` : pages de GLPI ; échoue sur une erreur 500 ou une ligne nouvelle dans `php-errors.log`. |

Le comportement se vérifie au navigateur, sur GLPI 11 et sur GLPI 12 :

- **ticket** nouveau et existant : création, entité obligatoire, adresse connue, homonyme, compte désactivé ;
- **fenêtre « Ajouter »** : double-clic, clics pendant l'attente, serveur lent, réseau coupé, fermeture pendant
  l'apparition, réouverture après chaque façon de fermer (croix, Échap, clic à côté, Annuler) et après un ajout ;
- **formulaire** avec chaque combinaison d'options, envoi compris ;
- **réglages** : chaque interrupteur coupé puis rallumé, réglages gardés ;
- **droits** : profil sans droit, technicien limité à une entité, interface simplifiée, appels directs ;
- **chronomètre** : démarrage, pause, remise à zéro, retour d'onglet, recherche générale coupée ;
- **montée** depuis formrequester 1.0.0 et RT 1.6.4, dans les deux ordres.

## Avant de pousser

- `php -l` sur les fichiers touchés ;
- les fichiers sont en LF : contrôler avec `git ls-files --eol` ;
- appliquer d'abord sur `GLPI_12`, puis sur `GLPI_11` ;
- les dossiers du plugin sur le serveur n'ont pas de dépôt git : travailler dans un clone, y recopier les fichiers.

## Publier une version

1. Monter `PLUGIN_COMPLEMENTS_VERSION` et écrire la section du `CHANGELOG.md`, même numéro sur les deux branches.
2. Pousser, attendre la CI verte, publier la release (`complements-x.y.z_glpi11` et `_glpi12`).
