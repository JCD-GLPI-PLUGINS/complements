<?php

/**
 * -------------------------------------------------------------------------
 * Compléments (complements) — plugin GLPI
 * Ticket : bouton « Ajouter » à côté du Demandeur, chronomètre en haut de la page.
 * -------------------------------------------------------------------------
 * @author    REINERT Joris
 * @license   GPLv3
 * -------------------------------------------------------------------------
 */

class PluginComplementsTicket
{
    /**
     * Crochet « post_item_form » : dit au script du plugin (public/js/tickets.js) quoi afficher sur cette page. Rien
     * n'est écrit quand rien n'est à afficher.
     *
     * @param array<string, mixed> $params
     */
    public static function postItemForm($params): void
    {
        $ticket = $params['item'] ?? null;
        if (!$ticket instanceof Ticket) {
            return;
        }

        $settings = self::settings($ticket);
        if ($settings === []) {
            return;
        }

        $json = json_encode(
            $settings,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        echo Html::scriptBlock("$(function () { window.GlpiComplements?.ticket?.($json); });");
    }

    /**
     * @return array<string, mixed>
     */
    private static function settings(Ticket $ticket): array
    {
        // Ancienne version de RT : elle affiche encore son bouton et son chronomètre, jamais de doublon.
        if (PluginComplementsConfig::isOldRtActive()) {
            return [];
        }

        $new      = $ticket->isNewItem();
        $place    = $new ? 'new' : 'existing';
        $settings = [];

        if (PluginComplementsConfig::isShown('requester', $place) && PluginComplementsNewrequester::hasRight()) {
            $settings['requester'] = [
                'new'    => $new,
                'entity' => (int) ($ticket->fields['entities_id'] ?? -1),
            ];
        }

        if (
            PluginComplementsConfig::isShown('chrono', $place)
            && Session::haveRight(PluginComplementsProfile::RIGHT_CHRONO, READ)
        ) {
            $autostart = PluginComplementsConfig::isOn('chrono_autostart');
            $settings['chrono'] = [
                'autostart'  => $autostart,
                'buttons'    => !$autostart || PluginComplementsConfig::isOn('chrono_buttons'),
                'color'      => PluginComplementsConfig::text('chrono_color'),
                'background' => PluginComplementsConfig::text('chrono_background'),
            ];
        }

        return $settings;
    }
}
