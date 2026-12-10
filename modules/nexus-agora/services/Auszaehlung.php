<?php

namespace nexus\modules\agora\services;

use nexus\modules\agora\models\Antrag;
use nexus\modules\agora\models\Option;
use nexus\modules\agora\models\Stimme;
use nexus\modules\agora\models\Uebertragung;

/**
 * Auszaehlung (Uebergabe Abschnitt 6) -- Reihenfolge der Pruefungen GENAU wie in der OneApp.
 * Gezaehlt werden nur Stimmen der beim Start eingefrorenen Stimmberechtigten, je Person die letzte
 * (die Tabelle haelt ohnehin nur eine je Person).
 */
class Auszaehlung
{
    /**
     * Abschnitt 8: Zahl der VERSCHIEDENEN Buergen (zum Zeitpunkt der Stimme), die unter den eingefrorenen
     * Stimmberechtigten sind, muss mindestens dem eingefrorenen Wert entsprechen.
     */
    public static function buergschaftErfuellt(Antrag $a, Stimme $s, array $berechtigt): bool
    {
        $noetig = (int)$a->requiredVouches;
        if ($noetig <= 0) {
            return true;
        }
        $buergen = $s->vouchedBy === null ? [] : (json_decode($s->vouchedBy, true) ?: []);
        $gueltig = array_unique(array_intersect(array_map('intval', $buergen), $berechtigt));
        return count(array_diff($gueltig, [(int)$s->voterId])) >= $noetig;
    }

