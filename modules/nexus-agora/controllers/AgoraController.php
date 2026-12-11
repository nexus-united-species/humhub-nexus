<?php

namespace nexus\modules\agora\controllers;

use humhub\components\access\ControllerAccess;
use humhub\modules\content\components\ContentContainerController;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\agora\assets\AgoraAsset;
use nexus\modules\agora\models\Antrag;
use nexus\modules\agora\models\Bearbeitung;
use nexus\modules\agora\models\Beschluss;
use nexus\modules\agora\models\Einstellung;
use nexus\modules\agora\models\Historie;
use nexus\modules\agora\models\Stimme;
use nexus\modules\agora\models\Uebertragung;
use nexus\modules\agora\Module;
use nexus\modules\agora\services\Ablauf;
use nexus\modules\agora\services\Fehler;
use nexus\modules\agora\services\Regeln;
use nexus\modules\agora\services\Texte;
use Yii;
use yii\web\NotFoundHttpException;

/**
 * Agora eines Kreises: Liste, Antrag anlegen/bearbeiten, Antragsseite (Details, Diskussion, Historie),
 * alle Schritte als POST, Einstellungen. Jede Aktion prueft, dass der Antrag zu DIESEM Kreis gehoert.
 */
class AgoraController extends ContentContainerController
{
    public const FLASH = 'nexus-agora';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
            [ControllerAccess::RULE_POST => ['speichern', 'bearbeiten', 'schritt', 'stimme', 'uebertragen', 'widerrufen']],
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
        AgoraAsset::register($this->view);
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

    private function antrag(int $id): Antrag
    {
        $a = Antrag::findOne(['id' => $id, 'cellId' => $this->kreis()->id]);
        if ($a === null || !Regeln::darfSehen($a, $this->ich())) {
            throw new NotFoundHttpException();
        }
        return $a;
    }

    private function meldung(string $text, bool $fehler = false): void
    {
        Yii::$app->session->setFlash(self::FLASH, ['text' => $text, 'fehler' => $fehler]);
    }

    private function zurAnsicht(Antrag $a, string $reiter = 'details')
    {
        return $this->redirect($this->kreis()->createUrl('/nexus-agora/agora/ansicht', ['id' => $a->id, 'reiter' => $reiter]));
    }

    public function actionIndex(string $reiter = 'aktiv')
    {
        Ablauf::faelligeAuswerten($this->kreis()->id);
        $ich = $this->ich();
        $q = Antrag::find()->where(['cellId' => $this->kreis()->id]);
        if ($reiter === 'meine') {
            $q->andWhere(['creatorId' => $ich->id]);
        } elseif ($reiter === 'mitgestalter') {
            return $this->render('mitgestalter', [
                'kreis' => $this->kreis(),
                'ich' => $ich,
                'personen' => \humhub\modules\user\models\User::find()->alias('u')
                    ->innerJoin('space_membership m', 'm.user_id = u.id')
                    ->where(['m.space_id' => $this->kreis()->id, 'm.status' => \humhub\modules\space\models\Membership::STATUS_MEMBER, 'u.status' => User::STATUS_ENABLED])
                    ->andWhere(['not in', 'u.id', array_map('intval', Module::instanz()?->keineStimme ?? [])])->all(),
                'anzahlen' => \nexus\modules\agora\services\Buergen::anzahlenImKreis($this->kreis()),
                'meine' => \nexus\modules\agora\models\Buergschaft::find()->select('subjectId')->where(['voucherId' => $ich->id, 'withdrawn' => 0])->column(),
                'pflicht' => (int)Einstellung::fuer($this->kreis()->id)->requiredVouches,
                'anlegenGesperrt' => Regeln::anlegenGesperrt($this->kreis(), $ich),
                'darfEinstellungen' => Regeln::darfEinstellungen($this->kreis(), $ich),
                'darfExport' => Regeln::darfExport($this->kreis(), $ich),
            ]);
        } elseif ($reiter === 'abgeschlossen') {
            $q->andWhere(['status' => [Antrag::DECIDED, Antrag::ARCHIVED, Antrag::WITHDRAWN]]);
        } else {
            $reiter = 'aktiv';
            $q->andWhere(['status' => [Antrag::DISCUSSION, Antrag::VOTING, Antrag::VOTING_ENDED]]);
        }
        $antraege = $q->orderBy(['id' => SORT_DESC])->all();
        return $this->render('index', [
            'kreis' => $this->kreis(),
            'reiter' => $reiter,
            'antraege' => $antraege,
            'anlegenGesperrt' => Regeln::anlegenGesperrt($this->kreis(), $ich),
            'darfEinstellungen' => Regeln::darfEinstellungen($this->kreis(), $ich),
            'darfExport' => Regeln::darfExport($this->kreis(), $ich),
        ]);
    }

