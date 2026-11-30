---
title: Réglage d'un formulaire
parent: Guide administrateur
nav_order: 4
---

# Réglage d'un formulaire

## Ce que le plugin attend du formulaire

Il lit la destination du formulaire (onglet **Destinations**) pour savoir quelles questions il pilote :

| Question | Condition |
|---|---|
| **Demandeur** | Une question de type *Demandeur*, reliée aux demandeurs de la destination (« Réponse depuis une question spécifique » ou « Réponse à la dernière question »). |
| **Entité** (pour la liste par entité) | Une question *Élément* de type *Entité*, utilisée par la destination pour l'entité (« Réponse à une question spécifique » ou « Réponse à la dernière question Entité »). |

S'il y a plusieurs questions candidates pour un même rôle, la fonction correspondante est désactivée sur ce
formulaire, et le journal le signale.

## Les trois options

Dans l'éditeur, cliquez sur la question *Demandeur*, puis sur sa roue dentée. Les options sont **décochées par défaut** ;
une option désactivée dans les [réglages](reglages.md) n'apparaît pas.

![La roue dentée de la question Demandeur](../images/roue.png)

| Option | Où | Effet |
|---|---|---|
| **E-mails** | Partie *Types autorisés*, à côté d'*Utilisateurs* et *Groupes* | Une adresse mail peut être tapée pour une personne absente de GLPI. Le formulaire doit être enregistré avant : la page se recharge. |
| **Liste par entité, comme dans un ticket** | Partie *Format* | La liste ne propose que les personnes de l'entité choisie et de ses sous-entités ; choisir un demandeur remplit l'entité. Enregistré aussitôt. |
| **Bouton « Ajouter » un demandeur** | Partie *Format* | Le bouton de création d'une personne, à côté de la question. Enregistré aussitôt. Montré seulement aux profils qui ont le droit *Ajouter un demandeur*. |

Les options se combinent librement. *Liste par entité* et *Bouton « Ajouter »* sont **grisées** quand elles seraient sans
effet (pas de question *Entité*, question que la destination n'utilise pas…) : la raison s'affiche au survol. Déjà
cochées, elles restent décochables.

### Le bouton Ajouter et l'entité du ticket

La fenêtre propose l'entité où ira le ticket : celle de la question *Entité*, ou celle que fixe la destination. GLPI ne
garde comme demandeur d'un ticket de formulaire qu'une personne **habilitée dans l'entité de ce ticket** ; avec *Liste par
entité*, l'entité du formulaire suit la personne ajoutée.

### Ce que fait la case E-mails

- Cochée, elle crée une question **« E-mail du demandeur »** de type Email, facultative, jamais affichée aux
  utilisateurs (repérée dans l'éditeur par *Ne pas supprimer : gérée par « E-mails »*), et la relie aux **demandeurs** des
  destinations (*Demandeur* + cette question). Si aucune destination n'utilisait encore la question *Demandeur*, toutes
  passent à ce réglage.
- Décochée, elle supprime cette question et la retire des demandeurs : le formulaire redevient normal. C'est refusé
  si une condition du formulaire utilise cette question.
- Une question Email déjà reliée à la main aux demandeurs est réutilisée.

## « Obligatoire » avec les e-mails

Coché sur la question *Demandeur*, « Obligatoire » veut dire : **un demandeur ou une adresse mail**. Décoché, rien
n'est exigé (champ vide : GLPI met la personne qui remplit le formulaire comme demandeur).

GLPI refuserait une adresse seule si sa case « Obligatoire » à lui restait cochée. Avec les e-mails, le plugin
mémorise donc le choix dans sa table au moment où la case est cliquée, garde la case de GLPI décochée et fait le
contrôle lui-même sur la page avant l'envoi. En décochant *E-mails*, en supprimant la question E-mail, en désactivant les
adresses mail dans les réglages ou en désinstallant le plugin, GLPI retrouve ce choix.

Un réglage qui empêcherait l'envoi (question E-mail rendue obligatoire, réglage fait à la main pas encore
réenregistré) est signalé dans l'éditeur par un panneau ⚠ et dans le journal.
