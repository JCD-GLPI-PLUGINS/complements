# Options du champ Demandeur (Catalogue de services)

[![Documentation](https://img.shields.io/badge/documentation-en%20ligne-1f6feb?style=for-the-badge)](docs/index.md) ![GLPI](https://img.shields.io/badge/GLPI-11%20%7C%2012-0e8a16) ![Licence](https://img.shields.io/badge/licence-GPL%20v3-6e7781)

> 📖 **Documentation complète : [lire la documentation](docs/index.md)**
>
> Guide utilisateur pas à pas, guide administrateur et documentation développeur, avec des captures.

*formrequester* est un plugin pour GLPI qui fait se comporter la question **Demandeur** des formulaires du **Catalogue de services** comme le champ Demandeur du formulaire de ticket : liste limitée à l'**entité** choisie, entité remplie d'après le demandeur, et **adresse mail** acceptée pour une personne absente de GLPI. Le plugin ne remplace rien : c'est GLPI qui crée le ticket. Sans option cochée, il ne fait rien.

![Un formulaire du Catalogue de services, entité choisie](docs/images/formulaire.png)

## Ce que fait le plugin

- **Liste par entité, comme dans un ticket** : mêmes utilisateurs et groupes que le champ Demandeur d'un ticket.
- **Le demandeur choisit l'entité** : l'entité se remplit avec la règle du ticket.
- **E-mails** : une adresse tapée devient un demandeur par mail dans le ticket (question E-mail cachée, gérée par le plugin).
- **« Obligatoire » garde son sens** : un demandeur ou une adresse.
- **Réglage question par question** dans l'éditeur, options décochées par défaut ; retour au champ de GLPI en cas d'erreur.
- **Journal** des erreurs du serveur et du navigateur.

## Versions

| GLPI | Branche | Version du plugin | Téléchargement |
|---|---|---|---|
| 12.0.x | [`GLPI_12`](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/formrequester/src/branch/GLPI_12) | 1.1.0 | [formrequester-1.1.0_glpi12](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/formrequester/releases/tag/formrequester-1.1.0_glpi12) (pré-version) |
| 11.0.x | [`GLPI_11`](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/formrequester/src/branch/GLPI_11) | 1.0.0 | [formrequester-1.0.0_glpi11](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/formrequester/releases/tag/formrequester-1.0.0_glpi11) (pré-version) |

Prenez la version qui correspond à votre GLPI : une version prévue pour une série de GLPI ne s'installe pas sur une autre.

## Prérequis

- GLPI : la série indiquée dans le tableau des versions, avec la version de PHP qu'elle demande.
- Version bêta : les releases sont des préversions.

## Installation

1. Téléchargez l'archive de la version qui correspond à votre GLPI (tableau ci-dessus).
2. Décompressez-la dans le dossier `plugins` de GLPI : le dossier doit s'appeler `formrequester`.
3. Dans GLPI, ouvrez **Configuration > Plugins**, cliquez sur **Installer**, puis sur **Activer**.

Pour une mise à jour, les droits et les réglages, suivez le [guide administrateur](docs/administrateur/index.md).

## Documentation

- [Guide utilisateur](docs/utilisateur/index.md) : remplir la question Demandeur
- [Guide administrateur](docs/administrateur/index.md) : installation, réglage d'un formulaire, les deux options, dépannage
- [Documentation développeur](docs/developpeur/index.md) : architecture, appels AJAX, données, tests
- [Journal des modifications](CHANGELOG.md)

## Licence

Distribué sous licence GNU GPL v3. © JCD Groupe — Joris Reinert.
