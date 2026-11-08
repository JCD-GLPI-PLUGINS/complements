---
title: Documentation développeur
nav_order: 4
has_children: true
permalink: /developpeur/
---

# Documentation développeur

Pour qui reprend le code du plugin. Clé technique : `formrequester` (dossier, table) ; nom affiché : « Options du
champ Demandeur (Catalogue de services) ».

| Page | Contenu |
|---|---|
| [Architecture](architecture.md) | Fichiers, crochets, appels AJAX, parcours d'une page de formulaire (schéma), données |
| [Tests et CI](tests.md) | Ce que vérifie la CI, publier une version |

## Deux branches, deux versions de GLPI

| Branche | GLPI | Version | Particularités |
|---|---|---|---|
| `GLPI_11` | 11.0.x | 1.0.x (bêta) | Branche par défaut ; ce site est publié depuis son dossier `docs/`. Les appels AJAX passent par jQuery : GLPI y ajoute lui-même le jeton CSRF. |
| `GLPI_12` | 12.0.x | 1.1.x (bêta) | Pas de jeton CSRF (contrôle d'origine du noyau), API des formulaires de GLPI 12. |

Toute correction se fait sur les **deux** branches. Pendant la bêta, une correction peut être republiée sous le même
numéro : la release et son tag sont refaits sur le nouveau commit.
