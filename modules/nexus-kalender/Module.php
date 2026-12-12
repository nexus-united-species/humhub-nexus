<?php

namespace nexus\modules\kalender;

use Yii;

/**
 * Ein fertig gestalteter Kalender zum Umblaettern: eine einzige HTML-Datei mit allem darin.
 *
 * Die Datei liegt ausserhalb des oeffentlichen Bereichs. Ausgeliefert wird sie Angemeldeten und -- nur wenn $oeffentlich
 * an ist und der Kalender kein Entwurf mehr -- ueber eine oeffentliche Seite auch Gaesten (sie zeigt Namen und Fotos von
 * Mitgestaltern, deshalb ist die Vorgabe aus). Eine neue Fassung einspielen heisst: index.html im Ordner ersetzen.
 *
 * Einstellungen in common.php (unter 'modules' => ['nexus-kalender' => [...]]). ERST den Code einspielen, dann
 * eintragen: Eine Eigenschaft, die der Code nicht kennt, legt das ganze Portal lahm.
 */
class Module extends \humhub\components\Module
{
    /** @var int[] Kreise (Space-IDs) mit Menuepunkt. Lesen duerfen alle Angemeldeten, auch ohne Menuepunkt. */
    public array $kreise = [];

    /** Jahr im Titel; leer = nur "Kalender" */
    public string $jahr = '';

    /** Ordner mit index.html und deckblatt.jpg */
    public string $ordner = '/data/nexus-kalender';

    /** Solange true: Hinweis "Entwurf" auf der Seite und kein Teilen in Kreise */
    public bool $entwurf = true;

    /**
     * Oeffentliche Seite zum Weitergeben und Herunterladen, ohne Anmeldung. Wirkt nur, wenn $entwurf aus ist und das
     * Modul nexus-teilen da ist (Rahmen und Fusszeile mit Impressum/Datenschutz kommen von dort).
     */
    public bool $oeffentlich = false;

    /** Adresse zum Bestellen; leer = kein Knopf */
    public string $bestellLink = '';

    public function getName()
    {
        return 'N.E.X.U.S. Kalender';
    }

    public function getDescription()
    {
        return 'Kalender zum Umblaettern fuer alle angemeldeten Mitgestalter, mit Menuepunkt in ausgewaehlten Kreisen, Teilen in andere Kreise und auf Wunsch einer oeffentlichen Seite zum Weitergeben und Herunterladen.';
    }

    public static function instanz(): ?self
    {
        $m = Yii::$app->getModule('nexus-kalender');
        return $m instanceof self ? $m : null;
    }

    public function oeffentlichAktiv(): bool
    {
        return $this->oeffentlich && !$this->entwurf
            && Yii::$app->getModule('nexus-teilen') !== null && Yii::getAlias('@nexus-teilen', false) !== false;
    }

    /** Name der heruntergeladenen Datei, z. B. NEXUS_Kalender_2027.html */
    public function downloadName(): string
    {
        return 'NEXUS_Kalender' . ($this->jahr !== '' ? '_' . preg_replace('/[^0-9A-Za-z]/', '', $this->jahr) : '') . '.html';
    }

    public function datei(string $name): string
    {
        return rtrim($this->ordner, '/') . '/' . $name;
    }
}