    /** Neuer Antrag, Entwurf aendern (?id=) oder Bearbeiten in der Diskussion (?id=, Status DISCUSSION) */
    public function actionFormular(int $id = 0)
    {
        $ich = $this->ich();
        if ($id === 0) {
            $grund = Regeln::anlegenGesperrt($this->kreis(), $ich);
            if ($grund !== null) {
                $this->meldung($grund, true);
                return $this->redirect($this->kreis()->createUrl('/nexus-agora/agora/index'));
            }
            $a = new Antrag();
        } else {
            $a = $this->antrag($id);
            if (!Regeln::darfEntwurfAendern($a, $ich) && !Regeln::darfInDiskussionBearbeiten($a, $ich)) {
                $this->meldung(Texte::t('nicht_erlaubt'), true);
                return $this->zurAnsicht($a);
            }
        }
        return $this->render('formular', ['kreis' => $this->kreis(), 'a' => $a]);
    }

    public function actionSpeichern(int $id = 0)
    {
        $daten = Yii::$app->request->post('Antrag', []);
        try {
            if ($id === 0) {
                $a = Ablauf::entwurfAnlegen($this->kreis(), $this->ich(), $daten);
            } else {
                $a = $this->antrag($id);
                Ablauf::entwurfAendern($a, $this->ich(), $daten);
            }
        } catch (Fehler $e) {
            $this->meldung($e->getMessage(), true);
            return $this->redirect($this->kreis()->createUrl('/nexus-agora/agora/formular', ['id' => $id]));
        }
        $this->meldung(Texte::t('gespeichert'));
        return $this->zurAnsicht($a);
    }

    public function actionBearbeiten(int $id)
    {
        $a = $this->antrag($id);
        $d = Yii::$app->request->post('Antrag', []);
        try {
            Ablauf::bearbeiten($a, $this->ich(), (string)($d['title'] ?? ''), (string)($d['description'] ?? ''), (string)Yii::$app->request->post('grund', ''));
            $this->meldung(Texte::t('gespeichert'));
        } catch (Fehler $e) {
            $this->meldung($e->getMessage(), true);
            return $this->redirect($this->kreis()->createUrl('/nexus-agora/agora/formular', ['id' => $id]));
        }
        return $this->zurAnsicht($a);
    }

    public function actionSchritt(int $id, string $schritt)
    {
        $a = $this->antrag($id);
        $ich = $this->ich();
        try {
            switch ($schritt) {
                case 'diskussion':
                    Ablauf::zurDiskussion($a, $ich);
                    break;
                case 'loeschen':
                    Ablauf::entwurfLoeschen($a, $ich);
                    $this->meldung(Texte::t('gespeichert'));
                    return $this->redirect($this->kreis()->createUrl('/nexus-agora/agora/index', ['reiter' => 'meine']));
                case 'zurueckziehen':
                    Ablauf::zurueckziehen($a, $ich);
                    break;
                case 'starten':
                    Ablauf::starten($a, $ich);
                    break;
                case 'archivieren':
                    Ablauf::archivieren($a, $ich);
                    break;
                default:
                    throw new NotFoundHttpException();
            }
            $this->meldung(Texte::t('gespeichert'));
        } catch (Fehler $e) {
            $this->meldung($e->getMessage(), true);
        }
        return $this->zurAnsicht($a);
    }

    public function actionStimme(int $id)
    {
        $a = $this->antrag($id);
        try {
            // Auswahl: "O<Nummer>" = Option, "ABSTAIN" = Enthaltung; Ja/Nein/Enthaltung wie gehabt
            $wahl = (string)Yii::$app->request->post('wahl', '');
            $optionId = null;
            if (preg_match('/^O(\d+)$/', $wahl, $m)) {
                $optionId = (int)$m[1];
                $wahl = Stimme::YES;
            }
            Ablauf::abstimmen($a, $this->ich(), $wahl, $optionId, (string)Yii::$app->request->post('begruendung', ''));
            $this->meldung(Texte::t('stimme_gespeichert'));
        } catch (Fehler $e) {
            $this->meldung($e->getMessage(), true);
        }
        return $this->zurAnsicht($a);
    }

