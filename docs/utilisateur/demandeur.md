---
title: Ajouter un demandeur
parent: Guide utilisateur
nav_order: 1
---

# Ajouter un demandeur

La personne n'existe pas encore dans GLPI ? Le bouton **Ajouter**, à côté de **Demandeur**, crée son compte et la choisit.

![Le bouton Ajouter, à côté de Demandeur](../images/bouton_ticket.png)

On le trouve dans un **nouveau ticket**, dans un **ticket existant** et dans la question **Demandeur** de certains
formulaires.

## La fenêtre

![La fenêtre « Ajouter un demandeur »](../images/fenetre.png)

| Champ | |
|---|---|
| **Entité** | Le client de la personne. Celle du ticket ou du formulaire est proposée. L'entité racine ne l'est jamais : elle doit être un choix. |
| **Nom**, **Prénom**, **Courriel** | Obligatoires. L'identifiant est formé tout seul : `prenom.nom`, sans accent ni espace. |
| **Téléphone** | Facultatif. |
| **Envoyer un mail avec le lien « Choisir mon mot de passe »** | Coché, GLPI envoie à la personne un lien pour choisir elle-même son mot de passe. Décoché, son compte existe et elle peut être demandeur ; elle pourra se connecter plus tard par *Mot de passe oublié*. |

Après **Ajouter**, un message le confirme et la personne est choisie dans *Demandeur* :

- dans un **nouveau ticket**, GLPI recharge la page et le ticket prend l'entité de la personne ;
- dans un **ticket existant**, pensez à **Sauvegarder** le ticket ;
- dans un **formulaire**, la question *Demandeur* est remplie (et l'entité aussi, si le formulaire suit l'entité du
  demandeur).

## Si la personne existe déjà

Une **adresse déjà connue** n'est jamais recréée : la personne est proposée, un clic la choisit. Un **même nom avec une
autre adresse** est proposé aussi ; s'il s'agit de quelqu'un d'autre, *créer quand même un compte* lui donne un
identifiant libre (`marie.dupont2`).

![Une personne du même nom existe déjà](../images/deja_connue.png)

## Messages

| Message | Que faire |
|---|---|
| *Choisissez l'entité de la personne.* | L'entité est obligatoire. |
| *Cette adresse appartient déjà à un compte désactivé, supprimé ou hors de vos entités* | Un administrateur doit réactiver ou partager ce compte. |
| *Le lien ne partira pas…* | L'envoi des mails, ou la notification de GLPI, est coupé : voyez l'administrateur. Le compte peut être créé quand même. |
