<?php

/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * -------------------------------------------------------------------------
 * Erreurs remontées par le navigateur, écrites dans files/_log/complements.log.
 * POST level, message, context, page
 */

include('../../../inc/includes.php');

Session::checkLoginUser();

PluginComplementsRequester::respond('log', static function (): array {
    PluginComplementsRequester::logFromBrowser(
        (string) ($_POST['level'] ?? 'error'),
        (string) ($_POST['message'] ?? ''),
        (string) ($_POST['context'] ?? ''),
        (string) ($_POST['page'] ?? '')
    );

    return ['logged' => true];
});
