<?php

namespace nexus\modules\marktplatz\controllers;

use humhub\components\Controller;
use humhub\modules\user\models\User;
use nexus\modules\marktplatz\models\Anzeige;
use nexus\modules\marktplatz\models\Kategorie;
use nexus\modules\marktplatz\models\Meldung;
use nexus\modules\marktplatz\models\Waehrung;
use nexus\modules\marktplatz\services\Fehler;
use nexus\modules\marktplatz\services\Markt;
use nexus\modules\marktplatz\services\Rechte;
use nexus\modules\marktplatz\services\Texte;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * Verwaltung: Meldungen und ausgeblendete Anzeigen (Moderation: Community-Team, Admins),
 * Waehrungen und Kategorien (nur Admins des Marktplatzes).
 */
class VerwaltungController extends Controller
{
    protected function getAccessRules()
    {
        return [['login']];
    }

    private function ich(): User
    {
        return Yii::$app->user->getIdentity();
    }

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        if (!Rechte::istModerator($this->ich())) {
            throw new ForbiddenHttpException(Texte::t('keine_rechte'));
        }
        return true;
    }

    private function nurAdmin(): void
    {
        if (!Rechte::istAdmin($this->ich())) {
            throw new ForbiddenHttpException(Texte::t('keine_rechte'));
        }
    }

    private function zurueck(string $text, bool $fehler = false, string $anker = '')
    {
        Yii::$app->session->setFlash(MarktController::FLASH, ['text' => $text, 'fehler' => $fehler]);
        return $this->redirect(['index', '#' => $anker ?: null]);
    }

    public function actionIndex()
    {
        return $this->render('index', [
            'meldungen' => Meldung::find()->where(['erledigt_am' => null])->with('anzeige')->orderBy(['erstellt_am' => SORT_ASC])->all(),
            'ausgeblendet' => Anzeige::find()->where(['ausgeblendet' => 1])->orderBy(['geaendert_am' => SORT_DESC])->limit(100)->all(),
            'waehrungen' => Waehrung::alle(),
            'kategorien' => Kategorie::alle(),
            'istAdmin' => Rechte::istAdmin($this->ich()),
            'meldung' => Yii::$app->session->getFlash(MarktController::FLASH),
        ]);
    }

    public function actionMeldungErledigt(int $id)
    {
        $this->forcePostRequest();
        $m = Meldung::findOne(['id' => $id]) ?? throw new NotFoundHttpException();
        Markt::meldungErledigt($m, $this->ich());
        return $this->zurueck(Texte::t('meldung_erledigt_ok'), false, 'meldungen');
    }

    public function actionWaehrung(?int $id = null)
    {
        $this->forcePostRequest();
        $this->nurAdmin();
        $w = $id ? (Waehrung::findOne(['id' => $id]) ?? throw new NotFoundHttpException()) : new Waehrung(['art' => 'waehrung', 'aktiv' => 1]);
        $p = (array)Yii::$app->request->post('Waehrung', []);
        $w->setzeName(trim((string)($p['name'] ?? '')));
        $w->zeichen = (string)($p['zeichen'] ?? '');
        $w->symbol = (string)($p['symbol'] ?? '');
        $w->art = (string)($p['art'] ?? 'waehrung');
        $w->beschreibung = (string)($p['beschreibung'] ?? '');
        $w->link = (string)($p['link'] ?? '');
        $w->sortierung = (int)($p['sortierung'] ?? ($w->isNewRecord ? (int)Waehrung::find()->max('sortierung') + 10 : $w->sortierung));
        $w->aktiv = !empty($p['aktiv']) ? 1 : 0;
        if (!$w->save()) {
            return $this->zurueck(implode(' ', $w->getErrorSummary(true)), true, 'waehrungen');
        }
        Waehrung::vergessen();
        return $this->zurueck(Texte::t('gespeichert'), false, 'waehrungen');
    }

    public function actionKategorie(?int $id = null)
    {
        $this->forcePostRequest();
        $this->nurAdmin();
        $k = $id ? (Kategorie::findOne(['id' => $id]) ?? throw new NotFoundHttpException()) : new Kategorie(['aktiv' => 1, 'namen' => '{}']);
        $p = (array)Yii::$app->request->post('Kategorie', []);
        $name = trim(mb_substr((string)($p['name'] ?? ''), 0, 80));
        if ($name === '') {
            return $this->zurueck(Texte::t('name_pflicht'), true, 'kategorien');
        }
        $k->setzeName($name);
        if ($k->isNewRecord) {
            $k->schluessel = 'k' . substr(sha1($name . microtime()), 0, 12);
            $k->sortierung = (int)Kategorie::find()->max('sortierung') + 10;
        } else {
            $k->sortierung = (int)($p['sortierung'] ?? $k->sortierung);
        }
        $k->symbol = (string)($p['symbol'] ?? '');
        $k->aktiv = !empty($p['aktiv']) ? 1 : 0;
        $k->hinweis_lebensmittel = !empty($p['hinweis_lebensmittel']) ? 1 : 0;
        if (!$k->save()) {
            return $this->zurueck(implode(' ', $k->getErrorSummary(true)), true, 'kategorien');
        }
        Kategorie::vergessen();
        return $this->zurueck(Texte::t('gespeichert'), false, 'kategorien');
    }
}
