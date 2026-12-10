<?php

namespace nexus\modules\marktplatz;

use humhub\components\Module as BaseModule;
use humhub\modules\space\models\Space;
use Yii;

/**
 * Marktplatz (seit 10.12.2026): Anzeigen "Biete/Suche" fuer Waren, Dienstleistungen, Wissen, Raeume, Mitfahren,
 * Lebensmittel und mehr. Jede Anzeige sagt, was sie annimmt (Euro, Gemeinschaftswaehrungen, Tausch, Zeit,
 * Verschenken). Die Waehrungen legen die Admins selbst an.
 *
 * Bewusst: Kein Geld laeuft ueber die Plattform. Bezahlt wird direkt zwischen den Menschen -- wer fuer andere
 * Zahlungen abwickelt, braucht schnell eine Erlaubnis als Zahlungsdienst.
 *
 * Eine Anzeige ist ein Inhalt im Marktplatz-Kreis (Einstellung "kreis"), damit Kommentare und Suche wie gewohnt
 * laufen. Sie erscheint nicht im Stream des Kreises. Der Kreis ist eine reine Ablage (Josh, 10.12.2026): niemand muss
 * Mitglied sein -- kommentieren duerfen in HumHub auch angemeldete Nicht-Mitglieder (CreateComment, USERGROUP_USER).
 */
class Module extends BaseModule
{
    /*
     * Einstellungen / settings: protected/config/common.php
     *   'modules' => ['nexus-marktplatz' => ['kreis' => 32, 'webseiten' => ['https://www.example.org']]]
     */

    /** @var int|null Space-ID des Marktplatz-Kreises (Pflicht -- ohne sie bleibt der Marktplatz aus) */
    public $kreis = null;

    /** @var string Ordner fuer Bilder, ausserhalb des oeffentlichen Web-Verzeichnisses (leer = neben dem Einstellungsordner) */
    public $bilderPfad = '';

    /** @var int[] Sortierzahlen-Bereich der Orts-Kreise, in denen eine Anzeige zusaetzlich erscheinen kann */
    public $ortsKreisSortierung = [200, 299];

    /** @var string[] Webseiten, die das oeffentliche Schaufenster im Browser abrufen duerfen (CORS), z. B. https://www.example.org */
    public $webseiten = [];

    public const MAX_ABOS = 10;
    public const LAUFZEIT_TAGE = 30;
    public const MAX_LAUFZEIT_TAGE = 90;
    public const ERINNERN_TAGE = 3;
    public const MAX_BILDER = 6;

    public static function instanz(): ?self
    {
        $modul = Yii::$app->getModule('nexus-marktplatz');
        return $modul instanceof self ? $modul : null;
    }

    public function getName()
    {
        return 'N.E.X.U.S. Marktplatz';
    }

    public function getDescription()
    {
        return 'Classified ads: offer and search goods, services, knowledge, rooms, rides, food – with any currencies.';
    }

    /** Der Marktplatz-Kreis, oder null, wenn nicht eingestellt */
    public function marktKreis(): ?Space
    {
        return $this->kreis ? Space::findOne(['id' => (int)$this->kreis]) : null;
    }
}