    /**
     * @return array{result:string, reason:?string, yes:int, no:int, abstain:int, participation:float, eligible:int,
     *               optionResults:?array, tieOptionIds:?array, counted:array}
     */
    public static function zaehle(Antrag $a): array
    {
        $berechtigt = $a->stimmberechtigte() ?? [];
        $optionen = [];
        if ($a->votingMode !== Antrag::YES_NO_ABSTAIN) {
            foreach (Option::find()->where(['proposalId' => $a->id])->all() as $o) {
                $optionen[(int)$o->id] = $o;
            }
        }

        $gezaehlt = [];
        foreach (Stimme::find()->where(['proposalId' => $a->id])->orderBy(['createdAt' => SORT_ASC, 'id' => SORT_ASC])->all() as $s) {
            if (!in_array((int)$s->voterId, $berechtigt, true)) {
                continue;
            }
            if (!self::buergschaftErfuellt($a, $s, $berechtigt)) {
                continue;   // Buergschaftspflicht nicht erfuellt: die Stimme zaehlt nicht
            }
            if ($a->votingMode !== Antrag::YES_NO_ABSTAIN && $s->choice !== Stimme::ABSTAIN && !isset($optionen[(int)$s->selectedOptionId])) {
                continue;   // Stimme auf eine unbekannte Option ist ungueltig
            }
            $gezaehlt[] = [
                'voterId' => (int)$s->voterId,
                'choice' => $s->choice,
                'selectedOptionId' => $s->selectedOptionId === null ? null : (int)$s->selectedOptionId,
                'delegated' => false,
                'delegatedVia' => null,
            ];
        }
        // Stimmuebertragungen (Abschnitt 7) -- nicht bei Kandidatenwahl und nicht bei Buergschaftspflicht.
        // Feste Reihenfolge nach createdAt, dann id. NICHT weitergereicht: A -> B zaehlt nur, wenn B SELBST abstimmt.
        $ereignisse = [];
        if ($a->votingMode !== Antrag::CANDIDATE_CHOICE && (int)$a->requiredVouches === 0) {
            $direkt = [];
            foreach ($gezaehlt as $g) {
                $direkt[$g['voterId']] = $g;
            }
            $aktiv = Uebertragung::find()->where(['proposalId' => $a->id, 'status' => Uebertragung::ACTIVE])
                ->orderBy(['createdAt' => SORT_ASC, 'id' => SORT_ASC])->all();
            foreach ($aktiv as $u) {
                $von = (int)$u->delegatorId;
                $an = (int)$u->delegateId;
                if (!in_array($von, $berechtigt, true) || !in_array($an, $berechtigt, true)) {
                    $ereignisse[] = ['DELEGATION_INVALIDATED', (int)$u->id];   // 1./2. Geber oder Empfaenger nicht stimmberechtigt
                    continue;
                }
                if (isset($direkt[$von])) {
                    continue;   // 3. eigene Stimme gilt
                }
                if (!isset($direkt[$an])) {
                    $ereignisse[] = ['DELEGATION_EXPIRED', (int)$u->id];   // 4. Empfaenger hat nicht selbst abgestimmt
                    continue;
                }
                $gezaehlt[] = [   // 5. zusaetzliche Stimme mit der Wahl des Empfaengers
                    'voterId' => $von,
                    'choice' => $direkt[$an]['choice'],
                    'selectedOptionId' => $direkt[$an]['selectedOptionId'],
                    'delegated' => true,
                    'delegatedVia' => $an,
                ];
            }
        }

        $ja = count(array_filter($gezaehlt, fn($g) => $g['choice'] === Stimme::YES));
        $nein = count(array_filter($gezaehlt, fn($g) => $g['choice'] === Stimme::NO));
        $enth = count(array_filter($gezaehlt, fn($g) => $g['choice'] === Stimme::ABSTAIN));
        $anzahl = count($gezaehlt);
        $beteiligung = count($berechtigt) > 0 ? $anzahl / count($berechtigt) : 0.0;

        $erg = [
            'result' => 'invalid', 'reason' => null, 'yes' => $ja, 'no' => $nein, 'abstain' => $enth,
            'participation' => $beteiligung, 'eligible' => count($berechtigt),
            'optionResults' => null, 'tieOptionIds' => null, 'counted' => $gezaehlt, 'delegationEvents' => $ereignisse,
        ];

        if ($a->votingMode === Antrag::YES_NO_ABSTAIN) {
            if ($anzahl === 0) {
                $erg['reason'] = 'NO_VALID_VOTES';
            } elseif ($beteiligung < (float)$a->quorumRequired) {
                $erg['reason'] = 'QUORUM_NOT_MET';
            } elseif ($enth === $anzahl) {
                $erg['reason'] = 'ALL_ABSTAIN';
            } elseif ($ja > $nein) {
                $erg['result'] = 'approved';
            } else {
                $erg['result'] = 'rejected';   // auch bei Gleichstand: Veraenderung braucht klare Zustimmung
            }
            return $erg;
        }

        // SINGLE_CHOICE (Etappe 2)
        $jeOption = [];
        foreach ($optionen as $id => $o) {
            $jeOption[$id] = 0;
        }
        foreach ($gezaehlt as $g) {
            if ($g['choice'] !== Stimme::ABSTAIN) {
                $jeOption[$g['selectedOptionId']]++;
            }
        }
        $erg['optionResults'] = $jeOption;
        $erg['yes'] = array_sum($jeOption);
        if ($anzahl === 0) {
            $erg['reason'] = 'NO_VALID_VOTES';
        } elseif ($beteiligung < (float)$a->quorumRequired) {
            $erg['reason'] = 'QUORUM_NOT_MET';
        } elseif (array_sum($jeOption) === 0) {
            $erg['reason'] = 'ALL_ABSTAIN';
        } else {
            $hoechst = max($jeOption);
            $spitze = array_keys(array_filter($jeOption, fn($n) => $n === $hoechst));
            if (count($spitze) === 1) {
                $erg['result'] = 'approved';
                $erg['tieOptionIds'] = null;
                $erg['winnerOptionId'] = $spitze[0];
            } else {
                $erg['reason'] = 'TIE_REQUIRES_RUNOFF';
                $erg['tieOptionIds'] = $spitze;
            }
        }
        return $erg;
    }
}
