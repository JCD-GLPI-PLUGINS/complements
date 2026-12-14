# Journal des changements

## 1.1.1 — 2026-12-10

Les réglages du demandeur, du chronomètre et des formulaires sont regroupés en cartes. Les options s’activent avec des cases à cocher.

Copier le dossier de la version prévue pour votre GLPI, puis choisir « Mettre à jour » et « Activer » dans **Configuration → Plugins**.

## 1.1.0 — 2026-11-30

**Le plugin change de nom : formrequester (« Options du champ Demandeur ») devient Compléments.** Il ajoute aux tickets et
aux formulaires ce qui leur manque, une fonction par carte, chacune avec son interrupteur.

- **Bouton « Ajouter » un demandeur** (repris du plugin RT) : dans un nouveau ticket, un ticket existant et, nouveau, dans la
  question *Demandeur* des formulaires (option de la roue dentée).
  - La personne créée est **choisie toute seule** ; l'entité est obligatoire et contrôlée, racine comprise.
  - Une adresse déjà connue est proposée plutôt que recréée ; un homonyme aussi, avec *créer quand même un compte*.
  - Identifiant sans accent ni espace, numéroté s'il est pris.
  - Mail : lien **« Choisir mon mot de passe »** de GLPI à la place du mot de passe en clair.
  - Double-clic, clics répétés ou serveur lent : une seule fenêtre s'ouvre, et le bouton montre qu'il travaille. Un message
    confirme l'ajout et rappelle d'enregistrer le ticket.
- **Chronomètre** (repris du plugin RT) : même place, mêmes réglages. L'affichage n'est plus recalculé cent fois par seconde,
  l'erreur PHP sans boutons est corrigée, et il reste visible quand la recherche générale de GLPI est coupée.
- **Réglages** (Configuration → Générale → Compléments) : chaque fonction s'allume ou se coupe, avec ses endroits d'affichage.
  Une fonction coupée disparaît partout, garde ses réglages, et sa ligne de droits est grisée.
- **Droits** par profil : *Ajouter un demandeur* (Créer), *Chronomètre* (Lecture).
- **Formulaires** : les deux options d'avant (liste par entité, adresses mail) sont inchangées, et peuvent être coupées pour
  tous les formulaires dans les réglages.

Mise à jour depuis formrequester 1.0.0 : **ne pas le désinstaller** ; copier le dossier `complements`, « Installer » puis
« Activer », supprimer ensuite le dossier `formrequester`. Options des formulaires, réglages et droits de RT repris. Avec RT :
passer RT à sa dernière version (1.6.5 ou plus).

---

Versions publiées sous l'ancien nom, *formrequester* :

## formrequester 1.0.0 — 2026-11-20

Licence (20/11/2026) : GNU GPL v3 ou ultérieure, la même pour tous les plugins ; texte complet dans `LICENSE`.

**Numéro commun avec GLPI 11.** La version pour GLPI 12 porte désormais le même numéro que celle pour GLPI 11 : **1.0.0** (elle s'appelait 1.1.0). Seule l'étiquette dit la série : `formrequester-1.0.0_glpi11` et `formrequester-1.0.0_glpi12`.

Depuis la 1.1.0 :

- liens vers la documentation sur le Forgejo de JCD ;
- « Liste par entité » : la liste couvre l'entité choisie **et ses sous-entités** ; une question *Entité* réglée
  par défaut sur l'entité racine (ou une entité parente) ne bloque plus la recherche : on trouve le demandeur, puis
  son entité se remplit. Dans l'éditeur, l'option est grisée quand elle serait sans effet (pas de question *Entité*,
  question que la destination n'utilise pas, ou plusieurs), raison au survol ; déjà activée, elle reste décochable ;
  le serveur refuse aussi de l'activer dans ces cas.

Aucun changement de base. Mise à jour : remplacer le dossier du plugin, puis « Mettre à jour » dans Configuration → Plugins (GLPI le propose, le numéro ayant changé), puis « Activer ».

## formrequester 1.1.0 (ancienne numérotation de GLPI 12) — 2026-11-06

### Republication du 08/11/2026 (même numéro de version)

Copier les fichiers suffit : pas de « Mettre à jour » à lancer.

- Le lien du plugin (Configuration → Plugins) mène à sa documentation (il était vide).
- **Documentation** : https://jcd-glpi-plugins.github.io/complements/ (guides utilisateur, administrateur et développeur).

Première version pour GLPI 12 (12.0.x). La série 1.0.x reste celle de GLPI 11 (branche `GLPI_11`). Version bêta. Nom affiché : « Options du champ Demandeur (Catalogue de services) » (clé `formrequester`).


- Deux options par question Demandeur, décochées par défaut : « Liste par entité, comme dans un ticket » (partie Format)
  et « E-mails » (types autorisés). Aucune option : le plugin ne fait rien sur le formulaire.
- Question « Demandeur » des formulaires du Catalogue de services : liste limitée à l'entité choisie (même liste
  que le champ Demandeur d'un ticket), entité sélectionnée d'après le demandeur (même règle que le ticket),
  adresse mail acceptée pour un demandeur absent de GLPI (rangée dans la question Email reliée aux demandeurs).
- Éditeur du formulaire : case « E-mails » dans les types autorisés de la question Demandeur. Cochée : création
  de la question Email cachée, reliée aux demandeurs des destinations. Décochée : question Email supprimée.
- « Obligatoire » garde son sens avec les e-mails (un demandeur ou une adresse) : choix mémorisé par le plugin
  (table `glpi_plugin_formrequester_requesters`), case native de GLPI gardée décochée, contrôle fait sur la page.
  GLPI retrouve ce choix en décochant « E-mails », en supprimant la question E-mail ou en désinstallant le plugin.
- Réglage qui empêcherait l'envoi signalé dans l'éditeur et dans le journal ; erreur de GLPI sur la question Email
  masquée réaffichée sous « Demandeur ».
- Sans effet hors des questions Demandeur ; adresses mail seulement avec la case « E-mails » ; en cas d'erreur, retour au champ
  natif de GLPI ; question E-mail masquée dès l'affichage (feuille de style dans l'en-tête).
- Case « E-mails » : l'option n'est plus annulée à tort juste après son activation (formulaire relu à neuf après chaque
  action). « Obligatoire » avec les e-mails : enregistré au clic par le plugin, jamais modifié par l'enregistrement du
  formulaire.
- Journal `files/_log/formrequester.log` (erreurs du serveur et du navigateur, actions de la case E-mails), traces
  détaillées dans la console à la demande.
- Une table : `glpi_plugin_formrequester_requesters` (options cochées, choix « Obligatoire »).
