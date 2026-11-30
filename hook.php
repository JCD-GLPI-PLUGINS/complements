<?php

/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * -------------------------------------------------------------------------
 * Une seule table : les options cochées sur les questions Demandeur des formulaires (e-mails, liste par entité, bouton
 * « Ajouter ») et, avec les e-mails, leur choix « Obligatoire ». Les réglages généraux sont dans la configuration de
 * GLPI (contexte « plugin:complements »), les droits dans ses profils.
 */

/**
 * Charge les classes du plugin, que l'installation appelle avant l'activation de leur chargement automatique.
 */
function plugin_complements_load_classes(): void
{
    foreach (glob(__DIR__ . '/inc/*.class.php') ?: [] as $file) {
        include_once $file;
    }
}

/**
 * Plugin install process.
 *
 * @return bool
 */
function plugin_complements_install()
{
    global $DB;

    plugin_complements_load_classes();

    $migration = new Migration(PLUGIN_COMPLEMENTS_VERSION);
    $table     = PluginComplementsRequester::TABLE;
    $old_table = PluginComplementsRequester::OLD_TABLE;

    // Ancien nom du plugin (formrequester) : sa table est reprise telle quelle, les formulaires gardent leurs options.
    if (!$DB->tableExists($table) && $DB->tableExists($old_table)) {
        $DB->doQuery("RENAME TABLE `$old_table` TO `$table`");
    }

    if (!$DB->tableExists($table)) {
        $charset   = DBConnection::getDefaultCharset();
        $collation = DBConnection::getDefaultCollation();
        $sign      = DBConnection::getDefaultPrimaryKeySignOption();
        $DB->doQuery(<<<SQL
            CREATE TABLE `$table` (
                `id` int $sign NOT NULL AUTO_INCREMENT,
                `forms_questions_id` int $sign NOT NULL DEFAULT '0',
                `use_entity` tinyint NOT NULL DEFAULT '0',
                `use_email` tinyint NOT NULL DEFAULT '0',
                `use_create` tinyint NOT NULL DEFAULT '0',
                `is_mandatory` tinyint NOT NULL DEFAULT '0',
                `date_mod` timestamp NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `forms_questions_id` (`forms_questions_id`),
                KEY `date_mod` (`date_mod`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC
SQL);
    } else {
        // Table de la toute première version (choix « Obligatoire » seulement) : chacune de ses lignes venait de la case
        // « E-mails », qui reste donc cochée.
        $first_schema = !$DB->fieldExists($table, 'use_email', false);
        $migration->addField($table, 'use_entity', 'bool', ['value' => 0, 'after' => 'forms_questions_id']);
        $migration->addField($table, 'use_email', 'bool', ['value' => 0, 'after' => 'use_entity']);
        $migration->addField($table, 'use_create', 'bool', ['value' => 0, 'after' => 'use_email']);
        $migration->migrationOneTable($table);
        if ($first_schema) {
            $DB->update($table, ['use_email' => 1], ['id' => ['>', 0]]);
        }
    }
    $migration->executeMigration();

    // Première installation : réglages et droits repris de RT (bouton « + Ajouter » et chronomètre).
    $first_install = Config::getConfigurationValues(PluginComplementsConfig::CONTEXT) === [];
    PluginComplementsProfile::install($first_install);
    if ($first_install) {
        Config::setConfigurationValues(
            PluginComplementsConfig::CONTEXT,
            array_merge(PluginComplementsConfig::DEFAULTS, plugin_complements_settings_from_rt())
        );
    }

    PluginComplementsRequester::renameInDescriptions();

    return true;
}

/**
 * Réglages du bouton et du chronomètre repris de RT, avec leur nom dans Compléments ([] sans RT).
 *
 * @return array<string, mixed>
 */
function plugin_complements_settings_from_rt(): array
{
    global $DB;

    $table = 'glpi_plugin_rt_configs';
    if (!$DB->tableExists($table)) {
        return [];
    }
    $row = $DB->request(['FROM' => $table, 'LIMIT' => 1])->current();
    if (!is_array($row)) {
        return [];
    }

    $settings = [];
    $names    = [
        'showtimer'           => 'chrono_active',
        'showactivatetimer'   => 'chrono_autostart',
        'showPlayPauseButton' => 'chrono_buttons',
        'mail'                => 'requester_link',
    ];
    foreach ($names as $rt_name => $name) {
        if (array_key_exists($rt_name, $row)) {
            $settings[$name] = (int) (bool) $row[$rt_name];
        }
    }
    if (isset($settings['chrono_autostart']) && !$settings['chrono_autostart']) {
        $settings['chrono_buttons'] = 1;
    }
    foreach (['showColorTimer' => 'chrono_color', 'showBackgroundTimer' => 'chrono_background'] as $rt_name => $name) {
        if (preg_match('/^#[0-9a-f]{6}$/i', (string) ($row[$rt_name] ?? '')) === 1) {
            $settings[$name] = strtolower((string) $row[$rt_name]);
        }
    }

    return $settings;
}

/**
 * Plugin uninstall process : chaque question Demandeur retrouve dans GLPI son choix « Obligatoire ». Les questions
 * « E-mail du demandeur » restent dans les formulaires : sans le plugin, elles s'affichent comme une question Email
 * ordinaire, toujours reliée aux demandeurs.
 *
 * @return bool
 */
function plugin_complements_uninstall()
{
    global $DB;

    plugin_complements_load_classes();

    PluginComplementsRequester::restoreAllMandatory();
    $DB->doQuery('DROP TABLE IF EXISTS `' . PluginComplementsRequester::TABLE . '`');
    PluginComplementsProfile::uninstall();
    Config::deleteConfigurationValues(
        PluginComplementsConfig::CONTEXT,
        array_keys(Config::getConfigurationValues(PluginComplementsConfig::CONTEXT))
    );

    return true;
}

/**
 * Enregistrement d'une question (éditeur) : choix « Obligatoire » des questions Demandeur qui acceptent les adresses.
 *
 * @param CommonDBTM $item
 *
 * @return void
 */
function plugin_complements_question_pre_update(CommonDBTM $item): void
{
    if ($item instanceof Glpi\Form\Question) {
        try {
            PluginComplementsRequester::onQuestionPreUpdate($item);
        } catch (Throwable $e) {
            // L'enregistrement du formulaire ne doit jamais échouer à cause du plugin.
            PluginComplementsRequester::log('error', 'enregistrement de la question : ' . $e->getMessage(), [
                'question' => $item->getID(),
                'where'    => basename($e->getFile()) . ':' . $e->getLine(),
            ]);
        }
    }
}

/**
 * Suppression d'une question : choix « Obligatoire » rendu à GLPI si la question Email disparaît.
 *
 * @param CommonDBTM $item
 *
 * @return void
 */
function plugin_complements_question_purge(CommonDBTM $item): void
{
    if ($item instanceof Glpi\Form\Question) {
        try {
            PluginComplementsRequester::onQuestionPurge($item);
        } catch (Throwable $e) {
            PluginComplementsRequester::log('error', 'suppression de la question : ' . $e->getMessage(), [
                'question' => $item->fields['id'] ?? null,
                'where'    => basename($e->getFile()) . ':' . $e->getLine(),
            ]);
        }
    }
}
