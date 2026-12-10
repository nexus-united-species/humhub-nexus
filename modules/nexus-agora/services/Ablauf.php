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
use nexus\modules\agora\models\Stimme;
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
        self::uebernimm($a, $daten);
        if (!$a->save()) {
            throw new Fehler(implode(' ', $a->getErrorSummary(false)));
        }
        return $a;
    }

    public static function entwurfAendern(Antrag $a, User $ich, array $daten): void
    {
        if (!Regeln::darfEntwurfAendern($a, $ich)) {
            throw new Fehler(Texte::t('nicht_erlaubt'));
        }
        self::uebernimm($a, $daten);
        if (!$a->save()) {
            throw new Fehler(implode(' ', $a->getErrorSummary(false)));
        }
    }

    private static function uebernimm(Antrag $a, array $daten): void
    {
        $a->title = (string)($daten['title'] ?? '');
        $a->description = (string)($daten['description'] ?? '');
        $kat = (string)($daten['category'] ?? '');
        $a->category = $kat === '' ? null : $kat;
        // Etappe 1: nur Ja / Nein / Enthaltung
        $a->votingMode = Antrag::YES_NO_ABSTAIN;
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
        Historie::schreibe($a, 'PROPOSAL_CREATED', $ich, ['title' => $a->title, 'votingMode' => $a->votingMode, 'category' => $a->category]);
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
        if (!in_array($wahl, [Stimme::YES, Stimme::NO, Stimme::ABSTAIN], true)) {
            throw new Fehler(Texte::t('wahl_fehlt'));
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
        $s->updatedAt = $jetzt;
        $s->save(false);
        $neu = ['choice' => $s->choice, 'selectedOptionId' => $s->selectedOptionId, 'reasoning' => $s->reasoning];
        Historie::schreibe($a, $alt === null ? 'VOTE_CAST' : 'VOTE_CHANGED', $ich, $alt === null ? $neu : ['old' => $alt, 'new' => $neu]);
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
            $tx->commit();
        } catch (Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
        self::benachrichtige(AbstimmungBeendet::class, $a, null);
        return true;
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
