<?php

/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * La question « Demandeur » du Catalogue de services se comporte comme le champ Demandeur d'un ticket.
 * -------------------------------------------------------------------------
 * @author    REINERT Joris
 * @license   GPLv3
 * -------------------------------------------------------------------------
 */

use Glpi\Form\AccessControl\FormAccessControlManager;
use Glpi\Form\AccessControl\FormAccessParameters;
use Glpi\Form\Comment;
use Glpi\Form\Destination\AbstractCommonITILFormDestination;
use Glpi\Form\Destination\CommonITILField\EntityField;
use Glpi\Form\Destination\CommonITILField\EntityFieldConfig;
use Glpi\Form\Destination\CommonITILField\EntityFieldStrategy;
use Glpi\Form\Destination\CommonITILField\ITILActorFieldConfig;
use Glpi\Form\Destination\CommonITILField\ITILActorFieldStrategy;
use Glpi\Form\Destination\CommonITILField\RequesterField;
use Glpi\Form\Destination\CommonITILField\RequesterFieldConfig;
use Glpi\Form\Destination\FormDestination;
use Glpi\Form\Form;
use Glpi\Form\Question;
use Glpi\Form\QuestionType\QuestionTypeEmail;
use Glpi\Form\QuestionType\QuestionTypeItem;
use Glpi\Form\QuestionType\QuestionTypeItemExtraDataConfig;
use Glpi\Form\QuestionType\QuestionTypeRequester;
use Glpi\Form\Section;

/**
 * Tout le côté serveur du plugin. Il ne remplace rien dans GLPI : il lit la configuration native du formulaire et
 * réutilise les fonctions du formulaire de ticket (liste des acteurs, entité du demandeur). Les réponses envoyées
 * restent celles des questions natives, et c'est GLPI qui crée le ticket.
 *
 * L'adresse mail d'un demandeur absent de GLPI passe par une question native de type Email, reliée aux demandeurs
 * de la destination : GLPI en fait lui-même un demandeur « mail direct ». L'interrupteur « Autoriser les adresses
 * mail » de l'éditeur crée ou supprime cette question et la relie ou la détache.
 */
class PluginComplementsRequester
{
    /** Journal du plugin : files/_log/complements.log */
    public const LOG_FILE = 'complements';

    /** Question Email créée par l'interrupteur de l'éditeur. */
    public const EMAIL_QUESTION_NAME = 'E-mail du demandeur';
    public const EMAIL_QUESTION_DESCRIPTION = '<p>Ne pas supprimer : question gérée par le plugin « Compléments ». '
        . 'Elle reçoit l’adresse mail tapée dans la question Demandeur et n’est jamais affichée. Pour la retirer, '
        . 'décocher « E-mails » dans les types autorisés de la question Demandeur.</p>';

    /**
     * Options cochées sur les questions Demandeur (e-mails, liste par entité, bouton « Ajouter ») et, avec les e-mails,
     * leur choix « Obligatoire ». GLPI refuserait un demandeur saisi seulement par son adresse si sa case
     * « Obligatoire » était cochée : le plugin la garde décochée et mémorise ici le choix de l'éditeur, qu'il applique
     * lui-même sur la page (« un demandeur ou une adresse »).
     */
    public const TABLE = 'glpi_plugin_complements_requesters';

    /** Table du plugin sous son ancien nom (formrequester), reprise à l'installation. */
    public const OLD_TABLE = 'glpi_plugin_formrequester_requesters';

    /** Options d'une question Demandeur : colonne => réglage général qui l'autorise. */
    private const OPTIONS = [
        'use_email'  => 'form_email',
        'use_entity' => 'form_entity',
        'use_create' => 'requester_form',
    ];

    /** Nombre maximal de lignes que le navigateur peut écrire dans le journal par session (anti-inondation). */
    private const MAX_BROWSER_LOGS = 50;

    /** Modifications faites par le plugin lui-même : ses crochets sur les questions ne s'en mêlent pas. */
    private static bool $internal_change = false;

    // ------------------------------------------------------------------------------------------------------------
    // Points d'accès AJAX
    // ------------------------------------------------------------------------------------------------------------

    /**
     * Exécute un point d'accès AJAX et renvoie son résultat en JSON. Une erreur est écrite dans le journal du plugin
     * et renvoyée avec son code HTTP, jamais comme une page d'erreur HTML.
     *
     * @param callable(): array $handler
     */
    public static function respond(string $endpoint, callable $handler): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        Html::header_nocache();

