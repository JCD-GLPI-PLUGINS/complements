---
title: Remplir la question Demandeur
parent: Guide utilisateur
nav_order: 1
---

# Remplir la question Demandeur

![Le formulaire, avec l'entité choisie](../images/formulaire.png)

## La liste suit l'entité

Choisissez d'abord l'**Entité** (le client). La liste **Demandeur** ne propose alors que les utilisateurs et les
groupes de cette entité **et de ses sous-entités**, les mêmes que dans le champ Demandeur d'un ticket (y compris
ceux qui ont un profil récursif sur une entité parente). Sans entité choisie, la liste propose toutes vos entités.
Si le formulaire propose d'avance l'entité racine, tout le monde est trouvé : choisissez le demandeur, son entité se
remplit.

## Le demandeur choisit l'entité

Si vous choisissez le demandeur en premier, l'**Entité** se remplit toute seule, avec la règle du ticket : l'entité
déjà choisie si le demandeur en fait partie, sinon la première de ses entités.

## Une adresse mail pour quelqu'un d'absent de GLPI

Si la personne n'a pas de compte GLPI, **tapez son adresse mail** dans *Demandeur* et validez-la. Le ticket aura
cette adresse comme demandeur par mail : elle recevra les suivis comme un demandeur ordinaire. Une seule adresse
peut être ajoutée ; le message *Une seule adresse mail peut être ajoutée comme demandeur.* le rappelle.

Cette possibilité n'existe que si l'administrateur l'a ouverte pour ce formulaire.

## Champ obligatoire

Si la question est obligatoire (astérisque rouge), il faut un demandeur **ou** une adresse mail : *Choisissez un
demandeur ou saisissez son adresse mail.* Si elle ne l'est pas et que vous la laissez vide, GLPI vous met
vous-même comme demandeur.

## Si quelque chose ne marche pas

En cas d'erreur, le plugin s'efface : la question Demandeur redevient celle de GLPI (sans limite par entité ni
adresse mail), et le formulaire reste utilisable. Prévenez l'administrateur : l'erreur est dans son journal.
