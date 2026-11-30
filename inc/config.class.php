<?php

/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * Réglages : Configuration → Générale → onglet Compléments.
 * -------------------------------------------------------------------------
 * @author    REINERT Joris
 * @license   GPLv3
 * -------------------------------------------------------------------------
 */

/**
 * Réglages du plugin, gardés dans la configuration de GLPI (contexte « plugin:complements »).
 *
 * Une fonction = une carte = un interrupteur. Coupée, une fonction disparaît partout (tickets, formulaires, éditeur) et
 * sa ligne de droits est grisée dans les profils ; ses réglages sont gardés pour le jour où elle est rallumée.
 */
class PluginComplementsConfig extends CommonGLPI
{
    public const CONTEXT = 'plugin:complements';

    /** Première version de RT sans le bouton « + Ajouter » ni le chronomètre. */
    public const RT_WITHOUT_EXTRAS = '1.6.5';

    /** Réglages et leur valeur à la première installation. */
    public const DEFAULTS = [
        // Bouton « Ajouter » un demandeur
        'requester_active'   => 1,
        'requester_new'      => 1,
        'requester_existing' => 1,
        'requester_form'     => 1,
        'requester_link'     => 1,
        // Chronomètre
        'chrono_active'      => 0,
        'chrono_new'         => 1,
        'chrono_existing'    => 1,
        'chrono_autostart'   => 1,
        'chrono_buttons'     => 1,
        'chrono_color'       => '#000000',
        'chrono_background'  => '#fec95c',
        // Question Demandeur des formulaires
        'form_email'         => 1,
        'form_entity'        => 1,
    ];

    private const COLORS = ['chrono_color', 'chrono_background'];

    /** @var array<string, mixed>|null */
    private static ?array $values = null;

    public static function getTypeName($nb = 0)
    {
        return 'Compléments';
    }

    public static function getIcon()
    {
        return 'ti ti-puzzle';
    }

