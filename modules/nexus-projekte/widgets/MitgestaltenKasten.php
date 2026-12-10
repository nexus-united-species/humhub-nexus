<?php

namespace nexus\modules\projekte\widgets;

use humhub\components\Widget;
use humhub\modules\user\models\User;
use nexus\modules\projekte\assets\ProjekteAsset;
use nexus\modules\projekte\services\Mitgestalten;
use Yii;

/**
 * Startseite: "Hier brauchen wir dich" -- ein paar offene Aufgaben, die der Mensch noch nicht angefragt hat
 * (jeden Tag andere vorn). Erscheint nur, wenn es offene Aufgaben gibt.
 */
class MitgestaltenKasten extends Widget
{
    private const ANZAHL = 4;

    public function run()
    {
        $ich = Yii::$app->user->getIdentity();
        if (!$ich instanceof User) {
            return '';
        }
        $alle = Mitgestalten::offeneAufgaben($ich);
        $auswahl = Mitgestalten::auswahlFuerStartseite($ich, self::ANZAHL);
        if ($auswahl === []) {
            return '';
        }
        ProjekteAsset::register($this->view);
        return $this->render('mitgestaltenKasten', ['auswahl' => $auswahl, 'gesamt' => count($alle)]);
    }
}
