<?php

/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * -------------------------------------------------------------------------
 * Fenêtre « Ajouter un demandeur ».
 * GET  entity                                                          : contenu de la fenêtre (HTML)
 * POST entities_id, lastname, firstname, email, phone, send_link, force : création du compte (JSON)
 */

include('../../../inc/includes.php');

Session::checkLoginUser();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    PluginComplementsRequester::respond(
        'newrequester',
        static fn(): array => PluginComplementsNewrequester::submit($_POST)
    );
} else {
    header('Content-Type: text/html; charset=UTF-8');
    Html::header_nocache();
    try {
        PluginComplementsNewrequester::checkAccess();
        PluginComplementsNewrequester::showForm((int) ($_GET['entity'] ?? -1));
    } catch (RuntimeException $e) {
        http_response_code($e->getCode() === 403 ? 403 : 500);
        echo htmlescape($e->getMessage());
    }
}
