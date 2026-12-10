<?php

/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * Ce qui complète les tickets et les formulaires de GLPI, au choix : bouton « Ajouter » un demandeur, chronomètre,
 * options de la question « Demandeur » des formulaires (adresses mail, liste par entité).
 * Ancien nom : formrequester, « Options du champ Demandeur (Catalogue de services) ».
 * -------------------------------------------------------------------------
 * @author    REINERT Joris
 * @license   GPLv3
 * -------------------------------------------------------------------------
 */

use Glpi\Plugin\Hooks;

define('PLUGIN_COMPLEMENTS_VERSION', '1.1.1');
define('PLUGIN_COMPLEMENTS_MIN_GLPI', '11.0.0');
define('PLUGIN_COMPLEMENTS_MAX_GLPI', '11.0.99');

/**
 * Init hooks of the plugin.
 *
 * @return void
 */
function plugin_init_complements()
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['complements'] = true;

    $PLUGIN_HOOKS['change_profile']['complements'] = [PluginComplementsProfile::class, 'refreshSession'];

    // Réglages (Configuration → Générale) et droits (Administration → Profils).
    Plugin::registerClass(PluginComplementsConfig::class, ['addtabon' => Config::class]);
    Plugin::registerClass(PluginComplementsProfile::class, ['addtabon' => Profile::class]);
    $PLUGIN_HOOKS['config_page']['complements'] = '../../front/config.form.php?forcetab='
        . urlencode(PluginComplementsConfig::class . '$1');

    // Scripts chargés sur toutes les pages (dossier public/js, servi en /plugins/complements/js) :
    //  - requester.js : la fenêtre « Ajouter un demandeur », commune aux tickets et aux formulaires ;
    //  - tickets.js   : bouton et chronomètre, seulement quand le crochet ci-dessous le demande ;
    //  - forms.js     : page d'un formulaire et son éditeur.
    $PLUGIN_HOOKS[Hooks::ADD_JAVASCRIPT]['complements'] = ['js/requester.js', 'js/tickets.js', 'js/forms.js'];

    // Ticket : bouton « Ajouter » à côté du Demandeur et chronomètre.
    $PLUGIN_HOOKS[Hooks::POST_ITEM_FORM]['complements'] = [PluginComplementsTicket::class, 'postItemForm'];

    // Page d'un formulaire du Catalogue de services : feuille de style calculée, chargée dans le <head>, qui masque
    // la question E-mail gérée par le plugin dès l'affichage (sans attendre le script).
    if (preg_match('#/Form/Render/(\d+)#', (string) ($_SERVER['REQUEST_URI'] ?? ''), $matches) === 1) {
        $PLUGIN_HOOKS[Hooks::ADD_CSS]['complements'] = ['ajax/style.php?forms_id=' . (int) $matches[1]];
    }

    // Choix « Obligatoire » des questions Demandeur qui acceptent les adresses mail (voir hook.php).
    $PLUGIN_HOOKS[Hooks::PRE_ITEM_UPDATE]['complements'] = [
        'Glpi\Form\Question' => 'plugin_complements_question_pre_update',
    ];
    $PLUGIN_HOOKS[Hooks::ITEM_PURGE]['complements'] = [
        'Glpi\Form\Question' => 'plugin_complements_question_purge',
    ];
}

/**
 * Plugin metadata.
 *
 * @return array
 */
function plugin_version_complements()
{
    return [
        'name'         => 'Compléments',
        'version'      => PLUGIN_COMPLEMENTS_VERSION,
        'author'       => 'REINERT Joris',
        'license'      => 'GPLv3+',
        // Ancien nom du plugin : GLPI marque l'ancien « Remplacé » et ne le charge plus.
        'oldname'      => 'formrequester',
        'homepage'     => 'https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/complements/src/branch/GLPI_11/docs/index.md',
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_COMPLEMENTS_MIN_GLPI,
                'max' => PLUGIN_COMPLEMENTS_MAX_GLPI,
            ],
        ],
    ];
}

/**
 * Check prerequisites at installation time.
 *
 * @return bool
 */
function plugin_complements_check_prerequisites()
{
    return version_compare(GLPI_VERSION, PLUGIN_COMPLEMENTS_MIN_GLPI, '>=')
        && version_compare(GLPI_VERSION, PLUGIN_COMPLEMENTS_MAX_GLPI, '<=');
}

/**
 * Configuration check callback.
 *
 * @param boolean $verbose
 *
 * @return boolean
 */
function plugin_complements_check_config($verbose = false)
{
    return true;
}
