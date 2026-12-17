<?php

namespace nexus\modules\bibliothek;

use Yii;

/**
 * Bibliothek: die Linkliste (Marktplatz-Modul "linklist") eines Kreises als eigene Seite fuer alle Angemeldeten.
 *
 * Anlass: Eine grosse Linksammlung lag in einem Kreis mit Beitritt auf Anfrage -- die Linkliste laesst nur Mitglieder
 * des Kreises hinein, alle anderen bekamen "Zugriff verweigert". Diese Seite zeigt sie allen Angemeldeten (nur lesen,
 * mit Gefaellt mir/Kommentaren); ergaenzt und gepflegt wird weiter im Kreis.
 *
 * Einstellungen in common.php: 'nexus-bibliothek' => ['kreis' => <Space-ID>, 'titel' => ['de' => …, 'en' => …],
 * 'einleitung' => ['de' => …], 'dank' => ['de' => …]]. Ohne 'kreis' erscheint nichts.
 * Aufklappen der Kategorien kommt von nexus-orientierung (orientierung.js, Klassen nx-ll-*).
 */
class Module extends \humhub\components\Module
{
    public int $kreis = 0;
    /** @var array<string,string> */
    public array $titel = [];
    /** @var array<string,string> */
    public array $einleitung = [];
    /** @var array<string,string> */
    public array $dank = [];

    public static function instanz(): ?self
    {
        $m = Yii::$app->getModule('nexus-bibliothek');
        return $m instanceof self ? $m : null;
    }

    /** Text aus einer Einstellung in der Sprache der lesenden Person (sonst Englisch, sonst Deutsch) */
    public function text(array $je, string $vorgabe = ''): string
    {
        $code = strtolower(explode('-', (string)Yii::$app->language)[0]);
        return (string)($je[$code] ?? $je['en'] ?? $je['de'] ?? $vorgabe);
    }
}
