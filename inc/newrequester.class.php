<?php

/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * Bouton « Ajouter » un demandeur : la fenêtre et la création du compte.
 * -------------------------------------------------------------------------
 * @author    REINERT Joris
 * @license   GPLv3
 * -------------------------------------------------------------------------
 */

use Glpi\Event;
use Glpi\Exception\ForgetPasswordException;

/**
 * Le compte est créé par la fonction native de GLPI (User::add) : mêmes règles d'attribution des droits, même profil par
 * défaut, même historique. Le mot de passe n'est jamais connu du technicien : la personne le choisit elle-même par le
 * lien de GLPI (« Password Initialization »), si l'envoi est coché.
 */
class PluginComplementsNewrequester
{
    /** Nombre de personnes proposées quand le compte semble déjà exister. */
    private const MAX_MATCHES = 5;

    public static function hasRight(): bool
    {
        return (bool) Session::haveRight(PluginComplementsProfile::RIGHT_REQUESTER, CREATE);
    }

    /** Fonction allumée (au moins à un endroit) et droit du profil : sinon, refus. */
    public static function checkAccess(): void
    {
        $shown = PluginComplementsConfig::isShown('requester', 'new')
            || PluginComplementsConfig::isShown('requester', 'existing')
            || PluginComplementsConfig::isShown('requester', 'form');
        if (!$shown || !self::hasRight()) {
            throw new RuntimeException('Vous n\'avez pas le droit d\'ajouter un demandeur.', 403);
        }
    }

    /**
     * Pourquoi GLPI n'enverrait pas le lien « Choisir mon mot de passe », ou '' s'il peut partir.
     */
    public static function linkProblem(): string
    {
        global $CFG_GLPI;

        if (empty($CFG_GLPI['use_notifications']) || empty($CFG_GLPI['notifications_mailing'])) {
            return 'Le lien ne partira pas : l\'envoi des mails est coupé dans GLPI (Configuration → Notifications).';
        }
        $active = countElementsInTable(Notification::getTable(), [
            'itemtype'  => User::class,
            'event'     => 'passwordinit',
            'is_active' => 1,
        ]);
        if ($active === 0) {
            return 'Le lien ne partira pas : la notification « Password Initialization » est désactivée '
                . '(Configuration → Notifications).';
        }

        return '';
    }

    // ------------------------------------------------------------------------------------------------------------
    // Fenêtre
    // ------------------------------------------------------------------------------------------------------------

    /**
     * Contenu de la fenêtre. Entité proposée : celle du ticket ou du formulaire, sauf l'entité racine (elle doit être un
     * choix : un compte posé sur la racine n'appartient à aucun client).
     */
    public static function showForm(int $entities_id): void
    {
        $only_root = array_map('intval', array_values($_SESSION['glpiactiveentities'] ?? [])) === [0];
        if ($entities_id === 0 && !$only_root) {
            $entities_id = -1;
        }
        if ($entities_id > 0 && !Session::haveAccessToEntity($entities_id)) {
            $entities_id = -1;
        }
        if ($only_root) {
            $entities_id = 0;
        }

        echo "<form class='complements-new-requester' novalidate autocomplete='off'>";
        echo "<div class='alert alert-danger d-none' role='alert' data-complements-error></div>";
        echo "<div class='alert alert-info d-none' role='alert' data-complements-matches></div>";

        echo "<div class='row g-3'>";
        echo "<div class='col-12'>" . self::label('Entité', true);
        Entity::dropdown([
            'name'    => 'entities_id',
            'value'   => $entities_id,
            'toadd'   => $only_root ? [] : [-1 => Dropdown::EMPTY_VALUE],
            'width'   => '100%',
            'addicon' => false,
            'comments' => false,
        ]);
        echo '</div>';
        self::field('lastname', 'Nom', 'text', true, 'off');
        self::field('firstname', 'Prénom', 'text', true, 'off');
        self::field('email', 'Courriel', 'email', true, 'off');
        self::field('phone', 'Téléphone', 'tel', false, 'off');

        if (PluginComplementsConfig::isOn('requester_link')) {
            $problem = self::linkProblem();
            echo "<div class='col-12'><label class='form-check mb-0'>";
            echo "<input class='form-check-input' type='checkbox' name='send_link' value='1'" . ($problem !== '' ? ' disabled' : '') . '>';
            echo "<span class='form-check-label'>Envoyer un mail avec le lien « Choisir mon mot de passe »</span></label>";
            if ($problem !== '') {
                echo "<div class='form-text'>" . htmlescape($problem) . '</div>';
            }
            echo '</div>';
        }
        echo '</div>';

        echo "<div class='d-flex justify-content-end gap-2 mt-4'>";
        echo "<button type='button' class='btn btn-outline-secondary' data-bs-dismiss='modal'>" . __s('Cancel') . '</button>';
        echo "<button type='submit' class='btn btn-primary'><i class='ti ti-user-plus me-1' aria-hidden='true'></i>Ajouter</button>";
        echo '</div>';
        echo '</form>';
    }

