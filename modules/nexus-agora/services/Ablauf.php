<?php

namespace nexus\modules\agora\services;

use humhub\modules\content\models\Content;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\agora\models\Antrag;
use nexus\modules\agora\models\Bearbeitung;
use nexus\modules\agora\models\Beschluss;
use nexus\modules\agora\models\Einstellung;
use nexus\modules\agora\models\Historie;
use nexus\modules\agora\models\Option;
use nexus\modules\agora\models\Stimme;
use nexus\modules\agora\models\Uebertragung;
use humhub\modules\user\models\User as Konto;
use nexus\modules\agora\Module;
use nexus\modules\agora\notifications\AbstimmungBeendet;
use nexus\modules\agora\notifications\AbstimmungGestartet;
use nexus\modules\agora\notifications\AntragBearbeitet;
use nexus\modules\agora\notifications\AntragNeu;
use Throwable;
use Yii;

/**
 * Ablauf eines Antrags (Uebergabe Abschnitt 5):
 * DRAFT -> DISCUSSION -> VOTING -> (7 Tage) VOTING_ENDED -> (Nachfrist 0) DECIDED -> ARCHIVED; WITHDRAWN aus DRAFT/DISCUSSION.
 * Jeder Schritt prueft zuerst die Regel (Regeln.php) und wirft sonst eine Fehler-Meldung.
 */
