<?php

namespace nexus\modules\marktplatz\controllers;

use humhub\components\Controller;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\marktplatz\models\Abo;
use nexus\modules\marktplatz\models\Anzeige;
use nexus\modules\marktplatz\models\Bild;
use nexus\modules\marktplatz\models\Kategorie;
use nexus\modules\marktplatz\models\Merk;
use nexus\modules\marktplatz\models\Waehrung;
use nexus\modules\marktplatz\Module;
use nexus\modules\marktplatz\services\Abos;
use nexus\modules\marktplatz\services\Bilder;
use nexus\modules\marktplatz\services\Fehler;
use nexus\modules\marktplatz\services\Markt;
use nexus\modules\marktplatz\services\Rechte;
use nexus\modules\marktplatz\services\Suche;
use nexus\modules\marktplatz\services\Texte;
use nexus\modules\marktplatz\services\Uebersetzen;
use nexus\modules\marktplatz\services\Vertrauen;
use Throwable;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

/** Marktplatz fuer angemeldete Menschen: Uebersicht, Anzeige, Formular, Meine Anzeigen */
class MarktController extends Controller
{
    public const FLASH = 'nexus-marktplatz';

    protected function getAccessRules()
    {
        return [['login']];
    }

    private function ich(): User
    {
        return Yii::$app->user->getIdentity();
    }

    private function anzeigeOder404(int $id): Anzeige
    {
        $a = Anzeige::findOne(['id' => $id]);
        if ($a === null || !Rechte::darfSehen($a, $this->ich())) {
            throw new NotFoundHttpException(Texte::t('nicht_gefunden'));
        }
        return $a;
    }

    private function zurueck(string $text, array $ziel, bool $fehler = false): Response
    {
        Yii::$app->session->setFlash(self::FLASH, ['text' => $text, 'fehler' => $fehler]);
        return $this->redirect($ziel);
    }

    public function actionIndex()
    {
        $r = Yii::$app->request;
        $filter = [
            'q' => trim((string)$r->get('q', '')),
            'art' => (string)$r->get('art', ''),
            'kategorie' => (int)$r->get('kategorie', 0),
            'waehrung' => (int)$r->get('waehrung', 0),
            'kreis' => (int)$r->get('kreis', 0),
            'ort' => trim((string)$r->get('ort', '')),
            'km' => in_array((int)$r->get('km', 50), Suche::UMKREISE, true) ? (int)$r->get('km', 50) : 50,
        ];
        if (is_numeric($r->get('lat')) && is_numeric($r->get('lng')) && $filter['ort'] !== '') {
            $filter['lat'] = (float)$r->get('lat');
            $filter['lng'] = (float)$r->get('lng');
        }
        return $this->render('index', [
            'filter' => $filter,
            'ansicht' => $r->get('ansicht') === 'karte' ? 'karte' : 'liste',
            'treffer' => Suche::liste($filter),
            'kategorien' => Kategorie::aktive(),
            'waehrungen' => Waehrung::aktive(),
            'kreis' => $filter['kreis'] ? Space::findOne(['id' => $filter['kreis']]) : null,
            'gemerkt' => Markt::gemerkt((int)$this->ich()->id),
            'istModerator' => Rechte::istModerator($this->ich()),
            'eingestellt' => Module::instanz()->marktKreis() !== null,
            'meldung' => Yii::$app->session->getFlash(self::FLASH),
        ]);
    }

    public function actionAnzeige(int $id)
    {
        $a = $this->anzeigeOder404($id);
        $ich = $this->ich();
        return $this->render('anzeige', [
            'a' => $a,
            'ich' => $ich,
            'eigene' => Rechte::istEigene($a, $ich),
            'darfBearbeiten' => Rechte::darfBearbeiten($a, $ich),
            'darfLoeschen' => Rechte::darfLoeschen($a, $ich),
            'istModerator' => Rechte::istModerator($ich),
            'gemerkt' => Merk::find()->where(['user_id' => $ich->id, 'anzeige_id' => $a->id])->exists(),
            'vertrauen' => Vertrauen::anzahl((int)$a->user_id),
            'uebersetzen' => Uebersetzen::noetig($a),
            'ortskreis' => $a->ortskreis_id ? Space::findOne(['id' => $a->ortskreis_id]) : null,
            'meldung' => Yii::$app->session->getFlash(self::FLASH),
        ]);
    }

    public function actionFormular(?int $id = null)
    {
        $a = $id ? $this->anzeigeOder404($id) : null;
        if ($a !== null && !Rechte::darfBearbeiten($a, $this->ich())) {
            throw new NotFoundHttpException(Texte::t('nicht_gefunden'));
        }
        if (Module::instanz()->marktKreis() === null) {
            return $this->zurueck(Texte::t('nicht_eingestellt'), ['index'], true);
        }
        return $this->render('formular', $this->formularDaten($a, null, null));
    }