    private static function label(string $text, bool $required, string $for = ''): string
    {
        return "<label class='form-label'" . ($for !== '' ? " for='" . htmlescape($for) . "'" : '') . '>' . htmlescape($text)
            . ($required ? " <span class='text-danger'>*</span>" : '') . '</label>';
    }

    private static function field(string $name, string $label, string $type, bool $required, string $autocomplete): void
    {
        $id = 'complements_new_' . $name;
        echo "<div class='col-12 col-md-6'>" . self::label($label, $required, $id);
        echo "<input class='form-control' type='$type' id='$id' name='$name' maxlength='255' autocomplete='$autocomplete'"
            . ($required ? ' required' : '') . '>';
        echo '</div>';
    }

    // ------------------------------------------------------------------------------------------------------------
    // Création
    // ------------------------------------------------------------------------------------------------------------

    /**
     * Crée le compte, ou propose les personnes déjà connues.
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    public static function submit(array $input): array
    {
        self::checkAccess();

        $entities_id = filter_var($input['entities_id'] ?? '', FILTER_VALIDATE_INT);
        $lastname    = self::clean($input['lastname'] ?? '');
        $firstname   = self::clean($input['firstname'] ?? '');
        $email       = self::clean($input['email'] ?? '');
        $phone       = self::clean($input['phone'] ?? '');
        $force       = !empty($input['force']);
        $send_link   = !empty($input['send_link']) && PluginComplementsConfig::isOn('requester_link');

        if ($entities_id === false || $entities_id < 0) {
            throw new RuntimeException('Choisissez l\'entité de la personne.', 400);
        }
        if (!Session::haveAccessToEntity($entities_id)) {
            throw new RuntimeException('Vous n\'avez pas accès à cette entité.', 403);
        }
        if ($lastname === '' || $firstname === '' || $email === '') {
            throw new RuntimeException('Remplissez le nom, le prénom et le courriel.', 400);
        }
        if (!NotificationMailing::isUserAddressValid($email)) {
            throw new RuntimeException('Cette adresse mail n\'est pas valide.', 400);
        }

        // Adresse déjà utilisée : la personne est proposée, jamais recréée (deux comptes pour une adresse, et GLPI ne
        // saurait plus à qui envoyer le lien).
        $by_email = self::findByEmail($email);
        if ($by_email['visible'] !== []) {
            return [
                'status'     => 'exists',
                'message'    => 'Cette adresse est déjà celle d\'une personne dans GLPI :',
                'users'      => array_map(self::payload(...), $by_email['visible']),
                'can_create' => false,
            ];
        }
        if ($by_email['hidden']) {
            throw new RuntimeException(
                'Cette adresse appartient déjà à un compte désactivé, supprimé ou hors de vos entités : voyez un administrateur.',
                409
            );
        }
        if (!$force) {
            $by_name = self::findByName($lastname, $firstname);
            if ($by_name !== []) {
                return [
                    'status'     => 'exists',
                    'message'    => 'Une personne de ce nom existe déjà, avec une autre adresse :',
                    'users'      => array_map(self::payload(...), $by_name),
                    'can_create' => true,
                ];
            }
        }

        $login = self::freeLogin($firstname, $lastname, $email);
        $user  = new User();
        $id    = $user->add([
            'name'          => $login,
            'realname'      => $lastname,
            'firstname'     => $firstname,
            'phone'         => $phone,
            'is_active'     => 1,
            '_useremails'   => [-1 => $email],
            '_entities_id'  => $entities_id,
            // Comme avant dans RT : valable aussi pour les sous-entités. Jamais depuis la racine, où le compte
            // apparaîtrait chez tous les clients.
            '_is_recursive' => $entities_id > 0 ? 1 : 0,
        ]);
        if (!$id || !$user->getFromDB($id)) {
            throw new RuntimeException('GLPI a refusé la création du compte : ' . self::nativeMessages(), 409);
        }

        self::ensureEntity((int) $id, $entities_id);
        Event::log($id, 'users', 4, 'setup', sprintf(__('%1$s adds the item %2$s'), $_SESSION['glpiname'] ?? '', $login));
        PluginComplementsRequester::log('info', sprintf('compte %d (%s) créé dans l\'entité %d', $id, $login, $entities_id));

        $message = sprintf('%s a été ajouté.', trim($firstname . ' ' . $lastname));
        $warning = '';
        if ($send_link) {
            $warning = self::sendLink($user, $email);
            if ($warning === '') {
                $message .= ' Le mail « Choisir mon mot de passe » part avec les notifications de GLPI.';
            }
        }

        return [
            'status'  => 'created',
            'message' => $message,
            'warning' => $warning,
            'user'    => self::payload((int) $id),
        ];
    }

    /** Lien natif « Choisir mon mot de passe » ; renvoie la raison si le mail ne part pas. */
    private static function sendLink(User $user, string $email): string
    {
        $problem = self::linkProblem();
        if ($problem !== '') {
            return $problem;
        }
        try {
            // Objet à part : forgetPassword() recharge l'utilisateur d'après son adresse.
            if ((new User())->forgetPassword($email, true)) {
                return '';
            }
        } catch (ForgetPasswordException $e) {
            return 'Le lien n\'a pas pu être envoyé : ' . $e->getMessage();
        }
        PluginComplementsRequester::log('warning', sprintf('compte %d : lien de mot de passe refusé par GLPI', $user->getID()));

        return 'Le lien n\'a pas pu être envoyé : GLPI l\'a refusé (adresse en double ou mot de passe géré ailleurs).';
    }

