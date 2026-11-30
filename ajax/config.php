<?php

/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * -------------------------------------------------------------------------
 * Questions pilotées sur la page d'un formulaire : Demandeur, Entité, Email reliée aux demandeurs.
 * GET forms_id, url_parameters[]
 */

include('../../../inc/includes.php');

Session::checkLoginUser();

PluginComplementsRequester::respond('config', static function (): array {
    $form = PluginComplementsRequester::getAnswerableForm(
        (int) ($_GET['forms_id'] ?? 0),
        (array) ($_GET['url_parameters'] ?? [])
    );

    return PluginComplementsRequester::getMapping($form);
});