        try {
            echo json_encode($handler(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable $e) {
            $status = in_array($e->getCode(), [400, 403, 404, 409], true) ? (int) $e->getCode() : 500;
            self::log($status === 500 ? 'error' : 'warning', "$endpoint : " . $e->getMessage(), [
                'http'      => $status,
                'exception' => get_class($e),
                'where'     => basename($e->getFile()) . ':' . $e->getLine(),
                'request'   => self::requestSummary(),
                'trace'     => $status === 500 ? self::shortTrace($e) : null,
            ]);
            http_response_code($status);
            echo json_encode([
                'error' => $status === 500 ? 'Erreur interne, voir files/_log/complements.log' : $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }

    /**
     * Formulaire que l'utilisateur connecté a le droit de remplir (même règle que la page du formulaire).
     *
     * @param array<string, mixed> $url_parameters paramètres de l'adresse de la page (jeton d'accès direct…)
     */
    public static function getAnswerableForm(int $forms_id, array $url_parameters = []): Form
    {
        $form = self::loadForm($forms_id);

        // Un administrateur des formulaires y accède toujours (aperçu), comme dans GLPI.
        if (Session::haveRight(Form::$rightname, READ)) {
            return $form;
        }

        $parameters = new FormAccessParameters(
            session_info: Session::getCurrentSessionInfo(),
            url_parameters: array_filter($url_parameters, 'is_string'),
        );
        if (!FormAccessControlManager::getInstance()->canAnswerForm($form, $parameters)) {
            throw new RuntimeException("Accès refusé au formulaire $forms_id", 403);
        }

        return $form;
    }

    /**
     * Formulaire que l'utilisateur connecté a le droit de modifier (éditeur).
     */
    public static function getEditableForm(int $forms_id): Form
    {
        $form = self::loadForm($forms_id);
        if (!$form->can($form->getID(), UPDATE)) {
            throw new RuntimeException("Modification du formulaire $forms_id refusée", 403);
        }

        return $form;
    }

    // ------------------------------------------------------------------------------------------------------------
    // Page du formulaire
    // ------------------------------------------------------------------------------------------------------------

    /**
     * Questions du formulaire que le plugin pilote sur la page :
     *  - requester : la question « Demandeur » qui alimente les demandeurs de la destination ;
     *  - entity    : la question « Entité » qui donne l'entité du ticket ;
     *  - email     : la question « Email » reliée aux demandeurs ; le plugin la masque et y range l'adresse tapée
     *                dans « Demandeur ».
     * Une fonction est désactivée si la question est ambiguë (plusieurs candidates) ; c'est signalé dans le journal.
     *
     * @return array<string, mixed>
     */
    public static function getMapping(Form $form): array
    {
        $analysis = self::analyse($form);
        $warnings = $analysis['warnings'];

        $requesters = [];
        $entities   = [];
        foreach ($analysis['destinations'] as $destination) {
            $requesters += $destination['requesters'];
            $entities   += $destination['entities'];
        }

        $requester = self::single($requesters, 'Demandeur', $warnings);
        $options   = $requester !== null ? self::getOptions((int) $requester->getID()) : null;
        if ($options === null) {
            // Aucune option cochée sur la question Demandeur : le plugin ne fait rien sur ce formulaire.
            $requester = null;
        }
        $email  = null;
        $entity = null;
        if ($requester !== null) {
            $emails = self::activeEmails($analysis, $requester);
            $email  = self::single($emails, 'Email reliées aux demandeurs', $warnings);
            $entity = $options['use_entity'] ? self::single($entities, 'Entité', $warnings) : null;
        }

        $mapping = [
            'requester'           => null,
            'multiple'            => false,
            'requester_mandatory' => false,
            'required'            => false,
            'custom_list'         => false,
            'create'              => false,
            'create_question'     => null,
            'create_entity'       => null,
            'entity_mode'         => false,
            'entity'              => null,
            'email'               => null,
            'email_pattern'       => substr(Toolbox::ACTOR_EMAIL_VALIDATION_REGEX, 1, -2),
        ];

        if ($requester !== null) {
            $type = $requester->getQuestionType();
            $mapping['requester']           = (int) $requester->getID();
            $mapping['multiple']            = $type instanceof QuestionTypeRequester && $type->isMultipleActors($requester);
            $mapping['requester_mandatory'] = (bool) ($requester->fields['is_mandatory'] ?? false);
            // Avec les adresses mail, l'obligation (« un demandeur ou une adresse ») est appliquée par le plugin.
            $mapping['required']            = $email !== null
                ? self::intendedMandatory($requester)
                : $mapping['requester_mandatory'];
            $mapping['entity_mode']         = (bool) $options['use_entity'];
            $mapping['entity']              = $entity !== null ? (int) $entity->getID() : null;
            $mapping['email']               = $email !== null ? (int) $email->getID() : null;
            // Bouton « Ajouter » seul : la liste reste celle de GLPI.
            $mapping['custom_list']         = $options['use_entity'] || $email !== null;
            $mapping['create']              = $options['use_create'] && PluginComplementsNewrequester::hasRight();
            // Entité proposée dans la fenêtre « Ajouter » : celle où ira le ticket (réponse à la question Entité, ou entité
            // fixée par la destination). GLPI ne garde comme demandeur qu'une personne habilitée dans cette entité.
            if ($mapping['create']) {
                $mapping['create_question'] = count($entities) === 1 ? (int) reset($entities)->getID() : null;
                foreach ($analysis['destinations'] as $destination) {
                    $mapping['create_entity'] ??= $destination['entities_id'];
                }
            }

            if ($email !== null) {
                array_push($warnings, ...self::emailProblems($requester, $email));
            }
        }

        self::logWarningsOnce($form, $warnings);

        return $mapping;
    }

    /**
     * Feuille de style de la page du formulaire : la question E-mail gérée par le plugin est masquée dès l'affichage
     * (sans attendre le script, qui sinon la ferait apparaître puis disparaître).
     */
    public static function getRendererCss(Form $form): string
    {
        $mapping = self::getMapping($form);
        $hidden  = $mapping['email'] !== null ? [$mapping['email']] : [];

        // Adresses mail coupées dans les réglages : la question reste là pour plus tard, vide et toujours masquée.
        if (!PluginComplementsConfig::isOn('form_email')) {
            $analysis = self::analyse($form);
            foreach ($analysis['questions'] as $question) {
                $row = self::getRow((int) $question->getID());
                if ($row !== null && $row['use_email']) {
                    array_push($hidden, ...array_keys(self::linkedEmails($analysis, $question)));
                }
            }
        }
        if ($hidden === []) {
            return "/* complements : rien à masquer */\n";
        }

        $selectors = array_map(
            static fn(int $id): string => "[data-glpi-form-renderer-id=\"$id\"][data-glpi-form-renderer-question]",
            array_values(array_unique(array_map('intval', $hidden)))
        );

        return "/* complements : question E-mail gérée par la case « E-mails » */\n"
            . implode(",\n", $selectors) . " { display: none !important; }\n";
    }

    /**
     * Demandeurs possibles, ceux du champ Demandeur d'un ticket : même fonction de GLPI (Dropdown::getDropdownActors),
     * donc mêmes droits, groupes « demandeur » et filtre d'entité — les utilisateurs ayant un profil récursif sur une
     * entité parente en font partie, comme dans le ticket. Le filtre couvre l'entité choisie et ses sous-entités (voir
     * entityScope) ; sans entité choisie : toutes les entités actives, comme un ticket encore sans demandeur.
     *
     * @return array{results: array<int, mixed>, more: bool}
     */
    public static function searchRequesters(Form $form, int $question_id, int $entities_id, string $text, int $page): array
    {
        global $CFG_GLPI;

        $question = self::findQuestion($form, static fn(Question $q): bool => (int) $q->getID() === $question_id);
        $type = $question?->getQuestionType();
        if (!$type instanceof QuestionTypeRequester) {
            throw new RuntimeException("La question $question_id n'est pas une question Demandeur de ce formulaire", 400);
        }

        $returned_itemtypes = [];
        if ($type->isTypeEnabled($question, User::class)) {
            $returned_itemtypes[] = 'User';
        }
        if ($type->isTypeEnabled($question, Group::class)) {
            $returned_itemtypes[] = 'Group';
        }
        if ($returned_itemtypes === []) {
            return ['results' => [], 'more' => false];
        }

        $page_limit = max(1, (int) ($CFG_GLPI['dropdown_max'] ?? 100));
        $post = [
            'actortype'          => 'requester',
            'users_right'        => 'all',
            'itemtype'           => Ticket::class,
            'items_id'           => -1,
            'entity_restrict'    => json_encode(self::entityScope($entities_id)),
            'searchText'         => $text,
            'returned_itemtypes' => $returned_itemtypes,
            'page'               => max(1, $page),
            'page_limit'         => $page_limit,
        ];
        // Jeton exigé par la fonction du ticket ; il est créé ici, après le contrôle d'accès au formulaire, comme le
        // gabarit du ticket le crée à l'affichage.
        $post['_idor_token'] = Session::getNewIDORToken(Ticket::class, ['users_right' => 'all']);

        $actors = Dropdown::getDropdownActors($post, false);
        if (!is_array($actors)) {
            throw new RuntimeException('Recherche des acteurs refusée par GLPI (jeton IDOR)');
        }

        // Identifiants au format de la question Demandeur : users_id-12, groups_id-3.
        $results = [];
        foreach ($actors['results'] ?? [] as $entry) {
            if (isset($entry['children']) && is_array($entry['children'])) {
                $children = [];
                foreach ($entry['children'] as $child) {
                    if (($child['itemtype'] ?? '') === 'Group' && isset($child['items_id'])) {
                        $children[] = [
                            'id'    => 'groups_id-' . (int) $child['items_id'],
                            'text'  => (string) ($child['text'] ?? ''),
                            'title' => (string) ($child['title'] ?? $child['text'] ?? ''),
                        ];
                    }
                }
                if ($children !== []) {
                    $results[] = ['text' => (string) ($entry['text'] ?? ''), 'children' => $children];
                }
            } elseif (($entry['itemtype'] ?? '') === 'User' && isset($entry['items_id'])) {
                $results[] = [
                    'id'    => 'users_id-' . (int) $entry['items_id'],
                    'text'  => (string) ($entry['text'] ?? ''),
                    'title' => (string) ($entry['title'] ?? $entry['text'] ?? ''),
                ];
            }
        }

        return [
            'results' => $results,
            'more'    => count($actors['results'] ?? []) >= $page_limit,
        ];
    }

    /**
     * Entités où chercher les demandeurs : l'entité choisie et ses sous-entités. Une entité parente couvre donc tout ce
     * qu'elle contient : « Root entity » proposée par défaut dans la question Entité laisse trouver tout le monde, puis
     * choisir un demandeur sélectionne son entité. -1 : toutes les entités actives (aucune entité choisie, ou entité
     * qui les contient toutes, sans envoyer leur longue liste).
     *
     * @return int|array<int, int>
     */
    private static function entityScope(int $entities_id): int|array
    {
        if ($entities_id < 0) {
            return -1;
        }

        $scope  = array_values(array_map('intval', getSonsOf(Entity::getTable(), $entities_id)));
        $active = array_map('intval', $_SESSION['glpiactiveentities'] ?? []);
        if ($active !== [] && array_diff($active, $scope) === []) {
            return -1;
        }

        return $scope;
    }

    /**
     * Entité à donner au ticket pour ces demandeurs : la règle du formulaire de ticket (Ticket::showForm). Les entités
     * communes aux demandeurs parmi les entités actives ; l'entité déjà choisie si elle en fait partie, sinon la
     * première.
     *
     * @param array<int|string> $users_ids
     *
     * @return array{entities_id: int|null, name: string}
     */
    public static function getEntityForRequesters(array $users_ids, int $current): array
    {
        $users_ids = array_values(array_filter(array_map('intval', $users_ids), static fn(int $id): bool => $id > 0));
        if ($users_ids === []) {
            return ['entities_id' => null, 'name' => ''];
        }

        $entities = array_map('intval', (new Ticket())->getEntitiesForRequesters(['_users_id_requester' => $users_ids]));
        if ($entities === []) {
            return ['entities_id' => null, 'name' => ''];
        }

        $entities_id = in_array($current, $entities, true) ? $current : (int) current($entities);

        return [
            'entities_id' => $entities_id,
            'name'        => (string) Dropdown::getDropdownName('glpi_entities', $entities_id),
        ];
    }

    // ------------------------------------------------------------------------------------------------------------
    // Éditeur du formulaire : interrupteur « Autoriser les adresses mail »
    // ------------------------------------------------------------------------------------------------------------

    /**
     * État de chaque question Demandeur enregistrée, pour l'interrupteur de l'éditeur ; et, pour l'option « Liste par
     * entité », la question Entité qu'elle suivrait (entity_question).
     *
     * @return array{questions: array<string, mixed>, email_uuids: array<int, string>, entity_question: array{usable: bool, reason: string}, features: array<string, bool>}
     */
    public static function getEditorStatus(Form $form): array
    {
        $analysis    = self::analyse($form);
        $questions   = [];
        $email_uuids = [];
        $entity      = self::entityQuestionState($analysis);

        foreach ($analysis['questions'] as $question) {
            if (!$question->getQuestionType() instanceof QuestionTypeRequester) {
                continue;
            }

            $emails = self::activeEmails($analysis, $question);
            $email  = $emails === [] ? null : reset($emails);
            $used   = false;
            foreach ($analysis['destinations'] as $destination) {
                $used = $used || isset($destination['requesters'][(int) $question->getID()]);
            }

            $problems = $email !== null ? self::emailProblems($question, $email, true) : [];
            if ($email !== null && !self::hasTable()) {
                // Plugin mis à jour sans réinstallation : « Obligatoire » ne peut pas être mémorisé.
                $problems[] = 'Plugin à mettre à jour : Configuration → Plugins → Mettre à jour. Sans cela, votre choix '
                    . '« Obligatoire » ne peut pas être enregistré.';
                self::logWarningsOnce($form, ['table ' . self::TABLE . ' absente ou ancienne : mettre le plugin à jour']);
            }
            if (count($emails) > 1) {
                $problems[] = 'Plusieurs questions E-mail sont reliées aux demandeurs : supprimez celles en trop, une '
                    . 'seule suffit.';
            }

            // Adresses mail coupées dans les réglages : la question E-mail garde son étiquette « Ne pas supprimer ».
            $row = self::getRow((int) $question->getID());
            $kept = $row !== null && $row['use_email'] ? self::linkedEmails($analysis, $question) : [];
            foreach ($emails + $kept as $linked) {
                $email_uuids[] = (string) $linked->fields['uuid'];
            }

            $options = self::getOptions((int) $question->getID());
            $questions[(string) $question->fields['uuid']] = [
                'id'                  => (int) $question->getID(),
                'entity_mode'         => (bool) ($options['use_entity'] ?? false),
                'create'              => (bool) ($options['use_create'] ?? false),
                'installed'           => self::hasTable(),
                'requester_mandatory' => (bool) $question->fields['is_mandatory'],
                // Case « Obligatoire » à afficher : le choix mémorisé par le plugin quand les adresses sont autorisées.
                'mandatory'           => $email !== null ? self::intendedMandatory($question) : (bool) $question->fields['is_mandatory'],
                'used'                => $used,
                'email'               => $email === null ? null : [
                    'id'        => (int) $email->getID(),
                    'uuid'      => (string) $email->fields['uuid'],
                    'name'      => (string) $email->fields['name'],
                    'mandatory' => (bool) $email->fields['is_mandatory'],
                ],
                'problems'            => $problems,
            ];
        }

        return [
            'questions'       => $questions,
            'email_uuids'     => array_values(array_unique($email_uuids)),
            'entity_question' => $entity,
            'features'        => [
                'email'  => self::isAllowed('use_email'),
                'entity' => self::isAllowed('use_entity'),
                'create' => self::isAllowed('use_create'),
            ],
        ];
    }

    /**
     * L'option « Liste par entité » a-t-elle une question Entité à suivre ? Celle dont la destination tire l'entité du
     * ticket, lue comme sur la page du formulaire (getMapping). Sinon l'option est sans effet : la raison est affichée
     * dans l'éditeur, qui grise l'interrupteur.
     *
     * @return array{usable: bool, reason: string}
     */
    private static function entityQuestionState(array $analysis): array
    {
        $used = [];
        foreach ($analysis['destinations'] as $destination) {
            $used += $destination['entities'];
        }
        if (count($used) === 1) {
            return ['usable' => true, 'reason' => ''];
        }

        if (count($used) > 1) {
            $reason = 'Sans effet ici : plusieurs questions Entité donnent l\'entité du ticket, le plugin ne sait pas '
                . 'laquelle suivre. Gardez-en une seule, ou choisissez-la dans Destinations → Entité (« Réponse à une '
                . 'question spécifique »).';
        } elseif (array_filter($analysis['questions'], static fn(Question $q): bool => self::isEntityQuestion($q)) !== []) {
            $reason = 'Sans effet ici : le ticket ne prend pas son entité dans la question Entité. Dans Destinations → '
                . 'Entité, choisissez « Réponse à la dernière question « Entité » » ou « Réponse à une question '
                . 'spécifique ».';
        } else {
            $reason = 'Sans effet ici : ce formulaire n\'a pas de question Entité, la liste n\'a rien à suivre. Ajoutez '
                . 'une question Élément → Objet GLPI → Entité, enregistrez, et l\'option se débloque.';
        }

        return ['usable' => false, 'reason' => $reason];
    }

    /**
     * Case « Obligatoire » d'une question Demandeur qui accepte les adresses mail : enregistrée aussitôt par le plugin
     * (« un demandeur ou une adresse »). La case native de GLPI reste décochée.
     */
    public static function setMandatory(Form $form, string $requester_uuid, bool $mandatory): void
    {
        $requester = self::findRequesterByUuid($form, $requester_uuid);
        $options   = self::getOptions((int) $requester->getID());
        if ($options === null || !$options['use_email']) {
            throw new RuntimeException('La case « E-mails » n\'est pas cochée sur cette question.', 409);
        }

        self::saveOptions((int) $requester->getID(), ['is_mandatory' => $mandatory]);
        if ($requester->fields['is_mandatory']) {
            self::updateQuestion($requester, ['is_mandatory' => 0]);
        }

        self::log('info', sprintf(
            'formulaire %d : question Demandeur %d, « Obligatoire » (un demandeur ou une adresse) : %s',
            $form->getID(),
            $requester->getID(),
            $mandatory ? 'oui' : 'non'
        ));
    }

    /**
     * Option « Liste par entité, comme dans un ticket » : la liste Demandeur est limitée à l'entité choisie (et à ses
     * sous-entités) et choisir un demandeur remplit la question Entité. Simple réglage du plugin : le formulaire n'est
     * pas modifié. Refusée sans question Entité à suivre ; la désactiver reste toujours possible.
     */
    public static function setEntityMode(Form $form, string $requester_uuid, bool $enabled): void
    {
        $requester = self::findRequesterByUuid($form, $requester_uuid);
        self::checkAllowed('use_entity');
        if ($enabled) {
            $entity = self::entityQuestionState(self::analyse($form));
            if (!$entity['usable']) {
                throw new RuntimeException($entity['reason'], 409);
            }
        }
        self::saveOptions((int) $requester->getID(), ['use_entity' => $enabled]);

        self::log('info', sprintf(
            'formulaire %d : liste par entité %s sur la question Demandeur %d',
            $form->getID(),
            $enabled ? 'activée' : 'désactivée',
            $requester->getID()
        ));
    }

    /**
     * Option « Bouton « Ajouter » un demandeur » : le bouton de création d'une personne, à côté de la question. Simple
     * réglage du plugin ; sur la page, il n'est montré qu'aux profils qui ont le droit « Ajouter un demandeur ».
     */
    public static function setCreateButton(Form $form, string $requester_uuid, bool $enabled): void
    {
        $requester = self::findRequesterByUuid($form, $requester_uuid);
        self::checkAllowed('use_create');
        self::saveOptions((int) $requester->getID(), ['use_create' => $enabled]);

        self::log('info', sprintf(
            'formulaire %d : bouton « Ajouter » %s sur la question Demandeur %d',
            $form->getID(),
            $enabled ? 'activé' : 'désactivé',
            $requester->getID()
        ));
    }

    /**
     * Case « E-mails » cochée : la question Email est créée (ou réutilisée si elle existe déjà), facultative, reliée
     * aux demandeurs de chaque destination. Le choix « Obligatoire » de la question Demandeur est mémorisé par le
     * plugin et sa case native décochée (sinon GLPI refuserait une adresse seule). Tout ou rien (transaction).
     */
    public static function enableEmail(Form $form, string $requester_uuid): void
    {
        global $DB;

        $requester = self::findRequesterByUuid($form, $requester_uuid);
        self::checkAllowed('use_email');
        $analysis  = self::analyse($form);
        $emails    = self::linkedEmails($analysis, $requester);
        $email     = $emails === [] ? null : reset($emails);
        $created   = false;
        $mandatory = self::intendedMandatory($requester);

        $DB->beginTransaction();
        try {
            if ($email === null) {
                $email   = self::createEmailQuestion($requester);
                $created = true;
            } elseif ($email->fields['is_mandatory']) {
                self::updateQuestion($email, ['is_mandatory' => 0]);
            }

            self::storeMandatory((int) $requester->getID(), $mandatory);
            if ($requester->fields['is_mandatory']) {
                self::updateQuestion($requester, ['is_mandatory' => 0]);
            }

            // Destinations qui utilisent déjà cette question Demandeur ; si aucune ne l'utilise (réglage par défaut :
            // la personne qui remplit le formulaire), toutes les destinations passent à Demandeur + Email.
            $using = array_filter(
                $analysis['destinations'],
                static fn(array $destination): bool => isset($destination['requesters'][(int) $requester->getID()])
            );
            foreach ($using !== [] ? $using : $analysis['destinations'] as $destination) {
                self::linkEmailToRequesters(
                    $form,
                    $destination['item'],
                    (int) $requester->getID(),
                    (int) $email->getID(),
                    isset($destination['requesters'][(int) $requester->getID()])
                );
            }

            $DB->commit();
        } catch (Throwable $e) {
            $DB->rollBack();
            throw $e;
        }

        self::log('info', sprintf(
            'formulaire %d : adresses mail autorisées sur la question Demandeur %d (question Email %d %s, obligatoire : %s)',
            $form->getID(),
            $requester->getID(),
            $email->getID(),
            $created ? 'créée' : 'existante',
            $mandatory ? 'oui' : 'non'
        ));
    }

    /**
     * Case « E-mails » décochée : la question Email est détachée des demandeurs et supprimée, et la question
     * Demandeur retrouve dans GLPI le choix « Obligatoire » mémorisé par le plugin (fonctionnement normal d'un
     * formulaire). Refusé si une condition d'affichage ou de validation utilise la question Email. Tout ou rien.
     */
    public static function disableEmail(Form $form, string $requester_uuid): void
    {
        global $DB;

        $requester = self::findRequesterByUuid($form, $requester_uuid);
        self::checkAllowed('use_email');
        $analysis  = self::analyse($form);
        $mandatory = self::intendedMandatory($requester);
        $emails    = self::activeEmails($analysis, $requester);

        foreach ($emails as $email) {
            if (self::isUsedInConditions($form, (string) $email->fields['uuid'])) {
                throw new RuntimeException(sprintf(
                    'La question « %s » est utilisée dans une condition du formulaire : retirez d\'abord la condition.',
                    $email->fields['name']
                ), 409);
            }
        }

        $DB->beginTransaction();
        try {
            foreach ($analysis['destinations'] as $destination) {
                self::unlinkFromRequesters($form, $destination['item'], array_keys($emails));
            }

            foreach ($emails as $email) {
                $deleted = self::internally(static fn() => (new Question())->delete(['id' => $email->getID()], true));
                if (!$deleted) {
                    throw new RuntimeException('Suppression de la question Email ' . $email->getID() . ' refusée par GLPI');
                }
            }

            if ((bool) $requester->fields['is_mandatory'] !== $mandatory) {
                self::updateQuestion($requester, ['is_mandatory' => (int) $mandatory]);
            }
            self::forgetMandatory((int) $requester->getID());

            $DB->commit();
        } catch (Throwable $e) {
            $DB->rollBack();
            throw $e;
        }

        self::log('info', sprintf(
            'formulaire %d : adresses mail retirées de la question Demandeur %d (question(s) Email %s supprimée(s), '
                . 'obligatoire rendu à GLPI : %s)',
            $form->getID(),
            $requester->getID(),
            implode(', ', array_keys($emails)) ?: 'aucune',
            $mandatory ? 'oui' : 'non'
        ));
    }

    // ------------------------------------------------------------------------------------------------------------
    // Réglages généraux (Configuration → Générale → Compléments)
    // ------------------------------------------------------------------------------------------------------------

    /** Option autorisée par les réglages généraux ? */
    private static function isAllowed(string $option): bool
    {
        return $option === 'use_create'
            ? PluginComplementsConfig::isShown('requester', 'form')
            : PluginComplementsConfig::isOn(self::OPTIONS[$option]);
    }

    private static function checkAllowed(string $option): void
    {
        if (!self::isAllowed($option)) {
            throw new RuntimeException(
                'Option désactivée dans les réglages (Configuration → Générale → Compléments).',
                409
            );
        }
    }

    /**
     * Nombre de formulaires qui utilisent chaque option (page de réglages).
     *
     * @return array{email: int, entity: int, create: int}
     */
    public static function countOptions(): array
    {
        global $DB;

        $forms = ['email' => [], 'entity' => [], 'create' => []];
        if (self::hasTable()) {
            foreach (
                $DB->request([
                    'SELECT'     => [self::TABLE . '.*', Section::getTable() . '.forms_forms_id'],
                    'FROM'       => self::TABLE,
                    'INNER JOIN' => [
                        Question::getTable() => [
                            'ON' => [Question::getTable() => 'id', self::TABLE => 'forms_questions_id'],
                        ],
                        Section::getTable()  => [
                            'ON' => [Section::getTable() => 'id', Question::getTable() => 'forms_sections_id'],
                        ],
                    ],
                ]) as $row
            ) {
                foreach (array_keys($forms) as $option) {
                    if ($row['use_' . $option]) {
                        $forms[$option][(int) $row['forms_forms_id']] = true;
                    }
                }
            }
        }

        return array_map('count', $forms);
    }

    /**
     * « Adresses mail » coupé dans les réglages : les questions Demandeur concernées retrouvent dans GLPI leur
     * « Obligatoire ». Leur option reste notée, pour le jour où le réglage est rallumé.
     */
    public static function suspendEmails(): void
    {
        foreach (self::emailRows() as $row) {
            $question = Question::getById((int) $row['forms_questions_id']);
            if ($question instanceof Question && (bool) $question->fields['is_mandatory'] !== (bool) $row['is_mandatory']) {
                self::updateQuestion($question, ['is_mandatory' => (int) $row['is_mandatory']]);
            }
        }
        self::log('info', 'adresses mail coupées dans les réglages');
    }

    /**
     * « Adresses mail » rallumé : le plugin reprend « Obligatoire » à son compte (choix fait entre-temps compris) et les
     * questions E-mail redeviennent facultatives.
     */
    public static function resumeEmails(): void
    {
        foreach (self::emailRows() as $row) {
            $question = Question::getById((int) $row['forms_questions_id']);
            if (!$question instanceof Question) {
                continue;
            }
            $mandatory = (bool) $question->fields['is_mandatory'];
            self::saveOptions((int) $question->getID(), ['is_mandatory' => $mandatory]);
            if ($mandatory) {
                self::updateQuestion($question, ['is_mandatory' => 0]);
            }
            foreach (self::linkedEmails(self::analyse($question->getForm()), $question) as $email) {
                if ($email->fields['is_mandatory']) {
                    self::updateQuestion($email, ['is_mandatory' => 0]);
                }
            }
        }
        self::log('info', 'adresses mail rallumées dans les réglages');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function emailRows(): array
    {
        global $DB;

        return self::hasTable()
            ? iterator_to_array($DB->request(['FROM' => self::TABLE, 'WHERE' => ['use_email' => 1]]), false)
            : [];
    }

    // ------------------------------------------------------------------------------------------------------------
    // Choix « Obligatoire » des questions Demandeur qui acceptent les adresses mail
    // ------------------------------------------------------------------------------------------------------------

    /**
     * Crochet « pre_item_update » des questions (enregistrement de l'éditeur) : sur une question Demandeur qui
     * accepte les adresses mail, la case « Obligatoire » envoyée par l'éditeur est mémorisée par le plugin et la case
     * native reste décochée. Un réglage fait à la main (question Email reliée sans passer par la case « E-mails ») est
     * pris en charge de la même façon à son premier enregistrement.
     */
    public static function onQuestionPreUpdate(Question $question): void
    {
        if (self::$internal_change || !array_key_exists('is_mandatory', $question->input)) {
            return;
        }

        // Question E-mail gérée par le plugin (case « E-mails » cochée) : jamais affichée, donc toujours facultative
        // (obligatoire, elle exigerait une adresse même quand un demandeur est choisi dans la liste).
        if ($question->getQuestionType() instanceof QuestionTypeEmail) {
            if ((bool) $question->input['is_mandatory'] && self::isManagedEmail($question)) {
                $question->input['is_mandatory'] = 0;
            }
            return;
        }

        if (!$question->getQuestionType() instanceof QuestionTypeRequester) {
            return;
        }

        // Case « E-mails » pas cochée : formulaire ordinaire, le plugin ne touche à rien.
        if (self::getStoredMandatory((int) $question->getID()) === null) {
            return;
        }

        // Case « E-mails » cochée : la case native reste décochée (sinon GLPI refuserait une adresse seule). Le choix
        // « Obligatoire » est enregistré par le plugin au clic dans l'éditeur (setMandatory) : l'enregistrement du
        // formulaire ne le modifie jamais, même si la page n'a pas encore affiché ce choix.
        $question->input['is_mandatory'] = 0;
    }

    /**
     * Crochet « item_purge » des questions : une question Demandeur supprimée oublie son choix ; une question Email
     * supprimée à la main rend à GLPI le choix « Obligatoire » des questions Demandeur qui n'ont plus d'adresse.
     */
    public static function onQuestionPurge(Question $question): void
    {
        if (self::$internal_change || !self::hasTable()) {
            return;
        }

        $type = (string) ($question->fields['type'] ?? '');
        if ($type === QuestionTypeRequester::class) {
            global $DB;
            $DB->delete(self::TABLE, ['forms_questions_id' => (int) $question->fields['id']]);
            return;
        }
        if ($type !== QuestionTypeEmail::class) {
            return;
        }

        $section = Section::getById((int) ($question->fields['forms_sections_id'] ?? 0));
        if (!$section instanceof Section) {
            return;
        }
        $form     = $section->getForm();
        $analysis = self::analyse($form);
        foreach ($analysis['questions'] as $candidate) {
            if (!$candidate->getQuestionType() instanceof QuestionTypeRequester) {
                continue;
            }
            $stored = self::getStoredMandatory((int) $candidate->getID());
            if ($stored === null || self::linkedEmails($analysis, $candidate) !== []) {
                continue;
            }
            self::restoreMandatory($candidate, $stored, 'question Email ' . $question->fields['id'] . ' supprimée');
        }
    }

    /**
     * Désinstallation : chaque question Demandeur retrouve dans GLPI le choix « Obligatoire » mémorisé.
     */
    public static function restoreAllMandatory(): void
    {
        global $DB;

        // Adresses mail déjà coupées dans les réglages : « Obligatoire » est déjà celui de GLPI.
        if (!$DB->tableExists(self::TABLE) || !PluginComplementsConfig::isOn('form_email')) {
            return;
        }
        foreach ($DB->request(['FROM' => self::TABLE, 'WHERE' => ['use_email' => 1]]) as $row) {
            $question = Question::getById((int) $row['forms_questions_id']);
            if ($question instanceof Question && (bool) $question->fields['is_mandatory'] !== (bool) $row['is_mandatory']) {
                self::updateQuestion($question, ['is_mandatory' => (int) $row['is_mandatory']]);
            }
        }
    }

    /**
     * Questions E-mail créées sous l'ancien nom du plugin : leur description cite le nouveau (réglage, jamais affiché aux
     * utilisateurs).
     */
    public static function renameInDescriptions(): void
    {
        global $DB;

        foreach (
            $DB->request([
                'SELECT' => ['id'],
                'FROM'   => Question::getTable(),
                'WHERE'  => [
                    'type'        => QuestionTypeEmail::class,
                    'name'        => self::EMAIL_QUESTION_NAME,
                    'description' => ['LIKE', '%Options du champ Demandeur%'],
                ],
            ]) as $row
        ) {
            $DB->update(
                Question::getTable(),
                ['description' => self::EMAIL_QUESTION_DESCRIPTION],
                ['id' => (int) $row['id']]
            );
        }
    }

    /** Question Email gérée par le plugin : reliée à une question Demandeur dont la case « E-mails » est cochée ? */
    private static function isManagedEmail(Question $email): bool
    {
        if (!self::hasTable()) {
            return false;
        }
        $analysis = self::analyse($email->getForm());
        foreach ($analysis['questions'] as $question) {
            if (
                $question->getQuestionType() instanceof QuestionTypeRequester
                && self::getStoredMandatory((int) $question->getID()) !== null
                && isset(self::linkedEmails($analysis, $question)[(int) $email->getID()])
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Questions Email gérées par le plugin pour cette question Demandeur : seulement si sa case « E-mails » a été
     * cochée (choix « Obligatoire » mémorisé dans la table du plugin). Une question Email reliée à la main, sans la
     * case, reste une question ordinaire : le plugin n'y touche pas. Case cochée mais question E-mail disparue des
     * demandeurs : la question Demandeur retrouve son « Obligatoire » dans GLPI.
     *
     * @return array<int, Question>
     */
    private static function activeEmails(array $analysis, Question $requester): array
    {
        $stored = self::getStoredMandatory((int) $requester->getID());
        if ($stored === null) {
            return [];
        }

        $emails = self::linkedEmails($analysis, $requester);
        if ($emails === []) {
            // Vérification sur une lecture neuve : GLPI garde en mémoire les questions d'un formulaire déjà chargé
            // (une question tout juste créée n'y figure pas encore), alors que ses destinations sont relues.
            $fresh = Form::getById((int) $requester->getForm()->getID());
            if ($fresh instanceof Form) {
                $emails = self::linkedEmails(self::analyse($fresh), $requester);
            }
        }
        if ($emails === []) {
            self::restoreMandatory($requester, $stored, 'question E-mail plus reliée aux demandeurs');
        }

        return $emails;
    }

    /** La question Demandeur retrouve dans GLPI son choix « Obligatoire » ; le plugin l'oublie. */
    private static function restoreMandatory(Question $requester, bool $stored, string $reason): void
    {
        if ((bool) $requester->fields['is_mandatory'] !== $stored) {
            self::updateQuestion($requester, ['is_mandatory' => (int) $stored]);
        }
        self::forgetMandatory((int) $requester->getID());
        self::log('info', sprintf(
            'formulaire %d : %s, la question Demandeur %d retrouve « Obligatoire » : %s',
            $requester->getForm()->getID(),
            $reason,
            $requester->getID(),
            $stored ? 'oui' : 'non'
        ));
    }

    /** Choix « Obligatoire » de la question Demandeur : celui mémorisé par le plugin, sinon celui de GLPI. */
    private static function intendedMandatory(Question $requester): bool
    {
        return self::getStoredMandatory((int) $requester->getID()) ?? (bool) $requester->fields['is_mandatory'];
    }

    /** Table du plugin présente, avec ses colonnes d'options (sinon : plugin à réinstaller, options inactives). */
    private static function hasTable(): bool
    {
        global $DB;

        return $DB->tableExists(self::TABLE) && $DB->fieldExists(self::TABLE, 'use_create');
    }

    /**
     * Ligne de la question dans la table du plugin, telle qu'enregistrée (réglages généraux ignorés).
     *
     * @return array{use_email: bool, use_entity: bool, use_create: bool, is_mandatory: bool}|null
     */
    private static function getRow(int $question_id): ?array
    {
        global $DB;

        if (!self::hasTable()) {
            return null;
        }
        $row = $DB->request([
            'FROM'  => self::TABLE,
            'WHERE' => ['forms_questions_id' => $question_id],
            'LIMIT' => 1,
        ])->current();
        if (!is_array($row)) {
            return null;
        }

        return [
            'use_email'    => (bool) $row['use_email'],
            'use_entity'   => (bool) $row['use_entity'],
            'use_create'   => (bool) $row['use_create'],
            'is_mandatory' => (bool) $row['is_mandatory'],
        ];
    }

    /**
     * Options en service sur la question Demandeur : cochées sur la question ET autorisées par les réglages généraux. null :
     * aucune, le plugin ne touche pas à cette question.
     *
     * @return array{use_email: bool, use_entity: bool, use_create: bool, is_mandatory: bool}|null
     */
    private static function getOptions(int $question_id): ?array
    {
        $options = self::getRow($question_id);
        if ($options === null) {
            return null;
        }
        $active = false;
        foreach (array_keys(self::OPTIONS) as $option) {
            $options[$option] = $options[$option] && self::isAllowed($option);
            $active = $active || $options[$option];
        }

        return $active ? $options : null;
    }

    /**
     * Enregistre ces options (les autres sont gardées telles quelles) ; plus aucune option : la ligne est supprimée.
     *
     * @param array<string, bool> $changes
     */
    private static function saveOptions(int $question_id, array $changes): void
    {
        global $DB;

        if (!self::hasTable()) {
            throw new RuntimeException(
                'Plugin à réinstaller (Configuration → Plugins → Mettre à jour) : sa table est absente ou ancienne.',
                409
            );
        }
        $row    = self::getRow($question_id);
        $values = array_map('intval', array_merge(
            $row ?? ['use_email' => false, 'use_entity' => false, 'use_create' => false, 'is_mandatory' => false],
            $changes
        ));
        if (array_sum(array_intersect_key($values, self::OPTIONS)) === 0) {
            $DB->delete(self::TABLE, ['forms_questions_id' => $question_id]);
            return;
        }

        $values['date_mod'] = $_SESSION['glpi_currenttime'] ?? date('Y-m-d H:i:s');
        if ($row !== null) {
            $DB->update(self::TABLE, $values, ['forms_questions_id' => $question_id]);
        } else {
            $DB->insert(self::TABLE, ['forms_questions_id' => $question_id] + $values);
        }
    }

    /** Choix « Obligatoire » mémorisé par l'option e-mails, ou null si l'option e-mails n'est pas en service. */
    private static function getStoredMandatory(int $question_id): ?bool
    {
        $options = self::getOptions($question_id);

        return $options !== null && $options['use_email'] ? $options['is_mandatory'] : null;
    }

    /** Option e-mails cochée avec ce choix « Obligatoire » (les autres options sont conservées). */
    private static function storeMandatory(int $question_id, bool $mandatory): void
    {
        self::saveOptions($question_id, ['use_email' => true, 'is_mandatory' => $mandatory]);
    }

    /** Option e-mails décochée (les autres options sont conservées). */
    private static function forgetMandatory(int $question_id): void
    {
        self::saveOptions($question_id, ['use_email' => false, 'is_mandatory' => false]);
    }

    /**
     * @template T
     * @param callable(): T $change
     * @return T
     */
    private static function internally(callable $change): mixed
    {
        $previous = self::$internal_change;
        self::$internal_change = true;
        try {
            return $change();
        } finally {
            self::$internal_change = $previous;
        }
    }

    // ------------------------------------------------------------------------------------------------------------
    // Journal
    // ------------------------------------------------------------------------------------------------------------

    /**
     * Ligne de journal envoyée par le navigateur (erreur JavaScript, appel AJAX en échec…).
     */
    public static function logFromBrowser(string $level, string $message, string $context, string $page): void
    {
        $count = (int) ($_SESSION['plugin_complements_browser_logs'] ?? 0);
        if ($count >= self::MAX_BROWSER_LOGS) {
            return;
        }
        $_SESSION['plugin_complements_browser_logs'] = $count + 1;

        $level = in_array($level, ['error', 'warning', 'info'], true) ? $level : 'error';
        self::log($level, 'navigateur : ' . mb_substr($message, 0, 2000), [
            'page'    => mb_substr($page, 0, 300),
            'context' => mb_substr($context, 0, 4000),
        ]);
    }

    /**
     * Écrit une ligne dans files/_log/complements.log (date et utilisateur ajoutés par GLPI), même si la
     * journalisation générale de GLPI est désactivée.
     *
     * @param array<string, mixed> $context
     */
    public static function log(string $level, string $message, array $context = []): void
    {
        $line = '[' . strtoupper($level) . '] ' . str_replace(["\r", "\n"], ' ', $message);
        $context = array_filter($context, static fn($value): bool => $value !== null && $value !== '' && $value !== []);
        if ($context !== []) {
            $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        Toolbox::logInFile(self::LOG_FILE, $line . "\n", true);
    }

    // ------------------------------------------------------------------------------------------------------------
    // Outils internes
    // ------------------------------------------------------------------------------------------------------------

    private static function loadForm(int $forms_id): Form
    {
        $form = Form::getById($forms_id);
        if (!$form instanceof Form) {
            throw new RuntimeException("Formulaire $forms_id introuvable", 404);
        }

        return $form;
    }

    /**
     * Lecture de la configuration native du formulaire : ses questions et, pour chaque destination ticket,
     * changement ou problème, les questions Demandeur, Email (demandeurs) et Entité qu'elle utilise, ou l'entité du
     * ticket quand elle est déjà connue (entities_id).
     *
     * @return array{
     *     questions: array<int, Question>,
     *     destinations: array<int, array{item: FormDestination, requesters: array<int, Question>, emails: array<int, Question>, entities: array<int, Question>, entities_id: int|null}>,
     *     warnings: array<int, string>
     * }
     */
    private static function analyse(Form $form): array
    {
        $questions = [];
        foreach ($form->getQuestions() as $question) {
            $questions[(int) $question->getID()] = $question;
        }

        $destinations = [];
        $warnings     = [];
        foreach ($form->getDestinations() as $destination) {
            if (!$destination->getConcreteDestinationItem() instanceof AbstractCommonITILFormDestination) {
                continue;
            }

            $entry = ['item' => $destination, 'requesters' => [], 'emails' => [], 'entities' => [], 'entities_id' => null];
            try {
                $config = $destination->getConfig();

                $requester_config = (new RequesterField())->getConfig($form, $config);
                if ($requester_config instanceof ITILActorFieldConfig) {
                    $strategies = $requester_config->getStrategies();
                    if (in_array(ITILActorFieldStrategy::SPECIFIC_ANSWERS, $strategies, true)) {
                        foreach ($requester_config->getSpecificQuestionIds() ?? [] as $question_id) {
                            $question = $questions[(int) $question_id] ?? null;
                            if ($question?->getQuestionType() instanceof QuestionTypeRequester) {
                                $entry['requesters'][(int) $question_id] = $question;
                            } elseif ($question?->getQuestionType() instanceof QuestionTypeEmail) {
                                $entry['emails'][(int) $question_id] = $question;
                            }
                        }
                    }
                    if (in_array(ITILActorFieldStrategy::LAST_VALID_ANSWER, $strategies, true)) {
                        foreach ($questions as $question_id => $question) {
                            if ($question->getQuestionType() instanceof QuestionTypeRequester) {
                                $entry['requesters'][$question_id] = $question;
                            }
                        }
                    }
                }

                $entity_config = (new EntityField())->getConfig($form, $config);
                if ($entity_config instanceof EntityFieldConfig) {
                    $strategy = $entity_config->getStrategy();
                    if ($strategy === EntityFieldStrategy::SPECIFIC_ANSWER) {
                        $question = $questions[(int) $entity_config->getSpecificQuestionId()] ?? null;
                        if ($question !== null && self::isEntityQuestion($question)) {
                            $entry['entities'][(int) $question->getID()] = $question;
                        }
                    } elseif ($strategy === EntityFieldStrategy::LAST_VALID_ANSWER) {
                        foreach ($questions as $question_id => $question) {
                            if (self::isEntityQuestion($question)) {
                                $entry['entities'][$question_id] = $question;
                            }
                        }
                    } elseif ($strategy === EntityFieldStrategy::SPECIFIC_VALUE) {
                        $entry['entities_id'] = $entity_config->getSpecificEntityId();
                    } elseif ($strategy === EntityFieldStrategy::FROM_FORM) {
                        $entry['entities_id'] = (int) $form->fields['entities_id'];
                    } elseif ($strategy === EntityFieldStrategy::FORM_FILLER) {
                        $entry['entities_id'] = (int) Session::getActiveEntity();
                    }
                }
            } catch (Throwable $e) {
                $warnings[] = sprintf(
                    'destination %d illisible (%s : %s)',
                    $destination->getID(),
                    get_class($e),
                    $e->getMessage()
                );
            }

            $destinations[] = $entry;
        }

        return ['questions' => $questions, 'destinations' => $destinations, 'warnings' => $warnings];
    }

    /**
     * Questions Email reliées aux demandeurs d'une destination qui utilise aussi cette question Demandeur.
     *
     * @return array<int, Question>
     */
    private static function linkedEmails(array $analysis, Question $requester): array
    {
        $emails = [];
        foreach ($analysis['destinations'] as $destination) {
            if (isset($destination['requesters'][(int) $requester->getID()])) {
                $emails += $destination['emails'];
            }
        }

        return $emails;
    }

    /**
     * Réglages qui empêcheraient l'envoi du formulaire. Deux rédactions : une pour l'éditeur (à lire par
     * l'administrateur, avec le nom des questions), une pour le journal (avec leurs numéros).
     *
     * @return array<int, string>
     */
    private static function emailProblems(Question $requester, Question $email, bool $for_editor = false): array
    {
        $problems = [];
        if ($requester->fields['is_mandatory']) {
            // Réglage fait à la main : le plugin reprend « Obligatoire » au prochain enregistrement du formulaire.
            $problems[] = $for_editor
                ? 'Cliquez sur « Enregistrer ». Tant que ce n\'est pas fait, un demandeur saisi seulement par son '
                    . 'adresse mail serait refusé. Votre choix « Obligatoire » est conservé.'
                : sprintf(
                    'la question Demandeur %d est obligatoire dans GLPI : une adresse mail seule sera refusée tant que '
                    . 'le formulaire n\'aura pas été enregistré (le plugin reprend alors « Obligatoire » à son compte)',
                    $requester->getID()
                );
        }
        if ($email->fields['is_mandatory']) {
            $problems[] = $for_editor
                ? sprintf(
                    'Cliquez sur « Enregistrer ». Tant que ce n\'est pas fait, la question « %s » reste obligatoire : '
                    . 'une adresse mail serait exigée même avec un demandeur choisi dans la liste.',
                    $email->fields['name']
                )
                : sprintf(
                    'la question Email %d est obligatoire : une adresse mail sera exigée même quand un demandeur est '
                    . 'choisi dans la liste ; enregistrer le formulaire la rend facultative',
                    $email->getID()
                );
        }

        return $problems;
    }

    private static function createEmailQuestion(Question $requester): Question
    {
        global $DB;

        // Placée en fin de section : elle n'est jamais affichée sur la page du formulaire.
        $section_id = (int) $requester->fields['forms_sections_id'];
        $rank = -1;
        foreach ([Question::getTable(), Comment::getTable()] as $table) {
            foreach ($DB->request(['SELECT' => ['vertical_rank'], 'FROM' => $table, 'WHERE' => ['forms_sections_id' => $section_id]]) as $row) {
                $rank = max($rank, (int) $row['vertical_rank']);
            }
        }

        $question = new Question();
        $id = $question->add([
            'forms_sections_id' => $section_id,
            'name'              => self::EMAIL_QUESTION_NAME,
            'description'       => self::EMAIL_QUESTION_DESCRIPTION,
            'type'              => QuestionTypeEmail::class,
            'is_mandatory'      => 0,
            'vertical_rank'     => $rank + 1,
        ]);
        if (!$id || !$question->getFromDB($id)) {
            throw new RuntimeException('Création de la question Email refusée par GLPI');
        }

        return $question;
    }

    /** @param array<string, mixed> $fields */
    private static function updateQuestion(Question $question, array $fields): void
    {
        $updated = self::internally(static fn() => (new Question())->update(['id' => $question->getID()] + $fields));
        if (!$updated) {
            throw new RuntimeException('Modification de la question ' . $question->getID() . ' refusée par GLPI');
        }
    }

    /**
     * Ajoute la question Email aux demandeurs de la destination (« Réponse à des questions spécifiques »), à côté de
     * la question Demandeur. Si la destination n'utilisait pas encore la question Demandeur (réglage par défaut : la
     * personne qui remplit le formulaire), ses demandeurs deviennent les réponses à Demandeur et Email.
     */
    private static function linkEmailToRequesters(
        Form $form,
        FormDestination $destination,
        int $requester_id,
        int $email_id,
        bool $requester_already_used
    ): void {
        $config  = $destination->getConfig();
        $current = (new RequesterField())->getConfig($form, $config);
        if (!$current instanceof ITILActorFieldConfig) {
            throw new RuntimeException('Configuration des demandeurs illisible pour la destination ' . $destination->getID());
        }

        $strategies = $requester_already_used ? $current->getStrategies() : [];
        // « Dernière réponse » ne garde qu'une réponse : il faut les questions spécifiques pour avoir les deux.
        $strategies = array_values(array_filter(
            $strategies,
            static fn(ITILActorFieldStrategy $strategy): bool => $strategy !== ITILActorFieldStrategy::LAST_VALID_ANSWER
        ));
        if (!in_array(ITILActorFieldStrategy::SPECIFIC_ANSWERS, $strategies, true)) {
            $strategies[] = ITILActorFieldStrategy::SPECIFIC_ANSWERS;
        }

        $question_ids = $requester_already_used ? array_map('intval', $current->getSpecificQuestionIds() ?? []) : [];
        $question_ids = array_values(array_unique(array_merge($question_ids, [$requester_id, $email_id])));

        self::saveRequesterConfig($destination, $config, new RequesterFieldConfig(
            strategies: $strategies,
            specific_itilactors_ids: $current->getSpecificITILActorsIds() ?? [],
            specific_question_ids: $question_ids,
        ));
    }

    /** @param array<int, int> $email_ids */
    private static function unlinkFromRequesters(Form $form, FormDestination $destination, array $email_ids): void
    {
        $config  = $destination->getConfig();
        $current = (new RequesterField())->getConfig($form, $config);
        if (!$current instanceof ITILActorFieldConfig) {
            return;
        }

        $question_ids = array_map('intval', $current->getSpecificQuestionIds() ?? []);
        $remaining    = array_values(array_diff($question_ids, array_map('intval', $email_ids)));
        if ($remaining === $question_ids) {
            return;
        }

        self::saveRequesterConfig($destination, $config, new RequesterFieldConfig(
            strategies: $current->getStrategies(),
            specific_itilactors_ids: $current->getSpecificITILActorsIds() ?? [],
            specific_question_ids: $remaining,
        ));
    }

    /**
     * Enregistre la configuration des demandeurs d'une destination. La configuration est déjà au format stocké :
     * elle passe par le chemin natif de l'import (« _from_import »), qui n'y applique pas la conversion des
     * formulaires HTML de l'éditeur.
     *
     * @param array<string, mixed> $config configuration complète de la destination
     */
    private static function saveRequesterConfig(FormDestination $destination, array $config, RequesterFieldConfig $requester_config): void
    {
        $config[RequesterField::getKey()] = $requester_config->jsonSerialize();

        $updated = (new FormDestination())->update([
            'id'           => $destination->getID(),
            'config'       => $config,
            '_from_import' => true,
        ]);
        if (!$updated) {
            throw new RuntimeException('Enregistrement de la destination ' . $destination->getID() . ' refusé par GLPI');
        }
    }

    /**
     * La question (par son uuid) sert-elle dans une condition d'affichage ou de validation du formulaire ?
     */
    private static function isUsedInConditions(Form $form, string $uuid): bool
    {
        global $DB;

        if ($uuid === '') {
            return false;
        }
        $like = ['LIKE', '%' . $uuid . '%'];

        $sections_ids = [];
        foreach ($DB->request(['SELECT' => ['id'], 'FROM' => Section::getTable(), 'WHERE' => ['forms_forms_id' => $form->getID()]]) as $row) {
            $sections_ids[] = (int) $row['id'];
        }

        $checks = [
            [Form::getTable(), ['id' => $form->getID(), 'submit_button_conditions' => $like]],
            [Section::getTable(), ['forms_forms_id' => $form->getID(), 'conditions' => $like]],
            [FormDestination::getTable(), ['forms_forms_id' => $form->getID(), 'conditions' => $like]],
        ];
        if ($sections_ids !== []) {
            $checks[] = [Question::getTable(), ['forms_sections_id' => $sections_ids, 'conditions' => $like]];
            $checks[] = [Question::getTable(), ['forms_sections_id' => $sections_ids, 'validation_conditions' => $like]];
            $checks[] = [Comment::getTable(), ['forms_sections_id' => $sections_ids, 'conditions' => $like]];
        }

        foreach ($checks as [$table, $where]) {
            if (count($DB->request(['SELECT' => ['id'], 'FROM' => $table, 'WHERE' => $where, 'LIMIT' => 1])) > 0) {
                return true;
            }
        }

        return false;
    }

    private static function findRequesterByUuid(Form $form, string $uuid): Question
    {
        $question = self::findQuestion(
            $form,
            static fn(Question $q): bool => $uuid !== '' && (string) $q->fields['uuid'] === $uuid
        );
        if (!$question?->getQuestionType() instanceof QuestionTypeRequester) {
            throw new RuntimeException('Question Demandeur introuvable : enregistrez d\'abord le formulaire.', 404);
        }

        return $question;
    }

    /** @param callable(Question): bool $match */
    private static function findQuestion(Form $form, callable $match): ?Question
    {
        foreach ($form->getQuestions() as $question) {
            if ($match($question)) {
                return $question;
            }
        }

        return null;
    }

    private static function isEntityQuestion(Question $question): bool
    {
        if (!$question->getQuestionType() instanceof QuestionTypeItem) {
            return false;
        }
        $config = $question->getExtraDataConfig();

        return $config instanceof QuestionTypeItemExtraDataConfig && $config->getItemtype() === Entity::class;
    }

    /**
     * La seule question candidate, ou null s'il n'y en a aucune ou plusieurs (signalé dans $warnings).
     *
     * @param array<int, Question> $candidates
     * @param array<int, string>   $warnings
     */
    private static function single(array $candidates, string $label, array &$warnings): ?Question
    {
        if (count($candidates) > 1) {
            $warnings[] = sprintf(
                'plusieurs questions %s (%s) : fonction désactivée pour ce formulaire',
                $label,
                implode(', ', array_keys($candidates))
            );
            return null;
        }

        return $candidates === [] ? null : reset($candidates);
    }

    /**
     * Incohérences de réglage d'un formulaire : écrites une seule fois par session, pas à chaque affichage.
     *
     * @param array<int, string> $warnings
     */
    private static function logWarningsOnce(Form $form, array $warnings): void
    {
        if ($warnings === []) {
            return;
        }
        $key = 'plugin_complements_warned_' . (int) $form->getID() . '_' . md5(implode('|', $warnings));
        if (!empty($_SESSION[$key])) {
            return;
        }
        $_SESSION[$key] = true;
        foreach ($warnings as $warning) {
            self::log('warning', sprintf('formulaire %d : %s', $form->getID(), $warning));
        }
    }

    /** @return array<string, mixed> */
    private static function requestSummary(): array
    {
        $summary = [];
        foreach (array_merge($_GET, $_POST) as $key => $value) {
            if (in_array($key, ['_glpi_csrf_token', '_idor_token', 'url_parameters'], true)) {
                continue;
            }
            $summary[$key] = is_scalar($value) ? mb_substr((string) $value, 0, 200) : '[' . gettype($value) . ']';
        }

        return $summary;
    }

    /** @return array<int, string> */
    private static function shortTrace(Throwable $e): array
    {
        $lines = [];
        foreach (array_slice($e->getTrace(), 0, 8) as $frame) {
            $lines[] = sprintf(
                '%s%s%s() %s:%s',
                $frame['class'] ?? '',
                $frame['type'] ?? '',
                $frame['function'] ?? '?',
                isset($frame['file']) ? basename($frame['file']) : '',
                $frame['line'] ?? ''
            );
        }

        return $lines;
    }
}
