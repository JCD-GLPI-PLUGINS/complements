# Compléments

[![Documentation](https://img.shields.io/badge/documentation-en%20ligne-1f6feb?style=for-the-badge)](https://jcd-glpi-plugins.github.io/complements/) ![GLPI](https://img.shields.io/badge/GLPI-11%20%7C%2012-0e8a16) ![Licence](https://img.shields.io/badge/licence-GPL%20v3%2B-6e7781)

> 📖 **Documentation complète : [lire la documentation](https://jcd-glpi-plugins.github.io/complements/)**
>
> Guide utilisateur pas à pas, guide administrateur et documentation développeur, avec des captures.

*Compléments* est un plugin pour GLPI qui ajoute aux **tickets** et aux **formulaires** ce qui leur manque, au choix : chaque fonction s'allume ou se coupe d'un interrupteur.

![Les réglages du plugin](docs/images/reglages.png)

## Ce que fait le plugin

- **Bouton « Ajouter » un demandeur**, à côté de *Demandeur* dans un nouveau ticket, un ticket existant ou un formulaire : il crée le compte de la personne sans quitter la page et la choisit. Une adresse déjà connue est proposée plutôt que recréée.
- **Lien « Choisir mon mot de passe »** : envoyé par GLPI à la personne, si on le coche. Aucun mot de passe ne circule.
- **Chronomètre** en haut d'un ticket, avec ou sans démarrage automatique, aux couleurs choisies.
- **Formulaires, adresses mail** : dans la question *Demandeur*, l'adresse d'une personne absente de GLPI devient un demandeur par mail.
- **Formulaires, liste par entité** : la question *Demandeur* propose les personnes de l'entité choisie, comme dans un ticket, et le demandeur choisi remplit l'entité.
- **Un réglage par fonction, un droit par profil** : une fonction coupée disparaît partout et garde ses réglages.

*Compléments* remplace **formrequester** (« Options du champ Demandeur »), dont il reprend les réglages des formulaires, et reprend du plugin **RT** son bouton « + Ajouter » et son chronomètre (à partir de RT 1.6.5).

## Versions

| GLPI | Branche | Version du plugin | Téléchargement |
|---|---|---|---|
| 12.0.x | `GLPI_12` | 1.1.0 | `complements-1.1.0_glpi12` (pré-version) |
| 11.0.x | `GLPI_11` | 1.1.0 | `complements-1.1.0_glpi11` (pré-version) |

Prenez la version qui correspond à votre GLPI : une version prévue pour une série de GLPI ne s'installe pas sur une autre.

## Prérequis

- GLPI : la série indiquée dans le tableau des versions, avec la version de PHP qu'elle demande (extension `intl`, déjà demandée par GLPI).
- Avec le plugin RT : RT 1.6.5 ou plus récent.

## Installation

1. Téléchargez l'archive de la version qui correspond à votre GLPI (tableau ci-dessus).
2. Décompressez-la dans le dossier `plugins` de GLPI : le dossier doit s'appeler `complements`.
3. Dans GLPI, ouvrez **Configuration > Plugins**, cliquez sur **Installer**, puis sur **Activer**.

Depuis formrequester, ne le désinstallez pas : suivez le [guide d'installation](https://jcd-glpi-plugins.github.io/complements/administrateur/installation.html).

## Documentation

- [Guide utilisateur](https://jcd-glpi-plugins.github.io/complements/utilisateur/) : ajouter un demandeur, chronomètre, question Demandeur d'un formulaire
- [Guide administrateur](https://jcd-glpi-plugins.github.io/complements/administrateur/) : installation, réglages, droits, formulaires, dépannage
- [Documentation développeur](https://jcd-glpi-plugins.github.io/complements/developpeur/) : architecture, appels AJAX, données, tests
- [Journal des modifications](CHANGELOG.md)

## Licence

Distribué sous licence GNU GPL v3 ou ultérieure. © JCD Groupe — Joris Reinert. Le texte complet est dans le fichier [LICENSE](LICENSE).
