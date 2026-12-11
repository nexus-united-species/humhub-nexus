<?php

namespace nexus\modules\gaeste\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use nexus\modules\gaeste\Gast;
use nexus\modules\gaeste\models\GastEintrag;
use nexus\modules\gaeste\Module;
use nexus\modules\gaeste\services\Gaeste;
use nexus\modules\gaeste\services\Texte;
use RuntimeException;
use Yii;

/**
 * Seiten fuer den Gast selbst: Link oeffnen (= anmelden), Charta, Mitgestalter werden, Zugang beendet.
 * Der Link funktioniert ohne Anmeldung -- deshalb ControllerAccess wie HumHubs eigene Registrierung.
 */
class ZugangController extends Controller
{
    public $access = ControllerAccess::class;

    private const LAYOUT_DRAUSSEN = '@humhub/modules/user/views/layouts/main';

    /** Link geoeffnet */
    public function actionIndex(string $t = '')
    {
        $g = Gaeste::perSchluessel($t);
        if ($g === null) {
            return $this->meldung(Texte::t('link_ungueltig_titel'), Texte::t('link_ungueltig'));
        }
        if (!$g->istGueltig()) {
            return $this->beendetFuer($g);
        }
        $ich = Yii::$app->user->getIdentity();
        if ($ich !== null && (int)$ich->id === (int)$g->user_id) {
            return $this->weiter($g);
        }
        if ($ich !== null) {
            // Jemand anderes ist in diesem Browser angemeldet (oft: wer eingeladen hat und den Link ausprobiert)
            $this->layout = self::LAYOUT_DRAUSSEN;
            return $this->render('andere_sitzung', ['name' => $ich->displayName, 't' => $t, 'gast' => $g->user->displayName]);
        }
        return $this->anmeldenUndWeiter($g);
    }

    /** "Trotzdem als Gast weiter": bisherige Anmeldung beenden */
    public function actionFortfahren()
    {
        $this->forcePostRequest();
        $g = Gaeste::perSchluessel((string)Yii::$app->request->post('t', ''));
        if ($g === null || !$g->istGueltig()) {
            return $this->meldung(Texte::t('link_ungueltig_titel'), Texte::t('link_ungueltig'));
        }
        Yii::$app->user->logout();
        return $this->anmeldenUndWeiter($g);
    }

    public function actionCharta()
    {
        $g = $this->ichAlsGast();
        if (Yii::$app->request->isPost) {
            if (Yii::$app->request->post('charta') === '1') {
                Gaeste::chartaBestaetigen($g);
                return $this->weiter($g);
            }
            Yii::$app->session->setFlash('nexus-gaeste-fehler', Texte::t('charta_fehlt'));
        }
        return $this->render('charta', ['g' => $g, 'link' => Module::instanz()->chartaLink(),
            'fehler' => Yii::$app->session->getFlash('nexus-gaeste-fehler')]);
    }

    /** Mitgestalter werden: E-Mail eintragen, dann ueber die normale Registrierung mit genau dieser Adresse */
    public function actionAufstieg()
    {
        $g = $this->ichAlsGast();
        $fehler = null;
        if (Yii::$app->request->isPost) {
            try {
                Gaeste::emailSetzen($g, (string)Yii::$app->request->post('email', ''));
                $g->refresh();
                $g->user->refresh();
            } catch (RuntimeException $e) {
                $fehler = $e->getMessage();
            }
        }
        return $this->render('aufstieg', ['g' => $g, 'email' => (string)$g->user->email, 'fehler' => $fehler,
            'registrieren' => Module::instanz()->registrierenLink()]);
    }

    public function actionBeendet()
    {
        return $this->meldung(Texte::t('beendet_titel'), Texte::t('beendet'));
    }

    // ─────────────────────────────────────────────────────────────────────────────

    private function anmeldenUndWeiter(GastEintrag $g)
    {
        if (!Gaeste::anmelden($g)) {
            return $this->beendetFuer($g);
        }
        Gast::vergessen();
        return $this->weiter($g);
    }

    private function weiter(GastEintrag $g)
    {
        if ($g->charta_am === null) {
            return $this->redirect(['/nexus-gaeste/zugang/charta']);
        }
        return $this->redirect($g->kreis->createUrl());
    }

    private function beendetFuer(GastEintrag $g)
    {
        $wer = $g->einlader?->displayName;
        $text = Texte::t($g->status() === 'ausgeladen' ? 'ausgeladen' : 'abgelaufen');
        if ($wer !== null && $g->istGast()) {
            $text .= ' ' . Texte::t('beendet_wer', ['{name}' => $wer]);
        }
        if (!$g->istGast()) {
            $text = Texte::t('schon_mitgestalter');
        }
        return $this->meldung(Texte::t('beendet_titel'), $text);
    }

    private function meldung(string $titel, string $text)
    {
        $this->layout = self::LAYOUT_DRAUSSEN;
        return $this->render('meldung', ['titel' => $titel, 'text' => $text]);
    }

    private function ichAlsGast(): GastEintrag
    {
        $id = (int)Yii::$app->user->id;
        $g = $id > 0 && Gast::ist($id) ? Gaeste::eintragVon($id) : null;
        if ($g === null) {
            throw new \yii\web\NotFoundHttpException();
        }
        return $g;
    }
}