    // ------------------------------------------------------------------------------------------------------------
    // Lecture et enregistrement
    // ------------------------------------------------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (self::$values === null) {
            $stored = Config::getConfigurationValues(self::CONTEXT);
            self::$values = array_merge(self::DEFAULTS, array_intersect_key($stored, self::DEFAULTS));
        }

        return self::$values;
    }

    public static function isOn(string $key): bool
    {
        return (bool) (self::all()[$key] ?? false);
    }

    public static function text(string $key): string
    {
        return (string) (self::all()[$key] ?? '');
    }

    /**
     * Fonction allumée à cet endroit ? « requester » ou « chrono », dans « new » (nouveau ticket), « existing » (ticket
     * existant) ou « form » (formulaire).
     */
    public static function isShown(string $feature, string $place): bool
    {
        return self::isOn($feature . '_active') && self::isOn($feature . '_' . $place);
    }

    /**
     * Enregistre les réglages envoyés par la page. Une fonction coupée n'envoie pas ses réglages (champs inactifs) : ils
     * sont gardés tels quels.
     *
     * @param array<string, mixed> $input
     */
    public static function save(array $input): void
    {
        $before = self::all();
        $values = [];
        foreach (self::DEFAULTS as $key => $default) {
            if (!array_key_exists($key, $input)) {
                continue;
            }
            $value = $input[$key];
            if (in_array($key, self::COLORS, true)) {
                if (is_string($value) && preg_match('/^#[0-9a-f]{6}$/i', $value) === 1) {
                    $values[$key] = strtolower($value);
                }
                continue;
            }
            $values[$key] = empty($value) ? 0 : 1;
        }

        // Sans démarrage automatique, il faut les boutons : le chronomètre ne partirait jamais.
        if (isset($values['chrono_autostart']) && !$values['chrono_autostart']) {
            $values['chrono_buttons'] = 1;
        }

        Config::setConfigurationValues(self::CONTEXT, $values);
        self::$values = null;

        // Case « E-mails » des formulaires : GLPI reprend la main sur « Obligatoire » quand elle est coupée, le plugin
        // quand elle est rallumée.
        $email_before = (bool) $before['form_email'];
        $email_after  = self::isOn('form_email');
        if ($email_before && !$email_after) {
            PluginComplementsRequester::suspendEmails();
        } elseif (!$email_before && $email_after) {
            PluginComplementsRequester::resumeEmails();
        }
    }

    // ------------------------------------------------------------------------------------------------------------
    // Plugin RT (Route Time), d'où viennent le bouton et le chronomètre
    // ------------------------------------------------------------------------------------------------------------

    /** Ancienne version de RT active, qui affiche encore elle-même le bouton et le chronomètre ? */
    public static function isOldRtActive(): bool
    {
        return Plugin::isPluginActive('rt')
            && defined('PLUGIN_RT_VERSION')
            && version_compare((string) constant('PLUGIN_RT_VERSION'), self::RT_WITHOUT_EXTRAS, '<');
    }

    // ------------------------------------------------------------------------------------------------------------
    // Page de réglages
    // ------------------------------------------------------------------------------------------------------------

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        if ($item instanceof Config && Session::haveRight('config', UPDATE)) {
            return self::createTabEntry(self::getTypeName(), 0, null, self::getIcon());
        }

        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        if ($item instanceof Config && Session::haveRight('config', UPDATE)) {
            self::showPage();
        }

        return true;
    }

    public static function showPage(): void
    {
        global $CFG_GLPI;

        $usage = PluginComplementsRequester::countOptions();

        echo "<div class='m-2 complements-settings'>";
        echo "<form method='post' action='" . htmlescape($CFG_GLPI['root_doc'] . '/plugins/complements/front/config.form.php') . "'>";

        if (self::isOldRtActive()) {
            echo "<div class='alert alert-info mb-3' role='alert'><i class='ti ti-info-circle me-2'></i>"
                . 'RT affiche encore son propre bouton et son chronomètre : mettez RT à jour en '
                . htmlescape(self::RT_WITHOUT_EXTRAS) . ' pour que ceux de Compléments prennent le relais.</div>';
        }

        echo "<div class='row g-3'>";

        self::card(
            'requester_active',
            'ti ti-user-plus',
            'Bouton « Ajouter » un demandeur',
            'À côté de « Demandeur » : crée le compte d\'une personne sans quitter la page, puis la choisit.',
            'Réservé aux profils qui ont le droit « Ajouter un demandeur » : Administration → Profils → onglet Compléments.',
            static function (): void {
                self::group('Où l\'afficher', [
                    ['requester_new', 'Nouveau ticket', ''],
                    ['requester_existing', 'Ticket existant', ''],
                    ['requester_form', 'Formulaires', 'À activer ensuite sur chaque question Demandeur : roue dentée → « Bouton Ajouter ».'],
                ]);
                self::group('Mot de passe', [
                    ['requester_link', 'Proposer l\'envoi du lien « Choisir mon mot de passe »', 'Mail de GLPI (notification « Password Initialization ») : la personne choisit elle-même son mot de passe.'],
                ]);
                $problem = PluginComplementsNewrequester::linkProblem();
                if ($problem !== '') {
                    self::note('ti ti-alert-triangle text-warning', $problem);
                }
            }
        );

        self::card(
            'chrono_active',
            'ti ti-stopwatch',
            'Chronomètre',
            'En haut de la page d\'un ticket : le temps passé dessus. Il n\'enregistre rien.',
            'Réservé aux profils qui ont le droit « Chronomètre » : Administration → Profils → onglet Compléments.',
            static function (): void {
                self::group('Où l\'afficher', [
                    ['chrono_new', 'Nouveau ticket', ''],
                    ['chrono_existing', 'Ticket existant', ''],
                ]);
                self::group('Fonctionnement', [
                    ['chrono_autostart', 'Démarre tout seul', 'Décoché : on le lance avec le bouton ▶.'],
                    ['chrono_buttons', 'Boutons pause et remise à zéro', 'Toujours affichés quand il ne démarre pas tout seul.'],
                ]);
                self::colors();
            }
        );

        self::card(
            'form_email',
            'ti ti-mail',
            'Formulaires : adresses mail',
            'Dans « Demandeur », accepter l\'adresse d\'une personne qui n\'existe pas dans GLPI.',
            'À activer sur chaque question Demandeur : roue dentée → « E-mails ». Coupée ici, l\'option disparaît de tous les formulaires.',
            static function () use ($usage): void {
                self::note('ti ti-forms', self::usageText($usage['email']));
            }
        );

        self::card(
            'form_entity',
            'ti ti-building',
            'Formulaires : liste par entité',
            'Dans « Demandeur », seulement les personnes de l\'entité choisie, comme dans un ticket.',
            'À activer sur chaque question Demandeur : roue dentée → « Liste par entité ». Coupée ici, la liste habituelle de GLPI revient partout.',
            static function () use ($usage): void {
                self::note('ti ti-forms', self::usageText($usage['entity']));
            }
        );

        echo '</div>';

        echo "<div class='mt-3'>";
        echo Html::submit(_sx('button', 'Save'), ['name' => 'update', 'class' => 'btn btn-primary', 'icon' => 'ti ti-device-floppy']);
        echo '</div>';
        Html::closeForm();
        echo '</div>';

        echo Html::scriptBlock(self::script());
    }

    private static function card(
        string $key,
        string $icon,
        string $title,
        string $summary,
        string $help,
        callable $body
    ): void {
        $on = self::isOn($key);
        echo "<div class='col-12 col-xl-6'>";
        echo "<div class='card h-100' data-complements-card>";
        echo "<div class='card-header d-flex align-items-center'>";
        echo "<h3 class='card-title mb-0'><i class='" . htmlescape($icon) . " me-2' aria-hidden='true'></i>"
            . htmlescape($title) . self::bubble($help) . '</h3>';
        echo "<label class='form-check form-switch mb-0 ms-auto' title='Activer ou désactiver'>";
        echo "<input type='hidden' name='" . htmlescape($key) . "' value='0'>";
        echo "<input class='form-check-input' type='checkbox' name='" . htmlescape($key) . "' value='1'"
            . " aria-label='" . htmlescape($title) . "' data-complements-switch" . ($on ? ' checked' : '') . '>';
        echo "<span class='form-check-label' data-complements-state>" . ($on ? 'Activé' : 'Désactivé') . '</span>';
        echo '</label>';
        echo '</div>';
        echo "<div class='card-body'>";
        echo "<p class='text-muted mb-3'>" . htmlescape($summary) . '</p>';
        echo '<fieldset data-complements-body' . ($on ? '' : " disabled style='opacity:.45'") . '>';
        $body();
        echo '</fieldset>';
        echo '</div></div></div>';
    }

    /**
     * @param array<int, array{0: string, 1: string, 2: string}> $boxes réglage, libellé, bulle
     */
    private static function group(string $title, array $boxes): void
    {
        echo "<div class='mb-3'>";
        echo "<div class='fw-bold mb-1'>" . htmlescape($title) . '</div>';
        foreach ($boxes as [$key, $label, $help]) {
            echo "<input type='hidden' name='" . htmlescape($key) . "' value='0'>";
            echo "<label class='form-check mb-1'>";
            echo "<input class='form-check-input' type='checkbox' name='" . htmlescape($key) . "' value='1'"
                . (self::isOn($key) ? ' checked' : '') . '>';
            echo "<span class='form-check-label'>" . htmlescape($label) . ($help !== '' ? self::bubble($help) : '') . '</span>';
            echo '</label>';
        }
        echo '</div>';
    }

    private static function colors(): void
    {
        $color      = htmlescape(self::text('chrono_color'));
        $background = htmlescape(self::text('chrono_background'));
        echo "<div class='fw-bold mb-1'>Couleurs</div>";
        echo "<div class='d-flex flex-wrap align-items-center gap-3'>";
        echo "<label class='d-flex align-items-center gap-2 mb-0'>Texte "
            . "<input type='color' class='form-control form-control-color' name='chrono_color' value='$color'></label>";
        echo "<label class='d-flex align-items-center gap-2 mb-0'>Fond "
            . "<input type='color' class='form-control form-control-color' name='chrono_background' value='$background'></label>";
        echo "<span class='badge px-3 py-2' data-complements-preview style='color:$color;background:$background'>0:12:34</span>";
        echo '</div>';
    }

    private static function note(string $icon, string $text): void
    {
        echo "<div class='text-muted'><i class='" . htmlescape($icon) . " me-1' aria-hidden='true'></i>" . htmlescape($text) . '</div>';
    }

    private static function usageText(int $forms): string
    {
        return match (true) {
            $forms === 0 => 'Utilisée par aucun formulaire pour l\'instant.',
            $forms === 1 => 'Utilisée par 1 formulaire.',
            default      => "Utilisée par $forms formulaires.",
        };
    }

    private static function bubble(string $text): string
    {
        return " <i class='ti ti-info-circle text-muted ms-1' role='img' aria-label='" . htmlescape($text) . "'"
            . " data-bs-toggle='tooltip' data-bs-placement='top' title='" . htmlescape($text) . "'></i>";
    }

    private static function script(): string
    {
        return <<<'JS'
            $(function () {
                const page = document.querySelector('.complements-settings');
                if (!page) {
                    return;
                }
                // Une fonction coupée : ses réglages sont grisés (et gardés).
                page.querySelectorAll('[data-complements-card]').forEach((card) => {
                    const input = card.querySelector('[data-complements-switch]');
                    const body = card.querySelector('[data-complements-body]');
                    const state = card.querySelector('[data-complements-state]');
                    input.addEventListener('change', () => {
                        body.disabled = !input.checked;
                        body.style.opacity = input.checked ? '' : '.45';
                        state.textContent = input.checked ? 'Activé' : 'Désactivé';
                    });
                });
                // Chronomètre : sans démarrage automatique, les boutons sont obligatoires.
                const autostart = page.querySelector('input[type="checkbox"][name="chrono_autostart"]');
                const buttons = page.querySelector('input[type="checkbox"][name="chrono_buttons"]');
                const chrono = () => {
                    if (!autostart.checked) {
                        buttons.checked = true;
                    }
                    buttons.disabled = !autostart.checked;
                };
                autostart.addEventListener('change', chrono);
                chrono();
                // Aperçu des couleurs.
                const preview = page.querySelector('[data-complements-preview]');
                const color = page.querySelector('input[name="chrono_color"]');
                const background = page.querySelector('input[name="chrono_background"]');
                const paint = () => {
                    preview.style.color = color.value;
                    preview.style.background = background.value;
                };
                color.addEventListener('input', paint);
                background.addEventListener('input', paint);
            });
JS;
    }
}