    private function formularDaten(?Anzeige $a, ?array $eingabe, ?string $fehler): array
    {
        return [
            'a' => $a,
            'eingabe' => $eingabe,
            'fehler' => $fehler,
            'kategorien' => Kategorie::aktive() + ($a !== null && isset(Kategorie::alle()[$a->kategorie_id]) ? [$a->kategorie_id => Kategorie::alle()[$a->kategorie_id]] : []),
            'waehrungen' => Waehrung::aktive(),
            'ortsKreise' => Markt::ortsKreise($this->ich()),
            'ortssuche' => class_exists('nexus\modules\karte\services\Ortssuche') && Yii::$app->hasModule('nexus-karte'),
        ];
    }

    public function actionSpeichern(?int $id = null)
    {
        $this->forcePostRequest();
        $a = $id ? $this->anzeigeOder404($id) : null;
        $daten = (array)Yii::$app->request->post('Anzeige', []);
        try {
            $a = Markt::speichern($a, $this->ich(), $daten, UploadedFile::getInstancesByName('bilder'));
        } catch (Fehler $e) {
            return $this->render('formular', $this->formularDaten($id ? $this->anzeigeOder404($id) : null, $daten, $e->getMessage()));
        }
        if (!$id) {
            Abos::melden($a);
        }
        return $this->zurueck(Texte::t($id ? 'gespeichert' : 'aufgegeben'), ['anzeige', 'id' => $a->id]);
    }

    public function actionStand(int $id)
    {
        $this->forcePostRequest();
        $a = $this->anzeigeOder404($id);
        try {
            Markt::standSetzen($a, $this->ich(), (string)Yii::$app->request->post('stand'));
        } catch (Fehler $e) {
            return $this->zurueck($e->getMessage(), ['anzeige', 'id' => $id], true);
        }
        return $this->zurueck(Texte::t('stand_gesetzt'), [Yii::$app->request->post('zurueck') === 'meine' ? 'meine' : 'anzeige', 'id' => $id]);
    }

    public function actionVerlaengern(int $id)
    {
        $this->forcePostRequest();
        $a = $this->anzeigeOder404($id);
        try {
            Markt::verlaengern($a, $this->ich());
        } catch (Fehler $e) {
            return $this->zurueck($e->getMessage(), ['meine'], true);
        }
        return $this->zurueck(sprintf(Texte::t('verlaengert'), Texte::datum($a->bis)), [Yii::$app->request->post('zurueck') === 'anzeige' ? 'anzeige' : 'meine', 'id' => $id]);
    }

    public function actionLoeschen(int $id)
    {
        $this->forcePostRequest();
        $a = $this->anzeigeOder404($id);
        $eigene = Rechte::istEigene($a, $this->ich());
        try {
            Markt::loeschen($a, $this->ich());
        } catch (Fehler $e) {
            return $this->zurueck($e->getMessage(), ['anzeige', 'id' => $id], true);
        }
        return $this->zurueck(Texte::t('geloescht'), $eigene ? ['meine'] : ['/nexus-marktplatz/verwaltung/index']);
    }

    public function actionMerken(int $id)
    {
        $this->forcePostRequest();
        $a = $this->anzeigeOder404($id);
        $an = Markt::merkenUmschalten($a, $this->ich());
        if (Yii::$app->request->isAjax) {
            return $this->asJson(['gemerkt' => $an, 'text' => Texte::t($an ? 'gemerkt' : 'merken')]);
        }
        return $this->redirect(Yii::$app->request->referrer ?: ['anzeige', 'id' => $id]);
    }

    public function actionMelden(int $id)
    {
        $this->forcePostRequest();
        $a = $this->anzeigeOder404($id);
        try {
            Markt::melden($a, $this->ich(), (string)Yii::$app->request->post('grund', ''));
        } catch (Fehler $e) {
            return $this->zurueck($e->getMessage(), ['anzeige', 'id' => $id], true);
        }
        return $this->zurueck(Texte::t('gemeldet'), ['anzeige', 'id' => $id]);
    }

    public function actionAusblenden(int $id)
    {
        $this->forcePostRequest();
        $a = $this->anzeigeOder404($id);
        try {
            Markt::ausblenden($a, $this->ich(), (string)Yii::$app->request->post('grund', ''));
        } catch (Fehler $e) {
            return $this->zurueck($e->getMessage(), ['anzeige', 'id' => $id], true);
        }
        return $this->zurueck(Texte::t('ausgeblendet_ok'), ['anzeige', 'id' => $id]);
    }

    public function actionEinblenden(int $id)
    {
        $this->forcePostRequest();
        $a = $this->anzeigeOder404($id);
        try {
            Markt::einblenden($a, $this->ich());
        } catch (Fehler $e) {
            return $this->zurueck($e->getMessage(), ['anzeige', 'id' => $id], true);
        }
        return $this->zurueck(Texte::t('eingeblendet_ok'), ['anzeige', 'id' => $id]);
    }

