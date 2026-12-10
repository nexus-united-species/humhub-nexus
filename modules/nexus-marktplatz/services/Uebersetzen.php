<?php

namespace nexus\modules\marktplatz\services;

use nexus\modules\marktplatz\models\Anzeige;
use Yii;

/**
 * Titel und Text einer Anzeige in die Sprache der lesenden Person -- nur auf Knopfdruck, ueber Zugang und Speicher
 * von nexus-translate (jeder Text je Sprache nur einmal). Ohne dieses Modul erscheint kein Knopf.
 */
class Uebersetzen
{
    private const ERKENNUNG = 'humhub\modules\nexusTranslate\SprachErkennung';
    private const SPEICHER = 'humhub\modules\nexusTranslate\UebersetzungsSpeicher';
    private const KURZ = 'This is the title of a classified ad: output only the translation.';

    public static function ziel(): ?string
    {
        return class_exists(self::ERKENNUNG) ? (self::ERKENNUNG)::leser() : null;
    }

    /** Knopf zeigen? Wenn der Text sicher in einer anderen Sprache ist (kurze Texte erkennt die Probe nicht) */
    public static function noetig(Anzeige $a): bool
    {
        if (!class_exists(self::SPEICHER) || !Yii::$app->hasModule('nexus-translate') || ($ziel = self::ziel()) === null) {
            return false;
        }
        $von = (self::ERKENNUNG)::erkenne($a->titel . "\n\n" . $a->beschreibung);
        return $von !== null ? $von !== $ziel : $ziel !== 'de';
    }

    /** @return array{titel: string, beschreibung: string} */
    public static function anzeige(Anzeige $a): array
    {
        $ziel = self::ziel();
        if ($ziel === null) {
            return ['titel' => $a->titel, 'beschreibung' => $a->beschreibung];
        }
        return [
            'titel' => (self::SPEICHER)::markdown('markt_titel', (int)$a->id, $a->titel, $ziel, self::KURZ),
            'beschreibung' => (self::SPEICHER)::markdown('markt_text', (int)$a->id, $a->beschreibung, $ziel),
        ];
    }
}
