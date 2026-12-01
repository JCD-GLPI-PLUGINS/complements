---
title: Dépannage
parent: Guide administrateur
nav_order: 5
---

# Dépannage

## Le bouton Ajouter n'apparaît pas

- La fonction est désactivée, ou pas cochée à cet endroit, dans les [réglages](reglages.md).
- Le profil n'a pas le droit **Ajouter un demandeur** ; après l'avoir donné, la personne change de profil ou se
  reconnecte.
- RT est encore en 1.6.4 ou plus ancien : la page de réglages le dit. Mettez RT à jour (dernière version, 1.6.5 ou plus).
- Le champ *Demandeur* est en lecture seule ou masqué par le gabarit du ticket.
- Formulaire : l'option **Bouton « Ajouter » un demandeur** n'est pas cochée sur la question, ou la destination ne prend
  pas ses demandeurs dans cette question.
- Juste après une mise à jour : **Ctrl+F5**, le navigateur garde l'ancien script.

## Le bouton ou le chronomètre a disparu après RT 1.6.5

RT 1.6.5 ne les contient plus : installez et activez **Compléments**, qui reprend leurs réglages et leurs droits.

## Le mail « Choisir mon mot de passe » n'arrive pas

- La page de réglages affiche un avertissement si l'envoi des mails de GLPI ou la notification *Password Initialization*
  est coupé (Configuration → Notifications).
- Il part avec la file des notifications de GLPI (action automatique `queuednotification`) : voyez **Administration →
  File d'attente des notifications**.
- Le lien n'est valable que 24 h par défaut : la personne peut utiliser *Mot de passe oublié* sur la page de connexion.

## La personne ajoutée n'est pas demandeur du ticket

Dans un ticket créé par un formulaire, GLPI ne garde qu'une personne habilitée dans l'entité du ticket : vérifiez que
l'entité choisie dans la fenêtre est bien celle où va le ticket.

## La liste n'est pas limitée à l'entité

- L'option **Liste par entité, comme dans un ticket** n'est pas cochée sur cette question, ou elle est désactivée dans les
  réglages.
- La question *Entité* n'est pas celle que la destination utilise pour l'entité, ou il y en a plusieurs candidates
  (voir [Réglage d'un formulaire](formulaires.md)) ; le journal le signale.

## Une option de la roue dentée est grisée

Elle serait sans effet ; la bulle, au survol, dit pourquoi. Déjà cochée, elle reste décochable. Le serveur refuse aussi
d'activer une liste par entité sans effet.

## La case E-mails ne se coche pas, ou se décoche

- Le formulaire n'était pas enregistré : enregistrez-le, la page se recharge, recochez.
- Une condition du formulaire utilise la question *E-mail du demandeur* : la case ne peut pas être décochée tant
  que la condition existe.

## Le formulaire refuse l'envoi avec une adresse seule

La case « Obligatoire » de GLPI est cochée sur la question *Demandeur* (réglage fait à la main) : recliquez sur
« Obligatoire » dans l'éditeur pour que le plugin reprenne la main. L'éditeur signale ce cas par un panneau ⚠.

## Le champ Demandeur est redevenu celui de GLPI

Le plugin s'est effacé après une erreur (recherche des demandeurs en échec…) : le formulaire reste utilisable, sans
liste par entité ni adresse mail. Regardez le journal.

## Journaux

| Où | Contenu |
|---|---|
| `files/_log/complements.log` | Comptes créés, réglages changés, actions de l'éditeur, erreurs du serveur et du navigateur, incohérences de configuration d'un formulaire (une fois par session). |
| Historique de GLPI (Administration → Journaux) | Chaque compte créé, avec son auteur. |
| Console du navigateur | Messages préfixés `[complements]`. Traces détaillées des formulaires : `localStorage.setItem('complements_debug', '1')`, puis recharger la page. |
