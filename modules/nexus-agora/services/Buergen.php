<?php

namespace nexus\modules\agora\services;

use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\agora\models\Buergschaft;

/** Buergschaften (Uebergabe Abschnitt 8) */
class Buergen
{
    public static function bestaetigen(User $ich, User $person): void
    {
        if ((int)$ich->id === (int)$person->id) {
            throw new Fehler(Texte::t('bg_nicht_selbst'));
        }
        if ((int)$person->status !== User::STATUS_ENABLED || Regeln::istGast((int)$ich->id) || Regeln::istGast((int)$person->id)) {
            throw new Fehler(Texte::t('nicht_erlaubt'));
        }
        $b = Buergschaft::findOne(['voucherId' => $ich->id, 'subjectId' => $person->id]);
        if ($b === null) {
            $b = new Buergschaft(['voucherId' => $ich->id, 'subjectId' => $person->id]);
        } elseif (!(int)$b->withdrawn) {
            return;   // schon bestaetigt
        }
        $b->createdAt = Zeit::jetzt();
        $b->withdrawn = 0;
        $b->withdrawnAt = null;
        $b->save(false);
    }

    public static function zurueckziehen(User $ich, User $person): void
    {
        $b = Buergschaft::findOne(['voucherId' => $ich->id, 'subjectId' => $person->id, 'withdrawn' => 0]);
        if ($b === null) {
            return;
        }
        $b->withdrawn = 1;
        $b->withdrawnAt = Zeit::jetzt();
        $b->save(false);
    }

    public static function hatBestaetigt(int $voucherId, int $subjectId): bool
    {
        return Buergschaft::find()->where(['voucherId' => $voucherId, 'subjectId' => $subjectId, 'withdrawn' => 0])->exists();
    }

    /** @return int[] alle aktiven Buergen einer Person */
    public static function buergenVon(int $subjectId): array
    {
        return array_map('intval', Buergschaft::find()->select('voucherId')->where(['subjectId' => $subjectId, 'withdrawn' => 0])->column());
    }

    /** @return int[] aktive Buergen, die selbst bestaetigte Mitgestalter dieses Kreises sind */
    public static function buergenImKreis(int $subjectId, Space $kreis): array
    {
        return array_map('intval', Buergschaft::find()->alias('b')->select('b.voucherId')
            ->innerJoin('space_membership m', 'm.user_id = b.voucherId AND m.space_id = :s AND m.status = :st', [':s' => $kreis->id, ':st' => Membership::STATUS_MEMBER])
            ->where(['b.subjectId' => $subjectId, 'b.withdrawn' => 0])->column());
    }

    /** Anzahl je Person in einem Kreis (fuer die Mitgestalter-Liste), ein einziger Abruf
     * @return array<int,int> */
    public static function anzahlenImKreis(Space $kreis): array
    {
        $zeilen = Buergschaft::find()->alias('b')->select(['b.subjectId', 'n' => 'COUNT(DISTINCT b.voucherId)'])
            ->innerJoin('space_membership m', 'm.user_id = b.voucherId AND m.space_id = :s AND m.status = :st', [':s' => $kreis->id, ':st' => Membership::STATUS_MEMBER])
            ->where(['b.withdrawn' => 0])->groupBy('b.subjectId')->asArray()->all();
        $erg = [];
        foreach ($zeilen as $z) {
            $erg[(int)$z['subjectId']] = (int)$z['n'];
        }
        return $erg;
    }

    public static function anzeige(int $n): string
    {
        return $n === 1 ? Texte::t('bg_von_eins') : Texte::t('bg_von_n', ['{n}' => $n]);
    }
}
