<?php

namespace nexus\modules\projekte\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\user\models\User;
use nexus\modules\projekte\assets\ProjekteAsset;
use nexus\modules\projekte\services\MeineAufgaben;
use nexus\modules\projekte\services\Mitgestalten;
use nexus\modules\projekte\services\Texte;
use Yii;

/**
 * "Mitgestalten – Hier brauchen wir dich" (10.12.2026): offene Aufgaben aller sichtbaren Teams, nach Archetyp
 * filterbar, dazu Teams ohne Koordination und die Teams selbst. Loest die Seite "Teams – mach mit" ab.
 */
class MitgestaltenController extends Controller
{
    protected function getAccessRules()
    {
        return [[ControllerAccess::RULE_LOGGED_IN_ONLY]];
    }

    public function actionIndex()
    {
        /** @var User $ich */
        $ich = Yii::$app->user->getIdentity();
        ProjekteAsset::register($this->view);
        $this->view->title = Texte::t('mg_titel');
        return $this->render('index', [
            'ich' => $ich,
            'aufgaben' => Mitgestalten::offeneAufgaben($ich),
            'ohneKoordination' => Mitgestalten::ohneKoordination($ich),
            'teams' => Mitgestalten::sichtbareTeams($ich),
            'meineAnzahl' => MeineAufgaben::anzahl($ich),
        ]);
    }
}