    /**
     * Comptes qui portent cette adresse : ceux que l'utilisateur peut choisir, et s'il en existe d'autres (désactivés, à
     * la corbeille, hors de ses entités).
     *
     * @return array{visible: array<int, int>, hidden: bool}
     */
    private static function findByEmail(string $email): array
    {
        global $DB;

        $ids = [];
        foreach (
            $DB->request([
                'SELECT'   => ['users_id'],
                'DISTINCT' => true,
                'FROM'     => UserEmail::getTable(),
                'WHERE'    => ['email' => $email],
            ]) as $row
        ) {
            $ids[] = (int) $row['users_id'];
        }
        $visible = self::visible($ids);

        return ['visible' => $visible, 'hidden' => array_diff($ids, $visible) !== []];
    }

    /**
     * @return array<int, int>
     */
    private static function findByName(string $lastname, string $firstname): array
    {
        global $DB;

        $ids = [];
        foreach (
            $DB->request([
                'SELECT' => ['id'],
                'FROM'   => User::getTable(),
                'WHERE'  => ['realname' => $lastname, 'firstname' => $firstname, 'is_deleted' => 0, 'is_active' => 1],
                'LIMIT'  => 50,
            ]) as $row
        ) {
            $ids[] = (int) $row['id'];
        }

        return self::visible($ids);
    }

    /**
     * Parmi ces comptes, ceux qui sont actifs et habilités dans les entités actives de l'utilisateur connecté.
     *
     * @param array<int, int> $ids
     *
     * @return array<int, int>
     */
    private static function visible(array $ids): array
    {
        global $DB;

        if ($ids === []) {
            return [];
        }
        $users   = User::getTable();
        $rights  = Profile_User::getTable();
        $visible = [];
        foreach (
            $DB->request([
                'SELECT'     => ["$users.id"],
                'DISTINCT'   => true,
                'FROM'       => $users,
                'INNER JOIN' => [
                    $rights => ['ON' => [$rights => 'users_id', $users => 'id']],
                ],
                'WHERE'      => [
                    "$users.id"         => $ids,
                    "$users.is_deleted" => 0,
                    "$users.is_active"  => 1,
                ] + getEntitiesRestrictCriteria($rights, '', '', true),
                'LIMIT'      => self::MAX_MATCHES,
            ]) as $row
        ) {
            $visible[] = (int) $row['id'];
        }

        return $visible;
    }

