<?php

namespace nexus\modules\agora\services;

use humhub\helpers\Html;

/**
 * Kleines i-Symbol mit Erklaerung (wie in der OneApp das ?-Symbol): am PC beim Daraufzeigen, am Handy per Antippen
 * (resources/js/agora.js). Texte 'hilfe_<schluessel>' in Texte (alle Sprachen). Fehlt ein Text, erscheint nichts.
 */
final class Hilfe
{
    private static int $zaehler = 0;

    public static function info(string $schluessel): string
    {
        $text = Texte::t('hilfe_' . $schluessel);
        if ($text === 'hilfe_' . $schluessel) {
            return '';
        }
        $id = 'nx-ag-hilfe-' . (++self::$zaehler);
        $label = Html::encode(Texte::t('hilfe_label'));
        return '<span class="nx-ag-info">'
            . '<button type="button" class="nx-ag-info-knopf" aria-expanded="false" aria-controls="' . $id . '" aria-label="' . $label . '" title="' . $label . '">'
            . '<i class="fa fa-info-circle" aria-hidden="true"></i></button>'
            . '<span class="nx-ag-info-text" id="' . $id . '" role="tooltip">' . nl2br(Html::encode($text), false) . '</span>'
            . '</span>';
    }
}
