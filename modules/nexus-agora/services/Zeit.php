<?php

namespace nexus\modules\agora\services;

use Yii;

/** Alle Agora-Zeiten stehen in UTC in der Datenbank (wie in der OneApp); angezeigt wird in der Zeitzone der Person. */
class Zeit
{
    public static function jetzt(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    public static function inTagen(int $tage): string
    {
        return gmdate('Y-m-d H:i:s', time() + $tage * 86400);
    }

    public static function stempel(?string $utc): ?int
    {
        return $utc === null ? null : strtotime($utc . ' UTC');
    }

    public static function anzeige(?string $utc): string
    {
        $t = self::stempel($utc);
        return $t === null ? '–' : Yii::$app->formatter->asDatetime($t, 'short');
    }

    /** "3 Tagen und 4 Stunden" -- fuer "Abstimmung endet in ..." */
    public static function rest(?string $utc): string
    {
        $s = max(0, (self::stempel($utc) ?? 0) - time());
        $tage = intdiv($s, 86400);
        $std = intdiv($s % 86400, 3600);
        $min = intdiv($s % 3600, 60);
        if ($tage > 0) {
            return Texte::t('rest_tage', ['{t}' => $tage, '{h}' => $std]);
        }
        if ($std > 0) {
            return Texte::t('rest_stunden', ['{h}' => $std, '{m}' => $min]);
        }
        return Texte::t('rest_minuten', ['{m}' => max(1, $min)]);
    }
}