class Ablauf
{
    public static function entwurfAnlegen(Space $kreis, User $ich, array $daten): Antrag
    {
        $grund = Regeln::anlegenGesperrt($kreis, $ich);
        if ($grund !== null) {
            throw new Fehler($grund);
        }
        $a = new Antrag($kreis, Content::VISIBILITY_PRIVATE);
        $a->content->state = Content::STATE_DRAFT;
        $a->uid = Antrag::neueUid();
        $a->cellId = $kreis->id;
        $a->creatorId = $ich->id;
        $a->creatorName = $ich->displayName;
        $a->status = Antrag::DRAFT;
        $a->createdAt = Zeit::jetzt();
        $a->quorumRequired = Module::QUORUM;
        $a->gracePeriodHours = Module::NACHFRIST_STUNDEN;
        $a->version = 1;
        $a->votingMode = Antrag::YES_NO_ABSTAIN;
        $optionen = self::uebernimm($a, $daten);
        $tx = Yii::$app->db->beginTransaction();
        try {
            if (!$a->save()) {
                throw new Fehler(implode(' ', $a->getErrorSummary(false)));
            }
            self::optionenSchreiben($a, $optionen);
            $tx->commit();
        } catch (Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
        return $a;
    }

    public static function entwurfAendern(Antrag $a, User $ich, array $daten): void
    {
        if (!Regeln::darfEntwurfAendern($a, $ich)) {
            throw new Fehler(Texte::t('nicht_erlaubt'));
        }
        $optionen = self::uebernimm($a, $daten);
        $tx = Yii::$app->db->beginTransaction();
        try {
            if (!$a->save()) {
                throw new Fehler(implode(' ', $a->getErrorSummary(false)));
            }
            self::optionenSchreiben($a, $optionen);
            $tx->commit();
        } catch (Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
    }

    /**
     * Uebernimmt Titel, Text, Kategorie, Abstimmungsart. Liefert die Optionen (nur bei Auswahl):
     * leere Optionen werden vorher entfernt, mindestens 2 noetig; bei Ja/Nein/Enthaltung keine Optionen.
     * Eine Kandidatenwahl ist (wie in der OneApp) nicht anlegbar.
     * @return string[]
     */
    private static function uebernimm(Antrag $a, array $daten): array
    {
        $a->title = (string)($daten['title'] ?? '');
        $a->description = (string)($daten['description'] ?? '');
        $kat = (string)($daten['category'] ?? '');
        $a->category = $kat === '' ? null : $kat;
        $art = (string)($daten['votingMode'] ?? Antrag::YES_NO_ABSTAIN);
        $a->votingMode = $art === Antrag::SINGLE_CHOICE ? Antrag::SINGLE_CHOICE : Antrag::YES_NO_ABSTAIN;
        if ($a->votingMode === Antrag::YES_NO_ABSTAIN) {
            return [];
        }
        $optionen = [];
        foreach ((array)($daten['options'] ?? []) as $o) {
            $o = trim((string)$o);
            if ($o !== '') {
                $optionen[] = mb_substr($o, 0, 190);
            }
        }
        if (count($optionen) < 2) {
            throw new Fehler(Texte::t('optionen_mindestens'));
        }
        if (count($optionen) > self::MAX_OPTIONEN) {
            throw new Fehler(Texte::t('optionen_hoechstens', ['{n}' => self::MAX_OPTIONEN]));
        }
        if (count(array_unique(array_map('mb_strtolower', $optionen))) !== count($optionen)) {
            throw new Fehler(Texte::t('optionen_doppelt'));
        }
        return $optionen;
    }

    private const MAX_OPTIONEN = 20;

    /** Optionen eines Entwurfs ersetzen (nur im Entwurf aenderbar) */
    private static function optionenSchreiben(Antrag $a, array $labels): void
    {
        Option::deleteAll(['proposalId' => $a->id]);
        foreach (array_values($labels) as $i => $label) {
            (new Option(['uid' => Antrag::neueUid(), 'proposalId' => $a->id, 'position' => $i, 'label' => $label, 'status' => 'ACTIVE']))->insert(false);
        }
    }

    public static function entwurfLoeschen(Antrag $a, User $ich): void
    {
        if (!Regeln::darfEntwurfAendern($a, $ich)) {
            throw new Fehler(Texte::t('nicht_erlaubt'));
        }
        // Historie bleibt (eigene Tabelle ohne Verknuepfung)
        $a->hardDelete();
    }

    public static function zurDiskussion(Antrag $a, User $ich): void
    {
        if (!Regeln::darfEntwurfAendern($a, $ich)) {
            throw new Fehler(Texte::t('nicht_erlaubt'));
        }
        $a->status = Antrag::DISCUSSION;
        $a->discussionStartedAt = Zeit::jetzt();
        $a->content->state = Content::STATE_PUBLISHED;
        $a->save(false);
        $a->content->save(false);
        Historie::schreibe($a, 'PROPOSAL_CREATED', $ich, ['title' => $a->title, 'votingMode' => $a->votingMode, 'category' => $a->category,
            'options' => array_map(fn(Option $o) => $o->label, $a->optionen)]);
        Historie::schreibe($a, 'PROPOSAL_STATUS_CHANGED', $ich, ['from' => Antrag::DRAFT, 'to' => Antrag::DISCUSSION]);
        self::benachrichtige(AntragNeu::class, $a, $ich);
    }

    public static function bearbeiten(Antrag $a, User $ich, string $titel, string $text, string $grund): void
    {
        if (!Regeln::darfInDiskussionBearbeiten($a, $ich)) {
            throw new Fehler(Texte::t('nicht_erlaubt'));
        }
        $titel = trim($titel);
        $text = trim($text);
        if ($titel === $a->title && $text === $a->description) {
            return;   // nichts geaendert -> keine neue Version
        }
        $alt = ['title' => $a->title, 'description' => $a->description, 'version' => (int)$a->version];
        $a->title = $titel;
        $a->description = $text;
        $a->version = $alt['version'] + 1;
        if (!$a->validate(['title', 'description'])) {
            throw new Fehler(implode(' ', $a->getErrorSummary(false)));
        }
        $a->save(false);
        $grund = trim($grund);
        (new Bearbeitung([
            'proposalId' => $a->id, 'editorId' => $ich->id,
            'oldTitle' => $alt['title'], 'newTitle' => $a->title,
            'oldDescription' => $alt['description'], 'newDescription' => $a->description,
            'editReason' => $grund === '' ? null : $grund,
            'versionBefore' => $alt['version'], 'versionAfter' => (int)$a->version, 'editedAt' => Zeit::jetzt(),
        ]))->insert(false);
        Historie::schreibe($a, 'PROPOSAL_EDITED', $ich, [
            'oldTitle' => $alt['title'], 'newTitle' => $a->title, 'versionBefore' => $alt['version'],
            'versionAfter' => (int)$a->version, 'editReason' => $grund === '' ? null : $grund,
        ]);
        self::benachrichtige(AntragBearbeitet::class, $a, $ich);
    }

    public static function zurueckziehen(Antrag $a, User $ich): void
    {
        if (!Regeln::darfZurueckziehen($a, $ich)) {
            throw new Fehler(Texte::t('nicht_erlaubt'));
        }
        $vorher = $a->status;
        $a->status = Antrag::WITHDRAWN;
        $a->withdrawnAt = Zeit::jetzt();
        $a->save(false);
        Historie::schreibe($a, 'PROPOSAL_WITHDRAWN', $ich, ['from' => $vorher]);
    }

    public static function starten(Antrag $a, User $ich): void
    {
        if (!Regeln::darfStarten($a, $ich)) {
            throw new Fehler(Texte::t('nicht_erlaubt'));
        }
        $grund = Regeln::startenGesperrt($a);
        if ($grund !== null) {
            throw new Fehler($grund);
        }
        $a->status = Antrag::VOTING;
        $a->votingStartedAt = Zeit::jetzt();
        $a->votingEndsAt = Zeit::inTagen(Module::ABSTIMMUNG_TAGE);
        // Stimmberechtigte und Buergschaftspflicht EINFRIEREN
        $berechtigt = Regeln::aktuelleStimmberechtigte($a->kreis());
        $a->eligibleVoters = json_encode($berechtigt);
        $a->requiredVouches = (int)Einstellung::fuer($a->cellId)->requiredVouches;
        $a->save(false);
        Historie::schreibe($a, 'PROPOSAL_STATUS_CHANGED', $ich, [
            'from' => Antrag::DISCUSSION, 'to' => Antrag::VOTING, 'votingEndsAt' => $a->votingEndsAt,
            'eligibleVotersCount' => count($berechtigt), 'requiredVouches' => (int)$a->requiredVouches,
        ]);
        self::benachrichtige(AbstimmungGestartet::class, $a, $ich);
    }

    public static function abstimmen(Antrag $a, User $ich, string $wahl, ?int $optionId, string $begruendung): void
    {
        if (!Regeln::darfAbstimmen($a, $ich)) {
            throw new Fehler(Texte::t('nicht_stimmberechtigt'));
        }
        if ($a->votingMode === Antrag::YES_NO_ABSTAIN) {
            if (!in_array($wahl, [Stimme::YES, Stimme::NO, Stimme::ABSTAIN], true) || $optionId !== null) {
                throw new Fehler(Texte::t('wahl_fehlt'));
            }
        } elseif ($wahl === Stimme::ABSTAIN) {
            $optionId = null;   // Enthaltung = ABSTAIN ohne Option
        } else {
            // Stimme fuer eine Option: nur eine aktive Option DIESES Antrags
            if ($optionId === null || !Option::find()->where(['id' => $optionId, 'proposalId' => $a->id, 'status' => 'ACTIVE'])->exists()) {
                throw new Fehler(Texte::t('wahl_fehlt_option'));
            }
            $wahl = Stimme::YES;
        }
        $begruendung = trim($begruendung);
        $jetzt = Zeit::jetzt();
        $s = Stimme::findOne(['proposalId' => $a->id, 'voterId' => $ich->id]);
        $alt = $s === null ? null : ['choice' => $s->choice, 'selectedOptionId' => $s->selectedOptionId, 'reasoning' => $s->reasoning];
        if ($s === null) {
            $s = new Stimme(['proposalId' => $a->id, 'voterId' => $ich->id, 'createdAt' => $jetzt]);
        }
        $s->choice = $wahl;
        $s->selectedOptionId = $optionId;
        $s->reasoning = $begruendung === '' ? null : mb_substr($begruendung, 0, 5000);
        // Buergschaftspflicht: festhalten, wer die Person ZUM ZEITPUNKT der Stimme bestaetigt hatte
        $s->vouchedBy = (int)$a->requiredVouches > 0 ? json_encode(Buergen::buergenVon((int)$ich->id)) : null;
        $s->updatedAt = $jetzt;
        $tx = Yii::$app->db->beginTransaction();
        try {
            $s->save(false);
            $neu = ['choice' => $s->choice, 'selectedOptionId' => $s->selectedOptionId, 'reasoning' => $s->reasoning];
            Historie::schreibe($a, $alt === null ? 'VOTE_CAST' : 'VOTE_CHANGED', $ich, $alt === null ? $neu : ['old' => $alt, 'new' => $neu]);
            // Die eigene Stimme hat immer Vorrang: eine aktive Uebertragung wird automatisch aufgehoben
            $u = Uebertragung::aktiveVon((int)$a->id, (int)$ich->id);
            if ($u !== null) {
                $u->status = Uebertragung::REVOKED;
                $u->updatedAt = $jetzt;
                $u->save(false);
                Historie::schreibe($a, 'DELEGATION_REVOKED_BY_DIRECT_VOTE', $ich, self::uebertragungDaten($u));
            }
            $tx->commit();
        } catch (Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
    }

    /**
     * Stimme uebertragen (Uebergabe Abschnitt 7): nur waehrend der Abstimmung, nicht bei Kandidatenwahl, nicht an sich
     * selbst, nicht nach eigener Stimme; Geber und Empfaenger bestaetigte Mitgestalter. Eine bestehende Uebertragung an
     * jemand anderes wird SUPERSEDED; an dieselbe Person passiert nichts.
     */
    public static function uebertragen(Antrag $a, User $ich, int $anId): void
    {
        self::uebertragungMoeglich($a);
        if ($anId === (int)$ich->id) {
            throw new Fehler(Texte::t('ue_nicht_selbst'));
        }
        if (Stimme::find()->where(['proposalId' => $a->id, 'voterId' => $ich->id])->exists()) {
            throw new Fehler(Texte::t('ue_schon_abgestimmt'));
        }
        $an = Konto::findOne(['id' => $anId, 'status' => Konto::STATUS_ENABLED]);
        if (!Regeln::istMitglied($a->kreis(), $ich) || $an === null || !Regeln::istMitglied($a->kreis(), $an)) {
            throw new Fehler(Texte::t('ue_nur_mitgestalter'));
        }
        $tx = Yii::$app->db->beginTransaction();
        try {
            // Zeile sperren, damit zwei gleichzeitige Klicks nicht zwei aktive Uebertragungen erzeugen
            Yii::$app->db->createCommand('SELECT id FROM nexus_agora_proposal WHERE id = :id FOR UPDATE', [':id' => $a->id])->queryScalar();
            $jetzt = Zeit::jetzt();
            $alt = Uebertragung::aktiveVon((int)$a->id, (int)$ich->id);
            if ($alt !== null && (int)$alt->delegateId === $anId) {
                $tx->rollBack();
                return;   // an dieselbe Person: nichts tun
            }
            if ($alt !== null) {
                $alt->status = Uebertragung::SUPERSEDED;
                $alt->updatedAt = $jetzt;
                $alt->save(false);
                Historie::schreibe($a, 'DELEGATION_SUPERSEDED', $ich, self::uebertragungDaten($alt));
            }
            $u = new Uebertragung(['proposalId' => $a->id, 'cellId' => $a->cellId, 'delegatorId' => $ich->id, 'delegateId' => $anId,
                'status' => Uebertragung::ACTIVE, 'createdAt' => $jetzt, 'updatedAt' => $jetzt]);
            $u->insert(false);
            Historie::schreibe($a, 'DELEGATION_CREATED', $ich, self::uebertragungDaten($u));
            $tx->commit();
        } catch (Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
    }

    /** Zuruecknehmen: nur ACTIVE, nur waehrend der Abstimmung vor dem Ende */
    public static function widerrufen(Antrag $a, User $ich): void
    {
        self::uebertragungMoeglich($a);
        $u = Uebertragung::aktiveVon((int)$a->id, (int)$ich->id);
        if ($u === null) {
            throw new Fehler(Texte::t('ue_keine'));
        }
        $u->status = Uebertragung::REVOKED;
        $u->updatedAt = Zeit::jetzt();
        $u->save(false);
        Historie::schreibe($a, 'DELEGATION_REVOKED', $ich, self::uebertragungDaten($u));
    }

    private static function uebertragungMoeglich(Antrag $a): void
    {
        if ($a->status !== Antrag::VOTING || time() >= (Zeit::stempel($a->votingEndsAt) ?? 0)) {
            throw new Fehler(Texte::t('ue_nur_abstimmung'));
        }
        if ($a->votingMode === Antrag::CANDIDATE_CHOICE) {
            throw new Fehler(Texte::t('ue_nicht_kandidaten'));
        }
    }

    public static function uebertragungDaten(Uebertragung $u): array
    {
        $namen = [];
        foreach (Konto::find()->where(['id' => [$u->delegatorId, $u->delegateId]])->all() as $k) {
            $namen[(int)$k->id] = $k->displayName;
        }
        return ['delegationId' => (int)$u->id, 'delegatorId' => (int)$u->delegatorId, 'delegatorName' => $namen[(int)$u->delegatorId] ?? null,
            'delegateId' => (int)$u->delegateId, 'delegateName' => $namen[(int)$u->delegateId] ?? null];
    }

    public static function archivieren(Antrag $a, User $ich): void
    {
        if (!Regeln::darfArchivieren($a, $ich)) {
            throw new Fehler(Texte::t('nicht_erlaubt'));
        }
        $a->status = Antrag::ARCHIVED;
        $a->archivedAt = Zeit::jetzt();
        $a->save(false);
        Historie::schreibe($a, 'PROPOSAL_ARCHIVED', $ich);
    }

    /** Abgelaufene Abstimmungen beenden und auszaehlen -- stuendlich und beim Oeffnen der Agora. */
    public static function faelligeAuswerten(?int $nurKreis = null): int
    {
        $q = Antrag::find()->select('id')->where(['or',
            ['and', ['status' => Antrag::VOTING], ['<=', 'votingEndsAt', Zeit::jetzt()]],
            ['status' => Antrag::VOTING_ENDED],
        ]);
        if ($nurKreis !== null) {
            $q->andWhere(['cellId' => $nurKreis]);
        }
        $n = 0;
        foreach ($q->column() as $id) {
            try {
                if (self::auswerten((int)$id)) {
                    $n++;
                }
            } catch (Throwable $e) {
                Yii::error('nexus-agora: Auswertung Antrag ' . $id . ': ' . $e->getMessage(), 'nexus-agora');
            }
        }
        return $n;
    }

    /**
     * Genau EINMAL je Antrag: Zeile wird gesperrt (FOR UPDATE), das Beschlussprotokoll hat einen eindeutigen
     * Schluessel. Zwei gleichzeitige Laeufe koennen also kein zweites Protokoll erzeugen.
     */
    public static function auswerten(int $id): bool
    {
        $db = Yii::$app->db;
        $tx = $db->beginTransaction();
        $ergebnis = null;
        $stichwahl = null;
        try {
            $status = $db->createCommand('SELECT status, votingEndsAt FROM nexus_agora_proposal WHERE id = :id FOR UPDATE', [':id' => $id])->queryOne();
            if ($status === false) {
                $tx->rollBack();
                return false;
            }
            $a = Antrag::findOne(['id' => $id]);
            if ($status['status'] === Antrag::VOTING) {
                if (Zeit::stempel($status['votingEndsAt']) > time()) {
                    $tx->rollBack();
                    return false;
                }
                $a->status = Antrag::VOTING_ENDED;
                $a->save(false);
                Historie::schreibe($a, 'PROPOSAL_STATUS_CHANGED', null, ['from' => Antrag::VOTING, 'to' => Antrag::VOTING_ENDED], 'System');
            } elseif ($status['status'] !== Antrag::VOTING_ENDED) {
                $tx->rollBack();
                return false;
            }
            // Nachfrist (in der Agora 0 Stunden)
            if (time() < (Zeit::stempel($a->votingEndsAt) ?? 0) + (int)$a->gracePeriodHours * 3600) {
                $tx->commit();
                return false;
            }
            $ergebnis = Auszaehlung::zaehle($a);
            foreach ($ergebnis['delegationEvents'] as [$ereignis, $uid]) {
                $u = Uebertragung::findOne($uid);
                Historie::schreibe($a, $ereignis, null, $u === null ? ['delegationId' => $uid] : self::uebertragungDaten($u), 'System');
            }
            $jetzt = Zeit::jetzt();
            $a->status = Antrag::DECIDED;
            $a->decidedAt = $jetzt;
            $a->resultSummary = $ergebnis['result'];
            $a->resultReason = $ergebnis['reason'];
            $a->resultYes = $ergebnis['yes'];
            $a->resultNo = $ergebnis['no'];
            $a->resultAbstain = $ergebnis['abstain'];
            $a->resultParticipation = round($ergebnis['participation'], 4);
            $a->save(false);
            self::beschlussSchreiben($a, $ergebnis);
            Historie::schreibe($a, 'RESULT_CALCULATED', null, [
                'result' => $ergebnis['result'], 'reason' => $ergebnis['reason'], 'yes' => $ergebnis['yes'], 'no' => $ergebnis['no'],
                'abstain' => $ergebnis['abstain'], 'participation' => round($ergebnis['participation'], 4), 'eligible' => $ergebnis['eligible'],
                'optionResults' => $ergebnis['optionResults'], 'tieOptionIds' => $ergebnis['tieOptionIds'],
            ], 'System');
            Historie::schreibe($a, 'PROPOSAL_STATUS_CHANGED', null, ['from' => Antrag::VOTING_ENDED, 'to' => Antrag::DECIDED], 'System');
            $stichwahl = $ergebnis['reason'] === 'TIE_REQUIRES_RUNOFF' ? self::stichwahlAnlegen($a, $ergebnis['tieOptionIds']) : null;
            $tx->commit();
        } catch (Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
        self::benachrichtige(AbstimmungBeendet::class, $a, null);
        if ($stichwahl !== null) {
            self::benachrichtige(AntragNeu::class, $stichwahl, null);
        }
        return true;
    }

    public const STICHWAHL_SYSTEM = 'Stichwahl-System';

    /**
     * Stichwahl (Uebergabe 6.4): neuer Antrag "Stichwahl: <Titel>", Auswahl aus genau den gleichauf liegenden Optionen,
     * startet direkt in der Diskussion, verweist auf den Ursprung. Je Ursprungsantrag nur EINE (eindeutiger Schluessel
     * runoffOfProposalId). Laeuft in derselben Transaktion wie die Auszaehlung.
     */
    private static function stichwahlAnlegen(Antrag $ursprung, array $gleichauf): ?Antrag
    {
        if (Antrag::find()->where(['runoffOfProposalId' => $ursprung->id])->exists()) {
            return null;
        }
        $labels = [];
        foreach (Option::find()->where(['id' => $gleichauf, 'proposalId' => $ursprung->id])->orderBy(['position' => SORT_ASC])->all() as $o) {
            $labels[] = $o->label;
        }
        $kreis = $ursprung->kreis();
        $s = new Antrag($kreis, Content::VISIBILITY_PRIVATE);
        $s->content->state = Content::STATE_PUBLISHED;
        $s->content->created_by = (int)$kreis->created_by;   // technischer Inhaber = Gruender; Ersteller ist das System
        $s->uid = Antrag::neueUid();
        $s->cellId = $kreis->id;
        $s->creatorId = null;
        $s->creatorName = self::STICHWAHL_SYSTEM;
        $s->title = mb_substr('Stichwahl: ' . $ursprung->title, 0, 190);
        $s->description = "Diese Stichwahl folgt aus einer unentschiedenen Abstimmung im Original-Antrag.\n\n"
            . "Zur Auswahl stehen die unentschiedenen Kandidaten/Optionen:\n" . implode("\n", array_map(fn($l) => '• ' . $l, $labels));
        $s->category = $ursprung->category;
        $s->votingMode = Antrag::SINGLE_CHOICE;
        $s->status = Antrag::DISCUSSION;
        $s->createdAt = Zeit::jetzt();
        $s->discussionStartedAt = $s->createdAt;
        $s->quorumRequired = Module::QUORUM;
        $s->gracePeriodHours = Module::NACHFRIST_STUNDEN;
        $s->version = 1;
        $s->runoffOfProposalId = $ursprung->id;
        $s->save(false);
        self::optionenSchreiben($s, $labels);
        Historie::schreibe($s, 'PROPOSAL_CREATED', null, ['title' => $s->title, 'votingMode' => $s->votingMode, 'options' => $labels,
            'runoffOfProposalId' => $ursprung->id], self::STICHWAHL_SYSTEM);
        Historie::schreibe($s, 'PROPOSAL_STATUS_CHANGED', null, ['from' => Antrag::DRAFT, 'to' => Antrag::DISCUSSION], self::STICHWAHL_SYSTEM);
        return $s;
    }

    private static function beschlussSchreiben(Antrag $a, array $e): void
    {
        $vorher = Beschluss::find()->where(['cellId' => $a->cellId])->orderBy(['id' => SORT_DESC])->select('hash')->scalar();
        $felder = [
            'proposalUid' => $a->uid, 'cellId' => (int)$a->cellId, 'result' => $e['result'], 'resultReason' => $e['reason'],
            'yesVotes' => $e['yes'], 'noVotes' => $e['no'], 'abstainVotes' => $e['abstain'],
            'participation' => round($e['participation'], 4), 'eligibleVotersCount' => $e['eligible'],
            'decidedAt' => $a->decidedAt, 'optionResults' => $e['optionResults'], 'tieOptionIds' => $e['tieOptionIds'],
            'countedVotes' => $e['counted'], 'previousHash' => $vorher ?: null,
        ];
        (new Beschluss([
            'proposalId' => $a->id, 'cellId' => $a->cellId, 'result' => $e['result'], 'resultReason' => $e['reason'],
            'yesVotes' => $e['yes'], 'noVotes' => $e['no'], 'abstainVotes' => $e['abstain'],
            'participation' => round($e['participation'], 4), 'eligibleVotersCount' => $e['eligible'], 'decidedAt' => $a->decidedAt,
            'optionResults' => $e['optionResults'] === null ? null : json_encode($e['optionResults']),
            'tieOptionIds' => $e['tieOptionIds'] === null ? null : json_encode($e['tieOptionIds']),
            'countedVotes' => json_encode($e['counted']),
            'previousHash' => $vorher ?: null,
            'hash' => hash('sha256', json_encode($felder, JSON_UNESCAPED_UNICODE)),
        ]))->insert(false);
    }

    /** Glocke an alle Mitgestalter des Kreises (der Ausloesende selbst bekommt nichts). Bewusst keine E-Mail-Vorgabe. */
    private static function benachrichtige(string $klasse, Antrag $a, ?User $von): void
    {
        try {
            $empfaenger = array_values(array_filter(Regeln::mitgestalter($a->kreis()), fn(User $u) => $von === null || (int)$u->id !== (int)$von->id));
            if ($empfaenger === []) {
                return;
            }
            $n = $klasse::instance()->about($a);
            if ($von !== null) {
                $n->from($von);
            }
            $n->sendBulk($empfaenger);
        } catch (Throwable $e) {
            Yii::error('nexus-agora: Benachrichtigung ' . $klasse . ': ' . $e->getMessage(), 'nexus-agora');
        }
    }
}
