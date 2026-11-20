---
title: Dépannage
parent: Guide administrateur
nav_order: 3
---

# Dépannage

## La liste n'est pas limitée à l'entité

- L'option **Liste par entité, comme dans un ticket** n'est pas cochée sur cette question.
- La question *Entité* n'est pas celle que la destination utilise pour l'entité, ou il y en a plusieurs candidates
  (voir [Réglage d'un formulaire](configuration.md)) ; le journal le signale.

## L'option « Liste par entité » est grisée

Elle serait sans effet ; la bulle, au survol, dit pourquoi :

- le formulaire n'a pas de question *Entité* ;
- la destination du formulaire ne prend pas l'entité dans cette question (par exemple « Depuis le formulaire » ou
  une entité fixe) ;
- plusieurs questions *Entité* pourraient servir.

Déjà cochée, elle reste décochable. Le serveur refuse aussi de l'activer dans ces cas.

## La case E-mails ne se coche pas, ou se décoche

- Le formulaire n'était pas enregistré : enregistrez-le, la page se recharge, recochez.
- Une condition du formulaire utilise la question *E-mail du demandeur* : la case ne peut pas être décochée tant
  que la condition existe.

## Le formulaire refuse l'envoi avec une adresse seule

La case « Obligatoire » de GLPI est cochée sur la question *Demandeur* (réglage fait à la main) : recliquez sur
« Obligatoire » dans l'éditeur pour que le plugin reprenne la main. L'éditeur signale ce cas sous « Obligatoire ».

## Le champ Demandeur est redevenu celui de GLPI

Le plugin s'est effacé après une erreur (recherche des demandeurs en échec…) : le formulaire reste utilisable, sans
liste par entité ni adresse mail. Regardez le journal.

## Journaux

| Où | Contenu |
|---|---|
| `files/_log/formrequester.log` | Erreurs du serveur (avec la requête et la pile d'appels), erreurs remontées par le navigateur (appel en échec, erreur JavaScript), incohérences de configuration d'un formulaire (une fois par session), actions de la case E-mails. |
| Console du navigateur | Messages préfixés `[formrequester]`. Traces détaillées : `localStorage.setItem('formrequester_debug', '1')`, puis recharger la page. |
