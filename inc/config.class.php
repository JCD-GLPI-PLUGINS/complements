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

        \Glpi\Application\View\TemplateRenderer::getInstance()->display('@complements/config.html.twig', [
            'action' => $CFG_GLPI['root_doc'] . '/plugins/complements/front/config.form.php',
            'values' => self::all(),
            'old_rt' => self::isOldRtActive(),
            'rt_version' => self::RT_WITHOUT_EXTRAS,
            'link_problem' => PluginComplementsNewrequester::linkProblem(),
            'email_usage' => self::usageText($usage['email']),
            'entity_usage' => self::usageText($usage['entity']),
            'with_csrf' => false,
        ]);
        echo Html::scriptBlock(self::script());
    }

    private static function usageText(int $forms): string
    {
        return match (true) {
            $forms === 0 => 'Utilisée par aucun formulaire pour l\'instant.',
            $forms === 1 => 'Utilisée par 1 formulaire.',
            default      => "Utilisée par $forms formulaires.",
        };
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
                    input.addEventListener('change', () => {
                        body.disabled = !input.checked;
                        body.classList.toggle('opacity-50', !input.checked);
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
