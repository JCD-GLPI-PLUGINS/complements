---
title: Réglages
parent: Guide administrateur
nav_order: 2
---

# Réglages

**Configuration → Générale → Compléments** : une carte par fonction, une case **Activer** sur chacune. Cliquez sur **Sauvegarder**, en bas à droite, pour appliquer les changements.

![Les réglages du plugin](../images/reglages.png)

Une fonction **désactivée** disparaît partout (tickets, formulaires, éditeur, adresses directes) et sa ligne est grisée dans
les [droits](droits.md). Ses réglages sont gardés pour le jour où vous la rallumez.

## Bouton « Ajouter » un demandeur

| Réglage | Effet |
|---|---|
| **Nouveau ticket**, **Ticket existant** | Le bouton à côté du champ *Demandeur*. |
| **Formulaires** | Permet de l'activer sur la question *Demandeur* d'un formulaire ([Réglage d'un formulaire](formulaires.md)). Décoché, il disparaît de tous les formulaires. |
| **Proposer l'envoi du lien « Choisir mon mot de passe »** | Ajoute la case à la fenêtre. Le mail est celui de GLPI : notification *Password Initialization* (Configuration → Notifications), lien valable 24 h par défaut (GLPI 12 : Configuration → Sécurité ; GLPI 11 : Configuration → Générale → Sécurité). Un avertissement s'affiche si l'envoi des mails ou cette notification est coupé. |

Les comptes créés reçoivent le **profil par défaut** de GLPI dans l'entité choisie, sous-entités comprises (sauf sur
l'entité racine). Les règles d'affectation de GLPI s'appliquent comme pour tout nouvel utilisateur.

## Chronomètre

| Réglage | Effet |
|---|---|
| **Nouveau ticket**, **Ticket existant** | Où il s'affiche. |
| **Démarre tout seul** | À l'ouverture du ticket. Décoché, on le lance avec ▶. |
| **Boutons pause et remise à zéro** | Toujours affichés quand il ne démarre pas tout seul. |
| **Couleurs** | Texte et fond, avec un aperçu. |

Le chronomètre se place à côté de la recherche, ou dans l'en-tête du ticket si la recherche générale de GLPI est coupée.

## Formulaires : adresses mail

Autorise la case **E-mails** des questions *Demandeur*. La carte dit combien de formulaires l'utilisent.

Désactivée, l'option disparaît de tous les formulaires ; leur question cachée *E-mail du demandeur* reste en place, vide et
masquée, et « Obligatoire » redevient celui de GLPI. Réactivée, tout revient comme avant.

## Formulaires : liste par entité

Autorise l'option **Liste par entité, comme dans un ticket** des questions *Demandeur*. Désactivée, la liste habituelle de
GLPI revient dans tous les formulaires.
