<?php

namespace nexus\modules\ideen\services;

use nexus\modules\ideen\models\Idee;
use Yii;

/**
 * Titel und Text eines Zettels in die Sprache der lesenden Person -- nur auf Knopfdruck, ueber Zugang und Speicher
 * von nexus-translate (jeder Text je Sprache nur einmal). Ohne dieses Modul erscheint kein Knopf.
 * Kommentare uebersetzt nexus-translate selbst.
 */
class Uebersetzen
{
    private const ERKENNUNG = 'humhub\modules\nexusTranslate\SprachErkennung';
    private const SPEICHER = 'humhub\modules\nexusTranslate\UebersetzungsSpeicher';
    private const KURZ = 'This is the title of an idea note: output only the translation.';

    public static function ziel(): ?string
    {
        return class_exists(self::ERKENNUNG) ? (self::ERKENNUNG)::leser() : null;
    }

    /** Knopf zeigen? Wenn der Text sicher in einer anderen Sprache ist (kurze Texte erkennt die Probe nicht) */
    public static function noetig(Idee $idee): bool
    {
        if (!class_exists(self::SPEICHER) || !Yii::$app->hasModule('nexus-translate') || ($ziel = self::ziel()) === null) {
            return false;
        }
        $von = (self::ERKENNUNG)::erkenne($idee->titel . "\n\n" . $idee->text);
        return $von !== null ? $von !== $ziel : $ziel !== 'de';
    }

    /** @return array{titel: string, text: string} */
    public static function idee(Idee $idee): array
    {
        $ziel = self::ziel();
        if ($ziel === null) {
            return ['titel' => $idee->titel, 'text' => (string)$idee->text];
        }
        return [
            'titel' => (self::SPEICHER)::markdown('idee_titel', (int)$idee->id, $idee->titel, $ziel, self::KURZ),
            'text' => $idee->text === null || $idee->text === '' ? ''
                : (self::SPEICHER)::markdown('idee_text', (int)$idee->id, $idee->text, $ziel),
        ];
    }
}
