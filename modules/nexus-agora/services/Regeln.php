<?php

namespace nexus\modules\agora\services;

use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\agora\models\Antrag;
use nexus\modules\agora\models\Einstellung;
use nexus\modules\agora\Module;

/**
 * Rechte (Uebergabe Abschnitt 9). Gruender = Besitzer des Kreises, Moderator = Gruender, Kreis-Admins und
 * Kreis-Moderatoren. Nur bestaetigte Mitgestalter (keine offenen Beitrittsanfragen) duerfen etwas.
 */
class Regeln
{
    public static function mitgliedschaft(Space $kreis, int $userId): ?Membership
    {
        return Membership::findOne(['space_id' => $kreis->id, 'user_id' => $userId, 'status' => Membership::STATUS_MEMBER]);
    }

    public static function istMitglied(Space $kreis, ?User $u): bool
    {
        return $u !== null && !self::istGast((int)$u->id) && self::mitgliedschaft($kreis, $u->id) !== null;
    }

    /** Gaeste (Modul nexus-gaeste) sind keine Mitgestalter: kein Antrag, keine Stimme, keine Buergschaft */
    public static function istGast(int $userId): bool
    {
        return class_exists(\nexus\modules\gaeste\Gast::class) && \nexus\modules\gaeste\Gast::ist($userId);
    }

    /** @return int[] */
    private static function gaeste(): array
    {
        return class_exists(\nexus\modules\gaeste\Gast::class) ? \nexus\modules\gaeste\Gast::ids() : [];
    }

    public static function istGruender(Space $kreis, ?User $u): bool
    {
        return $u !== null && (int)$kreis->created_by === (int)$u->id;
    }

    public static function istModerator(Space $kreis, ?User $u): bool
    {
        if ($u === null) {
            return false;
        }
        if (self::istGruender($kreis, $u)) {
            return true;
        }
        $m = self::mitgliedschaft($kreis, $u->id);
        return $m !== null && in_array($m->group_id, [Space::USERGROUP_ADMIN, Space::USERGROUP_MODERATOR], true);
    }

    /** Wie viele volle Tage jemand schon Mitgestalter des Kreises ist (Gruender: seit Anlage des Kreises) */
    public static function tageDabei(Space $kreis, User $u): int
    {
        $m = self::mitgliedschaft($kreis, $u->id);
        $seit = $m?->created_at ?? ($kreis->created_at ?? null);
        if ($seit === null) {
            return 0;
        }
        return max(0, intdiv(time() - (int)strtotime($seit), 86400));
    }

    public static function wartezeit(Space $kreis): int
    {
        return (int)Einstellung::fuer($kreis->id)->proposalWaitDays;
    }

    /** null = darf; sonst der Text, warum nicht */
    public static function anlegenGesperrt(Space $kreis, ?User $u): ?string
    {
        if (!self::istMitglied($kreis, $u)) {
            return Texte::t('nur_mitgestalter');
        }
        $warte = self::wartezeit($kreis);
        if ($warte > 0 && self::tageDabei($kreis, $u) < $warte) {
            return Texte::t('noch_warten_anlegen', ['{n}' => $warte]);
        }
        return null;
    }

    public static function darfSehen(Antrag $a, ?User $u): bool
    {
        return $a->status !== Antrag::DRAFT || ($u !== null && (int)$a->creatorId === (int)$u->id);
    }

    public static function istErsteller(Antrag $a, ?User $u): bool
    {
        return $u !== null && (int)$a->creatorId === (int)$u->id && self::istMitglied($a->kreis(), $u);
    }

    public static function darfEntwurfAendern(Antrag $a, ?User $u): bool
    {
        return $a->status === Antrag::DRAFT && self::istErsteller($a, $u);
    }

    public static function darfInDiskussionBearbeiten(Antrag $a, ?User $u): bool
    {
        return $a->status === Antrag::DISCUSSION && self::istErsteller($a, $u);
    }

    public static function darfZurueckziehen(Antrag $a, ?User $u): bool
    {
        return in_array($a->status, [Antrag::DRAFT, Antrag::DISCUSSION], true) && self::istErsteller($a, $u);
    }

    /** Darf grundsaetzlich starten (Knopf sichtbar) -- die Wartezeit prueft startenGesperrt() */
    public static function darfStarten(Antrag $a, ?User $u): bool
    {
        return $a->status === Antrag::DISCUSSION && (self::istErsteller($a, $u) || self::istModerator($a->kreis(), $u));
    }

    public static function startenGesperrt(Antrag $a): ?string
    {
        $warte = self::wartezeit($a->kreis());
        $seit = Zeit::stempel($a->discussionStartedAt) ?? time();
        if ($warte > 0 && time() - $seit < $warte * 86400) {
            return Texte::t('noch_warten_starten', ['{n}' => $warte, '{wann}' => Zeit::anzeige(gmdate('Y-m-d H:i:s', $seit + $warte * 86400))]);
        }
        return null;
    }

    public static function darfArchivieren(Antrag $a, ?User $u): bool
    {
        return $a->status === Antrag::DECIDED && self::istModerator($a->kreis(), $u);
    }

    public static function darfAbstimmen(Antrag $a, ?User $u): bool
    {
        return $u !== null && $a->status === Antrag::VOTING && time() < (Zeit::stempel($a->votingEndsAt) ?? 0)
            && $a->istStimmberechtigt((int)$u->id);
    }

    /** Export (Uebergabe Abschnitt 15): Gruender des Kreises oder Systemadmin (Josh, 10.12.2026) -- die Datei zeigt, wer wie
     *  abgestimmt und wen bestaetigt hat */
    public static function darfExport(Space $kreis, ?User $u): bool
    {
        return $u !== null && (self::istGruender($kreis, $u) || $u->isSystemAdmin());
    }

    public static function darfEinstellungen(Space $kreis, ?User $u): bool
    {
        return self::istGruender($kreis, $u);
    }

    /**
     * Stimmberechtigte beim Start: alle bestaetigten Mitgestalter + Gruender, nur aktive Konten,
     * ohne die Konten aus 'keineStimme' (z. B. KI-Assistent).
     * @return int[]
     */
    public static function aktuelleStimmberechtigte(Space $kreis): array
    {
        $ids = Membership::find()->alias('m')->select('m.user_id')
            ->innerJoin('user u', 'u.id = m.user_id')
            ->where(['m.space_id' => $kreis->id, 'm.status' => Membership::STATUS_MEMBER, 'u.status' => User::STATUS_ENABLED])
            ->column();
        $gruender = User::findOne(['id' => $kreis->created_by, 'status' => User::STATUS_ENABLED]);
        if ($gruender !== null) {
            $ids[] = $gruender->id;
        }
        $ohne = array_merge(array_map('intval', Module::instanz()?->keineStimme ?? []), self::gaeste());
        $ids = array_values(array_diff(array_unique(array_map('intval', $ids)), $ohne));
        sort($ids);
        return $ids;
    }

    /** Empfaenger der Benachrichtigungen: alle aktiven Mitgestalter des Kreises
     * @return User[] */
    public static function mitgestalter(Space $kreis): array
    {
        return User::find()->alias('u')
            ->innerJoin('space_membership m', 'm.user_id = u.id')
            ->where(['m.space_id' => $kreis->id, 'm.status' => Membership::STATUS_MEMBER, 'u.status' => User::STATUS_ENABLED])
            ->andWhere(['not in', 'u.id', array_merge(array_map('intval', Module::instanz()?->keineStimme ?? []), self::gaeste())])
            ->all();
    }
}
