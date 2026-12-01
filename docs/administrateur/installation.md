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
| Version du plugin | 1.1.0 | 1.1.0 |
| PHP | 8.2 ou plus | 8.3 ou plus |
| Plugin RT, s'il est installé | 1.6.5 ou plus | 1.6.5 ou plus |

## Première installation

1. Téléchargez l'archive de la version qui correspond à votre GLPI, depuis les releases du dépôt.
2. Décompressez-la dans le dossier `plugins` de GLPI : le dossier doit s'appeler `complements`.
3. **Configuration → Plugins** : **Installer**, puis **Activer** le plugin **Compléments**.

Sans RT, le profil qui installe reçoit les deux droits ; le bouton est allumé, le chronomètre coupé. Aucun formulaire
n'est modifié.

## Depuis formrequester et RT 1.6.4

*Compléments* remplace **formrequester** et reprend le bouton « + Ajouter » et le chronomètre de **RT**. Dans cet ordre :

1. **Ne désinstallez pas formrequester** (ses réglages seraient perdus) : copiez simplement le dossier `complements` à
   côté.
2. **Configuration → Plugins** : GLPI marque *Options du champ Demandeur* **Remplacé**. Cliquez sur **Installer** puis
   **Activer** en face de **Compléments**.
3. Supprimez le dossier `plugins/formrequester`, puis cliquez sur **Nettoyer** en face de lui si GLPI le propose.
4. Remplacez le dossier `plugins/rt` par celui de la dernière version de RT (1.6.5 ou plus), cliquez sur **Mettre à jour**, puis **Activer**.

Ce qui est repris :

| De | Repris dans Compléments |
|---|---|
| formrequester | Les options de chaque question *Demandeur* (liste par entité, e-mails, « Obligatoire ») : rien à refaire dans les formulaires. |
| RT, réglages | Chronomètre (affiché ou non, démarrage, boutons, couleurs), proposition d'envoi du mail au nouveau demandeur. |
| RT, droits | *Ajout de demandeur* → *Ajouter un demandeur* ; *Affichage du chronomètre* → *Chronomètre* ; profil par profil. |

Entre les étapes 2 et 4, RT 1.6.4 affiche encore son bouton et son chronomètre : ceux de Compléments attendent, il n'y a
jamais de doublon.

Le mail d'identifiants de RT (mot de passe en clair, gabarit *RT Ajout Demandeur*) est remplacé par le lien **Choisir
mon mot de passe** de GLPI. Le gabarit reste dans **Configuration → Notifications** : il ne sert plus, vous pouvez le
supprimer.

## Mettre à jour

1. Remplacez le dossier `plugins/complements` par celui de la nouvelle version.
2. **Configuration → Plugins** : cliquez sur **Mettre à jour** en face du plugin, puis **Activer** si GLPI le demande.

## Désactiver ou désinstaller

- **Désactivé**, le plugin ne fait plus rien : les formulaires fonctionnent comme sans lui, et la question
  *E-mail du demandeur* qu'il a créée s'affiche comme une question Email ordinaire.
- **Désinstallé**, il rend à chaque question *Demandeur* son choix « Obligatoire », puis supprime sa table, ses réglages et
  ses droits. Les questions *E-mail du demandeur* restent dans les formulaires, visibles comme des questions Email
  ordinaires toujours reliées aux demandeurs : décochez d'abord la case *E-mails* des formulaires concernés pour les
  retirer. Les comptes créés par le bouton restent des utilisateurs de GLPI.
