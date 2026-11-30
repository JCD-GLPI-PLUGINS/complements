<?php

/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * -------------------------------------------------------------------------
 * Enregistrement des réglages (la page est l'onglet Compléments de Configuration → Générale).
 */

include('../../../inc/includes.php');

Session::checkRight('config', UPDATE);

if (isset($_POST['update'])) {
    PluginComplementsConfig::save($_POST);
    Session::addMessageAfterRedirect('Réglages enregistrés.', true, INFO);
}

Html::redirect(
    Config::getFormURL() . '?forcetab=' . urlencode(PluginComplementsConfig::class . '$1')
);
