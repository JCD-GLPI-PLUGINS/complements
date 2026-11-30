<?php

/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * -------------------------------------------------------------------------
 * Éditeur du formulaire : options des questions Demandeur (case « E-mails », « Liste par entité », « Bouton Ajouter »).
 * GET  forms_id                         : état de chaque question Demandeur
 * POST forms_id, uuid, action=enable    : crée et relie la question Email, « Obligatoire » mémorisé par le plugin
 * POST forms_id, uuid, action=disable   : supprime la question Email, Demandeur retrouve son « Obligatoire »
 * POST forms_id, uuid, action=entity_on / entity_off : option « liste par entité, comme dans un ticket »
 * POST forms_id, uuid, action=create_on / create_off : option « bouton « Ajouter » un demandeur »
 * POST forms_id, uuid, action=mandatory_on / mandatory_off : « Obligatoire » quand la case « E-mails » est cochée
 */

include('../../../inc/includes.php');

Session::checkLoginUser();

PluginComplementsRequester::respond('editor', static function (): array {
    $form = PluginComplementsRequester::getEditableForm((int) ($_REQUEST['forms_id'] ?? 0));

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $uuid = (string) ($_POST['uuid'] ?? '');
        match ((string) ($_POST['action'] ?? '')) {
            'enable'     => PluginComplementsRequester::enableEmail($form, $uuid),
            'disable'    => PluginComplementsRequester::disableEmail($form, $uuid),
            'entity_on'     => PluginComplementsRequester::setEntityMode($form, $uuid, true),
            'entity_off'    => PluginComplementsRequester::setEntityMode($form, $uuid, false),
            'create_on'     => PluginComplementsRequester::setCreateButton($form, $uuid, true),
            'create_off'    => PluginComplementsRequester::setCreateButton($form, $uuid, false),
            'mandatory_on'  => PluginComplementsRequester::setMandatory($form, $uuid, true),
            'mandatory_off' => PluginComplementsRequester::setMandatory($form, $uuid, false),
            default         => throw new RuntimeException('Action inconnue', 400),
        };

        // Formulaire relu à neuf : GLPI garde en mémoire les questions d'un formulaire déjà chargé, et l'action a pu
        // en créer ou en supprimer une.
        $form = PluginComplementsRequester::getEditableForm((int) $form->getID());
    }

    return PluginComplementsRequester::getEditorStatus($form);
});
