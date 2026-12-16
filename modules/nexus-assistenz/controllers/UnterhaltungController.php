<?php

namespace nexus\modules\assistenz\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\mail\models\Message;
use nexus\modules\assistenz\Module;
use nexus\modules\assistenz\services\Assistenz;
use nexus\modules\assistenz\services\Texte;
use yii\filters\VerbFilter;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use Yii;

/** "Nur fuer mich" und "wieder dazuholen" -- nur fuer die Person selbst, nur in ihren Unterhaltungen zu zweit */
class UnterhaltungController extends Controller
{
    protected function getAccessRules()
    {
        return [[ControllerAccess::RULE_LOGGED_IN_ONLY]];
    }

    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'verben' => ['class' => VerbFilter::class, 'actions' => ['nur-ich' => ['POST'], 'dazu' => ['POST']]],
        ]);
    }

    public function actionNurIch($id)
    {
        [$dienst, $nachricht, $werte] = $this->pruefen((int)$id);
        $dienst->nurFuerInhaber($nachricht);
        $this->view->success(Texte::t('fertig_nur_ich', $werte));
        return $this->redirect(['/mail/mail/index', 'id' => $nachricht->id]);
    }

    public function actionDazu($id)
    {
        [$dienst, $nachricht, $werte] = $this->pruefen((int)$id);
        $dienst->dazuholen($nachricht);
        $this->view->success(Texte::t('fertig_dazu', $werte));
        return $this->redirect(['/mail/mail/index', 'id' => $nachricht->id]);
    }

    /** @return array{0: Assistenz, 1: Message, 2: array} */
    private function pruefen(int $id): array
    {
        $modul = Module::instanz();
        if ($modul === null || !$modul->aktiv() || (int)Yii::$app->user->id !== $modul->inhaber) {
            throw new ForbiddenHttpException();
        }
        $nachricht = Message::findOne($id);
        if ($nachricht === null || !$nachricht->isParticipant(Yii::$app->user->identity)) {
            throw new NotFoundHttpException();
        }
        $dienst = new Assistenz($modul);
        if (!$dienst->unterhaltungZuZweit($nachricht)) {
            throw new ForbiddenHttpException();
        }
        $werte = ['{inhaber}' => Yii::$app->user->identity->displayName, '{namen}' => $dienst->namen()];
        return [$dienst, $nachricht, $werte];
    }
}
