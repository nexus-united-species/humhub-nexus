<?php

namespace nexus\modules\projekte\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;

/** Frueher "Teams – mach mit"; seit 10.12.2026 Teil von "Mitgestalten" -- alte Links fuehren dorthin. */
class TeamsController extends Controller
{
    protected function getAccessRules()
    {
        return [[ControllerAccess::RULE_LOGGED_IN_ONLY]];
    }

    public function actionIndex()
    {
        return $this->redirect(['/nexus-projekte/mitgestalten/index']);
    }
}
