<?php

namespace nexus\modules\agora\services;

use nexus\modules\agora\models\Antrag;
use nexus\modules\agora\models\Option;
use nexus\modules\agora\models\Stimme;

/**
 * Auszaehlung (Uebergabe Abschnitt 6) -- Reihenfolge der Pruefungen GENAU wie in der OneApp.
 * Gezaehlt werden nur Stimmen der beim Start eingefrorenen Stimmberechtigten, je Person die letzte
 * (die Tabelle haelt ohnehin nur eine je Person).
 */
class Auszaehlung
{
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
        // Etappe 3 (Stimmuebertragung) haengt hier die uebertragenen Stimmen an.

        $ja = count(array_filter($gezaehlt, fn($g) => $g['choice'] === Stimme::YES));
        $nein = count(array_filter($gezaehlt, fn($g) => $g['choice'] === Stimme::NO));
        $enth = count(array_filter($gezaehlt, fn($g) => $g['choice'] === Stimme::ABSTAIN));
        $anzahl = count($gezaehlt);
        $beteiligung = count($berechtigt) > 0 ? $anzahl / count($berechtigt) : 0.0;

        $erg = [
            'result' => 'invalid', 'reason' => null, 'yes' => $ja, 'no' => $nein, 'abstain' => $enth,
            'participation' => $beteiligung, 'eligible' => count($berechtigt),
            'optionResults' => null, 'tieOptionIds' => null, 'counted' => $gezaehlt,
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
