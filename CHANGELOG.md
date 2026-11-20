# Journal des changements

## 1.0.0 — 2026-11-20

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

## 1.1.0 — 2026-11-06

### Republication du 08/11/2026 (même numéro de version)

Copier les fichiers suffit : pas de « Mettre à jour » à lancer.

- Le lien du plugin (Configuration → Plugins) mène à sa documentation (il était vide).
- **Documentation** : https://glpi-jcd.github.io/formrequester/ (guides utilisateur, administrateur et développeur).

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