    /** Suchauftrag aus den aktuellen Filtern der Uebersicht */
    public function actionAbo()
    {
        $this->forcePostRequest();
        $f = (array)Yii::$app->request->post('Filter', []);
        try {
            Abos::anlegen($this->ich(), $f);
        } catch (Fehler $e) {
            return $this->zurueck($e->getMessage(), ['meine', '#' => 'suchauftraege'], true);
        }
        return $this->zurueck(Texte::t('abo_gespeichert'), ['meine', '#' => 'suchauftraege']);
    }

    public function actionAboLoeschen(int $id)
    {
        $this->forcePostRequest();
        $abo = Abo::findOne(['id' => $id]) ?? throw new NotFoundHttpException();
        try {
            Abos::loeschen($abo, $this->ich());
        } catch (Fehler $e) {
            return $this->zurueck($e->getMessage(), ['meine'], true);
        }
        return $this->zurueck(Texte::t('abo_geloescht'), ['meine', '#' => 'suchauftraege']);
    }

    public function actionMeine()
    {
        $ich = $this->ich();
        $merk = Markt::gemerkt((int)$ich->id);
        return $this->render('meine', [
            'eigene' => Anzeige::find()->where(['user_id' => $ich->id])->with(['bilder', 'kategorie', 'preise'])->orderBy(['erstellt_am' => SORT_DESC])->all(),
            'gemerkte' => $merk === [] ? [] : array_values(array_filter(
                Anzeige::find()->where(['id' => $merk])->with(['bilder', 'kategorie', 'preise', 'anbieter'])->orderBy(['erstellt_am' => SORT_DESC])->all(),
                fn(Anzeige $a) => Rechte::darfSehen($a, $ich)
            )),
            'gemerkt' => $merk,
            'abos' => Abo::find()->where(['user_id' => $ich->id])->orderBy(['erstellt_am' => SORT_DESC])->all(),
            'meldung' => Yii::$app->session->getFlash(self::FLASH),
        ]);
    }

    /** Bild einer Anzeige -- nur fuer Angemeldete, nur Bilder, die zu einer Anzeige gehoeren */
    public function actionBild(string $d, int $k = 0)
    {
        $pfad = Bild::find()->where(['datei' => $d])->exists() ? Bilder::pfad($d, $k === 1) : null;
        if ($pfad === null) {
            throw new NotFoundHttpException();
        }
        $antwort = Yii::$app->response;
        header_remove('Pragma');
        header_remove('Expires');
        $antwort->headers->set('Cache-Control', 'private, max-age=31536000, immutable');
        $antwort->headers->set('X-Content-Type-Options', 'nosniff');
        return $antwort->sendFile($pfad, $d, ['mimeType' => Bilder::MIME[pathinfo($d, PATHINFO_EXTENSION)] ?? 'application/octet-stream', 'inline' => true]);
    }

    /** Ort suchen ueber die Ortssuche der Gemeinschaftskarte (vom Server aus, nur Orte, nie Adressen) */
    public function actionOrtssuche(string $q = '')
    {
        $klasse = 'nexus\modules\karte\services\Ortssuche';
        if (!class_exists($klasse) || !Yii::$app->hasModule('nexus-karte')) {
            return $this->asJson(['ok' => false, 'treffer' => []]);
        }
        try {
            [$treffer, $ok] = $klasse::suche($q);
        } catch (Throwable $e) {
            Yii::warning('nexus-marktplatz: Ortssuche: ' . $e->getMessage(), 'nexus-marktplatz');
            [$treffer, $ok] = [[], false];
        }
        return $this->asJson(['ok' => $ok, 'treffer' => array_map(fn($t) => $t + ['kurz' => self::kurzerOrt($t['name'])], $treffer)]);
    }

    /** "Würzburg, Bayern, Deutschland" -> "Würzburg" (der volle Name steht als Hinweis daneben) */
    private static function kurzerOrt(string $name): string
    {
        return trim(explode(',', $name)[0]);
    }

    public function actionUebersetzen(int $id)
    {
        $a = $this->anzeigeOder404($id);
        try {
            $t = Uebersetzen::anzeige($a);
        } catch (Throwable $e) {
            Yii::warning('nexus-marktplatz: Uebersetzen: ' . $e->getMessage(), 'nexus-marktplatz');
            return $this->asJson(['ok' => false, 'fehler' => Texte::t('tr_fehler')]);
        }
        return $this->asJson([
            'ok' => true,
            'titel' => $t['titel'],
            'beschreibung' => Yii::$app->formatter->asNtext($t['beschreibung']),
        ]);
    }
}