    /**
     * Identifiant prénom.nom, sans accent ni espace, libre : prenom.nom, prenom.nom2…
     */
    private static function freeLogin(string $firstname, string $lastname, string $email): string
    {
        $parts = array_filter([self::ascii($firstname), self::ascii($lastname)], static fn(string $p): bool => $p !== '');
        $base  = implode('.', $parts);
        if ($base === '') {
            $base = self::ascii(strstr($email, '@', true) ?: $email) ?: 'utilisateur';
        }
        $base  = substr($base, 0, 200);
        $login = $base;
        for ($n = 2; countElementsInTable(User::getTable(), ['name' => $login]) > 0; $n++) {
            $login = $base . $n;
        }

        return $login;
    }

    private static function ascii(string $text): string
    {
        $latin = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text);

        return trim((string) preg_replace('/[^a-z0-9-]+/', '', is_string($latin) ? $latin : strtolower($text)), '-');
    }

    /**
     * Les règles d'attribution de GLPI ont pu donner d'autres droits : la personne a toujours au moins le profil par
     * défaut dans l'entité choisie (sinon elle n'y serait pas proposée comme demandeur).
     */
    private static function ensureEntity(int $users_id, int $entities_id): void
    {
        $ancestors = array_map('intval', getAncestorsOf(Entity::getTable(), $entities_id));
        foreach ((new Profile_User())->find(['users_id' => $users_id]) as $row) {
            $row_entity = (int) $row['entities_id'];
            if ($row_entity === $entities_id || ($row['is_recursive'] && in_array($row_entity, $ancestors, true))) {
                return;
            }
        }

        $profiles_id = (int) Profile::getDefault();
        if ($profiles_id > 0) {
            (new Profile_User())->add([
                'users_id'     => $users_id,
                'profiles_id'  => $profiles_id,
                'entities_id'  => $entities_id,
                'is_recursive' => $entities_id > 0 ? 1 : 0,
            ]);
        }
    }

    /**
     * Ce que le navigateur doit savoir d'une personne pour la choisir (mêmes valeurs que la liste du ticket).
     *
     * @return array{id: int, text: string, title: string, email: string, entity: string}
     */
    private static function payload(int $users_id): array
    {
        $user = new User();
        $user->getFromDB($users_id);
        $text = formatUserName(
            $users_id,
            (string) ($user->fields['name'] ?? ''),
            (string) ($user->fields['realname'] ?? ''),
            (string) ($user->fields['firstname'] ?? '')
        );
        $email    = (string) UserEmail::getDefaultForUser($users_id);
        $entities = array_map('intval', Profile_User::getUserEntities($users_id, false));

        return [
            'id'     => $users_id,
            'text'   => $text,
            'title'  => sprintf(__('%1$s - %2$s'), $text, (string) ($user->fields['name'] ?? '')),
            'email'  => $email,
            'entity' => $entities === [] ? '' : (string) Dropdown::getDropdownName(Entity::getTable(), reset($entities)),
        ];
    }

    private static function clean(mixed $value): string
    {
        return is_string($value) ? mb_substr(trim((string) preg_replace('/\s+/u', ' ', $value)), 0, 255) : '';
    }

    /** Messages laissés par GLPI (compte refusé) : lus ici, pour ne pas ressortir sur une autre page. */
    private static function nativeMessages(): string
    {
        $messages = [];
        foreach ([ERROR, WARNING] as $type) {
            foreach ($_SESSION['MESSAGE_AFTER_REDIRECT'][$type] ?? [] as $message) {
                $messages[] = html_entity_decode(strip_tags((string) $message), ENT_QUOTES, 'UTF-8');
            }
            unset($_SESSION['MESSAGE_AFTER_REDIRECT'][$type]);
        }

        return $messages === [] ? 'raison inconnue.' : implode(' ', $messages);
    }
}
