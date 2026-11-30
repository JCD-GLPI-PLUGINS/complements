<?php

/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * Droits : Administration → Profils → onglet Compléments.
 * -------------------------------------------------------------------------
 * @author    REINERT Joris
 * @license   GPLv3
 * -------------------------------------------------------------------------
 */

class PluginComplementsProfile extends CommonGLPI
{
    /** « Ajouter un demandeur » (Créer). */
    public const RIGHT_REQUESTER = 'plugin_complements_requester';

    /** « Chronomètre » (Lecture). */
    public const RIGHT_CHRONO = 'plugin_complements_chrono';

    /** Droits repris de RT : nom du droit de RT => nom du droit de Compléments. */
    public const RIGHTS_FROM_RT = [
        'plugin_rt_add'    => self::RIGHT_REQUESTER,
        'plugin_rt_chrono' => self::RIGHT_CHRONO,
    ];

    public static function getTypeName($nb = 0)
    {
        return PluginComplementsConfig::getTypeName();
    }

    public static function getIcon()
    {
        return PluginComplementsConfig::getIcon();
    }

    /**
     * Lignes de droits, avec le réglage qui allume leur fonction.
     *
     * @return array<string, array{label: string, rights: array<int, string>, active: string}>
     */
    public static function getLines(): array
    {
        return [
            self::RIGHT_REQUESTER => [
                'label'  => 'Ajouter un demandeur',
                'rights' => [CREATE => __('Create')],
                'active' => 'requester_active',
            ],
            self::RIGHT_CHRONO => [
                'label'  => 'Chronomètre',
                'rights' => [READ => __('Read')],
                'active' => 'chrono_active',
            ],
        ];
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        if ($item instanceof Profile && Session::haveRight('profile', READ)) {
            return self::createTabEntry(self::getTypeName(), 0, null, self::getIcon());
        }

        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        if ($item instanceof Profile) {
            self::showForProfile($item);
        }

        return true;
    }

    private static function showForProfile(Profile $profile): void
    {
        ProfileRight::cleanAllPossibleRights();
        $can_edit = Session::haveRightsOr('profile', [CREATE, UPDATE, PURGE]);

        $active   = [];
        $inactive = [];
        foreach (self::getLines() as $field => $line) {
            $row = [
                'itemtype' => self::class,
                'label'    => $line['label'],
                'field'    => $field,
                'rights'   => $line['rights'],
            ];
            if (PluginComplementsConfig::isOn($line['active'])) {
                $active[] = $row;
            } else {
                $row['label'] .= ' (désactivé dans les réglages)';
                $inactive[] = $row;
            }
        }

        echo "<div class='spaced'>";
        if ($active !== []) {
            if ($can_edit) {
                echo "<form method='post' action='" . htmlescape(Profile::getFormURL()) . "'>";
            }
            $profile->displayRightsChoiceMatrix($active, ['canedit' => $can_edit, 'title' => self::getTypeName()]);
            if ($can_edit) {
                echo "<div class='text-center'>";
                echo Html::hidden('id', ['value' => $profile->getID()]);
                echo Html::submit(_sx('button', 'Save'), ['name' => 'update', 'class' => 'btn btn-primary mb-3']);
                echo '</div>';
                Html::closeForm();
            }
        }
        // Fonction désactivée : ligne grisée, hors du formulaire (une case en lecture seule enverrait 0 et effacerait
        // les droits).
        if ($inactive !== []) {
            echo "<div style='opacity:.5'>";
            $profile->displayRightsChoiceMatrix($inactive, ['canedit' => false, 'title' => 'Désactivé']);
            echo '</div>';
        }
        echo '</div>';
    }

    // ------------------------------------------------------------------------------------------------------------
    // Installation
    // ------------------------------------------------------------------------------------------------------------

    /**
     * Droits créés sur tous les profils (aucun droit), puis repris de RT, profil par profil. Sans RT, le profil qui
     * installe reçoit les deux.
     */
    public static function install(bool $first_install): void
    {
        global $DB;

        $missing = [];
        foreach (array_keys(self::getLines()) as $field) {
            if (countElementsInTable(ProfileRight::getTable(), ['name' => $field]) === 0) {
                $missing[] = $field;
            }
        }
        if ($missing !== []) {
            ProfileRight::addProfileRights($missing);
        }
        if (!$first_install) {
            return;
        }

        $from_rt = false;
        foreach (self::RIGHTS_FROM_RT as $rt_field => $field) {
            foreach ($DB->request(['FROM' => ProfileRight::getTable(), 'WHERE' => ['name' => $rt_field]]) as $row) {
                $from_rt = true;
                $DB->update(
                    ProfileRight::getTable(),
                    ['rights' => (int) $row['rights'] & self::allowedRights($field)],
                    ['profiles_id' => (int) $row['profiles_id'], 'name' => $field]
                );
            }
        }

        $profiles_id = (int) ($_SESSION['glpiactiveprofile']['id'] ?? 0);
        if (!$from_rt && $profiles_id > 0) {
            foreach (array_keys(self::getLines()) as $field) {
                $DB->update(
                    ProfileRight::getTable(),
                    ['rights' => self::allowedRights($field)],
                    ['profiles_id' => $profiles_id, 'name' => $field]
                );
            }
        }

        self::refreshSession();
    }

    public static function uninstall(): void
    {
        ProfileRight::deleteProfileRights(array_keys(self::getLines()));
        foreach (array_keys(self::getLines()) as $field) {
            unset($_SESSION['glpiactiveprofile'][$field]);
        }
    }

    /** Droits de la session en cours relus : utilisables sans se reconnecter. */
    public static function refreshSession(): void
    {
        global $DB;

        $profiles_id = (int) ($_SESSION['glpiactiveprofile']['id'] ?? 0);
        if ($profiles_id <= 0) {
            return;
        }
        foreach (
            $DB->request([
                'SELECT' => ['name', 'rights'],
                'FROM'   => ProfileRight::getTable(),
                'WHERE'  => ['profiles_id' => $profiles_id, 'name' => array_keys(self::getLines())],
            ]) as $row
        ) {
            $_SESSION['glpiactiveprofile'][$row['name']] = (int) $row['rights'];
        }
    }

    private static function allowedRights(string $field): int
    {
        return array_sum(array_keys(self::getLines()[$field]['rights']));
    }
}
