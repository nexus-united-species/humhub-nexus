<?php

namespace nexus\modules\marktplatz\widgets;

use humhub\components\Widget;
use nexus\modules\marktplatz\assets\MarktAsset;
use nexus\modules\marktplatz\services\Suche;

/** Startseite: Kachel mit wechselnden Anzeigen (alle paar Sekunden die naechste). Ohne Anzeigen: Einladung. */
class MarktKachel extends Widget
{
    private const ANZAHL = 12;

    public function run()
    {
        MarktAsset::register($this->view);
        return $this->render('marktKachel', ['anzeigen' => Suche::fuerKachel(self::ANZAHL)]);
    }
}
