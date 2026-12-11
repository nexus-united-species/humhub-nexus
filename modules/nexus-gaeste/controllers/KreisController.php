<?php

namespace nexus\modules\gaeste\controllers;

use humhub\components\access\ControllerAccess;
use humhub\modules\content\components\ContentContainerController;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\gaeste\assets\GaesteAsset;
use nexus\modules\gaeste\Gast;
use nexus\modules\gaeste\models\GastEintrag;
use nexus\modules\gaeste\Module;
use nexus\modules\gaeste\services\Gaeste;
use nexus\modules\gaeste\services\Texte;
use RuntimeException;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * Seite "Gaeste" im Kreis: Gaeste einladen, die eigenen (Kreisleitung: alle) verwalten, Gaeste fuer den Kreis ein-/ausschalten.
 * Der neue Link wird genau einmal gezeigt (gespeichert ist nur seine Pruefsumme).
 */
class KreisController extends ContentContainerController
{
    private const FLASH = 'nexus-gaeste';
    private const LINK = 'nexus-gaeste-link';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
            [ControllerAccess::RULE_POST => ['einladen', 'schalten', 'link', 'verlaengern', 'ausladen']],
        ];
    }

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        if (!$this->contentContainer instanceof Space || Gast::ist((int)Yii::$app->user->id)) {
            throw new NotFoundHttpException();
        }
        GaesteAsset::register($this->view);
        return true;
    }

    private function kreis(): Space
    {
        return $this->contentContainer;
    }

    private function ich(): User
    {
        return Yii::$app->user->getIdentity();
    }

    public function actionIndex()
    {
        $kreis = $this->kreis();
        $ich = $this->ich();
        $leitung = Gaeste::istLeitung($kreis, $ich);
        if (!$leitung && !Gaeste::darfEinladen($kreis, $ich)) {
            throw new ForbiddenHttpException();
        }
        $abfrage = GastEintrag::find()->where(['space_id' => $kreis->id, 'aufgestiegen_am' => null])->with(['user', 'einlader'])
            ->orderBy(['created_at' => SORT_DESC]);
        $alle = $abfrage->all();
        return $this->render('index', [
            'kreis' => $kreis,
            'ich' => $ich,
            'leitung' => $leitung,
            'an' => Module::istAn($kreis),
            'darfEinladen' => Gaeste::darfEinladen($kreis, $ich),
            'gaeste' => $alle,
            'neu' => Yii::$app->session->getFlash(self::LINK),
            'meldung' => Yii::$app->session->getFlash(self::FLASH),
            'fehler' => Yii::$app->session->getFlash(self::FLASH . '-fehler'),
            'dauer' => Module::instanz()->dauerMonate,
        ]);
    }

    public function actionEinladen()
    {
        $r = Yii::$app->request;
        try {
            [$g, $schluessel] = Gaeste::einladen($this->kreis(), $this->ich(), (string)$r->post('name', ''), (string)$r->post('email', ''));
            Yii::$app->session->setFlash(self::LINK, ['name' => self::name($g), 'link' => Gaeste::link($schluessel)]);
        } catch (RuntimeException $e) {
            Yii::$app->session->setFlash(self::FLASH . '-fehler', $e->getMessage());
        }
        return $this->zurueck();
    }

    public function actionSchalten()
    {
        if (!Gaeste::istLeitung($this->kreis(), $this->ich())) {
            throw new ForbiddenHttpException();
        }
        $an = Yii::$app->request->post('an') === '1';
        Module::schalten($this->kreis(), $an);
        Yii::$app->session->setFlash(self::FLASH, Texte::t($an ? 'eingeschaltet' : 'ausgeschaltet'));
        return $this->zurueck();
    }

    public function actionLink()
    {
        $g = $this->gast();
        $schluessel = Gaeste::neuerLink($g);
        Yii::$app->session->setFlash(self::LINK, ['name' => self::name($g), 'link' => Gaeste::link($schluessel), 'erneuert' => true]);
        return $this->zurueck();
    }

    public function actionVerlaengern()
    {
        $g = $this->gast();
        $warAusgeladen = $g->status() === 'ausgeladen';
        Gaeste::verlaengern($g);
        Yii::$app->session->setFlash(self::FLASH, Texte::t('verlaengert', ['{name}' => $g->user->displayName,
            '{datum}' => Yii::$app->formatter->asDate($g->gueltig_bis, 'medium')]));
        if ($warAusgeladen) {
            // Beim Ausladen wurde der alte Schluessel ungueltig -- der Gast braucht einen neuen Link
            Yii::$app->session->setFlash(self::LINK, ['name' => self::name($g), 'link' => Gaeste::link(Gaeste::neuerLink($g)), 'erneuert' => true]);
        }
        return $this->zurueck();
    }

    public function actionAusladen()
    {
        $g = $this->gast();
        Gaeste::ausladen($g, $this->ich());
        Yii::$app->session->setFlash(self::FLASH, Texte::t('ausgeladen_meldung', ['{name}' => $g->user->displayName]));
        return $this->zurueck();
    }

    /** Der Gast muss zu DIESEM Kreis gehoeren, und ich muss ihn verwalten duerfen */
    private function gast(): GastEintrag
    {
        $g = GastEintrag::findOne(['id' => (int)Yii::$app->request->post('g'), 'space_id' => $this->kreis()->id]);
        if ($g === null) {
            throw new NotFoundHttpException();
        }
        if (!Gaeste::darfVerwalten($g, $this->ich())) {
            throw new ForbiddenHttpException();
        }
        return $g;
    }

    /** Name ohne den Zusatz "(Gast)" -- fuer die Hinweise an die einladende Person */
    private static function name(GastEintrag $g): string
    {
        return trim(str_replace(Gaeste::MARKE, '', (string)$g->user->displayName));
    }

    private function zurueck()
    {
        return $this->redirect($this->kreis()->createUrl('/nexus-gaeste/kreis/index'));
    }
}
