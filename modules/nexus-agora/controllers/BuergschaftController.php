<?php

namespace nexus\modules\agora\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\user\models\User;
use nexus\modules\agora\services\Buergen;
use nexus\modules\agora\services\Fehler;
use nexus\modules\agora\services\Texte;
use Yii;
use yii\web\NotFoundHttpException;

/** Persoenlich getroffen? Bestaetigen / zurueckziehen -- gilt fuer die Person, nicht je Kreis. */
class BuergschaftController extends Controller
{
    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
            [ControllerAccess::RULE_POST => ['bestaetigen', 'zurueckziehen']],
        ];
    }

    private function person(): User
    {
        $p = User::findOne(['id' => (int)Yii::$app->request->post('person', 0), 'status' => User::STATUS_ENABLED]);
        if ($p === null) {
            throw new NotFoundHttpException();
        }
        return $p;
    }

    /** Nur Ruecksprung innerhalb des Portals (relativer Pfad), sonst zum Profil */
    private function zurueck(User $p)
    {
        $ziel = (string)Yii::$app->request->post('zurueck', '');
        if ($ziel === '' || $ziel[0] !== '/' || str_starts_with($ziel, '//') || str_contains($ziel, '\\')) {
            $ziel = $p->getUrl();
        }
        return $this->redirect($ziel);
    }

    public function actionBestaetigen()
    {
        $p = $this->person();
        try {
            Buergen::bestaetigen(Yii::$app->user->getIdentity(), $p);
            Yii::$app->session->setFlash(AgoraController::FLASH, ['text' => Texte::t('bg_gespeichert', ['{name}' => $p->displayName]), 'fehler' => false]);
        } catch (Fehler $e) {
            Yii::$app->session->setFlash(AgoraController::FLASH, ['text' => $e->getMessage(), 'fehler' => true]);
        }
        return $this->zurueck($p);
    }

    public function actionZurueckziehen()
    {
        $p = $this->person();
        Buergen::zurueckziehen(Yii::$app->user->getIdentity(), $p);
        Yii::$app->session->setFlash(AgoraController::FLASH, ['text' => Texte::t('bg_zurueckgezogen', ['{name}' => $p->displayName]), 'fehler' => false]);
        return $this->zurueck($p);
    }
}
