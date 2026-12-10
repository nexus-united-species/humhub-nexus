<?php

namespace nexus\modules\marktplatz\services;

/**
 * "Persoenlich getroffen" aus der Agora (Web of Trust): wie viele Mitgestalter haben diesen Menschen bestaetigt?
 * Ohne nexus-agora gibt es keine Anzeige.
 */
class Vertrauen
{
    private const KLASSE = 'nexus\modules\agora\services\Buergen';

    public static function moeglich(): bool
    {
        return class_exists(self::KLASSE) && \Yii::$app->hasModule('nexus-agora');
    }

    public static function anzahl(int $userId): ?int
    {
        return self::moeglich() ? count((self::KLASSE)::buergenVon($userId)) : null;
    }
}
