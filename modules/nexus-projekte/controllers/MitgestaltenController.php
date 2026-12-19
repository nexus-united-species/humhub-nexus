<?php

namespace nexus\modules\projekte\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\projekte\assets\ProjekteAsset;
use nexus\modules\projekte\Module;
use nexus\modules\projekte\services\MeineAufgaben;
use nexus\modules\projekte\services\Mitgestalten;
use nexus\modules\projekte\services\Teams;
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
            'ausschreibbar' => $this->ausschreibbareKreise($ich),
            'leitbar' => array_values(array_filter(Mitgestalten::sichtbareTeams($ich), fn($t) => Teams::darfLeiten($t, $ich))),
        ]);
    }

    /** @return Space[] Kreise, in denen der Mensch ein Team ausschreiben darf (fuer den Knopf "Neues Team ausschreiben") */
    private function ausschreibbareKreise(User $ich): array
    {
        $liste = [];
        foreach (Space::find()->where(['status' => Space::STATUS_ENABLED])->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])->all() as $kreis) {
            if (Module::istAn($kreis) && Teams::darfAusschreiben($kreis, $ich)) {
                $liste[] = $kreis;
            }
        }
        return $liste;
    }
}
