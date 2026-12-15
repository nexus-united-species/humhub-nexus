<?php

namespace nexus\modules\ideen\controllers;

use humhub\components\access\ControllerAccess;
use humhub\modules\content\components\ContentContainerController;
use humhub\modules\content\models\Content;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\ideen\assets\IdeenAsset;
use nexus\modules\ideen\models\Gruppe;
use nexus\modules\ideen\models\Idee;
use nexus\modules\ideen\Module;
use nexus\modules\ideen\services\Rechte;
use nexus\modules\ideen\services\Texte;
use nexus\modules\ideen\services\Uebersetzen;
use Throwable;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * Ideenwand eines Kreises: Wand, Zettel aufhaengen/aendern/loeschen, Zettelseite (mit Kommentaren), Ordnen durch die
 * Kreisleitung (Gruppen, verschieben, zusammenlegen, Projekt-Karte daraus). Jede Aktion prueft, dass der Zettel zu
 * DIESEM Kreis gehoert. Alles, was etwas aendert, nur per POST.
 */
class WandController extends ContentContainerController
{
    public const FLASH = 'nexus-ideen';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
            [ControllerAccess::RULE_POST => ['speichern', 'loeschen', 'verschieben', 'zusammenlegen', 'trennen', 'projekt-anlegen',
                'gruppe-speichern', 'gruppe-loeschen', 'gruppe-schieben']],
        ];
    }

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        if (!$this->contentContainer instanceof Space || !Module::istAn($this->contentContainer)) {
            throw new NotFoundHttpException();
        }
        if (!Rechte::istImKreis($this->kreis(), $this->ich())) {
            throw new ForbiddenHttpException(Texte::t('nur_im_kreis'));
        }
        IdeenAsset::register($this->view);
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

    private function idee(int $id): Idee
    {
        $idee = Idee::imKreis($this->kreis())->andWhere(['nexus_idee.id' => $id])->one();
        if ($idee === null) {
            throw new NotFoundHttpException();
        }
        return $idee;
    }

    private function gruppe(int $id): Gruppe
    {
        $g = Gruppe::findOne(['id' => $id, 'kreis_id' => $this->kreis()->id]);
        if ($g === null) {
            throw new NotFoundHttpException();
        }
        return $g;
    }

    private function nurLeitung(): void
    {
        if (!Rechte::istLeitung($this->kreis(), $this->ich())) {
            throw new ForbiddenHttpException();
        }
    }

    private function meldung(string $text, bool $fehler = false): void
    {
        Yii::$app->session->setFlash(self::FLASH, ['text' => $text, 'fehler' => $fehler]);
    }

    private function zurWand()
    {
        return $this->redirect($this->kreis()->createUrl('/nexus-ideen/wand/index'));
    }

    private function zumZettel(Idee $idee)
    {
        return $this->redirect($idee->getUrl());
    }

    // ------------------------------------------------------------------ Wand

    public function actionIndex()
    {
        $kreis = $this->kreis();
        $gruppen = Gruppe::fuer($kreis);
        $ideen = Idee::imKreis($kreis)->andWhere(['nexus_idee.zusammengelegt_mit' => null])
            ->orderBy(['nexus_idee.created_at' => SORT_DESC, 'nexus_idee.id' => SORT_DESC])->all();

        $erste = (int)$gruppen[0]->id;
        $ids = array_map(fn(Gruppe $g) => (int)$g->id, $gruppen);
        $jeGruppe = array_fill_keys($ids, []);
        foreach ($ideen as $idee) {
            $g = in_array((int)$idee->gruppe_id, $ids, true) ? (int)$idee->gruppe_id : $erste;
            $jeGruppe[$g][] = $idee;
        }

        return $this->render('index', [
            'kreis' => $kreis,
            'gruppen' => $gruppen,
            'jeGruppe' => $jeGruppe,
            'zahlen' => $this->zahlen($ideen),
            'leitung' => Rechte::istLeitung($kreis, $this->ich()),
        ]);
    }

    /**
     * Kommentare und Gefaellt mir aller Zettel in zwei Abfragen (statt zwei je Zettel).
     *
     * @param Idee[] $ideen
     * @return array<int, array{k: int, g: int}>
     */
    private function zahlen(array $ideen): array
    {
        if ($ideen === []) {
            return [];
        }
        $inhaltZuIdee = [];
        foreach ($ideen as $i) {
            $inhaltZuIdee[(int)$i->content->id] = (int)$i->id;
        }
        $zahlen = array_fill_keys(array_values($inhaltZuIdee), ['k' => 0, 'g' => 0]);
        $k = (new \yii\db\Query())->select(['content_id', 'n' => 'COUNT(*)'])->from('comment')
            ->where(['content_id' => array_keys($inhaltZuIdee)])->groupBy('content_id')->all();
        foreach ($k as $z) {
            $zahlen[$inhaltZuIdee[(int)$z['content_id']]]['k'] = (int)$z['n'];
        }
        // Gefaellt mir am Zettel selbst (nicht an Kommentaren): content_addon_record_id ist dann leer (HumHub 1.19)
        $g = (new \yii\db\Query())->select(['content_id', 'n' => 'COUNT(*)'])->from('like')
            ->where(['content_id' => array_keys($inhaltZuIdee), 'content_addon_record_id' => null])->groupBy('content_id')->all();
        foreach ($g as $z) {
            $zahlen[$inhaltZuIdee[(int)$z['content_id']]]['g'] = (int)$z['n'];
        }
        return $zahlen;
    }

    // ------------------------------------------------------------------ Zettel

    public function actionAnsicht(int $id)
    {
        $idee = $this->idee($id);
        $kreis = $this->kreis();
        $leitung = Rechte::istLeitung($kreis, $this->ich());
        $ziel = $idee->zusammengelegt_mit ? Idee::imKreis($kreis)->andWhere(['nexus_idee.id' => $idee->zusammengelegt_mit])->one() : null;
        $zusammengelegte = Idee::imKreis($kreis)->andWhere(['nexus_idee.zusammengelegt_mit' => $idee->id])->all();
        $andere = $leitung && $ziel === null
            ? Idee::imKreis($kreis)->andWhere(['nexus_idee.zusammengelegt_mit' => null])->andWhere(['!=', 'nexus_idee.id', $idee->id])
                ->orderBy(['nexus_idee.titel' => SORT_ASC])->all()
            : [];

        return $this->render('ansicht', [
            'kreis' => $kreis,
            'idee' => $idee,
            'gruppen' => Gruppe::fuer($kreis),
            'leitung' => $leitung,
            'darfAendern' => Rechte::darfAendern($idee, $this->ich()),
            'ziel' => $ziel,
            'zusammengelegte' => $zusammengelegte,
            'andere' => $andere,
            'karte' => $this->karte($idee),
            'projekte' => $leitung && $idee->projekt_karte_id === null && $ziel === null ? $this->projekte() : null,
            'uebersetzen' => Uebersetzen::noetig($idee),
        ]);
    }

    public function actionFormular(int $id = 0)
    {
        $idee = $id > 0 ? $this->idee($id) : new Idee($this->kreis(), Content::VISIBILITY_PRIVATE);
        if (!$idee->isNewRecord && !Rechte::darfAendern($idee, $this->ich())) {
            throw new ForbiddenHttpException();
        }
        if ($idee->isNewRecord) {
            $idee->farbe = 'gelb';
        }
        return $this->render('formular', ['kreis' => $this->kreis(), 'idee' => $idee]);
    }

    public function actionSpeichern(int $id = 0)
    {
        $kreis = $this->kreis();
        $ich = $this->ich();
        if ($id > 0) {
            $idee = $this->idee($id);
            if (!Rechte::darfAendern($idee, $ich)) {
                throw new ForbiddenHttpException();
            }
        } else {
            $idee = new Idee($kreis, Content::VISIBILITY_PRIVATE);
            $idee->kreis_id = $kreis->id;
            $idee->gruppe_id = Gruppe::erste($kreis)->id;
            $idee->created_at = date('Y-m-d H:i:s');
            $idee->created_by = $ich->id;
        }
        $r = Yii::$app->request;
        $idee->titel = (string)$r->post('titel');
        $idee->text = trim((string)$r->post('text')) ?: null;
        $farbe = (string)$r->post('farbe');
        $idee->farbe = in_array($farbe, Idee::FARBEN, true) ? $farbe : 'gelb';
        $idee->fileList = $r->post('fileList');
        if (!$idee->isNewRecord) {
            $idee->updated_at = date('Y-m-d H:i:s');
        }
        if (!$idee->save()) {
            return $this->render('formular', ['kreis' => $kreis, 'idee' => $idee]);
        }
        if (!empty($idee->fileList)) {
            $idee->fileManager->attach($idee->fileList);
        }
        $this->meldung(Texte::t($id > 0 ? 'gespeichert' : 'aufgehaengt'));
        return $id > 0 ? $this->zumZettel($idee) : $this->zurWand();
    }

    public function actionLoeschen(int $id)
    {
        $idee = $this->idee($id);
        if (!Rechte::darfAendern($idee, $this->ich())) {
            throw new ForbiddenHttpException();
        }
        // Zusammengelegte Zettel kommen wieder auf die Wand, statt mit zu verschwinden
        Idee::updateAll(['zusammengelegt_mit' => null], ['zusammengelegt_mit' => $idee->id]);
        $idee->delete();
        $this->meldung(Texte::t('geloescht'));
        return $this->zurWand();
    }

    public function actionUebersetzen(int $id)
    {
        $idee = $this->idee($id);
        try {
            $t = Uebersetzen::idee($idee);
        } catch (Throwable $e) {
            Yii::warning('nexus-ideen: Uebersetzen: ' . $e->getMessage(), 'nexus-ideen');
            return $this->asJson(['ok' => false, 'fehler' => Texte::t('tr_fehler')]);
        }
        return $this->asJson([
            'ok' => true,
            'titel' => $t['titel'],
            'text' => Yii::$app->formatter->asNtext($t['text']),
        ]);
    }

    // ------------------------------------------------------------------ Ordnen (Kreisleitung)

    public function actionVerschieben(int $id)
    {
        $this->nurLeitung();
        $idee = $this->idee($id);
        $g = $this->gruppe((int)Yii::$app->request->post('gruppe'));
        $idee->updateAttributes(['gruppe_id' => $g->id]);
        $this->meldung(Texte::t('verschoben', ['{gruppe}' => $g->anzeige()]));
        return $this->zumZettel($idee);
    }

    public function actionZusammenlegen(int $id)
    {
        $this->nurLeitung();
        $idee = $this->idee($id);
        $ziel = $this->idee((int)Yii::$app->request->post('mit'));
        if ((int)$ziel->id === (int)$idee->id || $ziel->zusammengelegt_mit !== null) {
            throw new NotFoundHttpException();
        }
        // Wer schon in diesem Zettel steckte, haengt jetzt direkt am Ziel (keine Ketten)
        Idee::updateAll(['zusammengelegt_mit' => $ziel->id], ['zusammengelegt_mit' => $idee->id]);
        $idee->updateAttributes(['zusammengelegt_mit' => $ziel->id]);
        $this->meldung(Texte::t('zusammengelegt', ['{titel}' => $ziel->titel]));
        return $this->zumZettel($ziel);
    }

    public function actionTrennen(int $id)
    {
        $this->nurLeitung();
        $idee = $this->idee($id);
        $idee->updateAttributes(['zusammengelegt_mit' => null]);
        $this->meldung(Texte::t('getrennt'));
        return $this->zumZettel($idee);
    }

    // ------------------------------------------------------------------ Projekt-Karte daraus

    private function projekteDa(): bool
    {
        return class_exists(\nexus\modules\projekte\models\Projekt::class)
            && $this->kreis()->moduleManager->isEnabled('nexus-projekte');
    }

    /** Aktive Projekte des Kreises, in denen ich Karten anlegen darf -- null, wenn es keine Projekt-Tafeln gibt */
    private function projekte(): ?array
    {
        if (!$this->projekteDa()) {
            return null;
        }
        $liste = \nexus\modules\projekte\models\Projekt::find()
            ->where(['space_id' => $this->kreis()->id, 'status' => 'aktiv'])->orderBy(['titel' => SORT_ASC])->all();
        return array_values(array_filter($liste, fn($p) => \nexus\modules\projekte\services\Rechte::darfLeiten($p, $this->ich())));
    }

    private function karte(Idee $idee): ?object
    {
        if ($idee->projekt_karte_id === null || !class_exists(\nexus\modules\projekte\models\Karte::class)) {
            return null;
        }
        return \nexus\modules\projekte\models\Karte::findOne(['id' => $idee->projekt_karte_id]);
    }

    public function actionProjektAnlegen(int $id)
    {
        $this->nurLeitung();
        $idee = $this->idee($id);
        if ($idee->projekt_karte_id !== null && $this->karte($idee) !== null) {
            return $this->zumZettel($idee);
        }
        $projektId = (int)Yii::$app->request->post('projekt');
        $projekt = null;
        foreach ($this->projekte() ?? [] as $p) {
            if ((int)$p->id === $projektId) {
                $projekt = $p;
            }
        }
        if ($projekt === null) {
            throw new NotFoundHttpException();
        }

        $karte = new \nexus\modules\projekte\models\Karte([
            'projekt_id' => $projekt->id,
            'spalte' => 'offen',
            'art' => 'aufgabe',
            'titel' => mb_substr($idee->titel, 0, 190),
            'beschreibung' => $idee->text,
            'created_by' => $this->ich()->id,
        ]);
        $karte->sortierung = (int)\nexus\modules\projekte\models\Karte::find()->where(['projekt_id' => $projekt->id])->max('sortierung') + 1;
        $karte->setzeLinks([['titel' => '💡 ' . Texte::t('link_idee'), 'url' => $idee->getUrl()]]);
        if (!$karte->save()) {
            $this->meldung(implode(' ', $karte->getFirstErrors()), true);
            return $this->zumZettel($idee);
        }
        // Zettel wandert in "Umsetzen", wenn es die Gruppe noch gibt
        $umsetzen = Gruppe::findOne(['kreis_id' => $this->kreis()->id, 'schluessel' => 'umsetzen']);
        $idee->updateAttributes(['projekt_karte_id' => $karte->id] + ($umsetzen !== null ? ['gruppe_id' => $umsetzen->id] : []));
        $this->meldung(Texte::t('projekt_angelegt', ['{projekt}' => $projekt->titel]));
        return $this->zumZettel($idee);
    }

    // ------------------------------------------------------------------ Gruppen (Kreisleitung)

    public function actionGruppen()
    {
        $this->nurLeitung();
        $kreis = $this->kreis();
        $gruppen = Gruppe::fuer($kreis);
        $anzahl = [];
        foreach ($gruppen as $g) {
            $anzahl[(int)$g->id] = (int)Idee::imKreis($kreis)->andWhere(['nexus_idee.gruppe_id' => $g->id, 'nexus_idee.zusammengelegt_mit' => null])->count();
        }
        return $this->render('gruppen', ['kreis' => $kreis, 'gruppen' => $gruppen, 'anzahl' => $anzahl]);
    }

    private function zuDenGruppen()
    {
        return $this->redirect($this->kreis()->createUrl('/nexus-ideen/wand/gruppen'));
    }

    public function actionGruppeSpeichern(int $g = 0)
    {
        $this->nurLeitung();
        $kreis = $this->kreis();
        $r = Yii::$app->request;
        if ($g > 0) {
            $gruppe = $this->gruppe($g);
        } else {
            if (count(Gruppe::fuer($kreis)) >= Gruppe::MAX_JE_KREIS) {
                $this->meldung(Texte::t('gruppen_max', ['{n}' => Gruppe::MAX_JE_KREIS]), true);
                return $this->zuDenGruppen();
            }
            $gruppe = new Gruppe(['kreis_id' => $kreis->id]);
            $gruppe->position = (int)Gruppe::find()->where(['kreis_id' => $kreis->id])->max('position') + 10;
        }
        $name = trim((string)$r->post('name'));
        // Standardgruppe: leerer Name = wieder der uebersetzte Standardname
        if ($name === '' && $gruppe->schluessel === null) {
            $this->meldung(Texte::t('gruppe_name_fehlt'), true);
            return $this->zuDenGruppen();
        }
        $gruppe->name = $name === '' ? null : $name;
        $gruppe->eingeklappt = $r->post('eingeklappt') ? 1 : 0;
        if (!$gruppe->save()) {
            $this->meldung(implode(' ', $gruppe->getFirstErrors()), true);
            return $this->zuDenGruppen();
        }
        $this->meldung(Texte::t('gruppe_gespeichert'));
        return $this->zuDenGruppen();
    }

    public function actionGruppeLoeschen(int $g)
    {
        $this->nurLeitung();
        $kreis = $this->kreis();
        $gruppe = $this->gruppe($g);
        $alle = Gruppe::fuer($kreis);
        if (count($alle) <= 1) {
            $this->meldung(Texte::t('gruppe_letzte'), true);
            return $this->zuDenGruppen();
        }
        // Zettel gehen in die erste verbleibende Gruppe, nichts verschwindet
        $ziel = null;
        foreach ($alle as $x) {
            if ((int)$x->id !== (int)$gruppe->id) {
                $ziel = $x;
                break;
            }
        }
        Idee::updateAll(['gruppe_id' => $ziel->id], ['gruppe_id' => $gruppe->id, 'kreis_id' => $kreis->id]);
        $gruppe->delete();
        $this->meldung(Texte::t('gruppe_geloescht', ['{ziel}' => $ziel->anzeige()]));
        return $this->zuDenGruppen();
    }

    public function actionGruppeSchieben(int $g)
    {
        $this->nurLeitung();
        $alle = Gruppe::fuer($this->kreis());
        $hoch = Yii::$app->request->post('richtung') === 'hoch';
        foreach ($alle as $i => $x) {
            if ((int)$x->id !== $g) {
                continue;
            }
            $j = $hoch ? $i - 1 : $i + 1;
            if (isset($alle[$j])) {
                [$alle[$i], $alle[$j]] = [$alle[$j], $alle[$i]];
            }
            break;
        }
        foreach ($alle as $i => $x) {
            $x->updateAttributes(['position' => ($i + 1) * 10]);
        }
        return $this->zuDenGruppen();
    }
}
