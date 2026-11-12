---
title: Installation et mise à jour
parent: Guide administrateur
nav_order: 1
---

# Installation et mise à jour

## Prérequis

| Composant | GLPI 11 (branche `GLPI_11`) | GLPI 12 (branche `GLPI_12`) |
|---|---|---|
| GLPI | 11.0.x | 12.0.x |
| Version du plugin | 1.0.x (bêta) | 1.1.x (bêta) |
| PHP | 8.2 ou plus | 8.3 ou plus |

Les formulaires du Catalogue de services sont ceux de GLPI 11 et 12 (**Administration → Formulaires**).

## Installer

1. Téléchargez l'archive de la version qui correspond à votre GLPI, depuis les
   [releases du dépôt](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/formrequester/releases) (préversions).
2. Décompressez-la dans le dossier `plugins` de GLPI : le dossier doit s'appeler `formrequester`.
3. **Configuration → Plugins** : **Installer**, puis **Activer** le plugin **Options du champ Demandeur (Catalogue
   de services)**.

L'installation crée une table (`glpi_plugin_formrequester_requesters`). Aucun formulaire n'est modifié : les options
sont décochées partout.

## Mettre à jour

1. Remplacez le dossier `plugins/formrequester` par celui de la nouvelle version.
2. **Configuration → Plugins** : cliquez sur **Mettre à jour** en face du plugin, puis **Activer** si GLPI le demande.

Pendant la bêta, le numéro de version peut rester le même d'une publication à l'autre : copier les fichiers suffit
alors. GLPI ne relit le nom affiché du plugin que lorsque le numéro change.

## Désactiver ou désinstaller

- **Désactivé**, le plugin ne fait plus rien : les formulaires fonctionnent comme sans lui, et la question
  *E-mail du demandeur* qu'il a créée s'affiche comme une question Email ordinaire.
- **Désinstallé**, il rend à chaque question *Demandeur* son choix « Obligatoire », puis supprime sa table. Les
  questions *E-mail du demandeur* restent dans les formulaires, visibles comme des questions Email ordinaires
  toujours reliées aux demandeurs : décochez d'abord la case *E-mails* des formulaires concernés pour les retirer.
