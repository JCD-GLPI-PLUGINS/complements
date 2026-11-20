---
title: Accueil
nav_order: 1
permalink: /
---

# Options du champ Demandeur (Catalogue de services)

*formrequester* est un plugin pour GLPI qui fait se comporter la question **Demandeur** des formulaires du
**Catalogue de services** comme le champ Demandeur du formulaire de ticket :

- la liste ne propose que les **personnes de l'entité** choisie dans la question *Entité* ;
- **choisir un demandeur sélectionne son entité** ;
- une **adresse mail** est acceptée pour quelqu'un qui n'existe pas dans GLPI : elle devient un demandeur par mail
  dans le ticket.

Le plugin ne remplace rien : les réponses envoyées sont celles des questions de GLPI, et c'est GLPI qui crée le
ticket. Tout se règle question par question ; **sans option cochée, il ne fait rien**.

![Un formulaire du Catalogue de services, entité choisie](images/formulaire.png)

## Par où commencer ?

| Vous êtes… | Lisez | Ce que vous y trouverez |
|---|---|---|
| **Utilisateur** : vous remplissez un formulaire | [Guide utilisateur](utilisateur/index.md) | Choisir un demandeur, taper une adresse mail |
| **Administrateur** : vous construisez les formulaires | [Guide administrateur](administrateur/index.md) | Installation, réglage d'un formulaire, les deux options, dépannage |
| **Développeur** : vous reprenez le code | [Documentation développeur](developpeur/index.md) | Architecture, appels AJAX, données, tests |

## Le principe, en une image

```mermaid
flowchart LR
    A["Question Entité"] -->|"liste limitée"| B["Question Demandeur"]
    B -->|"demandeur choisi :<br/>son entité"| A
    B -->|"adresse mail tapée"| C["Question E-mail cachée<br/>(reliée aux demandeurs)"]
    B --> D["Ticket créé par GLPI"]
    C --> D
```

## Versions

| GLPI | Version du plugin | Branche |
|---|---|---|
| GLPI 11.0.x | 1.0.0 (bêta) | `GLPI_11` |
| GLPI 12.0.x | 1.0.0 (bêta) | `GLPI_12` |

Le plugin est en **bêta** : les releases sont des préversions. Les écrans sont les mêmes dans les deux versions. Les
captures viennent d'une instance de test : **toutes les données sont fictives**.
