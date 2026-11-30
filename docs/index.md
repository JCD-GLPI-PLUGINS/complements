---
title: Accueil
nav_order: 1
permalink: /
---

# Compléments

*Compléments* est un plugin pour GLPI qui ajoute aux **tickets** et aux **formulaires** ce qui leur manque :

- un bouton **Ajouter** à côté de *Demandeur*, pour créer le compte d'une personne sans quitter la page ;
- un **chronomètre** en haut du ticket ;
- dans la question *Demandeur* des formulaires : les **adresses mail** de personnes absentes de GLPI, et la **liste par
  entité**, comme dans un ticket.

Chaque fonction s'allume ou se coupe d'un interrupteur (**Configuration → Générale → Compléments**). Une fonction coupée
disparaît partout et garde ses réglages.

![Les réglages du plugin](images/reglages.png)

## Par où commencer ?

| Vous êtes… | Lisez | Ce que vous y trouverez |
|---|---|---|
| **Utilisateur** : vous traitez des tickets ou remplissez un formulaire | [Guide utilisateur](utilisateur/index.md) | Ajouter un demandeur, chronomètre, question Demandeur |
| **Administrateur** | [Guide administrateur](administrateur/index.md) | Installation, réglages, droits, formulaires, dépannage |
| **Développeur** : vous reprenez le code | [Documentation développeur](developpeur/index.md) | Architecture, appels AJAX, données, tests |

## D'où viennent ces fonctions

```mermaid
flowchart LR
    A["formrequester 1.0.0<br/>(options de la question Demandeur)"] --> C["Compléments 1.1.0"]
    B["RT 1.6.4<br/>(bouton « + Ajouter », chronomètre)"] --> C
    B --> D["RT 1.6.5<br/>(temps de trajet seulement)"]
```

Les réglages, les droits et les options des formulaires sont repris à l'installation.

## Versions

| GLPI | Version du plugin | Branche |
|---|---|---|
| GLPI 11.0.x | 1.1.0 | `GLPI_11` |
| GLPI 12.0.x | 1.1.0 | `GLPI_12` |

Les écrans sont les mêmes dans les deux versions. Les captures viennent d'une instance de test : **toutes les données
sont fictives**.
