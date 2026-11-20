---
title: Réglage d'un formulaire
parent: Guide administrateur
nav_order: 2
---

# Réglage d'un formulaire

## Ce que le plugin attend du formulaire

Il lit la destination du formulaire (onglet **Destinations**) pour savoir quelles questions il pilote :

| Question | Condition |
|---|---|
| **Demandeur** | Une question de type *Demandeur*, reliée aux demandeurs de la destination (« Réponse à des questions spécifiques » ou « Réponse à la dernière question »). |
| **Entité** (pour la liste par entité) | Une question *Élément* de type *Entité*, utilisée par la destination pour l'entité (« Réponse à une question spécifique » ou « Réponse à la dernière question Entité »). |

S'il y a plusieurs questions candidates pour un même rôle, la fonction correspondante est désactivée sur ce
formulaire, et le journal le signale.

## Les deux options

Dans l'éditeur, cliquez sur la question *Demandeur*, puis sur sa roue dentée. Les deux options sont **décochées par
défaut**.

| Option | Où | Effet |
|---|---|---|
| **Liste par entité, comme dans un ticket** | Partie *Format* | La liste ne propose que les personnes de l'entité choisie et de ses sous-entités ; choisir un demandeur remplit l'entité. Enregistré aussitôt, sans recharger la page. **Grisée** quand elle serait sans effet (pas de question *Entité*, question *Entité* que la destination n'utilise pas, ou plusieurs) : la raison s'affiche au survol. Déjà cochée, elle reste décochable. |
| **E-mails** | Partie *Types autorisés*, à côté d'*Utilisateurs* et *Groupes* (le ⓘ rappelle son rôle) | Une adresse mail peut être tapée pour une personne absente de GLPI. Le formulaire doit être enregistré avant : la page se recharge. |

### Ce que fait la case E-mails

- Cochée, elle crée une question **« E-mail du demandeur »** de type Email, facultative, jamais affichée aux
  utilisateurs (repérée dans l'éditeur par *Gérée par la case E-mails*), et la relie aux **demandeurs** des
  destinations (« Réponse à des questions spécifiques » : *Demandeur* + cette question). Si aucune destination
  n'utilisait encore la question *Demandeur*, toutes passent à ce réglage.
- Décochée, elle supprime cette question et la retire des demandeurs : le formulaire redevient normal. C'est refusé
  si une condition du formulaire utilise cette question.
- Une question Email déjà reliée à la main aux demandeurs est reconnue de la même façon (case cochée).

## « Obligatoire » avec les e-mails

Coché sur la question *Demandeur*, « Obligatoire » veut dire : **un demandeur ou une adresse mail**. Décoché, rien
n'est exigé (champ vide : GLPI met la personne qui remplit le formulaire comme demandeur).

GLPI refuserait une adresse seule si sa case « Obligatoire » à lui restait cochée. Avec les e-mails, le plugin
mémorise donc le choix dans sa table au moment où la case est cliquée, garde la case de GLPI décochée et fait le
contrôle lui-même sur la page avant l'envoi. En décochant *E-mails*, en supprimant la question E-mail ou en
désinstallant le plugin, GLPI retrouve ce choix.

Un réglage qui empêcherait l'envoi (question E-mail rendue obligatoire, réglage fait à la main pas encore
réenregistré) est signalé dans l'éditeur, sous « Obligatoire », et dans le journal.
