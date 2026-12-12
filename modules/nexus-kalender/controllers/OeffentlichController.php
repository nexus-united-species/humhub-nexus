<?php

namespace nexus\modules\kalender\controllers;

use humhub\components\Controller;
use nexus\modules\kalender\Module;
use nexus\modules\kalender\services\Datei;
use nexus\modules\kalender\services\Texte;
use nexus\modules\teilen\services\Texte as TeilenTexte;
use Yii;
use yii\helpers\Url;
use yii\web\NotFoundHttpException;

/**
 * Oeffentliche Seite des Kalenders -- auch fuer Gaeste, zum Weitergeben und Herunterladen. Gibt es nur, wenn
 * 'oeffentlich' an ist, der Kalender kein Entwurf mehr ist und das Modul nexus-teilen da ist (Rahmen, Einladung,
 * Fusszeile mit Impressum und Datenschutz). Sonst 404 -- auch fuer die Datei und das Deckblatt.
 */
class OeffentlichController extends Controller
{
    public $layout = '@nexus-teilen/views/layouts/oeffentlich';

    public function init()
    {
        parent::init();
        if (!Module::instanz()?->oeffentlichAktiv()) {
            throw new NotFoundHttpException();
        }
    }

    public function actionIndex(string $sprache = '')
    {
        $modul = Module::instanz();
        $seitenSprache = in_array($sprache, \nexus\modules\teilen\Module::SPRACHEN, true) ? $sprache : TeilenTexte::sprache();
        if ($seitenSprache !== substr((string)Yii::$app->language, 0, 2)) {
            Yii::$app->language = $seitenSprache;
        }
        if (!is_file($modul->datei('index.html'))) {
            throw new NotFoundHttpException();
        }
        $adresse = Url::to(['/nexus-kalender/oeffentlich/index'], true);
        $this->view->params['nexusTeilen'] = [
            'sprache' => $seitenSprache,
            'titel' => Texte::titel(),
            'beschreibung' => Texte::t('oeffentlich_text'),
            'bild' => is_file($modul->datei('deckblatt.jpg'))
                ? Url::to(['/nexus-kalender/oeffentlich/deckblatt'], true)
                : Url::to(Yii::$app->view->theme->getBaseUrl() . '/resources/img/nexus-logo-voll.jpg', true),
            'adresse' => $adresse,
            'indexieren' => false,
            'sprachfassungen' => [],
            // Der Kalender braucht mehr Breite als ein Lesetext
            'zusatzKopf' => '<style>.rahmen{max-width:1100px}</style>',
        ];
        // Nicht in Suchmaschinen: Der Kalender zeigt Namen und Fotos von Mitgestaltern; weitergeben ja, auffindbar nein
        Yii::$app->response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $this->render('index', [
            't' => TeilenTexte::alle($seitenSprache),
            'adresse' => $adresse,
            'megabyte' => Datei::megabyte(),
            'imPortal' => Yii::$app->user->isGuest ? null : Url::to(['/nexus-kalender/kalender/index'], true),
            'skript' => (string)file_get_contents(dirname(__DIR__) . '/resources/weitergeben.js'),
        ]);
    }

    public function actionInhalt()
    {
        return Datei::inhalt();
    }

    /** Fuer die Vorschau, wenn der Link in WhatsApp, Telegram, Signal ... eingefuegt wird */
    public function actionDeckblatt()
    {
        return Datei::deckblatt();
    }

    public function actionHerunterladen()
    {
        return Datei::herunterladen();
    }
}