    public function actionUebertragen(int $id)
    {
        $a = $this->antrag($id);
        try {
            Ablauf::uebertragen($a, $this->ich(), (int)Yii::$app->request->post('an', 0));
            $this->meldung(Texte::t('gespeichert'));
        } catch (Fehler $e) {
            $this->meldung($e->getMessage(), true);
        }
        return $this->zurAnsicht($a);
    }

    public function actionWiderrufen(int $id)
    {
        $a = $this->antrag($id);
        try {
            Ablauf::widerrufen($a, $this->ich());
            $this->meldung(Texte::t('gespeichert'));
        } catch (Fehler $e) {
            $this->meldung($e->getMessage(), true);
        }
        return $this->zurAnsicht($a);
    }

    public function actionAnsicht(int $id, string $reiter = 'details')
    {
        Ablauf::faelligeAuswerten($this->kreis()->id);
        $a = $this->antrag($id);
        $ich = $this->ich();
        $istMitglied = Regeln::istMitglied($this->kreis(), $ich);
        if (!in_array($reiter, ['details', 'diskussion', 'historie'], true) || ($reiter === 'diskussion' && (!$istMitglied || $a->status === Antrag::DRAFT))) {
            $reiter = 'details';
        }
        $stimmen = Stimme::find()->where(['proposalId' => $a->id])->orderBy(['updatedAt' => SORT_ASC])->all();
        $namen = [];
        $ids = array_unique(array_merge(array_map(fn($s) => (int)$s->voterId, $stimmen), $a->stimmberechtigte() ?? []));
        foreach (User::find()->where(['id' => $ids])->all() as $u) {
            $namen[(int)$u->id] = $u;
        }
        return $this->render('ansicht', [
            'kreis' => $this->kreis(),
            'a' => $a,
            'ich' => $ich,
            'reiter' => $reiter,
            'istMitglied' => $istMitglied,
            'stimmen' => $stimmen,
            'meine' => Stimme::findOne(['proposalId' => $a->id, 'voterId' => $ich->id]),
            'personen' => $namen,
            'bearbeitungen' => Bearbeitung::find()->where(['proposalId' => $a->id])->orderBy(['id' => SORT_ASC])->all(),
            'historie' => $reiter === 'historie' ? Historie::find()->where(['proposalId' => $a->id])->orderBy(['id' => SORT_ASC])->all() : [],
            'beschluss' => Beschluss::findOne(['proposalId' => $a->id]),
            'optionen' => $a->optionen,
            'meineUebertragung' => Uebertragung::aktiveVon((int)$a->id, (int)$ich->id),
            'anMich' => Uebertragung::aktiveAn((int)$a->id, (int)$ich->id),
            'stichwahl' => Antrag::findOne(['runoffOfProposalId' => $a->id]),
            'ursprung' => $a->runoffOfProposalId ? Antrag::findOne(['id' => $a->runoffOfProposalId, 'cellId' => $a->cellId]) : null,
        ]);
    }

    /** Export der Agora dieses Kreises (Gruender oder Systemadmin) -- fuer die spaetere Uebernahme in die OneApp */
    public function actionExport()
    {
        $kreis = $this->kreis();
        $ich = $this->ich();
        if (!Regeln::darfExport($kreis, $ich)) {
            throw new \yii\web\ForbiddenHttpException(Texte::t('keine_rechte'));
        }
        $daten = \nexus\modules\agora\services\Export::daten($kreis);
        $name = 'agora-' . preg_replace('/[^a-z0-9-]+/', '-', strtolower((string)$kreis->url)) . '-' . gmdate('Y-m-d') . '.json';
        return Yii::$app->response->sendContentAsFile(
            json_encode($daten, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $name,
            ['mimeType' => 'application/json']
        );
    }

    public function actionEinstellungen()
    {
        $kreis = $this->kreis();
        $darf = Regeln::darfEinstellungen($kreis, $this->ich());
        $e = Einstellung::fuer($kreis->id);
        if ($darf && Yii::$app->request->isPost) {
            $e->proposalWaitDays = (int)Yii::$app->request->post('proposalWaitDays', 0);
            $e->requiredVouches = (int)Yii::$app->request->post('requiredVouches', 0);
            $e->updated_at = gmdate('Y-m-d H:i:s');
            $e->updated_by = $this->ich()->id;
            if ($e->validate()) {
                $e->save(false);
                $this->meldung(Texte::t('gespeichert'));
                return $this->redirect($kreis->createUrl('/nexus-agora/agora/einstellungen'));
            }
            $this->meldung(implode(' ', $e->getErrorSummary(false)), true);
        }
        return $this->render('einstellungen', ['kreis' => $kreis, 'e' => $e, 'darf' => $darf]);
    }
}
